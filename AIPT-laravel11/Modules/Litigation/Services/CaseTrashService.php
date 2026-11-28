<?php

namespace Modules\Litigation\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Case trash: soft delete (deleted_at / deleted_by) and restore.
 * Notes, hearings, documents, links, audit logs and opponent trademarks are not touched,
 * so a restored case comes back with everything it had.
 */
class CaseTrashService
{
    public function moveToTrash($id, $userId): bool
    {
        DB::beginTransaction();
        try {
            $updated = DB::table('li_cases')
                ->where('id', $id)
                ->whereNull('deleted_at')
                ->update(['deleted_at' => now(), 'deleted_by' => $userId]);

            if (! $updated) {
                DB::rollBack();
                return false;
            }

            CaseAuditService::logCaseDeleted($id);
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to delete case', ['case_id' => $id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public function restore($id): bool
    {
        DB::beginTransaction();
        try {
            $updated = DB::table('li_cases')
                ->where('id', $id)
                ->whereNotNull('deleted_at')
                ->update(['deleted_at' => null, 'deleted_by' => null]);

            if (! $updated) {
                DB::rollBack();
                return false;
            }

            CaseAuditService::logCaseRestored($id);
            DB::commit();
            return true;
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Failed to restore case', ['case_id' => $id, 'error' => $e->getMessage()]);
            return false;
        }
    }

    public function trashed()
    {
        return DB::table('li_cases')
            ->leftJoin('users', 'users.id', '=', 'li_cases.deleted_by')
            ->whereNotNull('li_cases.deleted_at')
            ->orderByDesc('li_cases.deleted_at')
            ->get(['li_cases.id', 'li_cases.aiptref', 'li_cases.case_number', 'li_cases.title',
                   'li_cases.deleted_at', 'users.name as deleted_by_name']);
    }
}
