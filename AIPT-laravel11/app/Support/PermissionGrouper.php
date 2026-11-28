<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Spatie\Permission\Models\Permission;

class PermissionGrouper
{
    /** Longest-first compound prefixes (hyphenated permission names). */
    private const HYPHEN_PREFIXES = [
        'access-to',
        'client-portal',
        'litigation-opponent-trademarks',
        'litigation-opponent',
    ];

    private const MODULE_ORDER = [
        'user',
        'role',
        'permission',
        'tasks',
        'companytasks',
        'hr',
        'patent',
        'trademark',
        'litigation',
        'accounting',
        'feemanagement',
        'secretary',
        'teamwatch',
        'translation',
        'client-portal',
        'poa',
        'access-to',
        'general',
    ];

    /**
     * Derive a stable module key from a Spatie permission name.
     */
    public static function moduleKey(string $permissionName): string
    {
        if (str_contains($permissionName, '.')) {
            return strtolower(explode('.', $permissionName, 2)[0]);
        }

        if (str_contains($permissionName, '-')) {
            foreach (self::HYPHEN_PREFIXES as $prefix) {
                if ($permissionName === $prefix || str_starts_with($permissionName, $prefix . '-')) {
                    return $prefix;
                }
            }

            return strtolower(explode('-', $permissionName, 2)[0]);
        }

        return 'general';
    }

    public static function moduleLabel(string $moduleKey): string
    {
        return match ($moduleKey) {
            'hr'              => 'HR Module',
            'patent'          => 'Patent Module',
            'trademark'       => 'Trademark Module',
            'litigation'      => 'Litigation Module',
            'accounting'      => 'Accounting Module',
            'feemanagement'   => 'Fee Management Module',
            'secretary'       => 'Secretary Module',
            'teamwatch'       => 'TeamWatch Module',
            'translation'     => 'Translation Module',
            'client-portal'   => 'Client Portal Module',
            'poa'             => 'POA Module',
            'access-to'       => 'Identity Access',
            'tasks'           => 'Tasks Module',
            'companytasks'    => 'Company Tasks Module',
            'user'            => 'User Management',
            'role'            => 'Role Management',
            'permission'      => 'Permission Management',
            'general'         => 'General',
            default           => ucwords(str_replace(['-', '_'], ' ', $moduleKey)) . ' Module',
        };
    }

    public static function moduleIcon(string $moduleKey): string
    {
        return match ($moduleKey) {
            'user'            => 'fa-users',
            'role'            => 'fa-user-tag',
            'permission'      => 'fa-shield-alt',
            'hr'              => 'fa-user-tie',
            'patent'          => 'fa-file-certificate',
            'trademark'       => 'fa-trademark',
            'feemanagement'   => 'fa-money-bill-wave',
            'litigation'      => 'fa-gavel',
            'secretary'       => 'fa-clipboard-list',
            'accounting'      => 'fa-calculator',
            'tasks'           => 'fa-list-check',
            'companytasks'    => 'fa-ticket',
            'poa'             => 'fa-file-signature',
            'access-to'       => 'fa-user-secret',
            'teamwatch'       => 'fa-binoculars',
            'translation'     => 'fa-language',
            default           => 'fa-cog',
        };
    }

    /**
     * @param  Collection<int, Permission>|array<Permission>  $permissions
     * @return Collection<int, array{key: string, label: string, icon: string, permissions: Collection<int, Permission>}>
     */
    public static function groupedSections(Collection|array $permissions): Collection
    {
        $collection = $permissions instanceof Collection
            ? $permissions
            : collect($permissions);

        $grouped = $collection->groupBy(fn (Permission $perm) => self::moduleKey($perm->name));

        $orderMap = array_flip(self::MODULE_ORDER);

        return $grouped
            ->sortBy(fn ($_, string $key) => $orderMap[$key] ?? 500)
            ->map(fn (Collection $perms, string $key) => [
                'key'         => $key,
                'label'       => self::moduleLabel($key),
                'icon'        => self::moduleIcon($key),
                'permissions' => $perms->sortBy('name')->values(),
            ])
            ->values();
    }

    /**
     * @param  Collection<int, Permission>|array<Permission>  $permissions
     */
    public static function moduleCount(Collection|array $permissions): int
    {
        return self::groupedSections($permissions)->count();
    }
}
