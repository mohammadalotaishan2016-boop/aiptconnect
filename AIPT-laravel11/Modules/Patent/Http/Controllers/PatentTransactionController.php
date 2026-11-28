<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Modules\Patent\Services\PatentTransactionService;

class PatentTransactionController extends Controller
{
    public function __construct(protected PatentTransactionService $transactionService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patent.transactions.view', ['only' => ['getAvailableCurrencies', 'fetchCurrencies', 'getExchangeRate', 'index', 'show', 'getPendingTransactionsForRole', 'getRoleDashboard', 'getWaitingTransactions']]);
        $this->middleware('permission:patent.transactions.create', ['only' => ['store', 'create']]);
        $this->middleware('permission:pt-transaction-edit-client', ['only' => ['update', 'edit', 'updateClient']]);
        $this->middleware('permission:PT-Accounting-Approve-Transaction', ['only' => ['acc_approve']]);
        $this->middleware('permission:PT-Accounting-Reject-Transaction', ['only' => ['accreject']]);
        $this->middleware('permission:PT-Approve-Transaction', ['only' => ['approve', 'debugApprovalWorkflow', 'testApprovalWorkflow']]);
        $this->middleware('permission:PT-Mark-Transaction-Paid', ['only' => ['markAsPaid']]);
        $this->middleware('permission:PT-Reject-Transaction', ['only' => ['reject']]);

        $this->middleware('auth');
        $this->middleware('permission:patent.transactions.delete', ['only' => ['destroy']]);
    }



    /**
     * Display a listing of transactions for a specific patent.
     */
    public function index(Request $request, $patentId)
    {
        $patent = $this->transactionService->findPatent($patentId);

        $filters = $this->filledFilters($request, ['status', 'country', 'search', 'date_from', 'date_to', 'country_detail_id']);

        $transactions = $this->transactionService->listForPatent($patentId, $filters);

        return view('patent::transactions.index', compact('patent', 'transactions'));
    }

    /**
     * Show the form for creating a new transaction.
     */
    public function create(Request $request, $patentId)
    {
        $patent = $this->transactionService->findPatent($patentId);

        // Check if user is PT Manager or System Admin (for client/sub-application assignment)
        $user = Auth::user();
        $isPTManager = Auth::check() && ($user->hasRole('PT Manager') || $user->hasRole('PT Manger') || $user->hasRole('system_admin') || $user->hasRole('System Admin') || $user->role_id == 1);

        // Get all filing_no from subrequests (country details) for this patent with full details for syncing
        $filingNumbers = $this->transactionService->filingNumbers($patent);

        // Prepare AIPT references (for now, just the main patent's AIPT ref, but structured for syncing)
        $aiptReferences = collect([[
            'aipt_ref' => $patent->aipt_ref ?? '',
            'filing_no' => null, // Will be populated from sub-applications
            'country_name' => null
        ]]);

        // Pre-fill from query parameters
        $prefilled = [
            'transaction_type_id' => $request->get('type'),
            'country' => $request->get('country'),
            'filing_no' => $request->get('filing_no'),
            'country_detail_id' => $request->get('country_detail_id'),
        ];

        // + transactionTypes, countries, clients, subApplications
        return view('patent::transactions.create', compact(
            'patent',
            'filingNumbers',
            'aiptReferences',
            'prefilled',
            'isPTManager'
        ) + $this->transactionService->formOptions($patentId));
    }

