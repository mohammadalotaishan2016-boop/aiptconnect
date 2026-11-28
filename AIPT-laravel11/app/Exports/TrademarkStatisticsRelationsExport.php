<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class TrademarkStatisticsRelationsExport implements WithMultipleSheets
{
    /**
     * @param array $relations TrademarkStatisticsService::relations()
     * @param array $context sheet_label, date_label, procedure_label, year, elapsed_months, generated_at
     */
    public function __construct(private array $relations, private array $context)
    {
    }

    public function sheets(): array
    {
        return [
            new TrademarkStatisticsRelationsSheetExport('Clients', 'Client', $this->context, $this->relations['clients'], $this->relations['total']),
            new TrademarkStatisticsRelationsSheetExport('Associates', 'Associate', $this->context, $this->relations['associates'], $this->relations['total']),
        ];
    }
}
