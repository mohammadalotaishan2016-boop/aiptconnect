<?php

namespace Modules\TaskOps\Services;

use Carbon\Carbon;
use Modules\TaskOps\Entities\RecurringTaskSeries;

/**
 * Computes the next run instant after a given time for a recurring series.
 */
class RecurringNextRunCalculator
{
    /**
     * First scheduled run from "now" (for new series).
     */
    public static function firstRunFromNow(RecurringTaskSeries $series): Carbon
    {
        return self::nextAfter(Carbon::now()->subSecond(), $series);
    }

    /**
     * Next run strictly after $after.
     */
    public static function nextAfter(Carbon $after, RecurringTaskSeries $series): Carbon
    {
        $tz = config('app.timezone');
        $after = $after->copy()->timezone($tz);
        $timeStr = self::normalizeTimeString($series->run_at_time);

        return match ($series->frequency) {
            'daily' => self::nextDaily($after, $timeStr),
            'weekly' => self::nextWeekly($after, $timeStr, (int) $series->day_of_week),
            'monthly' => self::nextMonthly($after, $timeStr, (int) $series->day_of_month),
            default => $after->copy()->addDay(),
        };
    }

    protected static function normalizeTimeString(mixed $runAt): string
    {
        if ($runAt instanceof \DateTimeInterface) {
            return Carbon::instance($runAt)->format('H:i:s');
        }

        $s = (string) $runAt;

        return strlen($s) === 5 ? $s.':00' : $s;
    }

    protected static function applyTime(Carbon $date, string $hms): Carbon
    {
        $parts = explode(':', $hms);
        $h = (int) ($parts[0] ?? 0);
        $m = (int) ($parts[1] ?? 0);
        $sec = (int) ($parts[2] ?? 0);

        return $date->copy()->setTime($h, $m, $sec);
    }

    protected static function nextDaily(Carbon $after, string $timeStr): Carbon
    {
        $candidate = self::applyTime($after->copy()->startOfDay(), $timeStr);
        if ($candidate->greaterThan($after)) {
            return $candidate;
        }

        return self::applyTime($after->copy()->addDay()->startOfDay(), $timeStr);
    }

    protected static function nextWeekly(Carbon $after, string $timeStr, int $dayOfWeek): Carbon
    {
        $d = $after->copy()->addSecond()->startOfDay();
        for ($i = 0; $i < 14; $i++) {
            $try = self::applyTime($d->copy(), $timeStr);
            if ((int) $try->format('w') === $dayOfWeek && $try->greaterThan($after)) {
                return $try;
            }
            $d->addDay();
        }

        return self::applyTime($after->copy()->addWeek()->startOfDay(), $timeStr);
    }

    protected static function nextMonthly(Carbon $after, string $timeStr, int $dayOfMonth): Carbon
    {
        $dayOfMonth = max(1, min(28, $dayOfMonth));
        $cursor = $after->copy()->addSecond();

        for ($i = 0; $i < 48; $i++) {
            $y = (int) $cursor->year;
            $mo = (int) $cursor->month;
            $tz = $cursor->getTimezone();
            $daysInMonth = (int) Carbon::create($y, $mo, 1, 0, 0, 0, $tz)->daysInMonth;
            $dom = min($dayOfMonth, $daysInMonth);
            $try = Carbon::create($y, $mo, $dom, 0, 0, 0, $tz);
            $try = self::applyTime($try, $timeStr);
            if ($try->greaterThan($after)) {
                return $try;
            }
            $cursor = $cursor->copy()->startOfMonth()->addMonth();
        }

        return $after->copy()->addMonth();
    }
}
