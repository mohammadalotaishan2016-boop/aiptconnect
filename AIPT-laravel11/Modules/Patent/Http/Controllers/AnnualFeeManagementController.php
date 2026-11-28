<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Modules\Patent\Services\AnnualFeeManagementService;
use Modules\Patent\Services\AnnualFeeYearGenerator;
use Modules\Patent\Support\OfficialFeeDueDateCalculator;
use Modules\Patent\Exports\AnnualFeesSheetExport;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Carbon\Carbon;

/**
 * Annual Fee Management Controller
 *
 * Production-ready controller for managing patent annual fees
 * with comprehensive features including:
 * - Dashboard with statistics
 * - Client confirmation workflow
 * - Payment processing
 * - Transaction integration
 * - Reports and export
 */
class AnnualFeeManagementController extends Controller
{
    /** Request fields store() hands to the service. */
    private const STORE_FIELDS = [
        'patent_id', 'country_id', 'country_detail_id', 'fee_year', 'due_date', 'grace_period_end',
        'official_fee', 'agent_fee', 'service_fee', 'late_fees', 'total_amount_due', 'currency',
        'notes', 'filing_no', 'filing_date', 'status',
    ];

    /** Request fields bulkStore() hands to the service. */
    private const BULK_STORE_FIELDS = [
        'patent_id', 'country_id', 'country_detail_id', 'start_year', 'count', 'due_date_base', 'grace_period_end',
        'currency', 'official_fee', 'agent_fee', 'service_fee', 'fees', 'notes', 'filing_no', 'filing_date', 'status',
    ];

    protected AnnualFeeManagementService $service;

    public function __construct(AnnualFeeManagementService $service)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-annual-fees-list', ['only' => ['dashboard', 'clientConfirmation', 'index', 'getPortfolioProbability', 'probabilityAnalytics', 'reports', 'getStatistics', 'yearGenerationPreview', 'show']]);
        $this->middleware('permission:patents-annual-fees-create', ['only' => ['store', 'bulkStore', 'create', 'createTransaction']]);
        $this->middleware('permission:patents-annual-fees-edit', ['only' => ['bulkAction', 'calculateFeesPreview', 'generateDeadlines', 'updateOverdueStatuses', 'yearGenerationExecute', 'update', 'edit', 'recordPayment', 'paymentWorkflow', 'getPaymentProbability', 'processConfirmation', 'sendConfirmationRequest', 'toggleClosed']]);
        $this->middleware('permission:patents-annual-fees-export', ['only' => ['export', 'exportDeadlines']]);
        $this->middleware('permission:patents-annual-fees-delete', ['only' => ['destroy']]);

