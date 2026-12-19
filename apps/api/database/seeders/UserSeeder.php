<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\RoleService;
use Illuminate\Database\Seeder;

/**
 * Local / staging accounts. Change these passwords before going live.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['Developer', 'developer@newsportal.test', RoleService::DEVELOPER],
            ['Admin', 'admin@newsportal.test', RoleService::ADMIN],
            ['Editor', 'editor@newsportal.test', RoleService::EDITOR],
            ['Reporter', 'reporter@newsportal.test', RoleService::REPORTER],
            ['Moderator', 'moderator@newsportal.test', RoleService::MODERATOR],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::query()->firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password', 'is_active' => true],
            );

            $user->forceFill(['email_verified_at' => $user->email_verified_at ?? now()])->save();
            $user->syncRoles([$role]);
        }
    }
}
