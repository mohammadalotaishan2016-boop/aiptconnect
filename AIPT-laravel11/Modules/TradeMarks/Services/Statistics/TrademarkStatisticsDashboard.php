<?php

namespace Modules\TradeMarks\Services\Statistics;

use Carbon\CarbonInterface;
use Modules\TradeMarks\Support\TrademarkStatisticsLayout as Layout;

/**
 * Chart series, forecast, KPIs and insights for one statistics sheet.
 *
 * Works only on assembled reports and raw cells (no database access), so every
 * figure on the dashboard can be traced back to the statistics table.
 *
 * "Complete" months are months that ended on or before the reference date: today, or the
 * date of the latest activity in the system when the data is older than today. Partial
 * months are shown as actuals but never used for comparisons or the forecast model.
 */
class TrademarkStatisticsDashboard
{
    public const FORECAST_MIN_BAND = 0.05;
    public const FORECAST_MAX_BAND = 0.5;
    public const HISTORY_YEARS = 3;

    private const TOP_COUNTRIES = 10;
    private const HEATMAP_ROWS = 15;
    private const PARETO_ROWS = 15;
    private const MOVERS = 5;
    private const PROCEDURE_ROWS = 8;
    private const MATRIX_POINTS = 20;
    private const COUNTRY_CARDS = 8;
    private const MOSAIC_TILES = 11;
    private const WATERFALL_DRIVERS = 6;
    private const RANK_COUNTRIES = 6;

    /**
     * @param array $report current-year report, as displayed
     * @param array<int, array> $history reports of the previous years (no hidden columns), keyed by year
     * @param array<int, array> $cells raw cells covering the current and history years
     * @param array<string, string> $procedureGroups procedure ID ('' for none) => procedure group
     * @param array<int, string> $procedureNames procedure ID => name
     * @param string|null $coverageStart first moment the sheet has complete records (Y-m-d H:i:s)
     * @param string|null $dataThrough date of the latest activity in the system (Y-m-d)
     */
    public function __construct(
        private array $report,
        private array $history,
        private array $cells,
        private array $procedureGroups,
        private array $procedureNames,
        private ?string $coverageStart,
        private ?string $dataThrough,
        private CarbonInterface $today
    ) {
    }

    public function build(): array
    {
        $year = $this->report['year'];
        $previousYear = $year - 1;
        $previous = $this->history[$previousYear] ?? null;
        $totals = $this->yearTotals();
        $shown = $this->shownMonths($totals[$year]);
        $ranked = $this->rankedColumns();
        $forecast = $this->forecast($totals);
        $comparison = $this->comparison($totals);
        $byGroup = $this->byGroup();

        $data = [
            'months' => $this->shortMonths(),
            'year' => $year,
            'previous_year' => $previousYear,
            'previous_incomplete' => !$this->isReliable($previousYear),
            'coverage_start' => $this->coverageStart === null ? null : date('d M Y', strtotime($this->coverageStart)),
            'data_through' => $this->dataThrough === null ? null : date('d M Y', strtotime($this->dataThrough)),
            'completed_months' => $this->completedMonths($year),
            'has_data' => $this->hasAnyData($totals),
            'by_group' => $byGroup,
            'total' => $this->upTo($totals[$year], $shown),
            'previous_total' => $this->maskBeforeCoverage($previousYear, $totals[$previousYear]),
            'cumulative' => $this->upTo($this->cumulative($totals[$year]), $shown),
            'previous_cumulative' => $this->maskBeforeCoverage($previousYear, $this->cumulative($totals[$previousYear])),
            'forecast_monthly' => $this->forecastSeries($forecast),
            'top_countries' => $this->topCountries($ranked, $previous),
            'share' => $this->share($byGroup, $ranked),
            'procedure_mix' => $this->procedureMix(),
            'procedures' => $this->procedures(),
            'comparison' => $comparison,
            'forecast' => $forecast,
            'timeline' => $this->timeline($totals, $forecast),
            'seasonality' => $this->seasonality($totals, $shown),
            'quarters' => $this->quarters($totals, $shown),
            'heatmap' => $this->heatmap($ranked),
            'pareto' => $this->pareto($ranked),
            'movers' => $this->movers($comparison, $previous),
            'kpis' => $this->kpis($totals, $ranked),
            'pace' => $this->pace($totals, $forecast),
            'monthly_change' => $this->monthlyChange($totals),
            'growth_matrix' => $this->growthMatrix($comparison, $previous),
            'outlook' => $this->outlook($totals, $forecast),
            'fingerprint' => $this->fingerprint($totals, $byGroup),
            'country_cards' => $this->countryCards($ranked, $comparison, $previous, $shown),
            'mosaic' => $this->mosaic($ranked),
            'countries' => $this->countryIndex($comparison, $previous),
            'waterfall' => $this->waterfall($comparison, $previous),
            'ranks' => $this->ranks($ranked, $shown),
            'mix_over_time' => $this->mixOverTime($byGroup, $shown),
        ];
        $data['insights'] = $this->insights($data, $ranked);

        return $data;
    }

    // ---------------------------------------------------------------- time

    private function referenceDate(): string
    {
        $today = $this->today->format('Y-m-d');

        return $this->dataThrough !== null && $this->dataThrough < $today ? $this->dataThrough : $today;
    }

    /**
     * Months of the year that ended on or before the reference date.
     */
    public function completedMonths(int $year): int
    {
        [$refYear, $refMonth, $refDay] = array_map('intval', explode('-', $this->referenceDate()));
        if ($year < $refYear) {
            return 12;
        }
        if ($year > $refYear) {
            return 0;
        }
        $lastDay = (int) date('t', mktime(0, 0, 0, $refMonth, 1, $refYear));

        return $refDay >= $lastDay ? $refMonth : $refMonth - 1;
    }

