<?php

namespace Modules\TradeMarks\Services;

use App\Models\TradeMarkTicket;
use App\Models\TrademarkChangeLog;
use App\Models\TrademarkTicketHistory;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class TrademarkTicketLifecycleService
{
    public function getTrashedTickets(int $page, bool $clearCache = false)
    {
        if ($clearCache) {
            for ($cachePage = 1; $cachePage <= 10; $cachePage++) {
                Cache::forget('trademarkstkts_trashed_page_' . $cachePage);
            }
        }

        return Cache::remember('trademarkstkts_trashed_page_' . $page, 300, function () {
            return DB::table('trade_mark_tickets')
                ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
                ->leftJoin('associates', 'associates.id', '=', 'trade_mark_tickets.associate_id')
                ->leftJoin('clients', 'clients.id', '=', 'trade_mark_tickets.client_id')
                ->leftJoin('users', 'users.id', '=', 'trade_mark_tickets.assigned_to')
                ->leftJoin('users as added_by_user', 'added_by_user.id', '=', 'trade_mark_tickets.added_by')
                ->leftJoin('users as deleted_by_user', 'deleted_by_user.id', '=', 'trade_mark_tickets.approved_by')
                ->leftJoin('methodes', 'methodes.id', '=', 'trade_mark_tickets.methode_id')
                ->leftJoin('procedures', 'procedures.id', '=', 'trade_mark_tickets.procedure_id')
                ->leftJoin('applicants', 'applicants.id', '=', 'trade_mark_tickets.applicant_id')
                ->whereNotNull('trade_mark_tickets.deleted_at')
                ->select(
                    'trade_mark_tickets.id',
                    'trade_mark_tickets.clientref',
                    'trade_mark_tickets.aiptref',
                    'trade_mark_tickets.class',
                    'trade_mark_tickets.trademark_name',
                    'trade_mark_tickets.renewal_date',
                    'trade_mark_tickets.img_paths',
                    'trade_mark_tickets.register_no',
                    'trade_mark_tickets.approval_status',
                    'trade_mark_tickets.created_at',
                    'trade_mark_tickets.deleted_at',
                    DB::raw('COALESCE(associates.associate_name, "N/A") as associate_name'),
                    'associates.code as associate_code',
                    DB::raw('COALESCE(countries.country_name, "N/A") as country_name'),
                    DB::raw('COALESCE(procedures.procedure_name, "N/A") as procedure_name'),
                    DB::raw('COALESCE(applicants.name, "N/A") as apname'),
                    'applicants.code as applicant_code',
                    DB::raw('COALESCE(methodes._methode_name, "Unknown") as _methode_name'),
                    DB::raw('COALESCE(methodes.color, "#cccccc") as color'),
                    DB::raw('COALESCE(clients.client_name, "N/A") as client_name'),
                    'clients.code as client_code',
                    DB::raw('COALESCE(users.name, "Unassigned") as name'),
                    DB::raw('COALESCE(added_by_user.name, "Unknown") as created_by_name'),
                    DB::raw('COALESCE(deleted_by_user.name, "Unknown") as deleted_by_name')
                )
                ->orderBy('trade_mark_tickets.deleted_at', 'desc')
                ->paginate(25);
        });
    }

    public function restore(int $trademarkId, int $userId, string $userName): array
    {
        $trademark = TradeMarkTicket::onlyTrashed()->find($trademarkId);
        if (!$trademark) {
            return ['status' => 'not_found'];
        }

        $name = $trademark->trademark_name ?? 'N/A';
        $trademark->restore();
        $trademark->update([
            'approval_status' => 'pending',
            'approved_by' => null,
            'approved_at' => null,
        ]);

        Log::info('Trademark restored', [
            'trademark_id' => $trademarkId,
            'trademark_name' => $name,
            'restored_by' => $userName,
            'restored_at' => now(),
        ]);

        TrademarkTicketHistory::create([
            'type' => 'restoration',
            'comment' => 'Trademark restored from trash by ' . $userName . '. Status set back to pending.',
            'status' => 'restored',
            'related_TKT' => $trademarkId,
            'added_by' => $userId,
            'created_at' => now(),
        ]);

        if (class_exists(TrademarkChangeLog::class)) {
            try {
                TrademarkChangeLog::create([
                    'trademark_id' => $trademarkId,
                    'changed_by' => $userId,
                    'action' => 'restored',
                    'field_name' => 'deleted_at',
                    'old_value' => 'deleted',
                    'new_value' => 'restored (pending)',
                    'notes' => 'Trademark restored from trash by ' . $userName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Exception $exception) {
                Log::warning('Could not create change log for restoration: ' . $exception->getMessage());
            }
        }

        $this->clearCaches(['trademarkstkts_pending_page_', 'trademarkstkts_index_page_', 'trademarkstkts_trashed_page_']);

        return ['status' => 'restored', 'trademark_name' => $name];
    }

    public function forceDelete(int $trademarkId, string $userName): array
    {
        $trademark = TradeMarkTicket::onlyTrashed()->find($trademarkId);
        if (!$trademark) {
            return ['status' => 'not_found'];
        }

        $name = $trademark->trademark_name;
        Log::info('Trademark permanently deleted', [
            'trademark_id' => $trademark->id,
            'trademark_name' => $name,
            'deleted_by' => $userName,
            'deleted_at' => now(),
        ]);

        DB::table('deadline_dates_messages')->where('related_TKT', $trademarkId)->delete();
        DB::table('trademark_ticket_histories')->where('related_TKT', $trademarkId)->delete();

        try {
            DB::table('trademark_change_logs')->where('trademark_id', $trademarkId)->delete();
        } catch (\Exception $exception) {
            Log::warning('Could not delete change logs: ' . $exception->getMessage());
        }

        $trademark->forceDelete();
        $this->clearCaches(['trademarkstkts_trashed_page_']);

        return ['status' => 'force_deleted', 'trademark_name' => $name];
    }

    public function softDelete(int $trademarkId, int $userId, string $userName): array
    {
        $trademark = TradeMarkTicket::find($trademarkId);
        if (!$trademark) {
            $trashedTrademark = TradeMarkTicket::onlyTrashed()->find($trademarkId);
            if ($trashedTrademark) {
                return ['status' => 'already_trashed', 'trademark_name' => $trashedTrademark->trademark_name];
            }

            return ['status' => 'not_found'];
        }

        $name = $trademark->trademark_name ?? 'N/A';
        Log::info('Trademark soft deleted', [
            'trademark_id' => $trademarkId,
            'trademark_name' => $name,
            'approval_status' => $trademark->approval_status,
            'deleted_by' => $userName,
            'deleted_at' => now(),
        ]);

        TrademarkTicketHistory::create([
            'type' => 'soft_delete',
            'comment' => 'Trademark soft deleted by ' . $userName,
            'status' => 'deleted',
            'related_TKT' => $trademarkId,
            'added_by' => $userId,
            'created_at' => now(),
        ]);

        if (class_exists(TrademarkChangeLog::class)) {
            try {
                TrademarkChangeLog::create([
                    'trademark_id' => $trademarkId,
                    'changed_by' => $userId,
                    'action' => 'soft_deleted',
                    'field_name' => 'deleted_at',
                    'old_value' => null,
                    'new_value' => now()->toDateTimeString(),
                    'notes' => 'Trademark soft deleted by ' . $userName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } catch (\Exception $exception) {
                Log::warning('Could not create change log for soft delete: ' . $exception->getMessage());
            }
        }

        $trademark->delete();
        $this->clearCaches(['trademarkstkts_pending_page_', 'trademarkstkts_index_page_', 'trademarkstkts_trashed_page_']);

        return ['status' => 'soft_deleted', 'trademark_name' => $name];
    }

    public function deleteTicket(int $trademarkId, int $userId, string $userName): string
    {
        $trademark = TradeMarkTicket::findOrFail($trademarkId);
        $trademarkName = $trademark->trademark_name;

        Log::info('Trademark deletion initiated', [
            'trademark_id' => $trademarkId,
            'trademark_name' => $trademarkName,
            'deleted_by' => $userName,
            'deleted_by_id' => $userId,
        ]);

        TrademarkTicketHistory::create([
            'type' => 'deletion',
            'comment' => 'Trademark deleted by ' . $userName,
            'status' => 'deleted',
            'related_TKT' => $trademarkId,
            'added_by' => $userId,
            'created_at' => now(),
        ]);

        if (class_exists(TrademarkChangeLog::class)) {
            try {
                TrademarkChangeLog::create([
                    'trademark_id' => $trademarkId,
                    'user_id' => $userId,
                    'action' => 'deleted',
                    'notes' => 'Trademark deleted by ' . $userName,
                    'created_at' => now(),
                ]);
            } catch (\Exception $exception) {
                Log::warning('Could not create change log entry for deletion: ' . $exception->getMessage());
            }
        }

        DB::table('deadline_dates_messages')->where('related_TKT', $trademarkId)->delete();
        DB::table('trademark_ticket_histories')->where('related_TKT', $trademarkId)->delete();

        try {
            DB::table('trademark_change_logs')->where('trademark_id', $trademarkId)->delete();
        } catch (\Exception $exception) {
            Log::warning('Could not delete change logs: ' . $exception->getMessage());
        }

        $trademark->delete();

        Log::info('Trademark deleted successfully', [
            'trademark_id' => $trademarkId,
            'trademark_name' => $trademarkName,
            'deleted_by' => $userName,
        ]);

        return $trademarkName;
    }

    private function clearCaches(array $prefixes): void
    {
        for ($page = 1; $page <= 10; $page++) {
            foreach ($prefixes as $prefix) {
                Cache::forget($prefix . $page);
            }
        }
    }
}
