<?php

namespace Modules\TaskOps\Support;

class TaskOpsTimeFormat
{
    public static function secondsToLabel(int $seconds): string
    {
        if ($seconds < 60) {
            return $seconds.'s';
        }

        $h = intdiv($seconds, 3600);
        $m = intdiv($seconds % 3600, 60);
        $s = $seconds % 60;

        if ($h > 0) {
            return sprintf('%dh %02dm', $h, $m);
        }

        if ($m > 0) {
            return $m.'m'.($s > 0 ? ' '.$s.'s' : '');
        }

        return $s.'s';
    }

    public static function minutesToLabel(?int $minutes): string
    {
        if ($minutes === null || $minutes <= 0) {
            return '—';
        }

        if ($minutes < 60) {
            return $minutes.' min';
        }

        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $m > 0 ? sprintf('%dh %d min', $h, $m) : sprintf('%dh', $h);
    }
}