    /**
     * Months of the year that have started by the reference date (the last may be partial).
     */
    private function reportedMonths(int $year): int
    {
        [$refYear, $refMonth] = array_map('intval', explode('-', $this->referenceDate()));

        return $year < $refYear ? 12 : ($year > $refYear ? 0 : $refMonth);
    }

    private function shownMonths(array $monthly): int
    {
        $shown = $this->reportedMonths($this->report['year']);
        foreach ($monthly as $m => $n) {
            if ($n > 0) {
                $shown = max($shown, $m);
            }
        }

        return $shown;
    }

    /**
     * A year is reliable when the sheet has complete records from its first day.
     */
    private function isReliable(int $year): bool
    {
        return $this->coverageStart === null || substr($this->coverageStart, 0, 10) <= sprintf('%04d-01-01', $year);
    }

    private function monthBeforeCoverage(int $year, int $month): bool
    {
        if ($this->coverageStart === null) {
            return false;
        }
        $monthEnd = date('Y-m-t', mktime(0, 0, 0, $month, 1, $year));

        return $monthEnd < substr($this->coverageStart, 0, 10);
    }

    /**
     * The sheet has complete records for the whole month.
     */
    private function monthFullyCovered(int $year, int $month): bool
    {
        return $this->coverageStart === null || substr($this->coverageStart, 0, 10) <= sprintf('%04d-%02d-01', $year, $month);
    }

    // ---------------------------------------------------------------- series helpers

    /** @return array<int, array<int, int>> year => [month => total] */
    private function yearTotals(): array
    {
        $year = $this->report['year'];
        $totals = [$year => $this->report['row_totals']];
        for ($y = $year - self::HISTORY_YEARS; $y < $year; $y++) {
            $totals[$y] = $this->history[$y]['row_totals'] ?? array_fill_keys(array_keys(Layout::MONTHS), 0);
        }
        ksort($totals);

        return $totals;
    }

    private function shortMonths(): array
    {
        return array_map(fn ($name) => substr($name, 0, 3), array_values(Layout::MONTHS));
    }

    private function upTo(array $values, int $lastMonth): array
    {
        $out = [];
        foreach ($values as $m => $n) {
            $out[] = $m <= $lastMonth ? $n : null;
        }

        return $out;
    }

    private function maskBeforeCoverage(int $year, array $values): array
    {
        $out = [];
        foreach ($values as $m => $n) {
            $out[] = $this->monthBeforeCoverage($year, $m) ? null : $n;
        }

        return $out;
    }

    private function cumulative(array $values): array
    {
        $running = 0;
        $out = [];
        foreach ($values as $m => $n) {
            $running += $n;
            $out[$m] = $running;
        }

        return $out;
    }

    private function hasAnyData(array $totals): bool
    {
        foreach ($totals as $monthly) {
            if (array_sum($monthly) > 0) {
                return true;
            }
        }

        return false;
    }

    private function ratio(int|float $part, int|float $whole): float
    {
        return $whole > 0 ? round($part * 100 / $whole, 1) : 0.0;
    }

    // ---------------------------------------------------------------- columns

    /** @return array<int, array> columns with data, largest first */
    private function rankedColumns(): array
    {
        $columns = [];
        foreach ($this->report['groups'] as $group) {
            foreach ($group['columns'] as $column) {
                if ($column['total'] > 0) {
                    $columns[] = $column;
                }
            }
        }
        usort($columns, fn ($a, $b) => [$b['total'], $a['label']] <=> [$a['total'], $b['label']]);

        return $columns;
    }

    /** @return array<int|string, array> country ID => column of a report */
    private function columnsById(?array $report): array
    {
        $out = [];
        foreach ($report['groups'] ?? [] as $group) {
            foreach ($group['columns'] as $column) {
                $out[$column['country_id']] = $column;
            }
        }

        return $out;
    }

    private function byGroup(): array
    {
        $out = [];
        foreach ($this->report['groups'] as $group) {
            $monthly = array_fill_keys(array_keys(Layout::MONTHS), 0);
            $total = 0;
            foreach ($group['columns'] as $column) {
                foreach ($column['months'] as $m => $n) {
                    $monthly[$m] += $n;
                }
                $total += $column['total'];
            }
            $out[] = ['key' => $group['key'], 'label' => $group['label'], 'months' => array_values($monthly), 'total' => $total];
        }

        return $out;
    }

    private function topCountries(array $ranked, ?array $previous): array
    {
        $previousById = $this->columnsById($previous);

        return array_map(fn ($c) => [
            'label' => $c['label'],
            'total' => $c['total'],
            'previous' => $previousById[$c['country_id']]['total'] ?? 0,
        ], array_slice($ranked, 0, self::TOP_COUNTRIES));
    }

    private function share(array $byGroup, array $ranked): array
    {
        if (count($byGroup) > 1) {
            return [
                'title' => 'Share by region',
                'items' => array_values(array_map(
                    fn ($g) => ['key' => $g['key'], 'label' => $g['label'], 'total' => $g['total']],
                    array_filter($byGroup, fn ($g) => $g['total'] > 0)
                )),
            ];
        }

        $items = array_map(fn ($c) => ['key' => null, 'label' => $c['label'], 'total' => $c['total']], array_slice($ranked, 0, 8));
        $rest = array_sum(array_column(array_slice($ranked, 8), 'total'));
        if ($rest > 0) {
            $items[] = ['key' => 'other', 'label' => 'Other countries', 'total' => $rest];
        }

        return ['title' => 'Share by country', 'items' => $items];
    }

    // ---------------------------------------------------------------- procedures