    /**
     * Store a newly created transaction.
     */
    public function store(Request $request, $patentId)
    {
        $patent = $this->transactionService->findPatent($patentId);

        // Check if user is PT Manager or System Admin (for client/sub-application assignment)
        $user = Auth::user();
        $isPTManager = Auth::check() && ($user->hasRole('PT Manager') || $user->hasRole('PT Manger') || $user->hasRole('system_admin') || $user->hasRole('System Admin') || $user->role_id == 1);
        $hasTargetColumns = $this->transactionService->hasTargetColumns();

        // Resolve AIPT reference when empty/N/A: prefer country detail (sub-application), then patent (common fix for pt_transactions)
        $aiptRef = $request->input('aipt_ref');
        if ($aiptRef === null || $aiptRef === '' || $aiptRef === 'N/A') {
            $aiptRef = $this->transactionService->fallbackAiptRef($patent, $request->country_detail_id);
            $request->merge(['aipt_ref' => $aiptRef]);
        }

        $validationRules = [

            'transaction_type_id' => [
                'required',
                'exists:actions_type_transactions,id',
                Rule::unique('pt_transactions', 'transaction_type_id')
                    ->where(function ($query) use ($request) {
                        return $query
                            ->where('aipt_ref', $request->aipt_ref)
                            ->when($request->country_detail_id, function ($q) use ($request) {
                                $q->where('country_detail_id', $request->country_detail_id);
                            }, function ($q) {
                                $q->whereNull('country_detail_id');
                            })
                            ->when($request->country, function ($q) use ($request) {
                                $q->where('country', $request->country);
                            }, function ($q) {
                                $q->whereNull('country');
                            });
                    }),
            ],

            'aipt_ref' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'exchange_rate' => 'nullable|numeric|min:0',
            'transaction_date' => 'nullable|date',
            'deadline' => 'nullable|date',
            'bill_deadline' => 'nullable|date',
            'description' => 'nullable|string',
            'payment_method' => 'nullable|string|max:255',
            'transaction_reference' => 'nullable|string|max:255',
            'invoice_no' => 'nullable|string|max:255',
            'stages' => 'nullable|array',
            'role_ranks' => 'nullable|array',
        ];
        $validationRules['country_detail_id'] = 'nullable|exists:pt_country_details_tkts,id';
        if ($hasTargetColumns) {
            $validationRules['target_type'] = 'nullable|in:clients,associates';
            $validationRules['target_id'] = 'nullable|integer';
        }

        $validated = $request->validate($validationRules);

        // Verify country_detail_id belongs to this patent
        if ($request->country_detail_id && ! $this->transactionService->countryDetailBelongsToPatent($patentId, $request->country_detail_id)) {
            return back()
                ->withInput()
                ->with('error', 'Invalid sub-application for this patent.');
        }

        // Verify client belongs to this patent (if target_type is clients and target_id is provided)
        if ($hasTargetColumns && $request->target_type === 'clients' && !empty($request->target_id)
            && ! $this->transactionService->clientBelongsToPatent($patentId, $request->target_id)) {
            return back()
                ->withInput()
                ->with('error', 'Selected client is not associated with this application.');
        }

        // the transaction and the patent totals — one transaction
        $result = $this->transactionService->create($patent, $validated, $user);

        if (! $result['success']) {
            return back()
                ->withInput()
                ->with('error', 'Failed to create transaction: ' . $result['error']);
        }

        return redirect()
            ->route('patent.transactions.index', $patentId)
            ->with('success', 'Transaction created successfully.');
    }

    /**
     * Display the specified transaction.
     */
    public function show($patentId, $transactionId)
    {
        $patent = $this->transactionService->findPatent($patentId);
        $transaction = $this->transactionService->findWithDetails($transactionId);

        // + client, associate, subApplication, allClients, allSubApplications, audits
        return view('patent::transactions.show', compact(
            'patent',
            'transaction'
        ) + $this->transactionService->showData($patentId, $transaction));
    }

    /**
     * Update the client assigned to a transaction via AJAX.
     */
    public function updateClient(Request $request, $patentId, $transactionId)
    {
        $transaction = $this->transactionService->find($transactionId);

        // Check permissions: only PT Manager or System Admin can update client
        $user = Auth::user();
        $isPTManager = Auth::check() && $user->can('pt-transaction-edit-client');
        if (!$isPTManager) {
            return response()->json([
                'success' => false,
                'message' => 'You do not have permission to update the client for this transaction.'
            ], 403);
        }

        $request->validate([
            'client_id' => 'nullable|integer|exists:pt_clients,id',
        ]);

        $clientId = $request->input('client_id');

        if (! $this->transactionService->hasTargetColumns()) {
            return response()->json([
                'success' => false,
                'message' => 'Client assignment columns are missing. Please run the latest patent transactions migrations to restore target_type and target_id.'
            ], 422);
        }

        // Verify that the selected client is linked to this patent application
        if ($clientId && ! $this->transactionService->clientBelongsToPatent($patentId, $clientId)) {
            return response()->json([
                'success' => false,
                'message' => 'Selected client is not associated with this application.'
            ], 422);
        }

        $client = $this->transactionService->assignClient($transaction, $clientId);

        return response()->json([
            'success' => true,
            'message' => $client ? 'Client updated successfully.' : 'Client assignment cleared.',
            'client' => $client,
        ]);
    }

