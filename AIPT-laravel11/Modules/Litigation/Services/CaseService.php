<?php

namespace Modules\Litigation\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Litigation\Entities\LiCases;

/**
 * Database code of CasesController (moved as-is). The controller keeps validation, request reading, auth(),
 * file moves and the responses; validation / uploads that ran inside a transaction are passed in as callables.
 */
class CaseService
{
    public function __construct(protected LitigationTrademarkService $trademarkService)
    {
    }

    // Get cases with related data - optimized query to prevent memory issues
    public function paginate()
    {
        return DB::table('li_cases')
        ->leftJoin('li_countries', 'li_countries.id', '=', 'li_cases.country_id')
        ->leftJoin('li_clients', 'li_clients.id', '=', 'li_cases.client_id')
        ->leftJoin('users', 'users.id', '=', 'li_cases.attorney_id')
        ->leftJoin('li_methodes', 'li_methodes.id', '=', 'li_cases.methode_id')
        ->select('li_cases.id' , 'li_cases.department' , 'li_cases.aiptref' ,'li_cases.case_number' , 'li_cases.title' ,
        'li_cases.case_type','li_cases.status' , 'li_cases.filing_date' , 'li_cases.closing_date' , 'li_cases.img_path',
        'li_countries.name','li_methodes._methode_name','li_methodes.color' ,'li_clients.client_name' ,  /*addedby*/'users.name as user')
        ->orderBy('li_cases.id', 'desc')
        ->paginate(3);
    }

    // Get trademark images separately to avoid memory issues with joins
    public function trademarkImages(array $caseIds)
    {
        $trademarkImages = [];
        if (!empty($caseIds)) {
            $trademarkImages = DB::table('li_cases_ids')
                ->leftJoin('trade_mark_tickets', 'trade_mark_tickets.id', '=', 'li_cases_ids.id_tkt')
                ->whereIn('li_cases_ids.case_id', $caseIds)
                ->select('li_cases_ids.case_id', 'trade_mark_tickets.img_paths as tm_img_path')
                ->get()
                ->groupBy('case_id');
        }

        return $trademarkImages;
    }

    public function createOptions(): array
    {
        $countries  = DB::table('li_countries')->get(['id','name']);
        $clients  = DB::select("SELECT 	li_clients.id , li_clients.client_name FROM li_clients ;");
        $associates  = DB::select("SELECT 	li_associates.id , li_associates.associate_name FROM li_associates ;");
        $methodes  = DB::select("SELECT li_methodes.id,li_methodes._methode_name,li_methodes.color FROM li_methodes;");
        //$procedures  = DB::select("SELECT 	li_procedures.id , 	li_procedures.procedure_name  FROM 	li_procedures ;");
        $users  = DB::select("SELECT users.id , users.name FROM users where  users.department_id = 8;");
             $procedures  = DB::table('li_procedures')->get(['id','procedure_name']);
        return compact('countries','clients','associates','methodes','procedures','users');
    }

