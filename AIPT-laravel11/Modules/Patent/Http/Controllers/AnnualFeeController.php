<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\Patent\Services\AnnualFeeService;

class AnnualFeeController extends Controller
{
    protected $annualFeeService;

    public function __construct(AnnualFeeService $annualFeeService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-annual-fees-list', ['only' => ['dashboard']]);
        $this->middleware('permission:patents-annual-fees-export', ['only' => ['export']]);
        $this->middleware('permission:patents-annual-fees-edit', ['only' => ['generateAll', 'sendNotifications', 'updateOverdueStatuses', 'processClientConfirmation', 'markInstallmentPaid', 'markAsPaid']]);
        $this->middleware('permission:patents-annual-fees-approve', ['only' => ['approveWaiver', 'rejectWaiver']]);
        $this->middleware('permission:patents-annual-fees-create', ['only' => ['createInstallmentPlan']]);

        $this->annualFeeService = $annualFeeService;
        $this->middleware('permission:patents-annual-fees-list', ['only' => ['index', 'show']]);
        $this->middleware('permission:patents-annual-fees-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:patents-annual-fees-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:patents-annual-fees-delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of annual fee deadlines
     */
    public function index(Request $request)
    {
        $deadlines = $this->annualFeeService->paginate(
            $request->only(['status', 'country_id', 'patent_id', 'due_date_from', 'due_date_to'])
        );

        // Get filter options
        $countries = $this->annualFeeService->countries();
        $statuses = ['pending', 'paid', 'overdue', 'waived'];

        return view('patent::annual_fees.index', compact('deadlines', 'countries', 'statuses'));
    }

    /**
     * Show the form for creating a new annual fee deadline
     */
    public function create()
    {
        $patents = $this->annualFeeService->patents();

        $countries = $this->annualFeeService->countries();

        return view('patent::annual_fees.create', compact('patents', 'countries'));
    }

    /**
     * Store a newly created annual fee deadline
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'patent_id' => 'required|exists:pt_patent_tkts,id',
            'country_id' => 'required|exists:pt_countries,id',
            'fee_year' => 'required|integer|min:1',
            'due_date' => 'required|date',
            'fee_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'notes' => 'nullable|string'
        ]);

        $validated['total_amount_due'] = $validated['fee_amount'];
        $validated['created_by'] = auth()->id();

        if (! $this->annualFeeService->store($validated)) {
            return back()->withInput()
                ->with('error', 'Error creating annual fee deadline. Please try again.');
        }

        return redirect()->route('patent.annual-fees.index')
            ->with('success', 'Annual fee deadline created successfully.');
    }

    /**
     * Display the specified annual fee deadline
     */
    public function show($id)
    {
        $deadline = $this->annualFeeService->findOrFailWithRelations($id);

        return view('patent::annual_fees.show', compact('deadline'));
    }

    /**
     * Show the form for editing the specified annual fee deadline
     */
    public function edit($id)
    {
        $deadline = $this->annualFeeService->findOrFail($id);
        $patents = $this->annualFeeService->patents();
        $countries = $this->annualFeeService->countries();

        return view('patent::annual_fees.edit', compact('deadline', 'patents', 'countries'));
    }

    /**
     * Update the specified annual fee deadline
     */
    public function update(Request $request, $id)
    {
        $deadline = $this->annualFeeService->findOrFail($id);

        $validated = $request->validate([
            'patent_id' => 'required|exists:pt_patent_tkts,id',
            'country_id' => 'required|exists:pt_countries,id',
            'fee_year' => 'required|integer|min:1',
            'due_date' => 'required|date',
            'fee_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|size:3',
            'status' => 'required|in:pending,paid,overdue,waived',
            'notes' => 'nullable|string'
        ]);

        $validated['total_amount_due'] = $validated['fee_amount'] + $deadline->late_fees;

        if (! $this->annualFeeService->update($deadline, $validated)) {
            return back()->withInput()
                ->with('error', 'Error updating annual fee deadline. Please try again.');
        }

        return redirect()->route('patent.annual-fees.index')
            ->with('success', 'Annual fee deadline updated successfully.');
    }

    /**
     * Remove the specified annual fee deadline
     */
    public function destroy($id)
    {
        $deadline = $this->annualFeeService->findOrFail($id);

        if (! $this->annualFeeService->destroy($deadline)) {
            return back()->with('error', 'Error deleting annual fee deadline. Please try again.');
        }

        return redirect()->route('patent.annual-fees.index')
            ->with('success', 'Annual fee deadline deleted successfully.');
    }

    /**
     * Mark annual fee as paid
     */
    public function markAsPaid(Request $request, $id)
    {
        $deadline = $this->annualFeeService->findOrFail($id);

        $validated = $request->validate([
            'paid_amount' => 'required|numeric|min:0',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:bank_transfer,credit_card,cash,other',
            'transaction_reference' => 'nullable|string',
            'notes' => 'nullable|string'
        ]);

        if (! $this->annualFeeService->markAsPaid($deadline, $validated, auth()->id())) {
            return back()->withInput()
                ->with('error', 'Error marking annual fee as paid. Please try again.');
        }

        return redirect()->route('patent.annual-fees.show', $deadline->id)
            ->with('success', 'Annual fee marked as paid successfully.');
    }

    /**
     * Generate annual fee deadlines for a patent
     */
    public function generateDeadlines($patentId)
    {
        $patent = $this->annualFeeService->findPatent($patentId);

        if (!$patent) {
            return back()->with('error', 'Patent not found.');
        }

        if (! $this->annualFeeService->generateDeadlines($patent, auth()->id())) {
            return back()->with('error', 'Error generating annual fee deadlines. Please try again.');
        }

        return back()->with('success', 'Annual fee deadlines generated successfully.');
    }

    /**
     * Generate annual fee deadlines for all patents
     */
    public function generateAll()
    {
        $result = $this->annualFeeService->generateAll(auth()->id());

        if (! $result['success']) {
            return back()->with('error', 'Error generating annual fee deadlines. Please try again.');
        }

        return redirect()->route('patent.annual-fees.index')
            ->with('success', "Generated annual fee deadlines for {$result['count']} patents successfully.");
    }

    /**
     * Send notifications for all pending deadlines
     */
    public function sendNotifications()
    {
        $result = $this->annualFeeService->trySendNotifications();

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Error sending notifications: ' . $result['error']);
        }

        $results = $result['results'];

        $message = "Sent {$results['notifications_sent']} notifications successfully.";
        if (!empty($results['errors'])) {
            $message .= " Errors: " . count($results['errors']);
        }

        return redirect()->back()->with('success', $message);
    }

    /**
     * Update overdue statuses
     */
    public function updateOverdueStatuses()
    {
        $result = $this->annualFeeService->tryUpdateOverdueStatuses();

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Error updating overdue statuses: ' . $result['error']);
        }

        return redirect()->back()->with('success', "Updated {$result['updated']} overdue deadlines successfully!");
    }