    /**
     * Show the form for editing the specified transaction.
     */
    public function edit($patentId, $transactionId)
    {
        \Log::info('Patent Transaction Edit Method Called', [
            'patent_id' => $patentId,
            'transaction_id' => $transactionId
        ]);

        $patent = $this->transactionService->findPatent($patentId);
        $transaction = $this->transactionService->find($transactionId);

        // Check if user is PT Manager or System Admin (for client/sub-application assignment)
        $user = Auth::user();
        $isPTManager = Auth::check() && ($user->hasRole('PT Manager') || $user->hasRole('PT Manger') || $user->hasRole('system_admin') || $user->hasRole('System Admin') || $user->role_id == 1);

        // Build approval sequence for the transaction
        $user = auth()->user();
        $authRoleId = $user->role_id;

        $approval = $this->transactionService->approvalSequence($transaction, $authRoleId);
        $rolesData = $approval['rolesData'];
        $approvalSequence = $approval['sequence'];
        $currentStepIndex = $approval['currentStepIndex'];
        $authIndex = $approval['authIndex'];

        // Attach computed approval sequence data to the transaction
        $transaction->approval_sequence = $approvalSequence;
        $transaction->approval_index = $currentStepIndex;

        // Force the approval sequence to be available
        $transaction->setAttribute('approval_sequence', $approvalSequence);
        $transaction->setAttribute('approval_index', $currentStepIndex);

        // Debug logging
        \Log::info('Patent Transaction Edit Debug', [
            'transaction_id' => $transactionId,
            'user_role_id' => $authRoleId,
            'roles_data' => $rolesData,
            'approval_sequence' => $approvalSequence,
            'current_step_index' => $currentStepIndex,
            'auth_index' => $authIndex,
            'role_ranks_raw' => $transaction->role_ranks,
            'role_ranks_type' => gettype($transaction->role_ranks)
        ]);

        // Additional debug for troubleshooting
        \Log::info('Patent Transaction Approval Sequence Debug', [
            'transaction_id' => $transactionId,
            'approval_sequence_count' => count($approvalSequence),
            'approval_sequence_empty' => empty($approvalSequence),
            'approval_index' => $currentStepIndex,
            'transaction_approval_sequence' => $transaction->approval_sequence ?? 'NOT_SET'
        ]);

        // Get transaction comments
        $transactionComments = $this->transactionService->privateComments($transactionId, $user->department_id);
        $publictransactionComments = $this->transactionService->publicComments($transactionId);

        // Load audits only if the audits table exists (backward compatible)
        $audits = $this->transactionService->audits($transactionId);

        // + transactionTypes, countries, clients, subApplications
        return view('patent::transactions.edit', compact(
            'patent',
            'transaction',
            'transactionComments',
            'publictransactionComments',
            'isPTManager',
            'audits'
        ) + $this->transactionService->formOptions($patentId));
    }