    /**
     * Stores the case (+ note, audit log and the optional outside trademark) — one transaction.
     * @param array $data the request fields store() reads (case fields + trademark_* fields)
     * @param callable $validate validates the main form fields (throws ValidationException)
     * @param callable $validateTrademark see LitigationTrademarkService::storeForCase()
     * @param callable $saveTrademarkLogo see LitigationTrademarkService::storeForCase()
     * @param callable $saveOpponentLogo see LitigationTrademarkService::storeForCase()
     * @return array{success: bool, reason?: string, errors?: array, error?: string, case_id?: int}
     *   reason: validation | trademark_failed
     */
    public function store(array $data, $user, callable $validate, callable $validateTrademark, callable $saveTrademarkLogo, callable $saveOpponentLogo): array
    {
        // Start transaction for all operations
        DB::beginTransaction();

        try {
            // STEP 1: Validate main form fields
            $validated = $validate();

            Log::info('Main form validation passed');

            // STEP 2: Store the case FIRST
            $caseId = DB::table('li_cases')
                ->insertGetId([
                    'aiptref'=> $data['aiptref'] ?? null,
                    'department'=> $data['type'] ?? null,
                    'case_number'=> $data['Case_Number'] ?? null,
                    'title'=> $data['Title'] ?? null,
                    'client_id'=> ($data['client'] ?? null) ? (int) $data['client'] : null,
                    'attorney_id'=> ($data['assign'] ?? null) ? (int) $data['assign'] : null,
                    'country_id'=> ($data['country'] ?? null) ? (int) $data['country'] : null,
                    'methode_id'=> ($data['methode'] ?? null) ? (int) $data['methode'] : null,
                    'case_type'=> $data['case_type'] ?? null,
                    'transrelated'=> ($data['transrelated'] ?? null) ? (int) $data['transrelated'] : 0,
                    'status'=> 'Open',
                    'filing_date'=> $data['filing_date'] ?? null,
                    'description'=> $data['description'] ?? null,
                    'associate_id'=> ($data['associate'] ?? null) ? (int) $data['associate'] : null,
                    'added_by'=> $user->id,
                    'created_at'=> Carbon::now(),
                    'updated_at'=> Carbon::now()
                ]);

            if (!$caseId || $caseId <= 0) {
                DB::rollBack();
                throw new \Exception('Failed to insert case into database - no ID returned');
            }

            Log::info('Case stored successfully', [
                'case_id' => $caseId,
                'aiptref' => $data['aiptref'] ?? null,
                'user' => $user->name
            ]);

            // Create case note
            DB::table('li_case_note')
                ->insert([
                    'case_id'=> $caseId,
                    'attorney_id'=> ($data['assign'] ?? null) ? (int) $data['assign'] : null,
                    'added_by'=> $user->id,
                    'note'=> 'the case created at '.Carbon::now(),
                    'created_at'=> Carbon::now(),
                ]);

            // Log case creation in audit log
            CaseAuditService::logCaseCreated($caseId, [
                'aiptref' => $data['aiptref'] ?? null,
                'title' => $data['Title'] ?? null,
                'case_number' => $data['Case_Number'] ?? null,
                'client_id' => $data['client'] ?? null,
                'attorney_id' => $data['assign'] ?? null,
                'country_id' => $data['country'] ?? null,
                'methode_id' => $data['methode'] ?? null,
                'case_type' => $data['case_type'] ?? null,
                'filing_date' => $data['filing_date'] ?? null,
                'description' => $data['description'] ?? null,
                'associate_id' => $data['associate'] ?? null
            ]);

            // STEP 3: If case stored successfully AND trademark checkbox is checked, store trademark using LitigationTrademarkService
            $trademarkClientId = null; // Store client ID from trademark creation
            if (array_key_exists('is_outside_trademark_case', $data) && $data['is_outside_trademark_case'] == '1' &&
                array_key_exists('has_trademark_data', $data) && $data['has_trademark_data'] == '1') {

                Log::info('Case stored successfully, now creating trademark', [
                    'case_id' => $caseId
                ]);

                try {
                    // Use LitigationTrademarkService to store trademark (returns array with trademark_id and client_id)
                    $trademarkResult = $this->trademarkService->storeForCase($data, $caseId, $user, $validateTrademark, $saveTrademarkLogo, $saveOpponentLogo);

                    if (is_array($trademarkResult)) {
                        $trademarkId = $trademarkResult['trademark_id'] ?? null;
                        $trademarkClientId = $trademarkResult['li_client_id'] ?? null;
                    } else {
                        $trademarkId = $trademarkResult;
                    }

                    if ($trademarkId) {
                        Log::info('Trademark stored successfully', [
                            'case_id' => $caseId,
                            'trademark_id' => $trademarkId,
                            'trademark_client_id' => $trademarkClientId
                        ]);
                    }
                } catch (\Exception $e) {
                    // If trademark creation fails, rollback everything
                    DB::rollBack();
                    Log::error('Trademark creation failed, transaction rolled back', [
                        'error' => $e->getMessage(),
                        'case_id' => $caseId
                    ]);

                    return [
                        'success' => false,
                        'reason' => 'trademark_failed',
                        'error' => $e->getMessage()
                    ];
                }
            }

            // STEP 3.5: Update case client_id if it was null and we have a client from trademark modal
            if (!($data['client'] ?? null) && $trademarkClientId) {
                DB::table('li_cases')
                    ->where('id', $caseId)
                    ->update([
                        'client_id' => $trademarkClientId,
                        'updated_at' => Carbon::now()
                    ]);

                Log::info('Updated case client_id from trademark modal', [
                    'case_id' => $caseId,
                    'client_id' => $trademarkClientId
                ]);
            }

            // STEP 4: Commit transaction - everything succeeded
            DB::commit();

            Log::info('All operations completed successfully', [
                'case_id' => $caseId,
                'has_trademark' => array_key_exists('has_trademark_data', $data),
                'user' => $user->name
            ]);

            return [
                'success' => true,
                'case_id' => $caseId
            ];

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Rollback on validation error
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Case creation validation failed', [
                'errors' => $e->errors(),
                'user' => $user->name ?? 'unknown'
            ]);

