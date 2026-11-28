<?php

namespace App\Services;

/**
 * Groups trademark_change_logs rows into change events.
 *
 * One edit writes the same status (or procedure) change up to three times: a summary row
 * (changed_fields), a dedicated row (field_name set, carries effective_at) and a generic
 * row. Rows for the same ticket and the same from/to values written within WINDOW_SECONDS
 * of the first row are one event, with one date.
 */
class TrademarkChangeEventGrouper
{
    public const FIELD_STATUS = 'methode';
    public const FIELD_PROCEDURE = 'procedure';

    public const WINDOW_SECONDS = 120;

    /**
     * @param iterable<object> $logs rows with id, trademark_id, field_name, old_/new_{field}_id,
     *                               effective_at, created_at, updated_at, changed_by
     * @return array<int, array{
     *     trademark_id: int, from: ?int, to: ?int, log_ids: array<int, int>, primary_log_id: int,
     *     done_at: string, entered_at: string, changed_by: ?int, has_effective_date: bool
     * }> events ordered by ticket, then entered_at ascending
     */
    public static function group(iterable $logs, string $field): array
    {
        $old = "old_{$field}_id";
        $new = "new_{$field}_id";
        $dedicatedFieldName = "{$field}_id";

        $rows = [];
        foreach ($logs as $log) {
            $from = empty($log->{$old}) ? null : (int) $log->{$old};
            $to = empty($log->{$new}) ? null : (int) $log->{$new};
            if ($from === $to || empty($log->created_at)) {
                continue;
            }
            $rows[] = [$log, $from, $to, strtotime((string) $log->created_at)];
        }

        usort($rows, fn ($a, $b) => [(int) $a[0]->trademark_id, $a[3], (int) $a[0]->id] <=> [(int) $b[0]->trademark_id, $b[3], (int) $b[0]->id]);

        $clusters = [];
        $open = [];
        foreach ($rows as [$log, $from, $to, $ts]) {
            $key = (int) $log->trademark_id . '|' . ($from ?? '') . '|' . ($to ?? '');
            $index = $open[$key] ?? null;
            if ($index === null || $ts - $clusters[$index]['first_ts'] > self::WINDOW_SECONDS) {
                $clusters[] = ['trademark_id' => (int) $log->trademark_id, 'from' => $from, 'to' => $to, 'first_ts' => $ts, 'rows' => []];
                $index = $open[$key] = count($clusters) - 1;
            }
            $clusters[$index]['rows'][] = $log;
        }

        return array_map(fn ($cluster) => self::event($cluster, $dedicatedFieldName), $clusters);
    }

    private static function event(array $cluster, string $dedicatedFieldName): array
    {
        $rows = $cluster['rows'];

        $primary = $rows[0];
        foreach ($rows as $row) {
            if (self::primaryRank($row, $dedicatedFieldName) < self::primaryRank($primary, $dedicatedFieldName)) {
                $primary = $row;
            }
        }

        // The latest edited action date wins; rows written by older code may disagree.
        $effective = null;
        foreach ($rows as $row) {
            if (empty($row->effective_at) || (int) substr((string) $row->effective_at, 0, 4) === 0) {
                continue;
            }
            if ($effective === null || (string) ($row->updated_at ?? '') > (string) ($effective->updated_at ?? '')) {
                $effective = $row;
            }
        }

        $enteredAt = min(array_map(fn ($row) => (string) $row->created_at, $rows));

        return [
            'trademark_id' => $cluster['trademark_id'],
            'from' => $cluster['from'],
            'to' => $cluster['to'],
            'log_ids' => array_map(fn ($row) => (int) $row->id, $rows),
            'primary_log_id' => (int) $primary->id,
            'done_at' => $effective !== null ? self::dateTime($effective->effective_at) : self::dateTime($enteredAt),
            'entered_at' => self::dateTime($enteredAt),
            'changed_by' => empty($primary->changed_by) ? null : (int) $primary->changed_by,
            'has_effective_date' => $effective !== null,
        ];
    }

    /** Lower is better: the dedicated row, then a row with an action date, then the oldest. */
    private static function primaryRank(object $row, string $dedicatedFieldName): array
    {
        return [
            ($row->field_name ?? null) === $dedicatedFieldName ? 0 : 1,
            empty($row->effective_at) ? 1 : 0,
            (int) $row->id,
        ];
    }

    private static function dateTime($value): string
    {
        return date('Y-m-d H:i:s', strtotime((string) $value));
    }
}
