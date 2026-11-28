<?php

namespace App\Helpers;

use App\Models\User;

class TrademarkPendingColumns
{
    /**
     * Returns ordered column keys for the pending trademarks table.
     * Override order via TM_PENDING_COLUMNS env var (comma-separated).
     */
    public static function keys(): array
    {
        $default = (array) config('trademarks_pending.pending_columns.presets.default', []);
        $meta = (array) config('trademarks_pending.pending_columns.meta', []);
        $allowed = array_values(array_intersect($default, array_keys($meta)));

        $env = trim((string) env('TM_PENDING_COLUMNS', ''));
        if ($env === '') {
            return $allowed;
        }

        $requested = array_values(array_filter(array_map(function ($v) {
            return trim($v);
        }, explode(',', $env)), function ($v) {
            return $v !== '';
        }));

        $out = [];
        foreach ($requested as $key) {
            if (isset($meta[$key])) {
                $out[] = $key;
            }
        }

        // If env was invalid/empty after filtering, fall back.
        return !empty($out) ? $out : $allowed;
    }

    /**
     * Pick a preset based on authenticated user (same idea as pending-for-role),
     * then apply optional TM_PENDING_COLUMNS override.
     */
    public static function keysForUser(?User $user): array
    {
        $meta = (array) config('trademarks_pending.pending_columns.meta', []);
        $presets = (array) config('trademarks_pending.pending_columns.presets', []);

        $presetKey = 'default';
        $roleName = $user?->role?->name ?? null;
        if ($roleName === 'manager' || $roleName === 'TradeMarks Manager' || (int) ($user?->role_id ?? 0) === 2) {
            $presetKey = 'manager';
        }

        $preset = (array) ($presets[$presetKey] ?? ($presets['default'] ?? []));
        $allowed = array_values(array_intersect($preset, array_keys($meta)));

        // Apply env override if present (admin “outside” override).
        $env = trim((string) env('TM_PENDING_COLUMNS', ''));
        if ($env === '') {
            return $allowed;
        }

        $requested = array_values(array_filter(array_map(static function ($v) {
            return trim($v);
        }, explode(',', $env)), static function ($v) {
            return $v !== '';
        }));

        $out = [];
        foreach ($requested as $key) {
            if (isset($meta[$key])) {
                $out[] = $key;
            }
        }

        return !empty($out) ? $out : $allowed;
    }

    public static function meta(): array
    {
        return (array) config('trademarks_pending.pending_columns.meta', []);
    }
}

