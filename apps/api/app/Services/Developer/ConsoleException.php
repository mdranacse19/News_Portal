<?php

namespace App\Services\Developer;

use RuntimeException;

/**
 * A refused or failed console action. The message is shown to the developer;
 * $status is the HTTP status, $extra is merged into the JSON response.
 */
class ConsoleException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $extra
     */
    public function __construct(string $message, public readonly int $status = 422, public readonly array $extra = [])
    {
        parent::__construct($message);
    }
}
