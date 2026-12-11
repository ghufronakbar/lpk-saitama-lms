<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Builds the role-filtered sidebar from config/lms.php.
 */
class Navigation
{
    /**
     * @return array<string, mixed>|null
     */
    public static function module(string $key): ?array
    {
        $module = config("lms.modules.{$key}");

        return is_array($module) ? ['key' => $key, ...$module] : null;
    }

    /**
     * The URL of a module, whether it is built or still a placeholder.
     */
    public static function url(array $module): string
    {
        return '/'.ltrim($module['path'], '/');
    }

    /**
     * Sidebar groups visible to the given user.
     *
     * @return list<array{key: string, title: string, items: list<array<string, mixed>>}>
     */
    public static function forUser(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $groups = [];

        foreach (config('lms.modules') as $key => $module) {
            // A module may name a gate instead of relying on roles alone.
            $allowed = isset($module['gate'])
                ? Gate::forUser($user)->allows($module['gate'])
                : in_array($user->role->value, $module['roles'], true);

            if (! $allowed) {
                continue;
            }

            $groups[$module['group']][] = [
                'key' => $key,
                'title' => $module['title'],
                'href' => self::url($module),
                'icon' => $module['icon'],
                'status' => $module['status'],
                'phase' => $module['phase'],
            ];
        }

        $result = [];

        foreach (config('lms.groups') as $groupKey => $title) {
            if (! empty($groups[$groupKey])) {
                $result[] = ['key' => $groupKey, 'title' => $title, 'items' => $groups[$groupKey]];
            }
        }

        return $result;
    }
}