    /**
     * Current-year cells that belong on this sheet (procedure group and region).
     */
    private function sheetCells(): array
    {
        $sheet = Layout::sheets()[$this->report['sheet_key']];
        $regionByCountry = Layout::regionByCountry();
        $out = [];
        foreach ($this->cells as $cell) {
            if ($cell['year'] !== $this->report['year'] || $cell['month'] < 1 || $cell['month'] > 12) {
                continue;
            }
            $group = $this->procedureGroups[(string) ($cell['procedure_id'] ?? '')] ?? Layout::GROUP_OTHER;
            if ($sheet['group'] !== Layout::GROUP_ALL && $group !== $sheet['group']) {
                continue;
            }
            if (!in_array($regionByCountry[$cell['country_id'] ?? 0] ?? Layout::REGION_OTHER, $sheet['regions'], true)) {
                continue;
            }
            $cell['group'] = $group;
            $out[] = $cell;
        }

        return $out;
    }

    /**
     * Monthly counts per procedure group; only for the all-procedures sheet without a procedure filter.
     */
    private function procedureMix(): ?array
    {
        if ($this->report['group'] !== Layout::GROUP_ALL || $this->report['procedure_id'] !== null) {
            return null;
        }

        $groups = [Layout::GROUP_FILING, Layout::GROUP_RENEWAL, Layout::GROUP_OTHER];
        $monthly = array_fill_keys($groups, array_fill_keys(array_keys(Layout::MONTHS), 0));
        foreach ($this->sheetCells() as $cell) {
            $monthly[$cell['group']][$cell['month']] += $cell['n'];
        }

        $labels = Layout::groupLabels();

        return array_map(fn ($g) => [
            'key' => $g,
            'label' => $labels[$g],
            'months' => array_values($monthly[$g]),
            'total' => array_sum($monthly[$g]),
        ], $groups);
    }

    /**
     * Largest procedures on the sheet; empty when a single procedure is selected.
     */
    private function procedures(): array
    {
        if ($this->report['procedure_id'] !== null) {
            return [];
        }

        $totals = [];
        foreach ($this->sheetCells() as $cell) {
            $key = (string) ($cell['procedure_id'] ?? '');
            $totals[$key] = ($totals[$key] ?? 0) + $cell['n'];
        }
        $items = [];
        foreach ($totals as $key => $total) {
            $items[] = [
                'label' => $key === '' ? 'No procedure' : ($this->procedureNames[(int) $key] ?? 'Procedure #' . $key),
                'total' => $total,
            ];
        }
        usort($items, fn ($a, $b) => [$b['total'], $a['label']] <=> [$a['total'], $b['label']]);

        $top = array_slice($items, 0, self::PROCEDURE_ROWS);
        $rest = array_sum(array_column(array_slice($items, self::PROCEDURE_ROWS), 'total'));
        if ($rest > 0) {
            $top[] = ['label' => 'All other procedures', 'total' => $rest];
        }

        return $top;
    }

    // ---------------------------------------------------------------- comparison

    /**
     * Like-for-like comparison with the previous year over complete months only.
     */
    private function comparison(array $totals): ?array
    {
        $year = $this->report['year'];
        $months = $this->completedMonths($year);
        if ($months < 1) {
            return null;
        }

        $current = 0;
        $before = 0;
        for ($m = 1; $m <= $months; $m++) {
            $current += $totals[$year][$m];
            $before += $totals[$year - 1][$m];
        }
        $reliable = $this->isReliable($year - 1);

        return [
            'months' => $months,
            'period' => $this->periodLabel($months),
            'current' => $current,
            'previous' => $before,
            'change' => $current - $before,
            'change_pct' => $reliable && $before > 0 ? round(($current - $before) * 100 / $before, 1) : null,
            'reliable' => $reliable,
        ];
    }

    private function periodLabel(int $months): string
    {
        return match ($months) {
            12 => 'Full year',
            1 => Layout::MONTHS[1],
            default => Layout::MONTHS[1] . ' – ' . Layout::MONTHS[$months],
        };
    }

    private function movers(?array $comparison, ?array $previous): ?array
    {
        if ($comparison === null || !$comparison['reliable'] || $previous === null) {
            return null;
        }

        $rows = array_filter($this->likeForLikeRows($comparison['months'], $previous), fn ($r) => $r['change'] !== 0);

        $gainers = array_values(array_filter($rows, fn ($r) => $r['change'] > 0));
        usort($gainers, fn ($a, $b) => [$b['change'], $a['label']] <=> [$a['change'], $b['label']]);
        $decliners = array_values(array_filter($rows, fn ($r) => $r['change'] < 0));
        usort($decliners, fn ($a, $b) => [$a['change'], $a['label']] <=> [$b['change'], $b['label']]);

        return [
            'period' => $comparison['period'],
            'gainers' => array_slice($gainers, 0, self::MOVERS),
            'decliners' => array_slice($decliners, 0, self::MOVERS),
        ];
    }

    /**
     * Per-country totals of the first $months months of this year and the previous year.
     *
     * @return array<int, array{label: string, current: int, previous: int, change: int, change_pct: ?float}>
     */
    private function likeForLikeRows(int $months, ?array $previous): array
    {
        $current = $this->columnsById($this->report);
        $before = $this->columnsById($previous);
        $rows = [];
        foreach (array_unique(array_merge(array_keys($current), array_keys($before))) as $id) {
            $now = 0;
            $then = 0;
            for ($m = 1; $m <= $months; $m++) {
                $now += $current[$id]['months'][$m] ?? 0;
                $then += $before[$id]['months'][$m] ?? 0;
            }
            $rows[] = [
                'label' => $current[$id]['label'] ?? $before[$id]['label'],
                'current' => $now,
                'previous' => $then,
                'change' => $now - $then,
                'change_pct' => $then > 0 ? round(($now - $then) * 100 / $then, 1) : null,
            ];
        }

        return $rows;
    }