    /**
     * Update the specified transaction.
     */
    public function update(Request $request, $patentId, $transactionId)
    {
        $patent = $this->transactionService->findPatent($patentId);
        $transaction = $this->transactionService->find($transactionId);

        // Check if user is PT Manager or System Admin (for client/sub-application assignment)
        $user = Auth::user();
        $isPTManager = Auth::check() && ($user->hasRole('PT Manager') || $user->hasRole('PT Manger') || $user->hasRole('system_admin') || $user->hasRole('System Admin') || $user->role_id == 1);
        $hasTargetColumns = $this->transactionService->hasTargetColumns();

        // Resolve AIPT reference when empty/N/A: prefer country detail (sub-application), then patent (same as store and model accessor)
        $aiptRef = $request->aipt_ref;
        if ($aiptRef === null || $aiptRef === '' || $aiptRef === 'N/A') {
            $aiptRef = $this->transactionService->fallbackAiptRef($patent, $request->country_detail_id ?? $transaction->country_detail_id);
            $request->merge(['aipt_ref' => $aiptRef]);
        }

        $validationRules = [

            'transaction_type_id' => [ 'required'],
            'aipt_ref' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:255',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'exchange_rate' => 'required|numeric|min:0',
            'transaction_date' => 'nullable|date',
            'deadline' => 'nullable|date',
            'bill_deadline' => 'nullable|date',
            'description' => 'nullable|string',
            'payment_method' => 'nullable|string|max:255',
            'transaction_reference' => 'nullable|string|max:255',
            'invoice_no' => 'nullable|string|max:255',
              'pto_invoice_no' => 'nullable|string|max:255',
            
            'status' => 'required|in:pending,approved,rejected,paid,cancelled',
            'bill_status' => 'required|in:not_billed,billed,partial_paid,paid',
            'stages' => 'nullable|array',
            'role_ranks' => 'nullable|array',
            'decision' => 'nullable|string|in:approve,reject',
            'approval_note' => 'nullable|string',
            'rejection_reason' => 'nullable|string',
        ];

        $validationRules['country_detail_id'] = 'nullable|exists:pt_country_details_tkts,id';
        if ($hasTargetColumns) {
            $validationRules['target_type'] = 'nullable|in:clients,associates';
            $validationRules['target_id'] = 'nullable|integer';
        }

        $validated = $request->validate($validationRules);

        // Verify country_detail_id belongs to this patent
        if ($request->country_detail_id && ! $this->transactionService->countryDetailBelongsToPatent($patentId, $request->country_detail_id)) {
            return back()
                ->withInput()
                ->with('error', 'Invalid sub-application for this patent.');
        }

        // Verify client belongs to this patent (if target_type is clients and target_id is provided)
        if ($hasTargetColumns && $request->target_type === 'clients' && !empty($request->target_id)
            && ! $this->transactionService->clientBelongsToPatent($patentId, $request->target_id)) {
            return back()
                ->withInput()
                ->with('error', 'Selected client is not associated with this application.');
        }

        // decision (approve|reject) updates the user's role in role_ranks and adds a public comment
        $decision = $request->only(['decision', 'approval_note', 'rejection_reason', 'role_ranks']);

        // preparation, then the update and the patent totals — one transaction
        $result = $this->transactionService->update($patent, $transaction, $validated, $decision, $user);

        if (! $result['success']) {
            return back()
                ->withInput()
                ->with('error', 'Failed to update transaction: ' . $result['error']);
        }

        return redirect()
            ->route('patent.transactions.index', $patentId)
            ->with('success', 'Transaction updated successfully.');
    }

    /**
     * Remove the specified transaction.
     */
    public function destroy($patentId, $transactionId)
    {
        $patent = $this->transactionService->findPatent($patentId);
        $transaction = $this->transactionService->find($transactionId);

        $result = $this->transactionService->delete($patent, $transaction);

        if (! $result['success']) {
            return back()
                ->with('error', 'Failed to delete transaction: ' . $result['error']);
        }

        return redirect()
            ->route('patent.transactions.index', $patentId)
            ->with('success', 'Transaction deleted successfully.');
    }

    /**
     * Approve a transaction.
     */
    public function approve($patentId, $transactionId)
    {
        // Check if user has PT Manager or System Admin role
        if (!Auth::check() || !Auth::user()->can('PT-Approve-Transaction')) {
            return back()->with('error', 'You do not have permission to approve transactions.');
        }

        $transaction = $this->transactionService->find($transactionId);

        $result = $this->transactionService->approve($transaction, Auth::user());

        if (! $result['success']) {
            return back()->with('error', 'Failed to approve transaction: ' . $result['error']);
        }

        return back()->with('success', 'Transaction approved successfully.');
    }

    /**
     * Reject a transaction.
     */
    public function reject($patentId, $transactionId)
    {
        // Check if user has PT Manager or System Admin role
        if (!Auth::check() || !Auth::user()->can('PT-Reject-Transaction')) {
            return back()->with('error', 'You do not have permission to reject transactions.');
        }

        $transaction = $this->transactionService->find($transactionId);

        $result = $this->transactionService->reject($transaction);

        if (! $result['success']) {
            return back()->with('error', 'Failed to reject transaction: ' . $result['error']);
        }

        return back()->with('success', 'Transaction rejected successfully.');
    }

