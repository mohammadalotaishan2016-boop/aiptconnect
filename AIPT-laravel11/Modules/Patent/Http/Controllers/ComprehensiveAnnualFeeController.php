<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Validator;
use Modules\Patent\Services\ComprehensiveAnnualFeeService;

/**
 * Not routed: Routes/annual_fees_routes.php (its only routes file) is never loaded.
 * Queries and try/catch blocks live in ComprehensiveAnnualFeeService.
 */
class ComprehensiveAnnualFeeController extends Controller
{
    /** Rule fields store() / update() hand to the service (the two booleans are read separately, see ruleData()). */
    private const RULE_FIELDS = [
        'country_id', 'patent_type', 'year_from', 'year_to', 'fee_amount', 'currency', 'due_date_rules',
        'grace_period_days', 'late_fee_rules', 'late_fee_percentage', 'late_fee_fixed', 'late_fee_calculation_days',
        'additional_fees', 'discount_rules', 'waiver_conditions', 'payment_terms', 'installment_rules',
        'effective_from', 'effective_until', 'notes',
    ];

    protected ComprehensiveAnnualFeeService $annualFeeService;

    public function __construct(ComprehensiveAnnualFeeService $annualFeeService)
    {
        $this->annualFeeService = $annualFeeService;
        $this->middleware('auth');
    }

    /**
     * Display the annual fees dashboard
     */
    public function index(Request $request)
    {
        $deadlines = $this->annualFeeService->paginateDeadlines(
            $request->only(['status', 'country_id', 'patent_type', 'date_from', 'date_to', 'search'])
        );

        // Get summary statistics
        $stats = $this->annualFeeService->getDashboardStats();

        // Get filter options
        $countries = $this->annualFeeService->getCountries();
        $patentTypes = ['patent', 'utility_model', 'design', 'copyright'];
        $statuses = ['pending', 'paid', 'overdue', 'waived', 'cancelled', 'partially_paid'];

        return view('patent::annual_fees.index', compact(
            'deadlines',
            'stats',
            'countries',
            'patentTypes',
            'statuses'
        ));
    }

    /**
     * Show the create form for annual fee rules
     */
    public function create()
    {
        $countries = $this->annualFeeService->getCountries();
        $patentTypes = ['patent', 'utility_model', 'design', 'copyright'];
        $currencies = ['USD', 'EUR', 'GBP', 'JPY', 'SAR', 'AED', 'CAD', 'AUD'];

        return view('patent::annual_fees.create', compact('countries', 'patentTypes', 'currencies'));
    }

    /**
     * Store a new annual fee rule
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'country_id' => 'required|exists:pt_countries,id',
            'patent_type' => 'required|in:patent,utility_model,design,copyright',
            'year_from' => 'required|integer|min:1',
            'year_to' => 'nullable|integer|min:1|gte:year_from',
            'fee_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'due_date_rules' => 'required|array',
            'grace_period_days' => 'required|integer|min:0',
            'late_fee_percentage' => 'required|numeric|min:0',
            'late_fee_fixed' => 'required|numeric|min:0',
            'late_fee_calculation_days' => 'required|integer|min:0',
            'effective_from' => 'nullable|date',
            'effective_until' => 'nullable|date|after:effective_from',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->annualFeeService->storeRule($this->ruleData($request));

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error creating annual fee rule: ' . $result['error'])
                ->withInput();
        }

        return redirect()->route('patent.annual-fees.index')
            ->with('success', 'Annual fee rule created successfully.');
    }

    /**
     * Show a specific annual fee deadline
     */
    public function show($id)
    {
        $deadline = $this->annualFeeService->findDeadlineDetails($id);

        if (!$deadline) {
            return redirect()->route('patent.annual-fees.index')
                ->with('error', 'Annual fee deadline not found.');
        }

        // Get payment history
        $payments = $this->annualFeeService->getPayments($id);

        // Get waiver requests
        $waivers = $this->annualFeeService->getWaivers($id);

        // Get installments
        $installments = $this->annualFeeService->getInstallments($id);

        // Get notification history
        $notifications = $this->annualFeeService->getNotifications($id);

        return view('patent::annual_fees.show', compact(
            'deadline',
            'payments',
            'waivers',
            'installments',
            'notifications'
        ));
    }