    /**
     * Countries placed by size (previous period) and growth; only with a fair comparison.
     */
    private function growthMatrix(?array $comparison, ?array $previous): ?array
    {
        if ($comparison === null || !$comparison['reliable'] || $previous === null) {
            return null;
        }

        $rows = $this->likeForLikeRows($comparison['months'], $previous);
        $points = array_values(array_filter($rows, fn ($r) => $r['previous'] > 0));
        usort($points, fn ($a, $b) => [$b['current'] + $b['previous'], $a['label']] <=> [$a['current'] + $a['previous'], $b['label']]);
        $new = array_values(array_filter($rows, fn ($r) => $r['previous'] === 0 && $r['current'] > 0));
        usort($new, fn ($a, $b) => [$b['current'], $a['label']] <=> [$a['current'], $b['label']]);

        return [
            'period' => $comparison['period'],
            'points' => array_slice($points, 0, self::MATRIX_POINTS),
            'average_pct' => $comparison['change_pct'],
            'new_countries' => array_map(fn ($r) => ['label' => $r['label'], 'current' => $r['current']], $new),
        ];
    }

    /**
     * Month-on-month and same-month-last-year change for complete, fully recorded months.
     */
    private function monthlyChange(array $totals): array
    {
        $year = $this->report['year'];
        $k = $this->completedMonths($year);
        $pct = fn ($now, $then) => $then > 0 ? round(($now - $then) * 100 / $then, 1) : null;
        $yoy = $mom = array_fill(0, 12, null);
        for ($m = 1; $m <= $k; $m++) {
            if ($this->monthFullyCovered($year - 1, $m)) {
                $yoy[$m - 1] = $pct($totals[$year][$m], $totals[$year - 1][$m]);
            }
            if ($m > 1 && $this->monthFullyCovered($year, $m - 1)) {
                $mom[$m - 1] = $pct($totals[$year][$m], $totals[$year][$m - 1]);
            } elseif ($m === 1 && $this->monthFullyCovered($year - 1, 12)) {
                $mom[0] = $pct($totals[$year][1], $totals[$year - 1][12]);
            }
        }

        return ['yoy' => $yoy, 'mom' => $mom];
    }

    /**
     * Progress of this year against the full previous year (only when that year is complete and fully recorded).
     */
    private function pace(array $totals, ?array $forecast): ?array
    {
        $year = $this->report['year'];
        if ($this->completedMonths($year - 1) < 12 || !$this->isReliable($year - 1)) {
            return null;
        }
        $target = array_sum($totals[$year - 1]);
        if ($target === 0) {
            return null;
        }
        $actual = $this->report['grand_total'];
        $projected = $forecast['projected_total'] ?? ($this->completedMonths($year) >= 12 ? $actual : null);

        return [
            'target_year' => $year - 1,
            'target' => $target,
            'actual' => $actual,
            'actual_pct' => $this->ratio($actual, $target),
            'projected' => $projected,
            'projected_pct' => $projected === null ? null : $this->ratio($projected, $target),
            'elapsed_pct' => $this->ratio($this->completedMonths($year), 12),
        ];
    }

    /**
     * Each series' monthly share of its own total, so shapes are comparable regardless of size.
     */
    private function fingerprint(array $totals, array $byGroup): ?array
    {
        $year = $this->report['year'];
        $k = $this->completedMonths($year);
        $shares = function (array $values, int $months) {
            $sum = array_sum(array_slice($values, 0, $months));

            return $sum > 0 ? array_map(fn ($i) => $i < $months ? $this->ratio($values[$i], $sum) : null, range(0, 11)) : null;
        };

        $active = array_values(array_filter($byGroup, fn ($g) => $g['total'] > 0));
        if (count($active) > 1 && $k >= 3 && $this->isReliable($year)) {
            $series = [];
            foreach ($active as $g) {
                if ($values = $shares($g['months'], $k)) {
                    $series[] = ['key' => $g['key'], 'label' => $g['label'], 'values' => $values];
                }
            }

            return [
                'title' => 'Regional seasonal fingerprint',
                'subtitle' => 'Share of each region\'s ' . $this->periodLabel($k) . ' ' . $year . ' total falling in each month',
                'series' => $series,
            ];
        }

        $series = [];
        for ($y = $year - self::HISTORY_YEARS; $y <= $year; $y++) {
            $months = $y === $year ? $k : 12;
            if ($months >= 3 && $this->isReliable($y) && $this->completedMonths($y) >= $months && ($values = $shares(array_values($totals[$y]), $months))) {
                $series[] = ['key' => null, 'label' => (string) $y . ($months < 12 ? ' (' . $this->periodLabel($months) . ')' : ''), 'values' => $values];
            }
        }

        return $series === [] ? null : [
            'title' => 'Seasonal fingerprint',
            'subtitle' => 'Share of each year\'s total falling in each month (fully recorded years only)',
            'series' => $series,
        ];
    }

    /**
     * Small-multiple cards of the largest countries.
     */
    private function countryCards(array $ranked, ?array $comparison, ?array $previous, int $shown): array
    {
        $before = $this->columnsById($previous);
        $months = $comparison !== null && $comparison['reliable'] ? $comparison['months'] : 0;

        return array_map(function ($c) use ($before, $months, $shown) {
            $now = $then = 0;
            for ($m = 1; $m <= $months; $m++) {
                $now += $c['months'][$m];
                $then += $before[$c['country_id']]['months'][$m] ?? 0;
            }

            return [
                'label' => $c['label'],
                'total' => $c['total'],
                'share' => $this->ratio($c['total'], $this->report['grand_total']),
                'months' => $this->upTo($c['months'], $shown),
                'change_pct' => $months > 0 && $then > 0 ? round(($now - $then) * 100 / $then, 1) : null,
            ];
        }, array_slice($ranked, 0, self::COUNTRY_CARDS));
    }

