<?php

namespace Modules\Patent\Services;

use App\Models\ActionsTypeTransaction;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Entities\PatentTicket;
use Modules\Patent\Entities\PatentTransaction;
use Modules\Patent\Entities\PatentTransactionComment;

/**
 * Patent transactions: CRUD, the per-role approval chain (role_ranks), PT and accounting approvals.
 */
class PatentTransactionService
{
    private const PATENT_TYPE = 'pt_patent_tkts';

    private const PATENT_DEPARTMENT_ID = 1;

    public function findPatent(int $patentId): PatentTicket
    {
        return PatentTicket::findOrFail($patentId);
    }

    public function find(int $transactionId): PatentTransaction
    {
        return PatentTransaction::findOrFail($transactionId);
    }

    public function findWithDetails(int $transactionId): PatentTransaction
    {
        return PatentTransaction::with([
            'transactionType',
            'creator',
            'approver',
            'comments'
        ])->findOrFail($transactionId);
    }

    /**
     * @param array $filters only filled values: status, country, search, date_from, date_to, country_detail_id
     */
    public function listForPatent(int $patentId, array $filters): LengthAwarePaginator
    {
        $query = PatentTransaction::where('patent_id', $patentId)
            ->with(['transactionType', 'creator', 'approver']);

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['country'])) {
            $query->where('country', $filters['country']);
        }

        if (isset($filters['search'])) {
            $query->search($filters['search']);
        }

        if (isset($filters['date_from'])) {
            $query->where('transaction_date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->where('transaction_date', '<=', $filters['date_to']);
        }

        // Filter by country_detail_id (for sub-application specific transactions)
        if (isset($filters['country_detail_id'])) {
            $query->where('country_detail_id', $filters['country_detail_id']);
        }

        return $query->orderBy('created_at', 'desc')->paginate(20);
    }

    /**
     * Lists for the create/edit form: transaction types, countries, the application's clients and sub-applications.
     */
    public function formOptions(int $patentId): array
    {
        return [
            // Get transaction types for patent department
            'transactionTypes' => ActionsTypeTransaction::where('department_id', self::PATENT_DEPARTMENT_ID)
                ->orderBy('name')
                ->get(),
            'countries' => DB::table('pt_countries')
                ->orderBy('name')
                ->get(),
            'clients' => $this->patentClients($patentId),
            'subApplications' => DB::table('pt_country_details_tkts as cdt')
                ->join('pt_countries as c', 'c.id', '=', 'cdt.country_id')
                ->where('cdt.table_id', $patentId)
                ->where('cdt.table_type', self::PATENT_TYPE)
                ->select(
                    'cdt.id',
                    'c.name as country_name',
                    'c.code as country_code',
                    'cdt.filing_no',
                    'cdt.filing_date',
                    'cdt.aipt_ref'
                )
                ->orderBy('c.name')
                ->get(),
        ];
    }

    /**
     * Filing numbers of the sub-applications, with the AIPT ref to sync (sub-application's, else the patent's).
     */
    public function filingNumbers(PatentTicket $patent): Collection
    {
        return DB::table('pt_country_details_tkts as cdt')
            ->join('pt_countries as c', 'c.id', '=', 'cdt.country_id')
            ->where('cdt.table_id', $patent->id)
            ->where('cdt.table_type', self::PATENT_TYPE)
            ->whereNotNull('cdt.filing_no')
            ->where('cdt.filing_no', '!=', '')
            ->select(
                'cdt.filing_no',
                'c.name as country_name',
                'c.id as country_id',
                'cdt.id as country_detail_id',
                'cdt.aipt_ref'
            )
            ->orderBy('cdt.filing_no')
            ->get()
            ->map(function ($item) use ($patent) {
                // Use country detail's AIPT ref if available, otherwise use main patent's
                $aiptRef = $item->aipt_ref ?? $patent->aipt_ref ?? '';
                return [
                    'filing_no' => $item->filing_no,
                    'country_name' => $item->country_name ?? 'N/A',
                    'country_id' => $item->country_id,
                    'country_detail_id' => $item->country_detail_id,
                    'aipt_ref' => $aiptRef
                ];
            });
    }

    /**
     * target_type / target_id may be missing in some databases.
     */
    public function hasTargetColumns(): bool
    {
        return Schema::hasColumn('pt_transactions', 'target_type') &&
            Schema::hasColumn('pt_transactions', 'target_id');
    }

    /**
     * AIPT ref to use when the form sent none: the sub-application's, else the patent's.
     */
    public function fallbackAiptRef(PatentTicket $patent, $countryDetailId): string
    {
        if ($countryDetailId) {
            $countryDetail = $this->countryDetail($patent->id, $countryDetailId);
            if ($countryDetail && !empty(trim($countryDetail->aipt_ref ?? ''))) {
                return trim($countryDetail->aipt_ref);
            }
        }

        return trim($patent->aipt_ref ?? '');
    }

    public function countryDetailBelongsToPatent(int $patentId, $countryDetailId): bool
    {
        return (bool) $this->countryDetail($patentId, $countryDetailId);
    }

    public function clientBelongsToPatent(int $patentId, $clientId): bool
    {
        return DB::table('pt_clients_fks')
            ->where('table_id', $patentId)
            ->where('table_type', self::PATENT_TYPE)
            ->where('pt_client_id', $clientId)
            ->exists();
    }

    /**
     * New transactions start as pending; amount_usd = amount × exchange rate. The insert and the patent totals run
     * in one transaction; the preparation before it is outside the try, as it was in the controller.
     *
     * @return array{success: bool, transaction?: PatentTransaction, error?: string}
     */
    public function create(PatentTicket $patent, array $validated, User $user): array
    {
        // Calculate USD amount
        $validated['amount_usd'] = $validated['amount'] * ($validated['exchange_rate'] ?? 1.0);

        // Set default values
        $validated['patent_id'] = $patent->id;
        $validated['created_by'] = $user->id;
        $validated['status'] = 'pending';

        $validated = $this->withTargetDefaults($validated);

        try {
            DB::beginTransaction();

            $transaction = PatentTransaction::create($validated);

            // Update patent totals if needed
            $this->updatePatentTotals($patent);

            DB::commit();

            return ['success' => true, 'transaction' => $transaction];
        } catch (\Exception $e) {
            DB::rollBack();

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * The preparation (amount_usd, targets, approve/reject decision, approval) runs before the try, as it did in the
     * controller: an error there is not caught (500). The update and the patent totals run in one transaction.
     *
     * @param array $decision decision (approve|reject|null), approval_note, rejection_reason, role_ranks (raw input)
     * @return array{success: bool, error?: string}
     */
    public function update(PatentTicket $patent, PatentTransaction $transaction, array $validated, array $decision, User $user): array
    {
        // Calculate USD amount - ensure exchange_rate has a default value
        $exchangeRate = $validated['exchange_rate'] ?? 1.0;
        if ($exchangeRate <= 0) {
            $exchangeRate = 1.0;
        }
        $validated['amount_usd'] = $validated['amount'] * $exchangeRate;

        $validated = $this->withTargetDefaults($validated);

        // Handle approval workflow if decision is provided
        if (! empty($decision['decision'])) {
            $roles = $this->applyDecision($transaction->id, $decision, $user);
            if ($roles !== null) {
                $validated['role_ranks'] = $roles;
            }
        }

        // Handle approval
        if ($validated['status'] === 'approved' && $transaction->status !== 'approved') {
            $validated['approved_by'] = $user->id;
            $validated['approved_at'] = now();
        }

        try {
            DB::beginTransaction();

            $transaction->update($validated);

            // Update patent totals if needed
            $this->updatePatentTotals($patent);

            DB::commit();

            \Log::info('Patent Transaction Updated Successfully', [
                'transaction_id' => $transaction->id,
                'patent_id' => $patent->id
            ]);

            return ['success' => true];
        } catch (\Exception $e) {
            DB::rollBack();

            \Log::error('Patent Transaction Update Failed', [
                'transaction_id' => $transaction->id,
                'patent_id' => $patent->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function delete(PatentTicket $patent, PatentTransaction $transaction): array
    {
        try {
            DB::beginTransaction();

            $transaction->delete();

            // Update patent totals
            $this->updatePatentTotals($patent);

            DB::commit();

            return ['success' => true];
        } catch (\Exception $e) {
            DB::rollBack();

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function approve(PatentTransaction $transaction, User $user): array
    {
        try {
            DB::beginTransaction();

            $transaction->update([
                'status' => 'approved',
                'approved_by' => $user->id,
                'approved_at' => now()
            ]);

            DB::commit();

            return ['success' => true];
        } catch (\Exception $e) {
            DB::rollBack();

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function reject(PatentTransaction $transaction): array
    {
        try {
            $transaction->update(['status' => 'rejected']);

            return ['success' => true];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function markAsPaid(PatentTransaction $transaction): array
    {
        try {
            DB::beginTransaction();

            $transaction->update([
                'status' => 'paid',
                'bill_status' => 'paid'
            ]);

            // Update patent totals
            $this->updatePatentTotals($transaction->patent);

            DB::commit();

            return ['success' => true];
        } catch (\Exception $e) {
            DB::rollBack();

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function accountingApprove(PatentTransaction $transaction, User $user): array
    {
        try {
            DB::beginTransaction();

            $transaction->update([
                'acc_status' => 'approved',
                'acc_approved_by' => $user->id,
                'acc_approved_at' => now()
            ]);

            DB::commit();

            return ['success' => true];
        } catch (\Exception $e) {
            DB::rollBack();

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function accountingReject(PatentTransaction $transaction): array
    {
        try {
            $transaction->update(['acc_status' => 'rejected']);

            return ['success' => true];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * USD rates from open.er-api.com (PatentTransactionController::fetchCurrencies).
     *
     * @return array{success: bool, rates?: array, reason?: string, details?: string, error?: string}
     *               reason 'failed' = the API answered without rates; error = the request threw
     */
    public function fetchCurrencies(): array
    {
        try {
            $response = Http::get('https://open.er-api.com/v6/latest/USD');

            if ($response->successful()) {
                $json = $response->json();

                if (isset($json['rates'])) {
                    return ['success' => true, 'rates' => $json['rates']];
                }
            }

            return ['success' => false, 'reason' => 'failed', 'details' => $response->body()];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * One currency's rate against USD (PatentTransactionController::getExchangeRate).
     *
     * @return array{success: bool, rate?: mixed, reason?: string, error?: string}
     *               reason 'not_found' = the currency is not in the answer; error = the request threw
     */
    public function exchangeRate($currency): array
    {
        try {
            $response = Http::get("https://open.er-api.com/v6/latest/USD");

            if ($response->successful()) {
                $json = $response->json();

                if (isset($json['rates'][$currency])) {
                    return ['success' => true, 'rate' => $json['rates'][$currency]];
                }
            }

            return ['success' => false, 'reason' => 'not_found'];
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Assigns (or clears, with null) the client of a transaction. Returns the assigned client (id, client_name).
     */
    public function assignClient(PatentTransaction $transaction, $clientId): ?object
    {
        if ($clientId) {
            $transaction->target_type = 'clients';
            $transaction->target_id = $clientId;
        } else {
            // Clear client assignment
            $transaction->target_type = null;
            $transaction->target_id = null;
        }

        $transaction->save();

        if ($transaction->target_type === 'clients' && $transaction->target_id) {
            return DB::table('pt_clients')
                ->where('id', $transaction->target_id)
                ->select('id', 'client_name')
                ->first();
        }

        return null;
    }

    /**
     * Context for the transaction page: assigned client/associate, sub-application, the application's
     * clients and sub-applications, and the audit trail.
     */
    public function showData(int $patentId, PatentTransaction $transaction): array
    {
        $client = null;
        $associate = null;
        $subApplication = null;

        if ($this->hasTargetColumns() && $transaction->target_type && $transaction->target_id) {
            if ($transaction->target_type === 'clients') {
                $client = DB::table('pt_clients')
                    ->where('id', $transaction->target_id)
                    ->first();
            } elseif ($transaction->target_type === 'associates') {
                $associate = DB::table('pt_associates')
                    ->where('id', $transaction->target_id)
                    ->first();
            }
        }

        // Get sub-application (country detail) information if assigned
        if ($transaction->country_detail_id) {
            $subApplication = DB::table('pt_country_details_tkts as cdt')
                ->leftJoin('pt_countries as c', 'cdt.country_id', '=', 'c.id')
                ->where('cdt.id', $transaction->country_detail_id)
                ->select('cdt.*', 'c.name as country_name')
                ->first();
        }

        $allClients = $this->patentClients($patentId);

        $allSubApplications = DB::table('pt_country_details_tkts as cdt')
            ->leftJoin('pt_countries as c', 'cdt.country_id', '=', 'c.id')
            ->where('cdt.table_id', $patentId)
            ->where('cdt.table_type', self::PATENT_TYPE)
            ->select('cdt.id', 'cdt.aipt_ref', 'c.name as country_name')
            ->orderBy('c.name')
            ->get();

        $audits = $this->audits($transaction->id);

        return compact('client', 'associate', 'subApplication', 'allClients', 'allSubApplications', 'audits');
    }

    /**
     * Audit trail, empty when the audits table does not exist (backward compatible).
     */
    public function audits(int $transactionId): Collection
    {
        if (! Schema::hasTable('pt_transaction_audits')) {
            return collect();
        }

        return DB::table('pt_transaction_audits')
            ->where('transaction_id', $transactionId)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * Private comments written by users of the given department.
     */
    public function privateComments(int $transactionId, $departmentId): Collection
    {
        return PatentTransactionComment::where('pt_transaction_comments.transaction_id', $transactionId)
            ->where('pt_transaction_comments.status', 'private')
            ->leftJoin('users', 'users.id', '=', 'pt_transaction_comments.added_by')
            ->where('users.department_id', $departmentId)
            ->select($this->commentColumns())
            ->get();
    }

    public function publicComments(int $transactionId): Collection
    {
        return PatentTransactionComment::where('pt_transaction_comments.transaction_id', $transactionId)
            ->where('pt_transaction_comments.status', 'public')
            ->leftJoin('users', 'users.id', '=', 'pt_transaction_comments.added_by')
            ->select($this->commentColumns())
            ->get();
    }

    /**
     * The approval chain of a transaction with role names.
     *
     * @return array{rolesData: array, sequence: array, currentStepIndex: int|null, authIndex: int|null}
     *   currentStepIndex = first step not approved yet; authIndex = position of $authRoleId in role_ranks
     */
    public function approvalSequence(PatentTransaction $transaction, $authRoleId): array
    {
        $rolesData = is_array($transaction->role_ranks)
            ? $transaction->role_ranks
            : (json_decode($transaction->role_ranks, true) ?? []);

        // Ensure $rolesData is always an array
        if (!is_array($rolesData)) {
            $rolesData = [];
        }

        $approvalSequence = [];
        $authIndex = null;

        // Get all role names from roles table using FK (role_id)
        $roleIds = collect($rolesData)
            ->filter(fn($r) => isset($r['role_id']))
            ->pluck('role_id');

        $roleNamesMap = DB::table('roles')
            ->whereIn('id', $roleIds)
            ->pluck('name', 'id')
            ->toArray();

        foreach ($rolesData as $index => $role) {
            if (!isset($role['role_id'])) {
                continue; // skip malformed entries
            }

            // Look up role name by foreign key
            $name = $roleNamesMap[$role['role_id']] ?? ('Role #' . $role['role_id']);
            $status = isset($role['status']) ? $role['status'] : 'F';
            $flavor = $status === 'T' ? 'Done' : 'Not Approved Yet';
            $approvalSequence[] = [
                'name'   => $name,
                'status' => $status,
                'flavor' => $flavor,
            ];
            if ($role['role_id'] == $authRoleId && $authIndex === null) {
                $authIndex = $index;
                // Don't break here - continue to show all roles in the sequence
            }
        }

        // Find the current step that needs approval (first unapproved step)
        $currentStepIndex = null;
        foreach ($approvalSequence as $index => $step) {
            if ($step['status'] !== 'T') {
                $currentStepIndex = $index;
                break;
            }
        }

        return [
            'rolesData' => $rolesData,
            'sequence' => $approvalSequence,
            'currentStepIndex' => $currentStepIndex,
            'authIndex' => $authIndex,
        ];
    }

    /**
     * Transactions whose chain contains the role and where the role has not approved yet.
     *
     * @param array $filters only filled values: search, status, country
     */
    public function pendingForRole($roleId, array $filters): LengthAwarePaginator
    {
        $query = $this->forRoleQuery($roleId, $filters);

        // Filter transactions where all previous roles have been approved
        $query->where(function ($q) use ($roleId) {
            $q->whereRaw("JSON_EXTRACT(role_ranks, CONCAT('$[', JSON_SEARCH(role_ranks, 'one', ?, NULL, '$[*].role_id'), '].status')) != 'T'", [$roleId]);
        });

        $transactions = $query->orderBy('created_at', 'desc')->paginate(20);

        // Transform transactions to include approval sequence
        $transactions->getCollection()->transform(function ($transaction) use ($roleId) {
            $rolesData = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            $approvalSequence = [];
            $currentStepIndex = null;

            foreach ($rolesData as $index => $role) {
                if (!isset($role['role_id'])) continue;

                $roleName = DB::table('roles')->where('id', $role['role_id'])->value('name') ?? 'Role #' . $role['role_id'];
                $status = $role['status'] ?? 'F';

                $approvalSequence[] = [
                    'name' => $roleName,
                    'status' => $status,
                    'is_current' => $role['role_id'] == $roleId && $status !== 'T'
                ];

                if ($role['role_id'] == $roleId && $status !== 'T' && $currentStepIndex === null) {
                    $currentStepIndex = $index;
                }
            }

            $transaction->approval_sequence = $approvalSequence;
            $transaction->approval_index = $currentStepIndex;

            return $transaction;
        });

        return $transactions;
    }

    /**
     * Transactions the role already approved, or whose chain does not contain it.
     *
     * @param array $filters only filled values: search, status, country
     */
    public function waitingForRole($roleId, array $filters): LengthAwarePaginator
    {
        $query = $this->forRoleQuery($roleId, $filters);

        // Filter transactions where current user has already approved or is not in the chain
        $query->where(function ($q) use ($roleId) {
            $q->whereRaw("JSON_EXTRACT(role_ranks, CONCAT('$[', JSON_SEARCH(role_ranks, 'one', ?, NULL, '$[*].role_id'), '].status')) = 'T'", [$roleId])
                ->orWhereRaw("JSON_SEARCH(role_ranks, 'one', ?, NULL, '$[*].role_id') IS NULL", [$roleId]);
        });

        $transactions = $query->orderBy('created_at', 'desc')->paginate(20);

        // Transform transactions to include approval sequence
        $transactions->getCollection()->transform(function ($transaction) {
            $rolesData = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            $approvalSequence = [];

            foreach ($rolesData as $index => $role) {
                if (!isset($role['role_id'])) continue;

                $roleName = DB::table('roles')->where('id', $role['role_id'])->value('name') ?? 'Role #' . $role['role_id'];
                $status = $role['status'] ?? 'F';

                $approvalSequence[] = [
                    'name' => $roleName,
                    'status' => $status,
                    'is_current' => $status !== 'T'
                ];
            }

            $transaction->approval_sequence = $approvalSequence;

            return $transaction;
        });

        return $transactions;
    }

    /**
     * Pending / waiting / completed / overdue counts for the role, plus the 10 latest transactions.
     */
    public function roleDashboard($roleId): array
    {
        // Get all transactions for this role
        $allTransactions = PatentTransaction::query()
            ->whereJsonContains('role_ranks', [['role_id' => $roleId]])
            ->get();

        // Calculate counts
        $pendingCount = 0;
        $waitingCount = 0;
        $completedCount = 0;
        $overdueCount = 0;

        foreach ($allTransactions as $transaction) {
            $rolesData = is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true);
            $userRoleIndex = null;
            $allPreviousApproved = true;

            foreach ($rolesData as $index => $role) {
                if ($role['role_id'] == $roleId) {
                    $userRoleIndex = $index;
                    break;
                }
                if (($role['status'] ?? 'F') !== 'T') {
                    $allPreviousApproved = false;
                }
            }

            if ($userRoleIndex !== null) {
                $userRoleStatus = $rolesData[$userRoleIndex]['status'] ?? 'F';

                if ($allPreviousApproved && $userRoleStatus !== 'T') {
                    $pendingCount++;
                } elseif ($userRoleStatus === 'T') {
                    $completedCount++;
                } else {
                    $waitingCount++;
                }
            } else {
                $waitingCount++;
            }

            // Check if overdue
            if ($transaction->deadline && $transaction->deadline->isPast() && $transaction->status !== 'paid') {
                $overdueCount++;
            }
        }

        // Get recent transactions
        $recentTransactions = PatentTransaction::query()
            ->with(['patent', 'transactionType'])
            ->whereJsonContains('role_ranks', [['role_id' => $roleId]])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return compact('pendingCount', 'waitingCount', 'completedCount', 'overdueCount', 'recentTransactions');
    }

    /**
     * Marks the user's role as approved (T) or not (F) in role_ranks and records the decision as a public comment.
     * Returns the updated role_ranks, or null when the user's role is not in the chain.
     */
    private function applyDecision(int $transactionId, array $decision, User $user): ?array
    {
        if ($decision['decision'] === 'approve') {
            $comment = $decision['decision'] . ' because :' . ($decision['approval_note'] ?? null);
        } else {
            $comment = $decision['decision'] . ' because :' . ($decision['rejection_reason'] ?? null);
        }

        $raw = $decision['role_ranks'] ?? null;
        $roles = is_string($raw) ? json_decode($raw, true) : $raw;

        $authRoleId = $user->role_id;
        $updated = false;

        foreach ($roles as $index => $role) {
            if (($role['role_id'] ?? null) == $authRoleId) {
                $roles[$index]['status'] = $decision['decision'] === 'approve' ? 'T' : 'F';
                $updated = true;
                break;
            }
        }

        if (! $updated) {
            return null;
        }

        // Create comment about the decision
        PatentTransactionComment::create([
            'transaction_id' => $transactionId,
            'comment' => $comment,
            'status' => 'public',
            'added_by' => $user->id,
            'created_at' => now(),
        ]);

        return $roles;
    }

    /**
     * Drops target_type/target_id when the columns are missing; otherwise defaults target_type to clients.
     */
    private function withTargetDefaults(array $validated): array
    {
        if (! $this->hasTargetColumns()) {
            unset($validated['target_type'], $validated['target_id']);
        } else {
            $validated['target_type'] = $validated['target_type'] ?? 'clients';
        }

        return $validated;
    }

    private function forRoleQuery($roleId, array $filters)
    {
        $query = PatentTransaction::query()
            ->with(['patent', 'transactionType', 'creator'])
            ->whereJsonContains('role_ranks', [['role_id' => $roleId]]);

        if (isset($filters['search'])) {
            $query->search($filters['search']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['country'])) {
            $query->where('country', 'like', '%' . $filters['country'] . '%');
        }

        return $query;
    }

    private function countryDetail(int $patentId, $countryDetailId): ?object
    {
        return DB::table('pt_country_details_tkts')
            ->where('id', $countryDetailId)
            ->where('table_id', $patentId)
            ->where('table_type', self::PATENT_TYPE)
            ->first();
    }

    private function patentClients(int $patentId): Collection
    {
        return DB::table('pt_clients as c')
            ->join('pt_clients_fks as cf', 'c.id', '=', 'cf.pt_client_id')
            ->where('cf.table_id', $patentId)
            ->where('cf.table_type', self::PATENT_TYPE)
            ->select('c.id', 'c.client_name')
            ->orderBy('c.client_name')
            ->get();
    }

    private function commentColumns(): array
    {
        return [
            'pt_transaction_comments.comment',
            'pt_transaction_comments.status',
            'pt_transaction_comments.file_path',
            'pt_transaction_comments.created_at',
            'users.username'
        ];
    }

    /**
     * Currently a no-op: the totals are computed but the update on the patent is commented out.
     */
    private function updatePatentTotals(PatentTicket $patent)
    {
        $totalPaid = PatentTransaction::where('patent_id', $patent->id)
            ->where('status', 'paid')
            ->sum('amount_usd');

        $lastPaidDate = PatentTransaction::where('patent_id', $patent->id)
            ->where('status', 'paid')
            ->max('transaction_date');

        // $patent->update([
        //     'total_annual_fees_paid' => $totalPaid,
        //     'last_annual_fee_paid_date' => $lastPaidDate
        // ]);
    }
}
