<?php

namespace App\Services\Developer;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use PDO;

/**
 * Runs one raw SQL statement for the Developer Console.
 *
 * Reads run inside a read-only transaction (MySQL/Postgres) with a time limit and
 * a row cap. Writes need DEVELOPER_SQL_WRITE_ENABLED plus an explicit confirmation,
 * and run inside a transaction.
 */
class SqlRunner
{
    private const READ_KEYWORDS = ['select', 'with', 'show', 'explain', 'describe', 'desc', 'values', 'table', 'pragma'];

    public function __construct(protected ?Connection $connection = null) {}

    /**
     * @return array<string, mixed>
     *
     * @throws ConsoleException
     */
    public function run(string $sql, bool $confirmWrite = false): array
    {
        $max = (int) config('developer.sql.max_length', 50000);

        if (mb_strlen($sql) > $max) {
            throw new ConsoleException(__('The query is longer than :max characters.', ['max' => $max]));
        }

        $statements = self::split($sql);

        if ($statements === []) {
            throw new ConsoleException(__('Enter a SQL statement.'));
        }

        if (count($statements) > 1) {
            throw new ConsoleException(__('Run one statement at a time (found :count).', ['count' => count($statements)]));
        }

        $statement = $statements[0];

        return self::isRead($statement)
            ? $this->read($statement)
            : $this->write($statement, $confirmWrite);
    }

    /**
     * Split SQL into statements on ";" while ignoring quotes, comments and
     * Postgres dollar-quoted bodies. Comment-only statements are dropped.
     *
     * @return list<string>
     */
    public static function split(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $length = strlen($sql);
        $i = 0;

        while ($i < $length) {
            $char = $sql[$i];
            $next = $sql[$i + 1] ?? '';

            // Line comments: "-- ..." and "# ..."
            if (($char === '-' && $next === '-') || $char === '#') {
                $end = strpos($sql, "\n", $i);
                $end = $end === false ? $length : $end;
                $buffer .= substr($sql, $i, $end - $i);
                $i = $end;

                continue;
            }

            // Block comments
            if ($char === '/' && $next === '*') {
                $end = strpos($sql, '*/', $i + 2);
                $end = $end === false ? $length : $end + 2;
                $buffer .= substr($sql, $i, $end - $i);
                $i = $end;

                continue;
            }

            // Quoted strings / identifiers (doubled quote or backslash escapes)
            if ($char === "'" || $char === '"' || $char === '`') {
                $j = $i + 1;

                while ($j < $length) {
                    if ($sql[$j] === '\\' && $char !== '`') {
                        $j += 2;

                        continue;
                    }

                    if ($sql[$j] === $char) {
                        if (($sql[$j + 1] ?? '') === $char) {
                            $j += 2;

                            continue;
                        }

                        break;
                    }

                    $j++;
                }

                $buffer .= substr($sql, $i, $j - $i + 1);
                $i = $j + 1;

                continue;
            }

            // Postgres dollar quoting: $$...$$ or $tag$...$tag$
            if ($char === '$' && preg_match('/\G\$([A-Za-z_][A-Za-z0-9_]*)?\$/', $sql, $m, 0, $i)) {
                $tag = $m[0];
                $end = strpos($sql, $tag, $i + strlen($tag));
                $end = $end === false ? $length : $end + strlen($tag);
                $buffer .= substr($sql, $i, $end - $i);
                $i = $end;

                continue;
            }

            if ($char === ';') {
                $statements[] = $buffer;
                $buffer = '';
                $i++;

                continue;
            }

            $buffer .= $char;
            $i++;
        }

        $statements[] = $buffer;

        return array_values(array_filter(
            array_map('trim', $statements),
            fn (string $statement) => self::stripComments($statement) !== '',
        ));
    }

    public static function firstKeyword(string $statement): string
    {
        $clean = ltrim(self::stripComments($statement), " \t\n\r(");

        return preg_match('/^([A-Za-z]+)/', $clean, $m) ? strtolower($m[1]) : '';
    }

    public static function isRead(string $statement): bool
    {
        $keyword = self::firstKeyword($statement);

        if (! in_array($keyword, self::READ_KEYWORDS, true)) {
            return false;
        }

        // MySQL runs the body of /*! ... */ comments, so it would hide from the checks below.
        if (str_contains($statement, '/*!')) {
            return false;
        }

        $clean = strtolower(self::stripComments($statement));

        // Reads server files.
        if (preg_match('/\bload_file\s*\(/', $clean)) {
            return false;
        }

        // WITH ... INSERT/UPDATE/DELETE (only MySQL/Postgres enforce a read-only transaction).
        if ($keyword === 'with' && preg_match('/\)\s*(insert|update|delete|replace|merge)\b/', $clean)) {
            return false;
        }

        // SELECT ... INTO OUTFILE / DUMPFILE writes files; PRAGMA x = y changes settings.
        if (preg_match('/\binto\s+(outfile|dumpfile)\b/', $clean)) {
            return false;
        }

        if ($keyword === 'pragma' && str_contains($clean, '=')) {
            return false;
        }

        // EXPLAIN ANALYZE executes the statement it explains.
        if ($keyword === 'explain' && preg_match('/^\s*explain\s+(\(.*analy[sz]e.*\)|analy[sz]e)\s+(insert|update|delete|merge|create|drop|alter|truncate)\b/s', $clean)) {
            return false;
        }

        return true;
    }