    /**
     * Every country with activity this year or last year, largest first. Like-for-like
     * figures are only filled in when the previous year is a fair comparison.
     */
    private function countryIndex(?array $comparison, ?array $previous): array
    {
        $regionLabels = Layout::regionLabels();
        $regionByCountry = Layout::regionByCountry();
        $current = [];
        foreach ($this->report['groups'] as $group) {
            foreach ($group['columns'] as $column) {
                $current[$column['country_id']] = $column + ['region' => $group['label']];
            }
        }
        $before = $this->columnsById($previous);
        $reliable = $comparison !== null && $comparison['reliable'];
        $months = $reliable ? $comparison['months'] : 0;

        $out = [];
        foreach (array_unique(array_merge(array_keys($current), array_keys($before))) as $id) {
            $now = $current[$id] ?? null;
            $then = $before[$id] ?? null;
            if (($now['total'] ?? 0) === 0 && ($then['total'] ?? 0) === 0) {
                continue;
            }
            $periodNow = $periodThen = 0;
            for ($m = 1; $m <= $months; $m++) {
                $periodNow += $now['months'][$m] ?? 0;
                $periodThen += $then['months'][$m] ?? 0;
            }
            $out[] = [
                'country_id' => $id,
                'label' => $now['label'] ?? $then['label'],
                'region' => $now['region'] ?? $regionLabels[$regionByCountry[$id ?? 0] ?? Layout::REGION_OTHER],
                'total' => $now['total'] ?? 0,
                'months' => array_values($now['months'] ?? array_fill_keys(array_keys(Layout::MONTHS), 0)),
                'previous_total' => $this->isReliable($this->report['year'] - 1) ? ($then['total'] ?? 0) : null,
                'period_current' => $reliable ? $periodNow : null,
                'period_previous' => $reliable ? $periodThen : null,
            ];
        }
        usort($out, fn ($a, $b) => [$b['total'], $a['label']] <=> [$a['total'], $b['label']]);

        return $out;
    }

    private function mosaic(array $ranked): array
    {
        $grand = $this->report['grand_total'];
        $items = array_map(fn ($c) => ['label' => $c['label'], 'total' => $c['total'], 'pct' => $this->ratio($c['total'], $grand)], array_slice($ranked, 0, self::MOSAIC_TILES));
        $rest = array_sum(array_column(array_slice($ranked, self::MOSAIC_TILES), 'total'));
        if ($rest > 0) {
            $items[] = ['label' => 'Other countries', 'total' => $rest, 'pct' => $this->ratio($rest, $grand), 'other' => true];
        }

        return $items;
    }

    // ---------------------------------------------------------------- forecast

    /**
     * Projection of the remaining months of the year.
     *
     * - seasonal: complete months of this year scaled by the average monthly pattern of up to
     *   three earlier complete, fully recorded years;
     * - recent_average: no usable pattern, so each remaining month gets the average of the
     *   last three complete months;
     * - previous_year: no complete month yet, so last year's total is spread over the
     *   monthly pattern (only when last year itself is complete and fully recorded).
     *
     * The range is the model's typical monthly error (clamped to 5%–50%).
     */
    public function forecast(?array $totals = null): ?array
    {
        $totals ??= $this->yearTotals();
        $year = $this->report['year'];
        $k = $this->completedMonths($year);
        if ($k >= 12) {
            return null;
        }

        $actual = $totals[$year];
        $ytd = 0;
        for ($m = 1; $m <= $k; $m++) {
            $ytd += $actual[$m];
        }

        $patternYears = [];
        for ($y = $year - 1; $y >= $year - self::HISTORY_YEARS; $y--) {
            if (isset($totals[$y]) && $this->completedMonths($y) === 12 && $this->isReliable($y) && array_sum($totals[$y]) > 0) {
                $patternYears[] = $y;
            }
        }
        $pattern = null;
        if ($patternYears !== []) {
            $pattern = array_fill_keys(array_keys(Layout::MONTHS), 0.0);
            foreach ($patternYears as $y) {
                $sum = array_sum($totals[$y]);
                foreach ($totals[$y] as $m => $n) {
                    $pattern[$m] += $n / $sum / count($patternYears);
                }
            }
        }

        $months = [];
        $covered = 0.0;
        for ($m = 1; $m <= $k && $pattern !== null; $m++) {
            $covered += $pattern[$m];
        }

        if ($pattern !== null && $k >= 1 && $ytd > 0 && $covered >= 0.1) {
            $method = 'seasonal';
            $projected = $ytd / $covered;
            for ($m = $k + 1; $m <= 12; $m++) {
                $months[$m] = $projected * $pattern[$m];
            }
            $errors = [];
            for ($m = 1; $m <= $k; $m++) {
                $fit = $projected * $pattern[$m];
                if ($fit > 0) {
                    $errors[] = abs($actual[$m] - $fit) / $fit;
                }
            }
            $band = count($errors) >= 2 ? array_sum($errors) / count($errors) : 0.25;
        } elseif ($k >= 1) {
            $recent = [];
            for ($m = $k; $m >= 1 && count($recent) < 3; $m--) {
                $recent[] = $actual[$m];
            }
            $previousYear = $year - 1;
            if (count($recent) < 3 && isset($totals[$previousYear]) && $this->isReliable($previousYear)) {
                for ($m = 12; $m >= 1 && count($recent) < 3; $m--) {
                    $recent[] = $totals[$previousYear][$m];
                }
            }
            if ($ytd === 0 && array_sum($recent) === 0) {
                return null;
            }
            $method = 'recent_average';
            $mean = array_sum($recent) / count($recent);
            for ($m = $k + 1; $m <= 12; $m++) {
                $months[$m] = $mean;
            }
            $band = count($recent) >= 2 && $mean > 0 ? $this->stdDev($recent) / $mean : 0.3;
        } elseif ($pattern !== null && $patternYears[0] === $year - 1) {
            $method = 'previous_year';
            $base = array_sum($totals[$patternYears[0]]);
            for ($m = 1; $m <= 12; $m++) {
                $months[$m] = $base * $pattern[$m];
            }
            $annual = array_map(fn ($y) => array_sum($totals[$y]), $patternYears);
            $band = count($annual) >= 2 ? $this->stdDev($annual) / (array_sum($annual) / count($annual)) : 0.25;
        } else {
            return null;
        }

        $band = min(self::FORECAST_MAX_BAND, max(self::FORECAST_MIN_BAND, $band));
        $remaining = array_sum($months);
        sort($patternYears);

        return [
            'method' => $method,
            'method_label' => [
                'seasonal' => 'Seasonal pattern',
                'recent_average' => 'Recent average',
                'previous_year' => 'Last year\'s pattern',
            ][$method],
            'explanation' => $this->forecastExplanation($method, $k, $patternYears, $band),
            'pattern_years' => $patternYears,
            'completed_months' => $k,
            'actual_ytd' => $ytd,
            'remaining' => (int) round($remaining),
            'projected_total' => (int) round($ytd + $remaining),
            'low' => (int) round($ytd + $remaining * (1 - $band)),
            'high' => (int) round($ytd + $remaining * (1 + $band)),
            'band' => round($band, 3),
            'months' => array_map(fn ($v) => round($v, 1), $months),
        ];
    }

