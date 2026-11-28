<?php

namespace Modules\TradeMarks\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TrademarkClientExportService
{
    public function buildClientsQuery(): Builder
    {
        return DB::table('clients')
            ->whereNull('deleted_at')
            ->orderBy('client_name', 'asc');
    }

    public function buildClientQuery(int $clientId): Builder
    {
        return DB::table('clients')->where('id', $clientId);
    }

    public function buildTrademarkPreviewQuery(int $clientId, string $startDate, string $endDate): Builder
    {
        return DB::table('trade_mark_tickets')
            ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
            ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
            ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
            ->where('trade_mark_tickets.client_id', $clientId)
            ->whereBetween('trade_mark_tickets.created_at', [$startDate, $endDate])
            ->select(
                'trade_mark_tickets.id',
                'trade_mark_tickets.created_at',
                'trade_mark_tickets.aiptref',
                'procedures.procedure_name',
                'trade_mark_tickets.trademark_name',
                'trade_mark_tickets.filing_no',
                'trade_mark_tickets.class',
                'countries.country_name',
                'methodes._methode_name as status',
                'methodes.color as status_color'
            )
            ->orderBy('trade_mark_tickets.created_at', 'desc');
    }

    public function contrastColor(string $hexColor): string
    {
        $hexColor = ltrim($hexColor, '#');
        $red = hexdec(substr($hexColor, 0, 2));
        $green = hexdec(substr($hexColor, 2, 2));
        $blue = hexdec(substr($hexColor, 4, 2));
        $luminance = (0.2126 * $red + 0.7152 * $green + 0.0722 * $blue) / 255;

        return $luminance > 0.6 ? '#000000' : '#ffffff';
    }
}
