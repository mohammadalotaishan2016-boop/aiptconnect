<?php

namespace Modules\TradeMarks\Services\Statistics;

use Modules\TradeMarks\Support\TrademarkStatisticsLayout as Layout;

/**
 * The statistics block of one exported sheet (Excel "Stats" sheet and PDF statistics page),
 * built only from the figures of the dashboard and of the client / associate counts.
 */
class TrademarkStatisticsSummary
{
    public const TOP_ROWS = 10;

    /**
     * @param array $report the sheet report
     * @param array $charts TrademarkStatisticsDashboard::build() of the same sheet
     * @param array $relations TrademarkStatisticsService::relations() of the same sheet
     */
    public static function build(array $report, array $charts, array $relations): array
    {
        $grand = $report['grand_total'];
        $share = fn (int $n) => $grand > 0 ? round($n * 100 / $grand, 1) : 0.0;
        $kpis = $charts['kpis'];
        $comparison = $charts['comparison'];
        $forecast = $charts['forecast'];

        $figures = [
            ['label' => 'Total ' . $report['year'], 'value' => number_format($grand), 'note' => $report['unit']],
            [
                'label' => 'Monthly average',
                'value' => $kpis['monthly_average'] === null ? '—' : number_format($kpis['monthly_average']),
                'note' => $kpis['average_months'] > 0 ? 'over ' . $kpis['average_months'] . ' complete month(s)' : 'no complete month yet',
            ],
            [
                'label' => 'Busiest month',
                'value' => $kpis['busiest_month'] ?? '—',
                'note' => $kpis['busiest_value'] === null ? '' : number_format($kpis['busiest_value']),
            ],
            [
                'label' => 'vs ' . $charts['previous_year'],
                'value' => $comparison === null || $comparison['change_pct'] === null
                    ? '—'
                    : ($comparison['change_pct'] >= 0 ? '+' : '') . $comparison['change_pct'] . '%',
                'note' => $comparison === null
                    ? 'no complete month yet'
                    : $comparison['period'] . ': ' . number_format($comparison['current']) . ' vs ' . number_format($comparison['previous'])
                        . ($comparison['reliable'] ? '' : ' (' . $charts['previous_year'] . ' incomplete)'),
            ],
            [
                'label' => 'Projected ' . $report['year'],
                'value' => $forecast === null ? '—' : number_format($forecast['projected_total']),
                'note' => $forecast === null ? '' : 'range ' . number_format($forecast['low']) . ' – ' . number_format($forecast['high']),
            ],
            ['label' => 'Countries with records', 'value' => number_format($kpis['active_countries']), 'note' => 'of ' . number_format($kpis['listed_countries']) . ' listed'],
            [
                'label' => 'Top country',
                'value' => $kpis['top_country'] ?? '—',
                'note' => $kpis['top_country'] === null ? '' : $kpis['top_country_share'] . '% of the total',
            ],
            ['label' => 'Clients', 'value' => number_format(count($relations['clients'])), 'note' => 'with records'],
            ['label' => 'Associates', 'value' => number_format(count($relations['associates'])), 'note' => 'with records'],
        ];

        $monthly = [];
        foreach (array_values(Layout::MONTHS) as $i => $name) {
            $monthly[] = ['label' => $name, 'current' => $charts['total'][$i], 'previous' => $charts['previous_total'][$i]];
        }

        $quarters = [];
        foreach ($charts['quarters']['labels'] as $i => $label) {
            $quarters[] = ['label' => $label, 'current' => $charts['quarters']['current'][$i], 'previous' => $charts['quarters']['previous'][$i]];
        }

        $regions = [];
        if (count($charts['by_group']) > 1) {
            foreach ($charts['by_group'] as $group) {
                $regions[] = ['label' => $group['label'], 'total' => $group['total'], 'share' => $share($group['total'])];
            }
        }

        $countries = array_map(fn ($c) => [
            'label' => $c['label'],
            'total' => $c['total'],
            'previous' => $c['previous'],
            'share' => $share($c['total']),
        ], $charts['top_countries']);

        $procedures = array_map(fn ($p) => ['label' => $p['label'], 'total' => $p['total'], 'share' => $share($p['total'])], $charts['procedures']);

        return [
            'year' => $report['year'],
            'previous_year' => $charts['previous_year'],
            'figures' => $figures,
            'monthly' => $monthly,
            'quarters' => $quarters,
            'regions' => $regions,
            'countries' => $countries,
            'procedures' => $procedures,
            'clients' => self::top($relations['clients']),
            'associates' => self::top($relations['associates']),
            'client_count' => count($relations['clients']),
            'associate_count' => count($relations['associates']),
            'insights' => array_column($charts['insights'], 'text'),
        ];
    }

    private static function top(array $rows): array
    {
        return array_map(fn ($r) => [
            'label' => $r['name'],
            'total' => $r['total'],
            'share' => $r['share'],
            'trademarks' => $r['trademarks'],
            'countries' => $r['countries'],
        ], array_slice($rows, 0, self::TOP_ROWS));
    }
}