    /**
     * Show the edit form for annual fee rules
     */
    public function edit($id)
    {
        $rule = $this->annualFeeService->findRule($id);

        if (!$rule) {
            return redirect()->route('patent.annual-fees.index')
                ->with('error', 'Annual fee rule not found.');
        }

        $countries = $this->annualFeeService->getCountries();
        $patentTypes = ['patent', 'utility_model', 'design', 'copyright'];
        $currencies = ['USD', 'EUR', 'GBP', 'JPY', 'SAR', 'AED', 'CAD', 'AUD'];

        // Decode JSON fields
        $rule->due_date_rules = json_decode($rule->due_date_rules, true) ?? [];
        $rule->late_fee_rules = json_decode($rule->late_fee_rules, true) ?? [];
        $rule->additional_fees = json_decode($rule->additional_fees, true) ?? [];
        $rule->discount_rules = json_decode($rule->discount_rules, true) ?? [];
        $rule->waiver_conditions = json_decode($rule->waiver_conditions, true) ?? [];
        $rule->payment_terms = json_decode($rule->payment_terms, true) ?? [];
        $rule->installment_rules = json_decode($rule->installment_rules, true) ?? [];

        return view('patent::annual_fees.edit', compact('rule', 'countries', 'patentTypes', 'currencies'));
    }

    /**
     * Update an annual fee rule
     */
    public function update(Request $request, $id)
    {
        $rule = $this->annualFeeService->findRule($id);

        if (!$rule) {
            return redirect()->route('patent.annual-fees.index')
                ->with('error', 'Annual fee rule not found.');
        }

        $validator = Validator::make($request->all(), [
            'country_id' => 'required|exists:pt_countries,id',
            'patent_type' => 'required|in:patent,utility_model,design,copyright',
            'year_from' => 'required|integer|min:1',
            'year_to' => 'nullable|integer|min:1|gte:year_from',
            'fee_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'due_date_rules' => 'required|array',
            'grace_period_days' => 'required|integer|min:0',
            'late_fee_percentage' => 'required|numeric|min:0',
            'late_fee_fixed' => 'required|numeric|min:0',
            'late_fee_calculation_days' => 'required|integer|min:0',
            'effective_from' => 'nullable|date',
            'effective_until' => 'nullable|date|after:effective_from',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $result = $this->annualFeeService->updateRule($id, $this->ruleData($request));

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error updating annual fee rule: ' . $result['error'])
                ->withInput();
        }

        return redirect()->route('patent.annual-fees.index')
            ->with('success', 'Annual fee rule updated successfully.');
    }

    /**
     * Delete an annual fee rule
     */
    public function destroy($id)
    {
        $result = $this->annualFeeService->destroyRule($id);

        if (($result['reason'] ?? null) === 'not_found') {
            return redirect()->route('patent.annual-fees.index')
                ->with('error', 'Annual fee rule not found.');
        }

        // Check if rule is being used by any deadlines
        if (($result['reason'] ?? null) === 'in_use') {
            return redirect()->route('patent.annual-fees.index')
                ->with('error', 'Cannot delete rule. It is being used by ' . $result['deadline_count'] . ' deadline(s).');
        }

        if (! $result['success']) {
            return redirect()->route('patent.annual-fees.index')
                ->with('error', 'Error deleting annual fee rule: ' . $result['error']);
        }

        return redirect()->route('patent.annual-fees.index')
            ->with('success', 'Annual fee rule deleted successfully.');
    }

    /**
     * Generate deadlines for all patents
     */
    public function generateAll(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'start_year' => 'nullable|integer|min:1900|max:2100',
            'end_year' => 'nullable|integer|min:1900|max:2100|gte:start_year',
            'patent_ids' => 'nullable|array',
            'patent_ids.*' => 'exists:pt_patent_tkts,id',
            'country_ids' => 'nullable|array',
            'country_ids.*' => 'exists:pt_countries,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $startYear = $request->start_year ?? now()->year;
        $endYear = $request->end_year ?? $startYear + 5;

        $result = $this->annualFeeService->tryGenerateAllDeadlines($startYear, $endYear);

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error generating deadlines: ' . $result['error']);
        }

        $results = $result['results'];

        $message = "Generated {$results['success']} deadlines successfully.";
        if ($results['failed'] > 0) {
            $message .= " {$results['failed']} failed.";
        }

        return redirect()->route('patent.annual-fees.index')
            ->with('success', $message);
    }