            return [
                'success' => false,
                'reason' => 'validation',
                'errors' => $e->errors()
            ];
        } catch (\Exception $e) {
            // Rollback on any exception
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            Log::error('Failed to create case', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'user' => $user->name ?? 'unknown'
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Sync an existing opponent trademark to a case — one transaction.
     * @return array{success: bool, error?: string}
     */
    public function syncOpponentTrademarkToCase($caseId, $opponentTrademarkId, $relatedTrademarkId, $user): array
    {
        try {
            DB::beginTransaction();

            // Verify opponent trademark exists
            $opponentTrademark = DB::table('li_opponent_trademarks')
                ->where('id', $opponentTrademarkId)
                ->whereNull('deleted_at')
                ->first();

            if (!$opponentTrademark) {
                throw new \Exception('Opponent trademark not found or has been deleted');
            }

            // Verify case exists
            $case = DB::table('li_cases')->where('id', $caseId)->first();
            if (!$case) {
                throw new \Exception('Case not found');
            }

            // Update opponent trademark with case_id
            $updateData = [
                'case_id' => $caseId,
                'updated_at' => Carbon::now()
            ];

            if ($relatedTrademarkId) {
                // Verify trademark exists
                $trademark = DB::table('trade_mark_tickets')
                    ->where('id', $relatedTrademarkId)
                    ->whereNull('deleted_at')
                    ->first();

                if (!$trademark) {
                    throw new \Exception('Related trademark not found or has been deleted');
                }

                $updateData['related_trademark_id'] = $relatedTrademarkId;
            }

            $updated = DB::table('li_opponent_trademarks')
                ->where('id', $opponentTrademarkId)
                ->update($updateData);

            if ($updated) {
                DB::commit();

                Log::info('Existing opponent trademark synced to case', [
                    'opponent_trademark_id' => $opponentTrademarkId,
                    'case_id' => $caseId,
                    'related_trademark_id' => $relatedTrademarkId,
                    'user' => $user->name
                ]);

                return ['success' => true];
            } else {
                throw new \Exception('Failed to update opponent trademark');
            }

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Failed to sync opponent trademark to case', [
                'opponent_trademark_id' => $opponentTrademarkId,
                'case_id' => $caseId,
                'error' => $e->getMessage(),
                'user' => $user->name ?? 'unknown'
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    public function find($id)
    {
        return DB::table('li_cases')
        ->where('li_cases.id', '=', $id)
        ->first();
    }

    /**
     * Everything the edit page needs besides the case itself.
     */
    public function editData($id): array
    {
        $countries  = DB::table('li_countries')->get(['id','name']);
        $clients  = DB::table('li_clients')->select(['id', 'client_name'])->get();
        $methodes  = DB::table('li_methodes')->select(['id', '_methode_name', 'color'])->get();
        $users  = DB::table('users')->select(['id', 'name'])->where('department_id', 8)->get();

        $link = DB::table('li_cases_ids')
        ->where('li_cases_ids.case_id', '=', $id)
        ->select(['case_id','id_tkt','type'])

        ->get();
        $associates  = DB::table('li_associates')->select(['id', 'associate_name'])->get();
        $procedures  = DB::table('li_procedures')->select(['id', 'procedure_name'])->get();

        // Check if case already has linked trademark
        $hasLinkedTrademark = DB::table('li_cases_ids')
            ->where('case_id', $id)
            ->where('type', 2) // TM type
            ->exists();

        $opponentTrademarks = DB::table('li_opponent_trademarks as ot')
            ->leftJoin('li_methodes as m', 'm.id', '=', 'ot.methode_id')
            ->leftJoin('trade_mark_tickets as tmt', 'tmt.id', '=', 'ot.related_trademark_id')
            ->where('ot.case_id', $id)
            ->orderBy('ot.created_at', 'desc')
            ->select([
                'ot.*',
                'm._methode_name as methode_name',
                'm.color as methode_color',
                'tmt.id as related_trademark_id',
                'tmt.aiptref as related_trademark_aiptref',
                'tmt.trademark_name as related_trademark_name',
            ])
            ->get();

        // Get trademarkstkt data if it exists
        $trademarkstkt = DB::table('trade_mark_tickets')
        ->where('id', '=', $id)
        ->first();

        // Get audit logs for this case - using direct query to avoid memory issues
        try {
            $auditLogs = DB::table('li_case_audit_logs')
                ->where('case_id', $id)
                ->orderBy('created_at', 'desc')

                ->get();
        } catch (\Exception $e) {
            // If audit logs fail, use empty collection
            $auditLogs = collect([]);
        }

        $secretaryRelatedTickets = collect([]);
        try {
            if (class_exists(\Modules\Secretary\Entities\SecretaryTicket::class)) {
                $trademarkIdsFromLinks = DB::table('li_cases_ids')
                    ->where('case_id', $id)
                    ->whereIn('type', [2, 3])
                    ->pluck('id_tkt')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
                $opponentTrademarkIds = DB::table('li_opponent_trademarks')
                    ->where('case_id', $id)
                    ->whereNotNull('related_trademark_id')
                    ->pluck('related_trademark_id')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
                $trademarkIds = array_values(array_unique(array_merge($trademarkIdsFromLinks, $opponentTrademarkIds)));

                $patentIds = DB::table('li_cases_ids')
                    ->where('case_id', $id)
                    ->where('type', 1)
                    ->pluck('id_tkt')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $linkedLitigationIds = DB::table('li_cases_ids')
                    ->where('case_id', $id)
                    ->where('type', 4)
                    ->pluck('id_tkt')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                $secretaryRelatedTickets = \Modules\Secretary\Entities\SecretaryTicket::query()
                    ->visibleToUser(auth()->user())
                    ->where(function ($q) use ($id, $trademarkIds, $patentIds, $linkedLitigationIds) {
                        $q->where('related_litigation_id', $id);
                        if ($trademarkIds !== []) {
                            $q->orWhereIn('related_trademark_id', $trademarkIds);
                        }
                        if ($patentIds !== []) {
                            $q->orWhereIn('related_patent_id', $patentIds);
                        }
                        if ($linkedLitigationIds !== []) {
                            $q->orWhereIn('related_litigation_id', $linkedLitigationIds);
                        }
                    })
                    ->with(['creator', 'assignee', 'department'])
                    ->orderByDesc('created_at')
                    ->get();
            }
        } catch (\Throwable $e) {
            Log::warning('Secretary related tickets on litigation case edit: '.$e->getMessage());
        }

        return compact(
            'countries',
            'clients',
            'associates',
            'methodes',
            'users',
            'link',
            'procedures',
            'trademarkstkt',
            'auditLogs',
            'opponentTrademarks',
            'hasLinkedTrademark',
            'secretaryRelatedTickets'
        );
    }

    public function findForUpdate($id)
    {
        return DB::table('li_cases')
        ->leftJoin('li_procedures', 'li_procedures.id', '=', 'li_cases.procedure_id')
        ->where('li_cases.id', $id)
        ->first(['li_cases.attorney_id','li_cases.img_path','li_cases.next_procedure_date','li_procedures.procedure_name','li_procedures.id']);
    }

    public function updateImagePath($id, $fileName): void
    {
        DB::table('li_cases')
        ->where('id', $id)
        ->update([
        'img_path'=> $fileName ,
        ]);

        // Log file upload
        CaseAuditService::logFileUpload($id, $fileName, 'image');
    }

    /**
     * Audit logs, the case update and the "case updated" / "procedure changed" notes.
     * @param object $case the row from findForUpdate()
     * @param array $updateData built by the controller
     */
    public function update($id, $case, array $updateData, $nextProcedureDate, $procedureId, $userId): void
    {
        // Get current case data for comparison
        $currentCase = DB::table('li_cases')->where('id', $id)->first();

        // Log comprehensive case update
        CaseAuditService::logCaseUpdated($id, $currentCase, $updateData);

        // Log specific procedure changes if they occurred
        if($nextProcedureDate != $case->next_procedure_date ||
           $procedureId != $case->procedure_id){

            // Get procedure names for better logging
            $oldProcedureName = $case->procedure_name ?? 'None';
            $newProcedureName = DB::table('li_procedures')->where('id', $procedureId)->value('procedure_name') ?? 'None';

            CaseAuditService::logProcedureChange(
                $id,
                $oldProcedureName,
                $newProcedureName,
                $case->next_procedure_date,
                $nextProcedureDate
            );
        }

        LiCases::where('id', (int) $id)->update($updateData);

        DB::table('li_case_note')
        ->insert([
        'case_id'=> $id,
        'attorney_id'=> null,
        'added_by'=> $userId,
        'note'=>  'case updated',
        'created_at'=>  Carbon::now(),
        ]);

          if($nextProcedureDate != $case->next_procedure_date ||
           $procedureId != $case->procedure_id){
        DB::table('li_case_note')
        ->insert([
        'case_id'=> $id,
        'attorney_id'=> null,
        'added_by'=> $userId,
        'note'=>  'the procedure changed from ' . ($case->procedure_name ?? 'None') . ' and from date ' . ($case->next_procedure_date ?? 'None') . ' to ' . ($nextProcedureDate ?? 'None'),
        'created_at'=>  Carbon::now(),
        ]);
        }
    }

    /**
     * Get audit logs for a case (the JSON body of the AJAX action)
     */
    public function getAuditLogs($id): array
    {
        try {
            $auditLogs = DB::table('li_case_audit_logs')
                ->where('case_id', $id)
                ->orderBy('created_at', 'desc')

                ->get();

            $formattedLogs = $auditLogs->map(function($log) {
                return [
                    'id' => $log->id,
                    'action' => $log->action,
                    'description' => $log->description,
                    'formatted_date' => \Carbon\Carbon::parse($log->created_at)->format('M d, Y \a\t g:i A'),
                    'user_name' => 'System User', // Simplified for now
                    'badge_class' => $this->getBadgeClass($log->action),
                    'changes' => $log->changes ? json_decode($log->changes, true) : null,
                    'field_name' => $log->field_name,
                    'old_value' => $log->old_value,
                    'new_value' => $log->new_value
                ];
            });

            return [
                'success' => true,
                'logs' => $formattedLogs
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'logs' => []
            ];
        }
    }

    private function getBadgeClass($action)
    {
        $badgeClasses = [
            'created' => 'badge-success',
            'updated' => 'badge-primary',
            'deleted' => 'badge-danger',
            'status_changed' => 'badge-warning',
            'assigned' => 'badge-info',
            'procedure_changed' => 'badge-secondary',
            'procedure_completed' => 'badge-success',
            'file_uploaded' => 'badge-dark',
            'note_added' => 'badge-light'
        ];

        return $badgeClasses[$action] ?? 'badge-secondary';
    }

    /**
     * Deletes the case and its notes, hearings, documents and links — one transaction.
     */
    public function destroyCase($id): bool
    {
        DB::beginTransaction();

        try {

            // حذف الملاحظات
            DB::table('li_case_note')
                ->where('case_id', $id)
                ->delete();

            // لو عندك جداول مرتبطة أخرى احذفها هنا
            // DB::table('li_case_documents')->where('case_id', $id)->delete();
            // DB::table('li_case_events')->where('case_id', $id)->delete();
       DB::table('li_court_hearings')
                ->where('case_id', $id)
                ->delete();

                DB::table('li_documents')
                ->where('case_id', $id)
                ->delete();

       DB::table('li_cases_ids')
                ->where('case_id', $id)
                ->delete();

            // حذف القضية
            DB::table('li_cases')
                ->where('id', $id)
                ->delete();

            DB::commit();

            return true;

        } catch (\Exception $e) {

            DB::rollBack();

            Log::error('Failed to delete case', [
                'case_id' => $id,
                'error' => $e->getMessage()
            ]);

            return false;
        }
    }

    public function destroy($id): void
    {
        $requirments = DB::table('li_requirments')->find($id);
        if ($requirments) {
            DB::table('li_requirments')->where('id', $id)->delete();
        }
    }

    /**
     * Links a ticket to the case; false when the case does not exist.
     */
    public function sync($id, $link, $type, $userId): bool
    {
        if (DB::table('li_cases')->where('id', $id)->exists()) {
        DB::table('li_cases_ids')->insert([
        'case_id'=>(int) $id,
        'id_tkt'=>  $link,
        'type'=> $type,
        'added_by'=>    $userId,
        'created_at'=>  Carbon::now(),
        ]);
        return true;
        } else {
        return false;
        }
    }
}
