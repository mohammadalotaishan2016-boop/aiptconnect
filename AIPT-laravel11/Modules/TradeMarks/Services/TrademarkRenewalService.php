<?php

namespace Modules\TradeMarks\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Models\TrademarkChangeLog;

class TrademarkRenewalService
{
    /**
     * @return array{trademarkstkts: \Illuminate\Contracts\Pagination\LengthAwarePaginator, overdueCount: int, criticalCount: int, warningCount: int, okCount: int, futureCount: int}
     */
    public function getRenewalDashboardData(): array
    {
        $today = Carbon::today();
        $renewalQuery = DB::table('trade_mark_tickets')
            ->whereNull('trade_mark_tickets.deleted_at')
            ->whereNotNull('trade_mark_tickets.renewal_date')
            ->where(function ($query) {
                $query->whereNull('trade_mark_tickets.renewal_status')
                    ->orWhere('trade_mark_tickets.renewal_status', '!=', 'done');
            });

        $trademarks = (clone $renewalQuery)
            ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
            ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
            ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
            ->leftJoin('users', 'users.id', '=', 'trade_mark_tickets.assigned_to')
            ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
            ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
            ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
            ->select(
                'trade_mark_tickets.id',
                'trade_mark_tickets.TKT_Type',
                'trade_mark_tickets.clientref',
                'trade_mark_tickets.aiptref',
                'trade_mark_tickets.class',
                'trade_mark_tickets.register_no',
                'trade_mark_tickets.trademark_name',
                'trade_mark_tickets.renewal_date',
                'trade_mark_tickets.renewal_status',
                'trade_mark_tickets.img_paths',
                'trade_mark_tickets.filing_date',
                'associates.associate_name',
                'associates.code as associate_code',
                'countries.country_name',
                'procedures.procedure_name',
                'trade_mark_tickets.filing_no',
                'applicants.name as apname',
                'applicants.code as applicant_code',
                'methodes._methode_name',
                'methodes.color',
                'clients.client_name',
                'clients.code as client_code',
                'users.name',
                'trade_mark_tickets.assigned_to'
            )
            ->orderBy('trade_mark_tickets.renewal_date', 'asc')
            ->paginate(25);

        $counts = [
            'overdueCount' => 0,
            'criticalCount' => 0,
            'warningCount' => 0,
            'okCount' => 0,
            'futureCount' => 0,
        ];

        (clone $renewalQuery)->select('renewal_date')->get()->each(function ($renewal) use ($today, &$counts) {
            $bucket = $this->renewalBucket($today->diffInDays(Carbon::parse($renewal->renewal_date), false));
            $counts[$bucket]++;
        });

        return ['trademarkstkts' => $trademarks] + $counts;
    }

    public function renewalBucket(int $daysUntil): string
    {
        if ($daysUntil < 0) {
            return 'overdueCount';
        }
        if ($daysUntil <= 30) {
            return 'criticalCount';
        }
        if ($daysUntil <= 90) {
            return 'warningCount';
        }
        if ($daysUntil <= 180) {
            return 'okCount';
        }

        return 'futureCount';
    }

    public function markDone(int $trademarkId, int $userId, string $userName): bool
    {
        $trademark = DB::table('trade_mark_tickets')->where('id', $trademarkId)->first();
        if (!$trademark) {
            return false;
        }

        DB::table('trade_mark_tickets')
            ->where('id', $trademarkId)
            ->update([
                'renewal_status' => 'done',
                'renewal_marked_done_at' => now(),
                'renewal_marked_done_by' => $userId,
                'updated_at' => now(),
            ]);

        Log::info('Trademark renewal marked as done', [
            'trademark_id' => $trademarkId,
            'trademark_name' => $trademark->trademark_name ?? 'N/A',
            'marked_by' => $userName,
            'marked_at' => now(),
        ]);

        if (class_exists(TrademarkChangeLog::class)) {
            TrademarkChangeLog::create([
                'trademark_id' => $trademarkId,
                'user_id' => $userId,
                'change_type' => 'renewal_marked_done',
                'old_value' => 'pending',
                'new_value' => 'done',
                'changed_at' => now(),
            ]);
        }

        return true;
    }
}