        $this->service = $service;
        $this->middleware('auth');
    }

    /**
     * Dashboard - Main annual fees management view
     */
    public function dashboard(Request $request)
    {
        $filters = $this->extractFilters($request);

        $stats = $this->service->getDashboardStatistics($filters);
        $deadlines = $this->service->getDeadlinesList($filters, 10);

        // Get filter options
        $countries = $this->service->getCountries();
        $clients = $this->service->getClients();
        $feeYears = $this->service->getFeeYears();

        // Get recent activity from history table
        $recentActivity = $this->service->getRecentActivity();

        $statuses = \Modules\Patent\Services\AnnualFeeManagementService::statusLabels();

        $confirmationStatuses = [
            'pending' => 'Pending',
            'sent' => 'Sent',
            'confirmed' => 'Confirmed',
            'declined' => 'Declined',
            'paid_by_third_party' => 'Paid by a Third Party',
            'no_response' => 'No Response',
            'escalated' => 'Escalated',
        ];

        $priorities = [
            'critical' => 'Critical (Overdue/≤7 days)',
            'high' => 'High (≤30 days)',
            'medium' => 'Medium (≤90 days)',
            'low' => 'Low (>90 days)',
        ];

        return view('patent::annual_fees.management.dashboard', compact(
            'stats',
            'deadlines',
            'countries',
            'clients',
            'feeYears',
            'statuses',
            'confirmationStatuses',
            'priorities',
            'filters',
            'recentActivity'
        ));
    }

    /**
     * List all annual fee deadlines with advanced filtering
     */
    public function index(Request $request)
    {
        $filters = $this->extractFilters($request);

        // Keep the active filters in the pagination links
        $deadlines = $this->service->getDeadlinesList($filters, 25)->withQueryString();
        $stats = $this->service->getDashboardStatistics($filters);

        // Client confirmation workflow stage per row (one query for the whole page)
        $this->service->attachWorkflowStages($deadlines);
        $workflowStages = AnnualFeeManagementService::paymentWorkflowStages();

        // Get filter options
        $countries = $this->service->getCountries();
        $clients = $this->service->getClients();
        $annuityYears = $this->service->getFeeYears();
        $dueYears = $this->service->getDueYears();

        $statuses = \Modules\Patent\Services\AnnualFeeManagementService::statusLabels();

        $confirmationStatuses = [
            'pending' => 'Pending',
            'sent' => 'Sent',
            'confirmed' => 'Confirmed',
            'declined' => 'Declined',
            'paid_by_third_party' => 'Paid by a Third Party',
            'no_response' => 'No Response',
            'escalated' => 'Escalated',
        ];

        return view('patent::annual_fees.management.index', compact(
            'deadlines',
            'stats',
            'countries',
            'clients',
            'annuityYears',
            'dueYears',
            'statuses',
            'confirmationStatuses',
            'workflowStages',
            'filters'
        ));
    }

    /**
     * Show single deadline details
     */
    public function show(int $id)
    {
        $deadline = $this->service->getDeadlineDetails($id);

        if (!$deadline) {
            return redirect()->route('patent.annual-fees-management.index')
                ->with('error', 'Annual fee deadline not found.');
        }

        // Get payment history and attach to deadline object
        $deadline->payments = $this->service->getPayments($id);

        // Get payment methods for the payment form
        $paymentMethods = [
            'bank_transfer' => 'Bank Transfer',
            'credit_card' => 'Credit Card',
            'debit_card' => 'Debit Card',
            'wire_transfer' => 'Wire Transfer',
            'check' => 'Check',
            'cash' => 'Cash',
            'online_payment' => 'Online Payment',
        ];

        $currencies = ['USD', 'EUR', 'GBP', 'JPY', 'SAR', 'AED', 'CAD', 'AUD', 'CHF', 'CNY'];

        $workflow = $this->service->getPaymentWorkflow($id);

        return view('patent::annual_fees.management.show', compact(
            'deadline',
            'paymentMethods',
            'currencies',
            'workflow'
        ));
    }

    /**
     * Create new annual fee deadline form
     */
    public function create(Request $request)
    {
        // Get country details with filing_no for patents
        $countryDetails = $this->service->getActiveCountryDetails();

        $countries = $this->service->getCountries();
        $currencies = ['USD', 'EUR', 'GBP', 'JPY', 'SAR', 'AED', 'CAD', 'AUD', 'CHF', 'CNY', 'SDG'];

        // Pre-fill from query parameters
        $selectedCountryDetailId = $request->query('country_detail_id');
        $selectedCountryId = $request->query('country_id');

        return view('patent::annual_fees.management.create', compact(
            'countryDetails',
            'countries',
            'currencies',
            'selectedCountryDetailId',
            'selectedCountryId'
        ));
    }

    /**
     * Store new annual fee deadline
     */
    public function store(Request $request)
    {
        $isAjax = $request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json';

        $rules = [
            'patent_id' => 'required|exists:pt_patent_tkts,id',
            'country_id' => 'required|exists:pt_countries,id',
            'fee_year' => 'required|integer|min:1|max:25',
            'due_date' => 'required|date',
            'currency' => 'required|string|max:3',
        ];

        // Make official_fee optional for quick add, default to 0
        if ($request->has('official_fee') && $request->official_fee !== null) {
            $rules['official_fee'] = 'numeric|min:0';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed: ' . $validator->errors()->first(),
                    'errors' => $validator->errors()
                ], 422);
            }
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->service->store($request->only(self::STORE_FIELDS));

        if (($result['reason'] ?? null) === 'duplicate') {
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => 'An annual fee deadline already exists for this patent, country, and fee year.'
                ], 409);
            }
            return redirect()->back()
                ->with('error', 'An annual fee deadline already exists for this patent, country, and fee year.')
                ->withInput();
        }

        if (! $result['success']) {
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error creating annual fee deadline: ' . $result['error']
                ], 500);
            }
            return redirect()->back()
                ->with('error', 'Error creating annual fee deadline: ' . $result['error'])
                ->withInput();
        }

        $deadlineId = $result['id'];

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'id' => $deadlineId,
                'message' => 'Annual fee deadline created successfully.'
            ]);
        }

        return redirect()->route('patent.annual-fees-management.show', $deadlineId)
            ->with('success', 'Annual fee deadline created successfully.');
    }

    /**
     * Bulk store annual fees - Create multiple annual fees starting from a year
     */
    public function bulkStore(Request $request)
    {
        $isAjax = $request->ajax() || $request->wantsJson() || $request->header('Accept') === 'application/json';

        $rules = [
            'patent_id' => 'required|exists:pt_patent_tkts,id',
            'country_id' => 'required|exists:pt_countries,id',
            'start_year' => 'required|integer|min:1|max:25',
            'count' => 'required|integer|min:1|max:20',
            'due_date_base' => 'nullable|date', // optional legacy fallback; prefer per-year due_date from official rules
            'currency' => 'required|string|max:3',
            'fees' => 'nullable|array|min:1|max:20',
            'fees.*.fee_year' => 'required_with:fees|integer|min:1|max:25',
            'fees.*.official_fee' => 'nullable|numeric|min:0',
            'fees.*.service_fee' => 'nullable|numeric|min:0',
            'fees.*.due_date' => 'nullable|date',
            'fees.*.late_fees' => 'nullable|numeric|min:0',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed: ' . $validator->errors()->first(),
                    'errors' => $validator->errors()
                ], 422);
            }
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->service->bulkStore($request->only(self::BULK_STORE_FIELDS));

        if (! $result['success']) {
            if ($isAjax) {
                return response()->json([
                    'success' => false,
                    'message' => 'Error creating annual fee deadlines: ' . $result['error']
                ], 500);
            }
            return redirect()->back()
                ->with('error', 'Error creating annual fee deadlines: ' . $result['error'])
                ->withInput();
        }

        $created = $result['created'];
        $skipped = $result['skipped'];
        $errors = $result['errors'];

        $message = "Successfully created " . count($created) . " annual fee(s).";
        if (count($skipped) > 0) {
            $message .= " Skipped " . count($skipped) . " existing fee(s) (Years: " . implode(', ', $skipped) . ").";
        }
        if (count($errors) > 0) {
            $message .= " Errors: " . implode('; ', $errors);
        }

        if ($isAjax) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'created' => $created,
                'skipped' => $skipped,
                'errors' => $errors,
                'created_count' => count($created),
                'skipped_count' => count($skipped),
                'error_count' => count($errors)
            ]);
        }

        return redirect()->back()
            ->with('success', $message)
            ->with('created_fees', $created);
    }

    /**
     * Edit annual fee deadline form
     */
    public function edit(int $id)
    {
        $deadline = $this->service->getDeadlineDetails($id);

        if (!$deadline) {
            return redirect()->route('patent.annual-fees-management.index')
                ->with('error', 'Annual fee deadline not found.');
        }

        $countries = $this->service->getCountries();
        $currencies = ['USD', 'EUR', 'GBP', 'JPY', 'SAR', 'AED', 'CAD', 'AUD', 'CHF', 'CNY', 'SDG'];

        $statuses = \Modules\Patent\Services\AnnualFeeManagementService::statusLabels();

        return view('patent::annual_fees.management.edit', compact(
            'deadline',
            'countries',
            'currencies',
            'statuses'
        ));
    }

    /**
     * Update annual fee deadline
     */
    public function update(Request $request, int $id)
    {
        $statusKeys = implode(',', array_keys(\Modules\Patent\Services\AnnualFeeManagementService::statusLabels()));
        $validator = Validator::make($request->all(), [
            'fee_year' => 'required|integer|min:1|max:25',
            'due_date' => 'required|date',
            'official_fee' => 'required|numeric|min:0',
            'agent_fee' => 'nullable|numeric|min:0',
            'service_fee' => 'nullable|numeric|min:0',
            'surcharge' => 'nullable|numeric|min:0',
            'late_fees' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'currency' => 'required|string|size:3',
            'status' => 'required|in:' . $statusKeys,
            'notes' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->service->tryUpdateDeadline($id, [
            'fee_year' => $request->fee_year,
            'due_date' => $request->due_date,
            'grace_period_end' => $request->grace_period_end,
            'official_fee' => $request->official_fee,
            'agent_fee' => $request->agent_fee ?? 0,
            'service_fee' => $request->service_fee ?? 0,
            'surcharge' => $request->surcharge ?? 0,
            'late_fees' => $request->late_fees ?? 0,
            'discount_amount' => $request->discount_amount ?? 0,
            'discount_reason' => $request->discount_reason,
            'currency' => strtoupper($request->currency),
            'status' => $request->status,
            'notes' => $request->notes,
        ]);

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error updating annual fee deadline: ' . $result['error'])
                ->withInput();
        }

        if ($result['updated']) {
            return redirect()->route('patent.annual-fees-management.show', $id)
                ->with('success', 'Annual fee deadline updated successfully.');
        }

        return redirect()->back()
            ->with('error', 'No changes were made.')
            ->withInput();
    }

    /**
     * Delete annual fee deadline
     */
    public function destroy(int $id)
    {
        $result = $this->service->destroy($id);

        if (($result['reason'] ?? null) === 'not_found') {
            return redirect()->route('patent.annual-fees-management.index')
                ->with('error', 'Annual fee deadline not found.');
        }

        // Don't allow deletion of settled deadlines
        if (($result['reason'] ?? null) === 'paid') {
            return redirect()->back()
                ->with('error', 'Cannot delete a paid annual fee deadline.');
        }

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error deleting annual fee deadline: ' . $result['error']);
        }

        return redirect()->route('patent.annual-fees-management.index')
            ->with('success', 'Annual fee deadline deleted successfully.');
    }

    /**
     * Client Confirmation Workflow
     */
    public function clientConfirmation(Request $request)
    {
        $filters = $this->extractFilters($request);

        // For pending/awaiting - only show non-paid deadlines
        $pendingFilters = array_merge($filters, ['statuses' => ['pending', 'overdue']]);

        // Get deadlines needing confirmation (only non-paid)
        $pendingConfirmation = $this->service->getDeadlinesList(
            array_merge($pendingFilters, ['client_confirmation_status' => 'pending']),
            10
        );

        $awaitingResponse = $this->service->getDeadlinesList(
            array_merge($pendingFilters, ['client_confirmation_status' => 'sent']),
            10
        );

        // For confirmed/declined - show ALL deadlines regardless of payment status
        $confirmed = $this->service->getDeadlinesList(
            array_merge($filters, ['client_confirmation_status' => 'confirmed']),
            10
        );

        $declined = $this->service->getDeadlinesList(
            array_merge($filters, ['client_confirmation_status' => 'declined']),
            10
        );

        // Get stats for all deadlines (not filtered by payment status)
        $stats = $this->service->getDashboardStatistics($filters);

        $countries = $this->service->getCountries();

        return view('patent::annual_fees.management.client_confirmation', compact(
            'pendingConfirmation',
            'awaitingResponse',
            'confirmed',
            'declined',
            'stats',
            'countries',
            'filters'
        ));
    }

    /**
     * Send confirmation request (AJAX)
     */
    public function sendConfirmationRequest(Request $request, int $id): JsonResponse
    {
        $result = $this->service->trySendConfirmationRequest($id);

        if (($result['reason'] ?? null) === 'not_found') {
            return response()->json([
                'success' => false,
                'message' => 'Deadline not found.',
            ], 404);
        }

        // Check if client email exists
        if (($result['reason'] ?? null) === 'no_email') {
            $deadline = $result['deadline'];
            $clientInfo = $deadline->client_names ? "Client: {$deadline->client_names}" : "No client assigned";
            return response()->json([
                'success' => false,
                'message' => "Cannot send confirmation email. {$clientInfo} - but no email address is on file. Please update the client's email in the Clients section first.",
                'client_names' => $deadline->client_names,
                'patent_ref' => $deadline->aipt_ref,
            ], 400);
        }

        if (isset($result['error'])) {
            return response()->json([
                'success' => false,
                'message' => 'Error sending confirmation request: ' . $result['error'],
            ], 500);
        }

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => "Confirmation request sent to {$result['deadline']->client_emails}",
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to send confirmation request. Please try again.',
        ], 400);
    }

    /**
     * Process client confirmation response (AJAX)
     */
    public function processConfirmation(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'status' => 'required|in:pending,confirmed,declined,paid_by_third_party,no_response,escalated',
            'confirmed_by' => 'nullable|string|max:255',
            'instructions' => 'nullable|string|max:2000',
            'decline_reason' => 'nullable|string|max:2000',
            'change_reason' => 'nullable|string|max:2000',
            // Reference & date of the client's decision — required for every final answer
            'reference' => 'required_if:status,' . implode(',', AnnualFeeManagementService::CONFIRMATION_DECIDED) . '|nullable|string|max:2000',
            'reference_date' => 'nullable|date',
        ], [
            'reference.required_if' => 'Please enter the Reference & Date of confirmation.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        // Changing an already-decided answer (confirmed / declined / third party) needs a reason
        $currentStatus = $this->service->getClientConfirmationStatus($id);
        $changeReason = trim((string) $request->change_reason);
        if (in_array($currentStatus, AnnualFeeManagementService::CONFIRMATION_DECIDED, true)
            && $currentStatus !== $request->status
            && $changeReason === '') {
            return response()->json([
                'success' => false,
                'message' => 'Please enter the reason for changing the confirmation status.',
            ], 422);
        }

        $result = $this->service->tryProcessClientConfirmation(
            $id,
            $request->status,
            $request->confirmed_by,
            $request->instructions,
            $request->decline_reason,
            $changeReason !== '' ? $changeReason : null,
            in_array($request->status, AnnualFeeManagementService::CONFIRMATION_DECIDED, true) ? trim((string) $request->reference) : null,
            $request->reference_date
        );

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error processing confirmation: ' . $result['error'],
            ], 500);
        }

        if ($result['processed']) {
            return response()->json([
                'success' => true,
                'message' => 'Client confirmation processed successfully.',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Failed to process confirmation.',
        ], 400);
    }

    /**
     * Record a client-confirmation payment workflow answer (AJAX)
     */
    public function paymentWorkflow(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'step' => 'required|in:client_paid,gov_paid',
            'value' => 'required|boolean',
            'acknowledged' => 'nullable|boolean',
            'change_reason' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $this->service->setPaymentWorkflowStep(
                $id,
                $request->step,
                $request->boolean('value'),
                (int) auth()->id(),
                $request->ip(),
                $request->userAgent(),
                $request->boolean('acknowledged'),
                $request->change_reason
            );

            return response()->json([
                'success' => true,
                'message' => 'Saved successfully.',
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error saving payment workflow: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error saving: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Record payment (AJAX)
     */
    public function recordPayment(Request $request, int $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount_paid' => 'required|numeric|min:0.01',
            'currency' => 'required|string|size:3',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
            'payment_reference' => 'nullable|string|max:255',
            'transaction_id' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->service->tryRecordPayment($id, [
            'amount_paid' => $request->amount_paid,
            'currency' => strtoupper($request->currency),
            'payment_date' => $request->payment_date,
            'payment_method' => $request->payment_method,
            'payment_reference' => $request->payment_reference,
            'transaction_id' => $request->transaction_id,
            'notes' => $request->notes,
            'status' => 'confirmed',
            'is_verified' => true,
        ]);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error recording payment: ' . $result['error'],
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment recorded successfully.',
            'payment_id' => $result['payment_id'],
        ]);
    }

    /**
     * Create transaction for annual fee (AJAX)
     */
    public function createTransaction(Request $request, int $id): JsonResponse
    {
        // Only pass non-null values to avoid overriding service defaults
        $data = array_filter([
            'transaction_type_id' => $request->transaction_type_id,
            'description' => $request->description,
        ], fn($v) => $v !== null);

        $result = $this->service->tryCreateTransaction($id, $data);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating transaction: ' . $result['error'],
            ], 500);
        }

        $transactionId = $result['transaction_id'];

        return response()->json([
            'success' => true,
            'message' => 'Transaction created successfully.',
            'transaction_id' => $transactionId,
            'redirect_url' => route('patent.transactions.show', ['patentId' => $result['patent_id'], 'transactionId' => $transactionId]),
        ]);
    }

    /**
     * Toggle closed status for deadline (AJAX)
     */
    public function toggleClosed(Request $request, int $id): JsonResponse
    {
        $reason = $request->get('reason', '');

        $result = $this->service->toggleClosed($id, $reason, auth()->id());

        if (($result['reason'] ?? null) === 'not_found') {
            return response()->json([
                'success' => false,
                'message' => 'Deadline not found.',
            ], 404);
        }

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error updating case status: ' . $result['error'],
            ], 500);
        }

        $isClosed = $result['is_closed'];

        return response()->json([
            'success' => true,
            'is_closed' => $isClosed,
            'message' => $isClosed ? 'Case marked as closed.' : 'Case reopened.',
        ]);
    }

    /**
     * Generate deadlines for patents
     */
    public function generateDeadlines(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_year' => 'nullable|integer|min:2000|max:2100',
            'end_year' => 'nullable|integer|min:2000|max:2100|gte:start_year',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->service->tryGenerateDeadlinesForAllPatents(
            $request->start_year ?? Carbon::now()->year,
            $request->end_year ?? Carbon::now()->year + 2
        );

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error generating deadlines: ' . $result['error']);
        }

        $results = $result['results'];

        $message = "Generated {$results['created']} new deadlines.";
        if ($results['skipped'] > 0) {
            $message .= " Skipped {$results['skipped']} (already exist or invalid).";
        }
        if (count($results['errors']) > 0) {
            $message .= " Errors: " . count($results['errors']);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Update overdue statuses
     */
    public function updateOverdueStatuses()
    {
        $result = $this->service->tryUpdateOverdueStatuses();

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error updating overdue statuses: ' . $result['error']);
        }

        $results = $result['results'];

        $message = "Updated {$results['updated']} deadlines to overdue status.";
        if (count($results['errors']) > 0) {
            $message .= " Errors: " . count($results['errors']);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Reports page
     */
    public function reports(Request $request)
    {
        $filters = $this->extractFilters($request);
        $reportData = $this->service->getReportData($filters);

        $countries = $this->service->getCountries();
        $clients = $this->service->getClients();

        return view('patent::annual_fees.management.reports', compact(
            'reportData',
            'countries',
            'clients',
            'filters'
        ));
    }

    /**
     * Export data
     */
    public function export(Request $request)
    {
        $filters = $this->extractFilters($request);
        $format = $request->get('format', 'csv');

        // Get all deadlines based on filters (no pagination)
        $data = $this->service->getExportRows($filters);

        if ($format === 'csv') {
            return $this->exportToCsv($data);
        }

        return redirect()->back()->with('error', 'Export format not supported.');
    }

    /**
     * Excel export of the deadlines list (same filters as the page, all rows).
     */
    public function exportDeadlines(Request $request)
    {
        $filters = $this->extractFilters($request);
        // Same filters as the page, without pagination
        $deadlines = $this->service->getAllDeadlines($filters);

        $this->service->attachWorkflowStages($deadlines);

        $year = (int) $request->input('due_year') ?: null;
        $spreadsheet = (new AnnualFeesSheetExport($year))->build($deadlines);

        $filename = 'annual-fees-' . ($year ?: 'all') . '-' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Export to CSV
     */
    protected function exportToCsv($data)
    {
        $filename = 'annual_fees_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');

            // UTF-8 BOM
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));

            // Headers
            fputcsv($file, [
                'AIPT Ref',
                'Client Ref',
                'Application Title',
                'Country',
                'Fee Year',
                'Due Date',
                'Grace Period End',
                'Official Fee',
                'Agent Fee',
                'Service Fee',
                'Late Fees',
                'Total Amount Due',
                'Amount Paid',
                'Currency',
                'Status',
                'Client Confirmation',
                'Notes',
            ]);

            // Data
            foreach ($data as $row) {
                fputcsv($file, [
                    $row->aipt_ref,
                    $row->client_ref,
                    $row->application_title,
                    $row->country_name,
                    $row->fee_year,
                    $row->due_date,
                    $row->grace_period_end,
                    number_format($row->official_fee ?? 0, 2),
                    number_format($row->agent_fee ?? 0, 2),
                    number_format($row->service_fee ?? 0, 2),
                    number_format($row->late_fees ?? 0, 2),
                    number_format($row->total_amount_due ?? 0, 2),
                    number_format($row->paid_amount ?? 0, 2),
                    $row->currency,
                    ucfirst($row->status),
                    ucfirst(str_replace('_', ' ', $row->client_confirmation_status ?? 'pending')),
                    $row->notes,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Bulk actions
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'action' => 'required|in:send_confirmation,mark_overdue,cancel',
            'deadline_ids' => 'required|array|min:1',
            'deadline_ids.*' => 'integer|exists:pt_annual_fee_deadlines,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->service->bulkAction($request->action, $request->deadline_ids);
        $processed = $result['processed'];
        $errors = $result['errors'];

        return response()->json([
            'success' => true,
            'message' => "Processed {$processed} deadlines." . (count($errors) > 0 ? " Errors: " . count($errors) : ''),
            'processed' => $processed,
            'errors' => $errors,
        ]);
    }

    /**
     * Dry run (one page of designations) for "create the annual fee requests due in a calendar year".
     */
    public function yearGenerationPreview(Request $request, AnnualFeeYearGenerator $generator): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->yearGenerationRules());
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $filters = $this->yearGenerationFilters($request);
        $afterId = (int) $request->input('after_id', 0);

        $result = $generator->tryPlan((int) $request->year, $filters, $afterId, (int) $request->input('limit', 300));

        if (! $result['success']) {
            return response()->json(['success' => false, 'message' => 'Preview failed: ' . $result['error']], 500);
        }

        return response()->json(['success' => true] + $result['plan'] + [
            'total_designations' => $afterId === 0 ? $generator->totalDesignations($filters) : null,
        ]);
    }

    /**
     * Create the requests for one page of designations. Pages are driven by the UI (after_id cursor).
     */
    public function yearGenerationExecute(Request $request, AnnualFeeYearGenerator $generator): JsonResponse
    {
        $validator = Validator::make($request->all(), $this->yearGenerationRules() + [
            'service_fee' => 'nullable|numeric|min:0|max:10000000',
            'notes' => 'nullable|string|max:500',
        ]);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $year = (int) $request->year;
        $filters = $this->yearGenerationFilters($request) + [
            'service_fee' => $request->input('service_fee'),
            'notes' => $request->input('notes'),
        ];

        $run = $generator->tryExecute(
            $year,
            $filters,
            (int) $request->input('after_id', 0),
            (int) $request->input('limit', 100),
            auth()->id()
        );

        if (($run['reason'] ?? null) === 'locked') {
            return response()->json([
                'success' => false,
                'message' => "Another bulk run for {$year} is in progress. Try again when it finishes.",
            ], 423);
        }

        if (! $run['success']) {
            return response()->json(['success' => false, 'message' => 'Bulk run failed: ' . $run['error']], 500);
        }

        $result = $run['result'];

        if ($result['created']) {
            Log::info('Annual fee year run chunk', [
                'year' => $year,
                'user_id' => auth()->id(),
                'created' => count($result['created']),
                'last_id' => $result['last_id'],
            ]);
        }

        return response()->json(['success' => true] + $result);
    }

    protected function yearGenerationRules(): array
    {
        return [
            'year' => 'required|integer|min:' . AnnualFeeYearGenerator::MIN_YEAR . '|max:' . AnnualFeeYearGenerator::MAX_YEAR,
            'country_id' => 'nullable|integer|exists:pt_countries,id',
            'route' => 'nullable|string|in:' . implode(',', array_keys(OfficialFeeDueDateCalculator::routeOptions())),
            'include_past_due' => 'nullable|boolean',
            'after_id' => 'nullable|integer|min:0',
            'limit' => 'nullable|integer|min:1|max:' . AnnualFeeYearGenerator::MAX_CHUNK,
        ];
    }

    protected function yearGenerationFilters(Request $request): array
    {
        return [
            'country_id' => $request->filled('country_id') ? (int) $request->country_id : null,
            'route' => $request->filled('route') ? (string) $request->route : null,
            'include_past_due' => $request->has('include_past_due') ? $request->boolean('include_past_due') : true,
        ];
    }

    /**
     * Calculate fees preview (AJAX)
     */
    public function calculateFeesPreview(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'patent_id' => 'required|exists:pt_patent_tkts,id',
            'country_id' => 'required|exists:pt_countries,id',
            'fee_year' => 'required|integer|min:1|max:25',
            'country_detail_id' => 'nullable|exists:pt_country_details_tkts,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $result = $this->service->tryCalculateFees(
            (int) $request->patent_id,
            (int) $request->country_id,
            (int) $request->fee_year,
            $request->entity_type,
            $request->filled('country_detail_id') ? (int) $request->country_detail_id : null
        );

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error calculating fees: ' . $result['error'],
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => $result['data'],
        ]);
    }

    /**
     * Get deadline statistics (AJAX)
     */
    public function getStatistics(Request $request): JsonResponse
    {
        $filters = $this->extractFilters($request);
        $result = $this->service->tryGetDashboardStatistics($filters);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error getting statistics: ' . $result['error'],
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => $result['data'],
        ]);
    }

    /**
     * Get payment probability analysis (AJAX)
     */
    public function getPaymentProbability(Request $request, int $id): JsonResponse
    {
        $result = $this->service->tryCalculatePaymentProbability($id);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error calculating probability: ' . $result['error'],
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => $result['data'],
        ]);
    }

    /**
     * Get portfolio probability summary (AJAX)
     */
    public function getPortfolioProbability(Request $request): JsonResponse
    {
        $filters = $this->extractFilters($request);
        $result = $this->service->tryGetPortfolioProbability($filters);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error calculating portfolio probability: ' . $result['error'],
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => $result['data'],
        ]);
    }

    /**
     * Probability Analytics Dashboard
     */
    public function probabilityAnalytics(Request $request)
    {
        $filters = $this->extractFilters($request);
        $period = (int) $request->get('period', 90);
        $filters['period'] = $period;
        $filters['risk_level'] = $request->get('risk_level');

        if (empty($filters['due_date_to'])) {
            $filters['due_date_to'] = now()->addDays((int) $period)->format('Y-m-d');
        }

        $analytics = $this->service->buildProbabilityAnalyticsDashboard($filters);
        $countries = $this->service->getCountries(['id', 'name', 'code']);
        $periodOptions = [30 => '30 days', 60 => '60 days', 90 => '90 days', 180 => '6 months', 365 => '12 months'];

        return view('patent::annual_fees.management.probability_analytics', compact(
            'analytics',
            'countries',
            'filters',
            'period',
            'periodOptions'
        ));
    }

    /**
     * Extract filters from request
     */
    protected function extractFilters(Request $request): array
    {
        $rawFeeYear = $request->get('fee_year');
        $dueYear = $request->get('due_year');
        $annuityYear = $request->get('annuity_year');

        // Backward compat: ?fee_year=2027 was meant as calendar due year, not annuity year 2027
        if (! $dueYear && $rawFeeYear !== null && $rawFeeYear !== '' && (int) $rawFeeYear > 25) {
            $dueYear = $rawFeeYear;
            $rawFeeYear = null;
        }

        if ($annuityYear === null && $rawFeeYear !== null && $rawFeeYear !== '' && (int) $rawFeeYear <= 25) {
            $annuityYear = $rawFeeYear;
        }

        return [
            'search' => $request->get('search'),
            'status' => $request->get('status'),
            'patent_id' => $request->get('patent_id'),
            'country_id' => $request->get('country_id'),
            'country_group' => $request->get('country_group'),
            'country_detail_id' => $request->get('country_detail_id'),
            'client_id' => $request->get('client_id'),
            'fee_year' => $annuityYear,
            'due_year' => $dueYear,
            'due_date_from' => $request->get('due_date_from'),
            'due_date_to' => $request->get('due_date_to'),
            'client_confirmation_status' => $request->get('client_confirmation_status'),
            'confirmation_stage' => $request->get('confirmation_stage'),
            'billing_status' => $request->get('billing_status'),
            'priority' => $request->get('priority'),
            'sort_by' => $request->get('sort_by', 'due_date'),
            'sort_dir' => $request->get('sort_dir', 'asc'),
        ];
    }
}

