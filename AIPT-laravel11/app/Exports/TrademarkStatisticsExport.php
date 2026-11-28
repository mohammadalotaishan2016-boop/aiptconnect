<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class TrademarkStatisticsExport implements WithMultipleSheets
{
    /** @var array<int, array> */
    private array $reports;

    /** @var array<int, array> */
    private array $summaries;

    /**
     * @param array<int|string, array> $reports reports built by TrademarkStatisticsService, in sheet order
     * @param array<int|string, array> $summaries TrademarkStatisticsSummary of each report, same order;
     *                                            each given summary adds a "Stats" sheet after its table
     */
    public function __construct(array $reports, array $summaries = [])
    {
        $this->reports = array_values($reports);
        $this->summaries = array_values($summaries);
    }

    public function sheets(): array
    {
        $sheets = [];
        foreach ($this->reports as $i => $report) {
            $sheets[] = new TrademarkStatisticsSheetExport($report);
            if (isset($this->summaries[$i])) {
                $sheets[] = new TrademarkStatisticsSummarySheetExport($report, $this->summaries[$i]);
            }
        }

        return $sheets;
    }
}