    /**
     * Process client confirmation
     */
    public function processClientConfirmation(Request $request, $id)
    {
        $request->validate([
            'confirmation_status' => 'required|in:confirmed,rejected,under_review',
            'notes' => 'nullable|string|max:1000'
        ]);

        // The service catches its own errors and returns false.
        $success = $this->annualFeeService->processClientConfirmation(
            $id,
            $request->confirmation_status,
            $request->notes
        );

        if ($success) {
            return redirect()->back()->with('success', 'Client confirmation processed successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to process client confirmation.');
        }
    }

    /**
     * Create installment plan
     */
    public function createInstallmentPlan(Request $request, $id)
    {
        $request->validate([
            'installments' => 'required|array|min:2|max:6',
            'installments.*.amount' => 'required|numeric|min:0.01',
            'installments.*.due_date' => 'required|date|after:today'
        ]);

        // The service catches its own errors and returns false.
        $success = $this->annualFeeService->createInstallmentPlan($id, $request->installments);

        if ($success) {
            return redirect()->back()->with('success', 'Installment plan created successfully!');
        } else {
            return redirect()->back()->with('error', 'Failed to create installment plan.');
        }
    }

    /**
     * Approve waiver request
     */
    public function approveWaiver(Request $request, $id)
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000'
        ]);

        $result = $this->annualFeeService->approveWaiver($id, auth()->id(), $request->notes);

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Error approving waiver: ' . $result['error']);
        }

        return redirect()->back()->with('success', 'Waiver approved successfully!');
    }

    /**
     * Reject waiver request
     */
    public function rejectWaiver(Request $request, $id)
    {
        $request->validate([
            'notes' => 'nullable|string|max:1000'
        ]);

        $result = $this->annualFeeService->rejectWaiver($id, $request->notes);

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Error rejecting waiver: ' . $result['error']);
        }

        return redirect()->back()->with('success', 'Waiver rejected successfully!');
    }

    /**
     * Mark installment as paid
     */
    public function markInstallmentPaid(Request $request, $id)
    {
        $request->validate([
            'amount' => 'required|numeric|min:0.01',
            'notes' => 'nullable|string|max:1000'
        ]);

        $result = $this->annualFeeService->markInstallmentPaid($id, $request->amount, $request->notes);

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Error marking installment as paid: ' . $result['error']);
        }

        return redirect()->back()->with('success', 'Installment marked as paid successfully!');
    }

    /**
     * Get dashboard statistics
     */
    public function dashboard()
    {
        $result = $this->annualFeeService->tryGetDashboardStats();

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Error loading dashboard: ' . $result['error']);
        }

        $stats = $result['stats'];
        return view('patent::annual_fees.dashboard', compact('stats'));
    }

    /**
     * Export deadlines to CSV
     */
    public function export(Request $request)
    {
        $result = $this->annualFeeService->exportDeadlines(
            $request->only(['status', 'country_id', 'due_date_from', 'due_date_to'])
        );

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Error exporting deadlines: ' . $result['error']);
        }

        $deadlines = $result['deadlines'];

        $filename = 'annual_fees_' . now()->format('Y-m-d_H-i-s') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($deadlines) {
            $file = fopen('php://output', 'w');

            // Add BOM for UTF-8
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Headers
            fputcsv($file, [
                'Patent Ref',
                'Application Title',
                'Country',
                'Fee Year',
                'Due Date',
                'Amount',
                'Currency',
                'Status',
                'Client Confirmation',
                'Next Action',
                'Priority'
            ]);

            // Data
            foreach ($deadlines as $deadline) {
                fputcsv($file, [
                    $deadline->patent->aipt_ref ?? 'N/A',
                    $deadline->patent->application_title ?? 'N/A',
                    $deadline->country->name ?? 'N/A',
                    $deadline->fee_year,
                    $deadline->due_date->format('Y-m-d'),
                    $deadline->total_amount_due,
                    $deadline->currency,
                    ucfirst($deadline->status),
                    ucfirst($deadline->client_confirmation_status),
                    $deadline->next_action,
                    ucfirst($deadline->priority)
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
