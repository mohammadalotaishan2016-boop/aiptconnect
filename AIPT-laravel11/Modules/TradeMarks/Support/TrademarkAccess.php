<?php

namespace Modules\TradeMarks\Support;

/**
 * Single source of truth for "is this user a trademarks manager".
 */
final class TrademarkAccess
{
    /**
     * Role-based check only (manager / TradeMarks Manager / role_id 2).
     */
    public static function hasManagerRole(object $user): bool
    {
        $roleName = $user->role?->name ?? '';

        return $roleName === 'manager'
            || $roleName === 'TradeMarks Manager'
            || (int) ($user->role_id ?? 0) === 2;
    }

    /**
     * Manager role, or anyone allowed to approve trademarks.
     */
    public static function isManager(object $user): bool
    {
        return self::hasManagerRole($user) || $user->can('trademark-approve');
    }
}