    /**
     * Mark transaction as paid.
     */
    public function markAsPaid($patentId, $transactionId)
    {
        // Check if user has PT Manager or System Admin role
        $user = Auth::user();
        if (!Auth::check() || (!$user->hasRole('PT Manager') && !$user->hasRole('PT Manger') && !$user->hasRole('system_admin') && !$user->hasRole('System Admin') && $user->role_id != 1)) {
            return back()->with('error', 'You do not have permission to mark transactions as paid. Only PT Manager and System Admin can perform this action.');
        }

        $transaction = $this->transactionService->find($transactionId);

        // status + patent totals — one transaction
        $result = $this->transactionService->markAsPaid($transaction);

        if (! $result['success']) {
            return back()->with('error', 'Failed to mark transaction as paid: ' . $result['error']);
        }

        return back()->with('success', 'Transaction marked as paid successfully.');
    }

    /**
     * Fetch current currency exchange rates.
     */
    public function fetchCurrencies()
    {
        $result = $this->transactionService->fetchCurrencies();

        if (isset($result['error'])) {
            return response()->json([
                'error' => 'Server error',
                'message' => $result['error']
            ], 500);
        }

        if (! $result['success']) {
            return response()->json([
                'error' => 'Failed to fetch rates',
                'details' => $result['details']
            ], 500);
        }

        return response()->json([
            'success' => true,
            'base' => 'USD',
            'rates' => $result['rates']
        ]);
    }

    /**
     * Get exchange rate for a specific currency.
     */
    public function getExchangeRate(Request $request)
    {
        $currency = $request->get('currency', 'USD');

        if ($currency === 'USD') {
            return response()->json([
                'success' => true,
                'rate' => 1.0,
                'currency' => 'USD'
            ]);
        }

        $result = $this->transactionService->exchangeRate($currency);

        if (isset($result['error'])) {
            return response()->json([
                'error' => 'Server error',
                'message' => $result['error']
            ], 500);
        }

        if (! $result['success']) {
            return response()->json([
                'error' => 'Currency not found',
                'currency' => $currency
            ], 404);
        }

        return response()->json([
            'success' => true,
            'rate' => $result['rate'],
            'currency' => $currency
        ]);
    }

    /**
     * Get all available currencies with their names.
     */
    public function getAvailableCurrencies()
    {
        $currencies = [
            'USD' => 'US Dollar',
            'EUR' => 'Euro',
            'GBP' => 'British Pound',
            'EGP' => 'Egyptian Pound',
            'AED' => 'UAE Dirham',
            'SAR' => 'Saudi Riyal',
            'KWD' => 'Kuwaiti Dinar',
            'QAR' => 'Qatari Riyal',
            'BHD' => 'Bahraini Dinar',
            'OMR' => 'Omani Rial',
            'JOD' => 'Jordanian Dinar',
            'LBP' => 'Lebanese Pound',
            'JPY' => 'Japanese Yen',
            'CNY' => 'Chinese Yuan',
            'INR' => 'Indian Rupee',
            'CAD' => 'Canadian Dollar',
            'AUD' => 'Australian Dollar',
            'CHF' => 'Swiss Franc',
            'SEK' => 'Swedish Krona',
            'NOK' => 'Norwegian Krone',
            'DKK' => 'Danish Krone',
            'PLN' => 'Polish Zloty',
            'CZK' => 'Czech Koruna',
            'HUF' => 'Hungarian Forint',
            'RUB' => 'Russian Ruble',
            'TRY' => 'Turkish Lira',
            'ZAR' => 'South African Rand',
            'BRL' => 'Brazilian Real',
            'MXN' => 'Mexican Peso',
            'KRW' => 'South Korean Won',
            'SGD' => 'Singapore Dollar',
            'HKD' => 'Hong Kong Dollar',
            'NZD' => 'New Zealand Dollar',
            'THB' => 'Thai Baht',
            'MYR' => 'Malaysian Ringgit',
            'IDR' => 'Indonesian Rupiah',
            'PHP' => 'Philippine Peso',
            'VND' => 'Vietnamese Dong'
        ];

        return response()->json([
            'success' => true,
            'currencies' => $currencies
        ]);
    }