    private function forecastExplanation(string $method, int $k, array $patternYears, float $band): string
    {
        $year = $this->report['year'];
        $years = implode(', ', $patternYears);
        $text = match ($method) {
            'seasonal' => "Actual {$this->periodLabel($k)} {$year} figures scaled by the average monthly pattern of {$years}.",
            'recent_average' => 'Each remaining month is set to the average of the last three complete months (no complete, fully recorded earlier year to learn the seasonal pattern from).',
            'previous_year' => "No month of {$year} is complete yet, so the {$patternYears[0]} total is spread over the monthly pattern of {$years}.",
        };
        if ($k >= 1 && $k < $this->reportedMonths($year)) {
            $text .= ' ' . Layout::MONTHS[$k + 1] . ' is still in progress, so its forecast replaces the partial figure.';
        }

        return $text . ' Expected range ±' . round($band * 100) . '%, based on how far actual months differed from the model.';
    }

    private function stdDev(array $values): float
    {
        $n = count($values);
        if ($n < 2) {
            return 0.0;
        }
        $mean = array_sum($values) / $n;

        return sqrt(array_sum(array_map(fn ($v) => ($v - $mean) ** 2, $values)) / $n);
    }

    private function forecastSeries(?array $forecast): array
    {
        $out = [];
        foreach (array_keys(Layout::MONTHS) as $m) {
            $out[] = $forecast['months'][$m] ?? null;
        }

        return $out;
    }

    /**
     * Forecast months with their expected range, the same month last year and any partial actual so far.
     */
    private function outlook(array $totals, ?array $forecast): ?array
    {
        if ($forecast === null || $forecast['months'] === []) {
            return null;
        }
        $year = $this->report['year'];
        $reported = $this->reportedMonths($year);
        $out = ['labels' => [], 'expected' => [], 'low' => [], 'high' => [], 'previous' => [], 'partial' => []];
        foreach ($forecast['months'] as $m => $value) {
            $out['labels'][] = Layout::MONTHS[$m];
            $out['expected'][] = (int) round($value);
            $out['low'][] = (int) round($value * (1 - $forecast['band']));
            $out['high'][] = (int) round($value * (1 + $forecast['band']));
            $out['previous'][] = $this->monthFullyCovered($year - 1, $m) ? $totals[$year - 1][$m] : null;
            $out['partial'][] = $m <= $reported ? $totals[$year][$m] : null;
        }

        return $out;
    }

    /**
     * Monthly history of the previous and current year with a 3-month moving average and the forecast.
     */
    private function timeline(array $totals, ?array $forecast): array
    {
        $year = $this->report['year'];
        $shown = $this->shownMonths($totals[$year]);
        $k = $forecast['completed_months'] ?? null;

        $labels = $actual = $average = $projection = $low = $high = [];
        for ($y = $year - 1; $y <= $year; $y++) {
            foreach (array_keys(Layout::MONTHS) as $m) {
                $labels[] = substr(Layout::MONTHS[$m], 0, 3) . ' ' . substr((string) $y, 2);
                $isActual = ($y < $year || $m <= $shown) && !$this->monthBeforeCoverage($y, $m);
                $actual[] = $isActual ? $totals[$y][$m] : null;

                $value = $y === $year ? ($forecast['months'][$m] ?? null) : null;
                if ($y === $year && $k !== null && $k >= 1 && $m === $k) {
                    $value = $totals[$y][$m];
                    $low[] = $high[] = $value;
                } else {
                    $low[] = $value === null ? null : round($value * (1 - $forecast['band']), 1);
                    $high[] = $value === null ? null : round($value * (1 + $forecast['band']), 1);
                }
                $projection[] = $value;
            }
        }

        foreach ($actual as $i => $value) {
            $window = array_slice($actual, max(0, $i - 2), min(3, $i + 1));
            $average[] = count($window) === 3 && !in_array(null, $window, true) ? round(array_sum($window) / 3, 1) : null;
        }

        return [
            'labels' => $labels,
            'actual' => $actual,
            'moving_average' => $average,
            'forecast' => $projection,
            'low' => $low,
            'high' => $high,
        ];
    }

    // ---------------------------------------------------------------- distribution

    private function seasonality(array $totals, int $shown): array
    {
        $year = $this->report['year'];
        $out = [];
        foreach ($totals as $y => $monthly) {
            if (array_sum($monthly) === 0) {
                continue;
            }
            $values = [];
            foreach ($monthly as $m => $n) {
                $values[] = ($y === $year && $m > $shown) || $this->monthBeforeCoverage($y, $m) ? null : $n;
            }
            $out[] = ['year' => $y, 'months' => $values, 'total' => array_sum($monthly), 'incomplete' => !$this->isReliable($y)];
        }

        return $out;
    }

