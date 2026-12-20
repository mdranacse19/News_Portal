<?php

namespace App\Models;

use App\Services\RoleService;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property bool $is_active
 * @property bool $email_notifications
 * @property Carbon|null $last_login_at
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['name', 'email', 'phone', 'password', 'is_active'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable, PasskeyAuthenticatable, SoftDeletes, TwoFactorAuthenticatable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'email_notifications' => 'boolean',
            'last_login_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /**
     * Platform Developer: bypasses permission checks and may use the Developer Console.
     */
    public function isDeveloper(): bool
    {
        return $this->hasRole(RoleService::DEVELOPER);
    }

    /**
     * TileCore alias of isDeveloper().
     */
    public function isSuperAdmin(): bool
    {
        return $this->isDeveloper();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(RoleService::ADMIN);
    }

    /**
     * Whether this account's role makes a second factor mandatory.
     */
    public function requiresSecondFactor(): bool
    {
        $roles = (array) config('security.two_factor.roles', []);

        return config('security.two_factor.enforced') && $roles !== [] && $this->hasAnyRole($roles);
    }

    /**
     * A confirmed authenticator app or a registered passkey.
     */
    public function hasSecondFactor(): bool
    {
        return $this->hasEnabledTwoFactorAuthentication() || $this->passkeys()->exists();
    }

    /**
     * @return list<string>
     */
    public function permissionNames(): array
    {
        return array_values(array_unique(
            $this->getAllPermissions()->map(fn (Permission $permission): string => $permission->name)->all(),
        ));
    }
}