    private static function stripComments(string $statement): string
    {
        $statement = preg_replace('/\/\*.*?(\*\/|$)/s', ' ', $statement) ?? $statement;
        $statement = preg_replace('/(--|#)[^\n]*/', ' ', $statement) ?? $statement;

        return trim($statement);
    }

    /**
     * @return array<string, mixed>
     */
    protected function read(string $sql): array
    {
        $connection = $this->connection();
        $driver = $connection->getDriverName();
        $maxRows = max(1, (int) config('developer.sql.max_rows', 500));
        $timeoutMs = max(1000, (int) config('developer.sql.timeout_ms', 30000));
        $pdo = $connection->getPdo();
        $started = microtime(true);

        $this->applyReadGuards($connection, $driver, $timeoutMs, true);

        try {
            $statement = $pdo->prepare($sql);
            $statement->execute();

            $columns = [];
            for ($i = 0; $i < $statement->columnCount(); $i++) {
                $meta = $statement->getColumnMeta($i);
                $columns[] = (string) ($meta['name'] ?? "column_{$i}");
            }

            $rows = [];
            $truncated = false;

            while (($row = $statement->fetch(PDO::FETCH_NUM)) !== false) {
                if (count($rows) >= $maxRows) {
                    $truncated = true;
                    break;
                }

                $rows[] = array_map(fn ($value) => $this->normalize($value), $row);
            }

            $statement->closeCursor();
        } finally {
            $this->applyReadGuards($connection, $driver, $timeoutMs, false);
        }

        return [
            'type' => 'read',
            'columns' => $columns,
            'rows' => $rows,
            'row_count' => count($rows),
            'truncated' => $truncated,
            'max_rows' => $maxRows,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function write(string $sql, bool $confirmed): array
    {
        if (! config('developer.sql.write_enabled')) {
            throw new ConsoleException(__('Write queries are disabled. Set DEVELOPER_SQL_WRITE_ENABLED=true to allow them.'), 403);
        }

        if (! $confirmed) {
            throw new ConsoleException(
                __('This statement changes data or schema. Confirm to run it.'),
                422,
                ['requires_confirmation' => true, 'keyword' => strtoupper(self::firstKeyword($sql))],
            );
        }

        $connection = $this->connection();
        $started = microtime(true);
        $affected = $connection->transaction(fn () => $connection->affectingStatement($sql));

        return [
            'type' => 'write',
            'affected' => $affected,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
        ];
    }

    /**
     * Read-only + timeout. MySQL needs SET TRANSACTION before the transaction starts;
     * Postgres takes it inside. SQLite has neither (reads are still classified safely).
     */
    private function applyReadGuards(Connection $connection, string $driver, int $timeoutMs, bool $enable): void
    {
        $pdo = $connection->getPdo();

        if ($enable) {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $this->silently(fn () => $pdo->exec($this->isMariaDb($pdo)
                    ? 'SET SESSION max_statement_time = '.round($timeoutMs / 1000, 3)
                    : 'SET SESSION MAX_EXECUTION_TIME = '.$timeoutMs));
                $pdo->exec('SET TRANSACTION READ ONLY');
                $pdo->beginTransaction();
            } elseif ($driver === 'pgsql') {
                $pdo->beginTransaction();
                $pdo->exec('SET TRANSACTION READ ONLY');
                $pdo->exec('SET LOCAL statement_timeout = '.$timeoutMs);
            }

            return;
        }

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $this->silently(fn () => $pdo->exec($this->isMariaDb($pdo)
                ? 'SET SESSION max_statement_time = 0'
                : 'SET SESSION MAX_EXECUTION_TIME = 0'));
        }
    }

    private function isMariaDb(PDO $pdo): bool
    {
        return str_contains(strtolower((string) $pdo->getAttribute(PDO::ATTR_SERVER_VERSION)), 'mariadb');
    }

    private function silently(callable $callback): void
    {
        try {
            $callback();
        } catch (\Throwable) {
            // Optional guard not supported by this server version.
        }
    }

    private function normalize(mixed $value): mixed
    {
        if ($value === null || is_bool($value) || is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_resource($value)) {
            $value = stream_get_contents($value);
        }

        $value = (string) $value;

        if (! mb_check_encoding($value, 'UTF-8')) {
            return '[binary '.strlen($value).' bytes]';
        }

        return mb_strlen($value) > 10000 ? mb_substr($value, 0, 10000).'…' : $value;
    }

    private function connection(): Connection
    {
        return $this->connection ?? DB::connection();
    }
}