    private function quarters(array $totals, int $shown): array
    {
        $year = $this->report['year'];
        $completed = $this->completedMonths($year);
        $labels = $current = $previous = [];
        for ($q = 1; $q <= 4; $q++) {
            $months = range(($q - 1) * 3 + 1, $q * 3);
            $sum = fn (int $y) => array_sum(array_map(fn ($m) => $totals[$y][$m], $months));
            $current[] = $months[0] > $shown ? null : $sum($year);
            $previous[] = $this->monthBeforeCoverage($year - 1, $months[2]) ? null : $sum($year - 1);
            $labels[] = 'Q' . $q . ($months[0] <= $shown && $months[2] > $completed ? ' (to date)' : '');
        }

        return ['labels' => $labels, 'current' => $current, 'previous' => $previous];
    }

    private function heatmap(array $ranked): array
    {
        $rows = array_map(fn ($c) => [
            'label' => $c['label'],
            'months' => array_values($c['months']),
            'total' => $c['total'],
        ], array_slice($ranked, 0, self::HEATMAP_ROWS));

        $max = 0;
        foreach ($rows as $row) {
            $max = max($max, ...$row['months']);
        }

        return ['rows' => $rows, 'max' => $max, 'shown' => $this->shownMonths($this->report['row_totals'])];
    }

    private function pareto(array $ranked): array
    {
        $grand = $this->report['grand_total'];
        $running = 0;
        $rows = [];
        foreach (array_slice($ranked, 0, self::PARETO_ROWS) as $c) {
            $running += $c['total'];
            $rows[] = ['label' => $c['label'], 'total' => $c['total'], 'cumulative_pct' => $this->ratio($running, $grand)];
        }

        return $rows;
    }

    private function kpis(array $totals, array $ranked): array
    {
        $year = $this->report['year'];
        $grand = $this->report['grand_total'];
        $k = $this->completedMonths($year);
        $complete = $k > 0 ? array_sum(array_slice($totals[$year], 0, $k)) : 0;

        $busiest = null;
        foreach ($totals[$year] as $m => $n) {
            if ($n > 0 && ($busiest === null || $n > $totals[$year][$busiest])) {
                $busiest = $m;
            }
        }

        return [
            'total' => $grand,
            'monthly_average' => $k > 0 ? (int) round($complete / $k) : null,
            'average_months' => $k,
            'busiest_month' => $busiest === null ? null : Layout::MONTHS[$busiest],
            'busiest_value' => $busiest === null ? null : $totals[$year][$busiest],
            'active_countries' => count($ranked),
            'listed_countries' => array_sum(array_map(fn ($g) => count($g['columns']), $this->report['groups'])),
            'top_country' => $ranked[0]['label'] ?? null,
            'top_country_share' => isset($ranked[0]) ? $this->ratio($ranked[0]['total'], $grand) : null,
            'top5_share' => $ranked === [] ? null : $this->ratio(array_sum(array_column(array_slice($ranked, 0, 5), 'total')), $grand),
        ];
    }

    // ---------------------------------------------------------------- insights

    /**
     * Plain-language findings, each traceable to a figure on the page.
     *
     * @return array<int, array{icon: string, tone: string, text: string}>
     */
    private function insights(array $data, array $ranked): array
    {
        $year = $this->report['year'];
        $unit = $this->report['unit'];
        $kpis = $data['kpis'];
        $n = fn ($v) => number_format((float) $v);
        $out = [];

        if ($kpis['top_country'] !== null) {
            $out[] = ['icon' => 'fa-crown', 'tone' => 'primary', 'text' => "{$kpis['top_country']} leads {$year} with {$n($ranked[0]['total'])} {$unit} ({$kpis['top_country_share']}% of the total)."];
        }
        if ($kpis['top5_share'] !== null && count($ranked) > 5) {
            $out[] = ['icon' => 'fa-bullseye', 'tone' => 'info', 'text' => "The top 5 countries account for {$kpis['top5_share']}% of all {$unit}."];
        }

        $comparison = $data['comparison'];
        if ($comparison !== null && $comparison['change_pct'] !== null) {
            $up = $comparison['change'] >= 0;
            $out[] = [
                'icon' => $up ? 'fa-arrow-up' : 'fa-arrow-down',
                'tone' => $up ? 'success' : 'danger',
                'text' => "{$comparison['period']} {$year} is " . ($up ? 'up' : 'down') . ' ' . abs($comparison['change_pct']) . "% on {$data['previous_year']} ({$n($comparison['current'])} vs {$n($comparison['previous'])}).",
            ];
        } elseif ($comparison !== null && !$comparison['reliable']) {
            $out[] = ['icon' => 'fa-exclamation-triangle', 'tone' => 'warning', 'text' => "{$data['previous_year']} is incomplete (status changes are recorded from {$data['coverage_start']}), so year-on-year change is not shown."];
        }

        if ($kpis['busiest_month'] !== null) {
            $soFar = $this->completedMonths($year) < 12 ? ' so far' : '';
            $out[] = ['icon' => 'fa-calendar-check', 'tone' => 'secondary', 'text' => "Busiest month{$soFar}: {$kpis['busiest_month']} ({$n($kpis['busiest_value'])})."];
        }

        $forecast = $data['forecast'];
        if ($forecast !== null) {
            $out[] = ['icon' => 'fa-magic', 'tone' => 'purple', 'text' => "Projected {$year} total: about {$n($forecast['projected_total'])} (range {$n($forecast['low'])} – {$n($forecast['high'])}), {$forecast['method_label']} method."];
        }

        $pace = $data['pace'];
        if ($pace !== null && $this->completedMonths($year) < 12) {
            $track = $pace['projected_pct'] === null ? '' : ", on track for {$pace['projected_pct']}%";
            $out[] = ['icon' => 'fa-flag-checkered', 'tone' => 'info', 'text' => "{$year} has reached {$pace['actual_pct']}% of the full {$pace['target_year']} total ({$n($pace['actual'])} of {$n($pace['target'])}){$track}."];
        }

        if ($data['movers'] !== null) {
            if ($gainer = $data['movers']['gainers'][0] ?? null) {
                $out[] = ['icon' => 'fa-rocket', 'tone' => 'success', 'text' => "Biggest gain: {$gainer['label']} +{$n($gainer['change'])} ({$data['movers']['period']})."];
            }
            if ($decliner = $data['movers']['decliners'][0] ?? null) {
                $out[] = ['icon' => 'fa-arrow-down', 'tone' => 'danger', 'text' => "Biggest drop: {$decliner['label']} {$n($decliner['change'])} ({$data['movers']['period']})."];
            }
        }

        if (count($data['by_group']) > 1 && $this->report['grand_total'] > 0) {
            $lead = $data['by_group'];
            usort($lead, fn ($a, $b) => $b['total'] <=> $a['total']);
            $out[] = ['icon' => 'fa-globe', 'tone' => 'info', 'text' => "{$lead[0]['label']} is the largest region with {$this->ratio($lead[0]['total'], $this->report['grand_total'])}% of {$unit}."];
        }

        $driver = $data['waterfall']['steps'][1] ?? null;
        if ($driver && in_array($driver['kind'], ['gain', 'drop'], true) && $driver['change'] !== 0) {
            $verb = $driver['change'] >= 0 ? 'added' : 'removed';
            $out[] = ['icon' => 'fa-stream', 'tone' => $driver['change'] >= 0 ? 'success' : 'danger', 'text' => "Largest driver of the year-on-year change: {$driver['label']} {$verb} {$n(abs($driver['change']))}."];
        }

        return $out;
    }