    /**
     * Process payment for a deadline
     */
    public function processPayment(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|string|size:3',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
            'payment_reference' => 'nullable|string|max:255',
            'transaction_id' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
            'is_verified' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $paymentData = $request->only([
            'amount', 'currency', 'payment_date', 'payment_method',
            'payment_reference', 'transaction_id', 'bank_name', 'notes', 'is_verified'
        ]);

        $result = $this->annualFeeService->tryProcessPayment($id, $paymentData);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error processing payment: ' . $result['error']
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Payment processed successfully.',
            'data' => $result['data']
        ]);
    }

    /**
     * Create installment plan for a deadline
     */
    public function createInstallmentPlan(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'total_installments' => 'required|integer|min:2|max:12',
            'payment_interval_days' => 'required|integer|min:7|max:365',
            'start_date' => 'nullable|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $installmentData = $request->only([
            'total_installments', 'payment_interval_days', 'start_date'
        ]);

        $result = $this->annualFeeService->tryCreateInstallmentPlan($id, $installmentData);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error creating installment plan: ' . $result['error']
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Installment plan created successfully.',
            'data' => $result['data']
        ]);
    }

    /**
     * Process waiver request
     */
    public function processWaiverRequest(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'waiver_type' => 'required|string',
            'waived_amount' => 'required|numeric|min:0.01',
            'waiver_reason' => 'required|string',
            'legal_justification' => 'nullable|string',
            'supporting_documents' => 'nullable|array',
            'effective_from' => 'nullable|date',
            'effective_until' => 'nullable|date|after:effective_from',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $waiverData = $request->only([
            'waiver_type', 'waived_amount', 'waiver_reason', 'legal_justification',
            'supporting_documents', 'effective_from', 'effective_until', 'notes'
        ]);

        $result = $this->annualFeeService->tryProcessWaiverRequest($id, $waiverData);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error processing waiver request: ' . $result['error']
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'Waiver request submitted successfully.',
            'data' => $result['data']
        ]);
    }

    /**
     * Approve or reject waiver
     */
    public function processWaiverApproval(Request $request, $waiverId)
    {
        $validator = Validator::make($request->all(), [
            'approved' => 'required|boolean',
            'notes' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $result = $this->annualFeeService->tryProcessWaiverApproval(
            $waiverId,
            $request->boolean('approved'),
            $request->notes
        );

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error processing waiver approval: ' . $result['error']
            ], 500);
        }

        $message = $request->boolean('approved') ? 'Waiver approved successfully.' : 'Waiver rejected.';

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $result['data']
        ]);
    }

    /**
     * Send notifications
     */
    public function sendNotifications(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'notification_type' => 'required|in:due_date_reminder,overdue_notice,final_notice',
            'days_ahead' => 'required|integer|min:1|max:365',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $result = $this->annualFeeService->trySendNotifications(
            $request->notification_type,
            $request->days_ahead
        );

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error sending notifications: ' . $result['error']
            ], 500);
        }

        $results = $result['results'];

        $message = "Sent {$results['sent']} notifications successfully.";
        if ($results['failed'] > 0) {
            $message .= " {$results['failed']} failed.";
        }

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $results
        ]);
    }

    /**
     * Get analytics data
     */
    public function getAnalytics(Request $request)
    {
        $filters = $request->only(['country_id', 'date_from', 'date_to', 'status']);
        $result = $this->annualFeeService->tryGetAnalytics($filters);

        if (! $result['success']) {
            return response()->json([
                'success' => false,
                'message' => 'Error getting analytics: ' . $result['error']
            ], 500);
        }

        return response()->json([
            'success' => true,
            'data' => $result['data']
        ]);
    }

    /**
     * Export data
     */
    public function export(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'format' => 'required|in:csv,excel,pdf',
            'filters' => 'nullable|array'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }

        $filters = $request->filters ?? [];
        $format = $request->format;

        // Get data based on filters
        $result = $this->annualFeeService->exportRows($filters);

        if (! $result['success']) {
            return redirect()->back()
                ->with('error', 'Error exporting data: ' . $result['error']);
        }

        $data = $result['data'];

        // Generate export based on format
        switch ($format) {
            case 'csv':
                return $this->exportToCsv($data);
            case 'excel':
                return $this->exportToExcel($data);
            case 'pdf':
                return $this->exportToPdf($data);
        }
    }

    /**
     * The rule fields of the form; allows_installments / is_active are read as booleans (is_active defaults to true).
     */
    private function ruleData(Request $request): array
    {
        return $request->only(self::RULE_FIELDS) + [
            'allows_installments' => $request->boolean('allows_installments'),
            'is_active' => $request->boolean('is_active', true),
        ];
    }

    /**
     * Export to CSV
     */
    private function exportToCsv($data)
    {
        $filename = 'annual_fees_' . now()->format('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($data) {
            $file = fopen('php://output', 'w');

            // CSV headers
            fputcsv($file, [
                'ID', 'Patent Ref', 'Application Title', 'Country', 'Fee Year',
                'Due Date', 'Amount Due', 'Amount Paid', 'Status', 'Payment Status'
            ]);

            // CSV data
            foreach ($data as $row) {
                fputcsv($file, [
                    $row->id,
                    $row->aipt_ref,
                    $row->application_title,
                    $row->country_name,
                    $row->fee_year,
                    $row->due_date,
                    $row->total_amount_due,
                    $row->amount_paid,
                    $row->status,
                    $row->payment_status
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export to Excel (placeholder - would use Laravel Excel)
     */
    private function exportToExcel($data)
    {
        // Implementation would use Laravel Excel package
        return redirect()->back()->with('info', 'Excel export feature coming soon.');
    }

    /**
     * Export to PDF (placeholder - would use DomPDF)
     */
    private function exportToPdf($data)
    {
        // Implementation would use DomPDF package
        return redirect()->back()->with('info', 'PDF export feature coming soon.');
    }
}

