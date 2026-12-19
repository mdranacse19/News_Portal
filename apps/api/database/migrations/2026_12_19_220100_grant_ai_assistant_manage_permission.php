<?php

use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Managing the AI assistant (provider, keys, limits) is for Admins by default;
     * the Admin role already exists, so it is granted here.
     */
    public function up(): void
    {
        Permission::findOrCreate('ai_assistant_manage', 'web');

        Role::query()->where('name', RoleService::ADMIN)->where('guard_name', 'web')->first()?->givePermissionTo('ai_assistant_manage');

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::query()->where('name', 'ai_assistant_manage')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