    /**
     * How the like-for-like total moved from last year to this year, country by country.
     */
    private function waterfall(?array $comparison, ?array $previous): ?array
    {
        if ($comparison === null || !$comparison['reliable'] || $previous === null) {
            return null;
        }

        $rows = $this->likeForLikeRows($comparison['months'], $previous);
        usort($rows, fn ($a, $b) => [abs($b['change']), $a['label']] <=> [abs($a['change']), $b['label']]);
        $drivers = array_values(array_filter(array_slice($rows, 0, self::WATERFALL_DRIVERS), fn ($r) => $r['change'] !== 0));
        $rest = array_sum(array_column(array_slice($rows, self::WATERFALL_DRIVERS), 'change'));

        $startLabel = $comparison['period'] . ' ' . ($this->report['year'] - 1);
        $endLabel = $comparison['period'] . ' ' . $this->report['year'];
        $steps = [['label' => $startLabel, 'change' => $comparison['previous'], 'kind' => 'start']];
        foreach ($drivers as $row) {
            $steps[] = ['label' => $row['label'], 'change' => $row['change'], 'kind' => $row['change'] >= 0 ? 'gain' : 'drop'];
        }
        if ($rest !== 0) {
            $steps[] = ['label' => 'All other countries', 'change' => $rest, 'kind' => $rest >= 0 ? 'gain' : 'drop'];
        }
        $steps[] = ['label' => $endLabel, 'change' => $comparison['current'], 'kind' => 'end'];

        $invisible = $start = $gain = $drop = $end = [];
        $running = 0;
        foreach ($steps as $step) {
            $invisible[] = $start[] = $gain[] = $drop[] = $end[] = 0;
            $i = count($invisible) - 1;
            if ($step['kind'] === 'start') {
                $start[$i] = $step['change'];
                $running = $step['change'];
            } elseif ($step['kind'] === 'end') {
                $end[$i] = $step['change'];
            } elseif ($step['change'] >= 0) {
                $invisible[$i] = $running;
                $gain[$i] = $step['change'];
                $running += $step['change'];
            } else {
                $running += $step['change'];
                $invisible[$i] = $running;
                $drop[$i] = abs($step['change']);
            }
        }

        return [
            'period' => $comparison['period'],
            'labels' => array_column($steps, 'label'),
            'steps' => $steps,
            'invisible' => $invisible,
            'start' => $start,
            'gain' => $gain,
            'drop' => $drop,
            'end' => $end,
        ];
    }

    /**
     * Monthly rank of the largest countries (1 = busiest that month).
     */
    private function ranks(array $ranked, int $shown): ?array
    {
        $countries = array_slice($ranked, 0, self::RANK_COUNTRIES);
        if (count($countries) < 2 || $shown < 2) {
            return null;
        }

        $series = [];
        foreach ($countries as $country) {
            $ranks = [];
            for ($m = 1; $m <= $shown; $m++) {
                $order = $countries;
                usort($order, fn ($a, $b) => [$b['months'][$m], $a['label']] <=> [$a['months'][$m], $b['label']]);
                foreach ($order as $i => $row) {
                    if ($row['country_id'] === $country['country_id']) {
                        $ranks[] = $i + 1;
                        break;
                    }
                }
            }
            $series[] = ['label' => $country['label'], 'ranks' => $ranks];
        }

        return [
            'months' => array_slice($this->shortMonths(), 0, $shown),
            'series' => $series,
            'count' => count($countries),
        ];
    }

    /**
     * Each region's share of that month's total (100% stacked).
     */
    private function mixOverTime(array $byGroup, int $shown): ?array
    {
        $active = array_values(array_filter($byGroup, fn ($g) => $g['total'] > 0));
        if (count($active) < 2 || $shown < 1) {
            return null;
        }

        $series = [];
        foreach ($active as $group) {
            $shares = [];
            for ($m = 0; $m < 12; $m++) {
                if ($m >= $shown) {
                    $shares[] = null;
                    continue;
                }
                $monthTotal = array_sum(array_map(fn ($g) => $g['months'][$m], $active));
                $shares[] = $monthTotal > 0 ? $this->ratio($group['months'][$m], $monthTotal) : 0.0;
            }
            $series[] = ['key' => $group['key'], 'label' => $group['label'], 'shares' => $shares];
        }

        return $series;
    }
}
