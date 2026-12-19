<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(RoleService $roles): void
    {
        Role::query()->firstOrCreate(
            ['name' => RoleService::DEVELOPER, 'guard_name' => 'web'],
            ['description' => 'Platform developers. Full access plus the Developer Console.', 'deleteable' => false, 'hideable' => true],
        );

        foreach ($roles->defaultRoles() as $name => $definition) {
            $role = Role::query()->firstOrCreate(
                ['name' => $name, 'guard_name' => 'web'],
                [
                    'description' => $definition['description'],
                    'deleteable' => ! in_array($name, $roles->getLockedRoles(), true),
                ],
            );

            // Only seed defaults once; afterwards admins own the role's permissions.
            if ($role->wasRecentlyCreated || $name === RoleService::ADMIN) {
                $role->syncPermissions($definition['permissions']);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
