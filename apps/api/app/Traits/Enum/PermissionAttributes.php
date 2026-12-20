<?php

namespace App\Traits\Enum;

use App\Enums\Attributes\Abilities;
use App\Enums\Attributes\Description;
use App\Enums\Attributes\Group;
use App\Enums\Attributes\Module;
use Illuminate\Support\Str;
use ReflectionClassConstant;

/**
 * Turns the permission enum into the "{module}_{ability}" catalog used by
 * Spatie Permission, the role permission tree, and validation.
 */
trait PermissionAttributes
{
    /**
     * Every permission name in the catalog.
     *
     * @return list<string>
     */
    public static function all(): array
    {
        $names = [];

        foreach (self::cases() as $case) {
            foreach (self::abilities($case) as $ability) {
                $names[] = $case->value.'_'.$ability;
            }
        }

        return $names;
    }

    /**
     * Permission name => details of the module it belongs to.
     *
     * @return array<string, array{module: string, name: string, value: string, group: string|null, group_slug: string|null, description: string}>
     */
    public static function withDetails(): array
    {
        $permissions = [];

        foreach (self::cases() as $case) {
            $group = self::group($case);

            foreach (self::abilities($case) as $ability) {
                $permissions[$case->value.'_'.$ability] = [
                    'module' => self::module($case),
                    'name' => $case->name,
                    'value' => $case->value,
                    'group' => $group,
                    'group_slug' => $group ? Str::slug($group) : null,
                    'description' => self::description($case),
                ];
            }
        }

        return $permissions;
    }

    /**
     * @return list<string>
     */
    public static function groups(): array
    {
        $groups = [];

        foreach (self::cases() as $case) {
            $group = self::group($case);

            if ($group !== null && ! in_array($group, $groups, true)) {
                $groups[] = $group;
            }
        }

        return $groups;
    }

    /**
     * @return list<string>
     */
    public static function groupSlugs(): array
    {
        return array_map(fn (string $group): string => Str::slug($group), self::groups());
    }

    /**
     * Groups and modules shaped for the PrimeVue Tree component.
     *
     * Non-developers only see the modules and abilities they already hold, so
     * they can never grant a permission they do not have themselves.
     *
     * @param  list<string>  $abilities
     * @return list<array<string, mixed>>
     */
    public static function byPrimeVueGroup(array $abilities = [], bool $isSuperAdmin = false): array
    {
        $tree = [];
        $groupIndex = [];

        foreach (self::cases() as $case) {
            $item = self::treeItem($case, $abilities, $isSuperAdmin);

            if ($item === null) {
                continue;
            }

            $group = self::group($case);

            if ($group === null) {
                $tree[] = $item;

                continue;
            }

            if (! array_key_exists($group, $groupIndex)) {
                $groupIndex[$group] = count($tree);
                $tree[] = [
                    'label' => $group,
                    'key' => Str::slug($group),
                    'description' => $group.' permissions. Expand to see all modules.',
                    'children' => [],
                ];
            }

            $tree[$groupIndex[$group]]['children'][] = $item;
        }

        return $tree;
    }

    /**
     * @param  list<string>  $abilities
     * @return array<string, mixed>|null
     */
    private static function treeItem(self $case, array $abilities, bool $isSuperAdmin): ?array
    {
        $caseAbilities = self::abilities($case);
        $accessPermission = $case->value.'_'.$caseAbilities[0];

        if (! $isSuperAdmin && ! in_array($accessPermission, $abilities, true)) {
            return null;
        }

        $children = [];

        foreach ($caseAbilities as $ability) {
            $name = $case->value.'_'.$ability;

            if (! $isSuperAdmin && ! in_array($name, $abilities, true)) {
                continue;
            }

            $children[] = [
                'key' => $name,
                'label' => Str::headline($ability),
                'description' => self::abilityDescription($case, $ability),
                'module_key' => $case->value,
            ];
        }

        return [
            'label' => self::module($case),
            'key' => $case->value,
            'description' => self::description($case),
            'children' => $children,
        ];
    }

    /**
     * One-line explanation shown next to an ability in the role editor.
     */
    public static function abilityDescription(self $case, string $ability): string
    {
        return match ("{$case->value}_{$ability}") {
            'article_update' => 'Edit their own stories.',
            'article_update_any' => 'Edit stories written by anyone.',
            'article_publish' => 'Publish, schedule and unpublish stories, and approve reporters\' changes.',
            'article_feature' => 'Mark stories as Featured or Breaking.',
            'media_upload' => 'Upload new files (and edit their own uploads).',
            'media_update' => 'Edit details of any file in the library.',
            'language_translate' => 'Edit the interface text on the public site.',
            'user_password' => 'Set a new password for another user.',
            'ai_assistant_access' => 'Use AI suggestions in the story editor.',
            'ai_assistant_draft' => 'Write a full first draft from notes.',
            'ai_assistant_manage' => 'Change the AI provider, keys and limits.',
            default => match ($ability) {
                'access' => 'See this section in the menu. Needed for everything below.',
                'create' => 'Add new items.',
                'update' => 'Make changes.',
                'delete' => 'Delete items.',
                default => '',
            },
        };
    }

    public static function module(self $case): string
    {
        return self::attribute($case, Module::class)->module ?? Str::headline($case->value);
    }

    public static function group(self $case): ?string
    {
        return self::attribute($case, Group::class)?->group;
    }

    public static function description(self $case): string
    {
        return self::attribute($case, Description::class)->description ?? Str::headline($case->value);
    }

    /**
     * Abilities for a module. The first ability is always the module's gatekeeper ("access").
     *
     * @return list<string>
     */
    public static function abilities(self $case): array
    {
        return self::attribute($case, Abilities::class)->abilities ?? ['access'];
    }

    /**
     * Full permission name for an ability of this module, e.g. ARTICLE->permission('publish').
     */
    public function permission(string $ability): string
    {
        return $this->value.'_'.$ability;
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $attribute
     * @return T|null
     */
    private static function attribute(self $case, string $attribute): ?object
    {
        $attributes = (new ReflectionClassConstant(self::class, $case->name))->getAttributes($attribute);

        return $attributes === [] ? null : $attributes[0]->newInstance();
    }
}
