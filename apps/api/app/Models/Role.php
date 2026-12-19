<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property int $id
 * @property string $name
 * @property string $guard_name
 * @property string|null $description
 * @property bool $deleteable
 * @property bool $hideable
 */
class Role extends SpatieRole
{
    use SoftDeletes;

    protected $fillable = ['name', 'guard_name', 'description', 'deleteable', 'hideable'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'deleteable' => 'boolean',
            'hideable' => 'boolean',
            'deleted_at' => 'datetime',
        ];
    }
}
