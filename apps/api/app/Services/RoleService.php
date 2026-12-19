<?php

namespace App\Services;

use App\Enums\Permissions as PermissionsEnum;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Roles and permissions for a single-publication newsroom (TileCore pattern, no teams).
 */
class RoleService
{
    /**
     * Platform role for the development team: bypasses every permission check
     * (Gate::before) and is the only role that can open the Developer Console.
     */
    public const DEVELOPER = 'Developer';

    /** Kept so TileCore-style isSuperAdmin()/SUPER_ADMIN checks keep working. */
    public const SUPER_ADMIN = self::DEVELOPER;

    public const ADMIN = 'Admin';

    public const EDITOR = 'Editor';

    public const REPORTER = 'Reporter';

    public const MODERATOR = 'Moderator';

    /**
     * Roles that can never be deleted or renamed.
     *
     * @return list<string>
     */
    public function getLockedRoles(): array
    {
        return [self::DEVELOPER, self::ADMIN];
    }

    /**
     * Roles the current user may not view or edit.
     *
     * @return list<string>
     */
    public function getRestrictedRoles(?User $user = null): array
    {
        $user ??= $this->currentUser();

        if ($user?->isDeveloper()) {
            return [self::DEVELOPER];
        }

        return [self::DEVELOPER, self::ADMIN];
    }

    /**
     * Seeded newsroom roles and their default permissions.
     *
     * @return array<string, array{description: string, permissions: list<string>}>
     */
    public function defaultRoles(): array
    {
        $all = PermissionsEnum::all();
        $prefixed = fn (array $prefixes): array => array_values(array_filter(
            $all,
            fn (string $name): bool => collect($prefixes)->contains(fn (string $prefix): bool => str_starts_with($name, $prefix.'_')),
        ));

        return [
            self::ADMIN => [
                'description' => 'Runs the newsroom: content, monetization, settings and staff.',
                'permissions' => $all,
            ],
            self::EDITOR => [
                'description' => 'Edits and publishes stories, manages media and the homepage.',
                'permissions' => [
                    ...$prefixed(['article', 'category', 'tag', 'author', 'breaking_news', 'media', 'gallery_photo', 'gallery_video', 'homepage_section']),
                    'ai_assistant_access', 'ai_assistant_draft',
                    'contact_message_access',
                    'activity_log_access',
                ],
            ],
            self::REPORTER => [
                'description' => 'Writes drafts and submits them for review.',
                'permissions' => [
                    'article_access', 'article_create', 'article_update',
                    'tag_access', 'tag_create',
                    'media_access', 'media_upload',
                    'ai_assistant_access',
                ],
            ],
            self::MODERATOR => [
                'description' => 'Handles reader messages.',
                'permissions' => $prefixed(['contact_message']),
            ],
        ];
    }

    /**
     * @return LengthAwarePaginator<int, Role>
     */
    public function search(Request $request): LengthAwarePaginator
    {
        $query = $this->listingQuery()->withCount('users');

        if ($search = $request->string('search')->trim()->value()) {
            $query->where('name', 'like', '%'.$search.'%');
        }

        $roles = $query->orderBy('id')->paginate($request->integer('per_page', 15))->withQueryString();

        $roles->getCollection()->transform(function (Role $role): Role {
            $role->setAttribute('locked', in_array($role->name, $this->getLockedRoles(), true));
            $role->setAttribute('read_only', $role->name === self::DEVELOPER);

            return $role;
        });

        return $roles;
    }

    /**
     * @return Builder<Role>
     */
    public function listingQuery(): Builder
    {
        $query = Role::query();

        if (! $this->currentUser()?->isDeveloper()) {
            $query->whereNotIn('name', $this->getRestrictedRoles());
        }

        return $query;
    }

    /**
     * Roles the given user may assign to staff accounts.
     *
     * @return Collection<int, Role>
     */
    public function assignableRoles(?User $user = null): Collection
    {
        $user ??= $this->currentUser();

        if ($user?->isDeveloper()) {
            return Role::query()->orderBy('id')->get(['id', 'name']);
        }

        $held = $user ? $user->permissionNames() : [];

        // Nobody may hand out access they do not hold themselves.
        return Role::query()
            ->with('permissions:id,name')
            ->where('name', '!=', self::DEVELOPER)
            ->when(! $user?->isAdmin(), fn (Builder $query) => $query->where('name', '!=', self::ADMIN))
            ->orderBy('id')
            ->get(['id', 'name'])
            ->filter(fn (Role $role): bool => $role->permissions->pluck('name')->diff($held)->isEmpty())
            ->map(fn (Role $role): Role => $role->unsetRelation('permissions'))
            ->values();
    }

    /**
     * A role's permissions shaped as PrimeVue Tree selection keys.
     *
     * @return array<string, array{checked: bool, partialChecked: bool}>
     */
    public function getRolesPermissions(Role $role): array
    {
        return $this->treeSelection($role->permissions()->pluck('name')->all());
    }

    /**
     * Every permission marked granted. Developer access is never stored on the role.
     *
     * @return array<string, array{checked: bool, partialChecked: bool}>
     */
    public function fullAccessSelection(): array
    {
        return $this->treeSelection(PermissionsEnum::all());
    }

    /**
     * Leaves are checked; modules and groups are checked when every child is
     * granted and partially checked when only some are.
     *
     * @param  array<int, string>  $granted
     * @return array<string, array{checked: bool, partialChecked: bool}>
     */
    public function treeSelection(array $granted): array
    {
        $catalog = PermissionsEnum::withDetails();
        $granted = array_flip($granted);
        $parents = [];
        $selection = [];

        foreach ($catalog as $name => $details) {
            $isGranted = isset($granted[$name]);

            foreach (array_filter([$details['value'], $details['group_slug']]) as $parent) {
                $parents[$parent]['total'] = ($parents[$parent]['total'] ?? 0) + 1;
                $parents[$parent]['granted'] = ($parents[$parent]['granted'] ?? 0) + (int) $isGranted;
            }

            if ($isGranted) {
                $selection[$name] = ['checked' => true, 'partialChecked' => false];
            }
        }

        foreach ($parents as $key => $count) {
            if ($count['granted'] > 0) {
                $full = $count['granted'] === $count['total'];
                $selection[$key] = ['checked' => $full, 'partialChecked' => ! $full];
            }
        }

        return $selection;
    }

    /**
     * Valid permissions the actor may grant: developers grant anything,
     * everyone else only what they hold themselves.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    public function grantablePermissions(array $keys, User $actor): array
    {
        $valid = $this->filterValidPermissions($keys);

        return $actor->isDeveloper()
            ? $valid
            : array_values(array_intersect($valid, $actor->permissionNames()));
    }

    /**
     * Drops tree-only keys (group slugs and module names) from a submitted selection.
     *
     * @param  list<string>  $keys
     * @return list<string>
     */
    public function filterValidPermissions(array $keys): array
    {
        $valid = PermissionsEnum::all();

        return array_values(array_intersect($keys, $valid));
    }

    private function currentUser(): ?User
    {
        $user = Auth::user();

        return $user instanceof User ? $user : null;
    }
}