    /**
     * Get transactions pending approval for the current user's role.
     */
    public function getPendingTransactionsForRole(Request $request)
    {
        $user = auth()->user();
        $roleId = $user->role_id;

        $transactions = $this->transactionService->pendingForRole(
            $roleId,
            $this->filledFilters($request, ['search', 'status', 'country'])
        );

        return view('patent::transactions.pending-for-role', compact('transactions'));
    }

    /**
     * Get transactions waiting for other roles to approve.
     */
    public function getWaitingTransactions(Request $request)
    {
        $user = auth()->user();
        $roleId = $user->role_id;

        $transactions = $this->transactionService->waitingForRole(
            $roleId,
            $this->filledFilters($request, ['search', 'status', 'country'])
        );

        return view('patent::transactions.waiting', compact('transactions'));
    }

    /**
     * Get role-based dashboard for patent transactions.
     */
    public function getRoleDashboard(Request $request)
    {
        $user = auth()->user();
        $roleId = $user->role_id;

        // pendingCount, waitingCount, completedCount, overdueCount, recentTransactions
        return view('patent::transactions.role-dashboard', $this->transactionService->roleDashboard($roleId));
    }

    /**
     * Test method to debug approval workflow
     */
    public function testApprovalWorkflow($patentId, $transactionId)
    {
        $transaction = $this->transactionService->find($transactionId);
        $user = auth()->user();

        $debug = [
            'transaction_id' => $transactionId,
            'user_role_id' => $user->role_id,
            'role_ranks_raw' => $transaction->role_ranks,
            'role_ranks_type' => gettype($transaction->role_ranks),
            'role_ranks_decoded' => is_array($transaction->role_ranks) ? $transaction->role_ranks : json_decode($transaction->role_ranks, true),
        ];

        return response()->json($debug);
    }

    /**
     * Debug method to show approval workflow in HTML
     */
    public function debugApprovalWorkflow($patentId, $transactionId)
    {
        $transaction = $this->transactionService->find($transactionId);
        $user = auth()->user();

        $approval = $this->transactionService->approvalSequence($transaction, $user->role_id);

        // Attach computed approval sequence data to the transaction
        $transaction->approval_sequence = $approval['sequence'];
        $transaction->approval_index = $approval['currentStepIndex'];

        return view('patent::transactions.debug-approval', compact('transaction', 'patentId', 'transactionId'));
    }


    public function acc_approve($patentId, $transactionId)
    {
        // Check if user has PT Manager or System Admin role
        $user = Auth::user();
        if (!Auth::check() || !$user->hasRole('Accounting Manager') &&(!$user->hasRole('Accountant') && !$user->hasRole('Accounting') && !$user->hasRole('system_admin') && !$user->hasRole('System Admin') && $user->role_id != 1)) {
            return back()->with('error', 'You do not have permission to approve transactions. Only PT Manager and System Admin can perform this action.');
        }

        $transaction = $this->transactionService->find($transactionId);

        $result = $this->transactionService->accountingApprove($transaction, $user);

        if (! $result['success']) {
            return back()->with('error', 'Failed to approve transaction: ' . $result['error']);
        }

        return back()->with('success', 'Transaction approved successfully.');
    }

    public function acc_reject($patentId, $transactionId)
    {
        // Check if user has PT Manager or System Admin role
        $user = Auth::user();
        if (!Auth::check() || !$user->hasRole('Accounting Manager') &&(!$user->hasRole('Accountant') && !$user->hasRole('Accounting') && !$user->hasRole('system_admin') && !$user->hasRole('System Admin') && $user->role_id != 1)) {
            return back()->with('error', 'You do not have permission to approve transactions. Only PT Manager and System Admin can perform this action.');
        }

        $transaction = $this->transactionService->find($transactionId);

        $result = $this->transactionService->accountingReject($transaction);

        if (! $result['success']) {
            return back()->with('error', 'Failed to reject transaction: ' . $result['error']);
        }

        return back()->with('success', 'Transaction rejected successfully.');
    }

    /**
     * Only the filled values of $keys, like $request->filled() did.
     */
    private function filledFilters(Request $request, array $keys): array
    {
        return array_filter($request->only($keys), fn ($value) => filled($value));
    }
}
