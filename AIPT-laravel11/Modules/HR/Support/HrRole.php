<?php

namespace Modules\HR\Support;

/**
 * HR role hierarchy (lowest to highest):
 * employee → manager → director → hr_team
 */
class HrRole
{
    public const EMPLOYEE = 'employee';

    public const MANAGER = 'manager';

    public const DIRECTOR = 'director';

    public const HR_TEAM = 'hr_team';

    /** @var list<string> */
    public const ALL = [
        self::EMPLOYEE,
        self::MANAGER,
        self::DIRECTOR,
        self::HR_TEAM,
    ];

    /**
     * @return array<string, string> value => label (form order)
     */
    public static function labels(): array
    {
        return [
            self::EMPLOYEE => 'Employee',
            self::MANAGER => 'Manager',
            self::DIRECTOR => 'Director',
            self::HR_TEAM => 'HR Team',
        ];
    }

    /** Application roles (Spatie) that may do everything in the HR module. */
    public const ADMIN_ROLES = ['SuperAdmin', 'Super Admin'];

    public static function isAdminUser($user): bool
    {
        return $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole(self::ADMIN_ROLES);
    }

    public static function validationRule(): string
    {
        return 'in:' . implode(',', self::ALL);
    }

    public static function rank(?string $role): int
    {
        $index = array_search($role, self::ALL, true);

        return $index === false ? -1 : $index;
    }

    public static function isAtLeast(?string $role, string $minimum): bool
    {
        return self::rank($role) >= self::rank($minimum);
    }

    public static function isEmployee(?string $role): bool
    {
        return $role === self::EMPLOYEE;
    }

    public static function isManager(?string $role): bool
    {
        return $role === self::MANAGER;
    }

    public static function isDirector(?string $role): bool
    {
        return $role === self::DIRECTOR;
    }

    public static function isHrTeam(?string $role): bool
    {
        return $role === self::HR_TEAM;
    }

    /** Manager or director — first step in leave/excuse workflows */
    public static function actsAsManagerApprover(?string $role): bool
    {
        return in_array($role, [self::MANAGER, self::DIRECTOR], true);
    }

    /** Can approve or reject (any approval tier) */
    public static function canApproveRequests(?string $role): bool
    {
        return self::actsAsManagerApprover($role) || self::isHrTeam($role);
    }

    /** May open employee lists / HR operational screens (not plain employee self-service) */
    public static function canManageEmployees(?string $role): bool
    {
        return self::isAtLeast($role, self::MANAGER);
    }

    /** Sees all departments (not limited to own department) */
    public static function hasOrganizationScope(?string $role): bool
    {
        return in_array($role, [self::DIRECTOR, self::HR_TEAM], true);
    }

    /** Department-scoped access only */
    public static function isDepartmentScoped(?string $role): bool
    {
        return $role === self::MANAGER;
    }

    /** Sidebar: full HR operations (employees, payroll, etc.) */
    public static function canAccessHrManagementMenu(?string $role): bool
    {
        return in_array($role, [self::DIRECTOR, self::HR_TEAM], true);
    }

    /** Sidebar: team-only section for department managers */
    public static function canAccessTeamManagementMenu(?string $role): bool
    {
        return $role === self::MANAGER;
    }

    /** Audit logs and system administration */
    public static function canAccessHrAdministration(?string $role): bool
    {
        return self::isHrTeam($role);
    }

    /** Eligible as reporting manager on employee records */
    public static function managerAssignableRoles(): array
    {
        return [self::MANAGER, self::DIRECTOR];
    }
}
