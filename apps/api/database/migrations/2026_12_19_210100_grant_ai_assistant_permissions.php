<?php

use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * RoleSeeder only sets permissions when a role is first created, so roles
     * that already exist get the new AI assistant defaults here.
     */
    public function up(): void
    {
        $grants = [
            RoleService::ADMIN => ['ai_assistant_access', 'ai_assistant_draft'],
            RoleService::EDITOR => ['ai_assistant_access', 'ai_assistant_draft'],
            RoleService::REPORTER => ['ai_assistant_access'],
        ];

        foreach (['ai_assistant_access', 'ai_assistant_draft'] as $name) {
            Permission::findOrCreate($name, 'web');
        }

        foreach ($grants as $roleName => $permissions) {
            Role::query()->where('name', $roleName)->where('guard_name', 'web')->first()?->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->whereIn('name', ['ai_assistant_access', 'ai_assistant_draft'])->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
