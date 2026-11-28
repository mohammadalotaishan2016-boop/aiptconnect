<?php

namespace Modules\TaskOps\Support;

use Carbon\Carbon;
use Modules\TaskOps\Entities\WorkItem;

/**
 * Lightweight due-date signals for UI (not contractual SLAs).
 */
final class TaskOpsSlaRisk
{
    /** No badge */
    public const NONE = 'none';

    public const OVERDUE = 'overdue';

    /** Due within 24h */
    public const CRITICAL = 'critical';

    /** Due within 72h */
    public const SOON = 'soon';

    public const OK = 'ok';

    public static function level(WorkItem $item): string
    {
        if (in_array($item->status, ['done', 'cancelled'], true)) {
            return self::NONE;
        }

        if (! $item->due_at instanceof Carbon) {
            return self::NONE;
        }

        $due = $item->due_at->copy();
        $now = now();

        if ($due->lt($now)) {
            return self::OVERDUE;
        }

        if ($due->lte($now->copy()->addHours(24))) {
            return self::CRITICAL;
        }

        if ($due->lte($now->copy()->addHours(72))) {
            return self::SOON;
        }

        return self::OK;
    }

    public static function label(string $level): string
    {
        return match ($level) {
            self::OVERDUE => 'Overdue',
            self::CRITICAL => 'Due < 24h',
            self::SOON => 'Due < 72h',
            self::OK => 'On track',
            default => '',
        };
    }
}
