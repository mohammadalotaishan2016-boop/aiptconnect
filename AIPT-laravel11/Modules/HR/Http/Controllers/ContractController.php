<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Modules\HR\Entities\Contract;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Benefit;

class ContractController extends Controller
{
    /**
     * Constructor with middleware
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of contracts
     */
    public function index(Request $request): View
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee || !auth()->user()->hrEmployee?->canManageEmployees()) {
            abort(403, 'Unauthorized access');
        }

        // Remove the global 'active' scope to show ALL contracts (draft, active, expired, etc.)
        $query = Contract::withoutGlobalScope('active')
                        ->with(['employee', 'department', 'position', 'creator', 'approver', 'manager']);

        // Apply filters
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('contract_number', 'like', "%{$search}%")
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('external_party_name', 'like', "%{$search}%");
            });
        }

        // Date filters
        if ($request->filled('start_date')) {
            $query->where('start_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->where('end_date', '<=', $request->end_date);
        }

        // Role-based filtering
        if (auth()->user()->hrEmployee->hr_role === 'manager') {
            $query->where('department_id', auth()->user()->department_id);
        }

        // Get contracts with pagination
        $contracts = $query->latest()->paginate(15);

        // Get filter options
        $departments = Department::all();
        $employees = Employee::all();
        $contractTypes = ['employment', 'consultancy', 'service', 'partnership', 'nda', 'other'];
        $statuses = ['draft', 'active', 'expired', 'terminated', 'renewed', 'cancelled'];
        $priorities = ['low', 'medium', 'high', 'critical'];

        // Get statistics
        $stats = Contract::getContractStatistics();

        return view('hr::contracts.index', compact(
            'contracts',
            'departments',
            'employees',
            'contractTypes',
            'statuses',
            'priorities',
            'stats'
        ));
    }

    /**
     * Show the form for creating a new contract
     */
    public function create(Request $request): View
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee || !in_array(auth()->user()->hrEmployee->hr_role, ['hr_team'])) {
            abort(403, 'Unauthorized access');
        }

        // Pre-fill employee if provided
        $employee = null;
        if ($request->filled('employee_id')) {
            $employee = Employee::find($request->employee_id);
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $departments = Department::all();
        $positions = Position::where('status', 'active')->get();
        $benefits = Benefit::all();

        $contractTypes = ['employment', 'consultancy', 'service', 'partnership', 'nda', 'other'];
        $priorities = ['low', 'medium', 'high', 'critical'];
        $salaryFrequencies = ['hourly', 'daily', 'weekly', 'monthly', 'annually'];
        $currencies = ['USD', 'EUR', 'GBP', 'JPY', 'CAD', 'AUD', 'CHF', 'CNY'];

        return view('hr::contracts.create', compact(
            'employee',
            'employees',
            'departments',
            'positions',
            'benefits',
            'contractTypes',
            'priorities',
            'salaryFrequencies',
            'currencies'
        ));
    }

    /**
     * Store a newly created contract
     */
    public function store(Request $request): RedirectResponse
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee || !in_array(auth()->user()->hr_role, ['hr_team'])) {
            abort(403, 'Unauthorized access');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:employment,consultancy,service,partnership,nda,other',
            'priority' => 'required|in:low,medium,high,critical',
            'employee_id' => 'nullable|exists:hr_employees,id',
            'department_id' => 'nullable|exists:hr_departments,id',
            'position_id' => 'nullable|exists:hr_positions,id',
            'external_party_name' => 'nullable|string|max:255',
            'external_party_type' => 'nullable|string|max:100',
            'external_party_contact' => 'nullable|string|max:255',
            'external_party_email' => 'nullable|email|max:255',
            'external_party_phone' => 'nullable|string|max:20',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'probation_end_date' => 'nullable|date|after:start_date',
            'notice_period_days' => 'nullable|integer|min:0',
            'is_renewable' => 'boolean',
            'renewal_term_months' => 'nullable|integer|min:1',
            'max_renewals' => 'nullable|integer|min:0',
            'base_salary' => 'nullable|numeric|min:0',
            'salary_currency' => 'nullable|string|size:3',
            'salary_frequency' => 'nullable|in:hourly,daily,weekly,monthly,annually',
            'bonus_amount' => 'nullable|numeric|min:0',
            'bonus_type' => 'nullable|string|max:100',
            'allowance_amount' => 'nullable|numeric|min:0',
            'allowance_type' => 'nullable|string|max:100',
            'working_hours_per_week' => 'nullable|integer|min:1|max:168',
            'work_location' => 'nullable|string|max:255',
            'remote_work_allowed' => 'boolean',
            'remote_work_days_per_week' => 'nullable|integer|min:0|max:7',
            'work_schedule' => 'nullable|string',
            'job_responsibilities' => 'nullable|string',
            'performance_expectations' => 'nullable|string',
            'benefits_included' => 'nullable|array',
            'additional_perks' => 'nullable|string',
            'health_insurance' => 'boolean',
            'dental_insurance' => 'boolean',
            'vision_insurance' => 'boolean',
            'life_insurance' => 'boolean',
            'retirement_plan' => 'boolean',
            'paid_time_off' => 'boolean',
            'pto_days_per_year' => 'nullable|integer|min:0',
            'legal_requirements' => 'nullable|string',
            'compliance_notes' => 'nullable|string',
            'governing_law' => 'nullable|string|max:255',
            'jurisdiction' => 'nullable|string|max:255',
            'confidentiality_terms' => 'nullable|string',
            'non_compete_terms' => 'nullable|string',
            'intellectual_property_terms' => 'nullable|string',
            'manager_id' => 'nullable|exists:users,id',
            'approval_notes' => 'nullable|string',
            'requires_review' => 'boolean',
            'next_review_date' => 'nullable|date|after:start_date',
            'notes' => 'nullable|string',
            'internal_notes' => 'nullable|string',
            'contract_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
        ]);

        try {
            DB::beginTransaction();

            $contractData = $request->except(['contract_file']);
            $contractData['created_by'] = auth()->id();
            $contractData['status'] = 'draft';

            // Handle contract file upload
            if ($request->hasFile('contract_file')) {
                $file = $request->file('contract_file');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('contracts', $fileName, 'public');
                
                $contractData['contract_file_path'] = $filePath;
                $contractData['contract_file_name'] = $fileName;
                $contractData['contract_file_type'] = $file->getClientMimeType();
                $contractData['contract_file_size'] = $file->getSize();
            }

            $contract = Contract::create($contractData);

            // Add to change history
            $contract->addChangeHistory('created', 'Contract created');

            DB::commit();

            return redirect()->route('hr.contracts.show', $contract)
                           ->with('success', 'Contract created successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Contract creation failed: ' . $e->getMessage());
            
            return back()->withInput()
                        ->with('error', 'Failed to create contract. Please try again.');
        }
    }

    /**
     * Display the specified contract
     */
    public function show($id): View
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee) {
            abort(403, 'Unauthorized access');
        }

        // Get contract without global scope to show all statuses
        $contract = Contract::withoutGlobalScope('active')->findOrFail($id);

        // Role-based access control
        if (auth()->user()->hrEmployee->hr_role === 'employee' && $contract->employee_id !== auth()->user()->hrEmployee->id) {
            abort(403, 'Unauthorized access');
        }

        if (auth()->user()->hrEmployee?->isDepartmentScoped() && $contract->department_id !== auth()->user()->department_id) {
            abort(403, 'Unauthorized access');
        }

        $contract->load(['employee', 'department', 'position', 'creator', 'approver', 'manager', 'documents']);

        return view('hr::contracts.show', compact('contract'));
    }

    /**
     * Show the form for editing the specified contract
     */
    public function edit($id): View
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee || !in_array(auth()->user()->hrEmployee->hr_role, ['hr_team'])) {
            abort(403, 'Unauthorized access');
        }

        // Get contract without global scope
        $contract = Contract::withoutGlobalScope('active')->findOrFail($id);

        // Only allow editing draft contracts
        if ($contract->status !== 'draft') {
            return redirect()->route('hr.contracts.show', $contract->id)
                           ->with('error', 'Only draft contracts can be edited');
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $departments = Department::all();
        $positions = Position::where('status', 'active')->get();
        $benefits = Benefit::all();

        $contractTypes = ['employment', 'consultancy', 'service', 'partnership', 'nda', 'other'];
        $priorities = ['low', 'medium', 'high', 'critical'];
        $salaryFrequencies = ['hourly', 'daily', 'weekly', 'monthly', 'annually'];
        $currencies = ['USD', 'EUR', 'GBP', 'JPY', 'CAD', 'AUD', 'CHF', 'CNY'];

        return view('hr::contracts.edit', compact(
            'contract',
            'employees',
            'departments',
            'positions',
            'benefits',
            'contractTypes',
            'priorities',
            'salaryFrequencies',
            'currencies'
        ));
    }

    /**
     * Update the specified contract
     */
    public function update(Request $request, $id): RedirectResponse
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee || !in_array(auth()->user()->hrEmployee->hr_role, ['hr_team'])) {
            abort(403, 'Unauthorized access');
        }

        // Get contract without global scope
        $contract = Contract::withoutGlobalScope('active')->findOrFail($id);

        // Only allow updating draft contracts
        if ($contract->status !== 'draft') {
            return redirect()->route('hr.contracts.show', $contract->id)
                           ->with('error', 'Only draft contracts can be updated');
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:employment,consultancy,service,partnership,nda,other',
            'priority' => 'required|in:low,medium,high,critical',
            'employee_id' => 'nullable|exists:hr_employees,id',
            'department_id' => 'nullable|exists:hr_departments,id',
            'position_id' => 'nullable|exists:hr_positions,id',
            'external_party_name' => 'nullable|string|max:255',
            'external_party_type' => 'nullable|string|max:100',
            'external_party_contact' => 'nullable|string|max:255',
            'external_party_email' => 'nullable|email|max:255',
            'external_party_phone' => 'nullable|string|max:20',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'probation_end_date' => 'nullable|date|after:start_date',
            'notice_period_days' => 'nullable|integer|min:0',
            'is_renewable' => 'boolean',
            'renewal_term_months' => 'nullable|integer|min:1',
            'max_renewals' => 'nullable|integer|min:0',
            'base_salary' => 'nullable|numeric|min:0',
            'salary_currency' => 'nullable|string|size:3',
            'salary_frequency' => 'nullable|in:hourly,daily,weekly,monthly,annually',
            'bonus_amount' => 'nullable|numeric|min:0',
            'bonus_type' => 'nullable|string|max:100',
            'allowance_amount' => 'nullable|numeric|min:0',
            'allowance_type' => 'nullable|string|max:100',
            'working_hours_per_week' => 'nullable|integer|min:1|max:168',
            'work_location' => 'nullable|string|max:255',
            'remote_work_allowed' => 'boolean',
            'remote_work_days_per_week' => 'nullable|integer|min:0|max:7',
            'work_schedule' => 'nullable|string',
            'job_responsibilities' => 'nullable|string',
            'performance_expectations' => 'nullable|string',
            'benefits_included' => 'nullable|array',
            'additional_perks' => 'nullable|string',
            'health_insurance' => 'boolean',
            'dental_insurance' => 'boolean',
            'vision_insurance' => 'boolean',
            'life_insurance' => 'boolean',
            'retirement_plan' => 'boolean',
            'paid_time_off' => 'boolean',
            'pto_days_per_year' => 'nullable|integer|min:0',
            'legal_requirements' => 'nullable|string',
            'compliance_notes' => 'nullable|string',
            'governing_law' => 'nullable|string|max:255',
            'jurisdiction' => 'nullable|string|max:255',
            'confidentiality_terms' => 'nullable|string',
            'non_compete_terms' => 'nullable|string',
            'intellectual_property_terms' => 'nullable|string',
            'manager_id' => 'nullable|exists:users,id',
            'approval_notes' => 'nullable|string',
            'requires_review' => 'boolean',
            'next_review_date' => 'nullable|date|after:start_date',
            'notes' => 'nullable|string',
            'internal_notes' => 'nullable|string',
            'contract_file' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
        ]);

        try {
            DB::beginTransaction();

            $contractData = $request->except(['contract_file']);

            // Handle contract file upload
            if ($request->hasFile('contract_file')) {
                // Delete old file if exists
                if ($contract->contract_file_path) {
                    Storage::disk('public')->delete($contract->contract_file_path);
                }

                $file = $request->file('contract_file');
                $fileName = time() . '_' . $file->getClientOriginalName();
                $filePath = $file->storeAs('contracts', $fileName, 'public');
                
                $contractData['contract_file_path'] = $filePath;
                $contractData['contract_file_name'] = $fileName;
                $contractData['contract_file_type'] = $file->getClientMimeType();
                $contractData['contract_file_size'] = $file->getSize();
            }

            $contract->update($contractData);

            // Add to change history
            $contract->addChangeHistory('updated', 'Contract updated');

            DB::commit();

            return redirect()->route('hr.contracts.show', $contract)
                           ->with('success', 'Contract updated successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Contract update failed: ' . $e->getMessage());
            
            return back()->withInput()
                        ->with('error', 'Failed to update contract. Please try again.');
        }
    }

    /**
     * Remove the specified contract
     */
    public function destroy($id): RedirectResponse
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee || !in_array(auth()->user()->hrEmployee->hr_role, ['hr_team'])) {
            abort(403, 'Unauthorized access');
        }

        // Get contract without global scope
        $contract = Contract::withoutGlobalScope('active')->findOrFail($id);

        // Only allow deleting draft contracts
        if ($contract->status !== 'draft') {
            return redirect()->route('hr.contracts.show', $contract->id)
                           ->with('error', 'Only draft contracts can be deleted');
        }

        try {
            // Delete contract file if exists
            if ($contract->contract_file_path) {
                Storage::disk('public')->delete($contract->contract_file_path);
            }

            $contract->delete();

            return redirect()->route('hr.contracts.index')
                           ->with('success', 'Contract deleted successfully');

        } catch (\Exception $e) {
            Log::error('Contract deletion failed: ' . $e->getMessage());
            
            return back()->with('error', 'Failed to delete contract. Please try again.');
        }
    }

    /**
     * Approve a contract
     */
    public function approve(Request $request, $id): RedirectResponse
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee || !in_array(auth()->user()->hrEmployee->hr_role, ['hr_team'])) {
            abort(403, 'Unauthorized access');
        }

        // Get contract without global scope
        $contract = Contract::withoutGlobalScope('active')->findOrFail($id);

        if ($contract->status !== 'draft') {
            return back()->with('error', 'Only draft contracts can be approved');
        }

        $request->validate([
            'approval_notes' => 'nullable|string',
        ]);

        try {
            $contract->update([
                'status' => 'active',
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'approval_notes' => $request->approval_notes,
            ]);

            // Add to change history
            $contract->addChangeHistory('approved', 'Contract approved by ' . auth()->user()->name);

            return back()->with('success', 'Contract approved successfully');

        } catch (\Exception $e) {
            Log::error('Contract approval failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to approve contract');
        }
    }

    /**
     * Reject a contract
     */
    public function reject(Request $request, $id): RedirectResponse
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee || !in_array(auth()->user()->hrEmployee->hr_role, ['hr_team'])) {
            abort(403, 'Unauthorized access');
        }

        // Get contract without global scope
        $contract = Contract::withoutGlobalScope('active')->findOrFail($id);

        if ($contract->status !== 'draft') {
            return back()->with('error', 'Only draft contracts can be rejected');
        }

        $request->validate([
            'rejection_reason' => 'required|string',
        ]);

        try {
            $contract->update([
                'status' => 'cancelled',
                'rejection_reason' => $request->rejection_reason,
            ]);

            // Add to change history
            $contract->addChangeHistory('rejected', 'Contract rejected: ' . $request->rejection_reason);

            return back()->with('success', 'Contract rejected successfully');

        } catch (\Exception $e) {
            Log::error('Contract rejection failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to reject contract');
        }
    }

    /**
     * Renew a contract
     */
    public function renew(Request $request, $id): RedirectResponse
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee || !in_array(auth()->user()->hrEmployee->hr_role, ['hr_team'])) {
            abort(403, 'Unauthorized access');
        }

        // Get contract without global scope
        $contract = Contract::withoutGlobalScope('active')->findOrFail($id);

        if (!$contract->canBeRenewed()) {
            return back()->with('error', 'Contract cannot be renewed');
        }

        $request->validate([
            'renewal_term_months' => 'required|integer|min:1',
            'renewal_notes' => 'nullable|string',
        ]);

        try {
            DB::beginTransaction();

            // Create new contract based on the current one
            $newContractData = $contract->toArray();
            unset($newContractData['id'], $newContractData['created_at'], $newContractData['updated_at']);
            
            $newContractData['status'] = 'draft';
            $newContractData['start_date'] = $contract->end_date ? $contract->end_date->addDay() : now();
            $newContractData['end_date'] = $newContractData['start_date']->copy()->addMonths((int) $request->renewal_term_months);
            $newContractData['renewal_date'] = now();
            $newContractData['created_by'] = auth()->id();
            $newContractData['approval_notes'] = $request->renewal_notes;

            $newContract = Contract::create($newContractData);

            // Update original contract
            $contract->update([
                'status' => 'renewed',
                'renewal_date' => now(),
            ]);

            // Add to change history
            $contract->addChangeHistory('renewed', 'Contract renewed - New contract: ' . $newContract->contract_number);
            $newContract->addChangeHistory('created', 'Contract created as renewal of ' . $contract->contract_number);

            DB::commit();

            return redirect()->route('hr.contracts.show', $newContract)
                           ->with('success', 'Contract renewed successfully');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Contract renewal failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to renew contract');
        }
    }

    /**
     * Terminate a contract
     */
    public function terminate(Request $request, $id): RedirectResponse
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee || !in_array(auth()->user()->hrEmployee->hr_role, ['hr_team'])) {
            abort(403, 'Unauthorized access');
        }

        // Get contract without global scope
        $contract = Contract::withoutGlobalScope('active')->findOrFail($id);

        if (!$contract->canBeTerminated()) {
            return back()->with('error', 'Contract cannot be terminated');
        }

        $request->validate([
            'termination_reason' => 'required|string',
            'termination_type' => 'required|in:voluntary,involuntary,mutual,expiration',
            'termination_notes' => 'nullable|string',
            'severance_pay' => 'nullable|numeric|min:0',
        ]);

        try {
            $contract->update([
                'status' => 'terminated',
                'termination_date' => now(),
                'termination_reason' => $request->termination_reason,
                'termination_type' => $request->termination_type,
                'termination_notes' => $request->termination_notes,
                'severance_pay' => $request->severance_pay,
            ]);

            // Add to change history
            $contract->addChangeHistory('terminated', 'Contract terminated: ' . $request->termination_reason);

            return back()->with('success', 'Contract terminated successfully');

        } catch (\Exception $e) {
            Log::error('Contract termination failed: ' . $e->getMessage());
            return back()->with('error', 'Failed to terminate contract');
        }
    }

    /**
     * Download contract file
     */
    public function download($id): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee) {
            abort(403, 'Unauthorized access');
        }

        // Get contract without global scope
        $contract = Contract::withoutGlobalScope('active')->findOrFail($id);

        // Role-based access control
        if (auth()->user()->hrEmployee->hr_role === 'employee' && $contract->employee_id !== auth()->user()->hrEmployee->id) {
            abort(403, 'Unauthorized access');
        }

        if (auth()->user()->hrEmployee?->isDepartmentScoped() && $contract->department_id !== auth()->user()->department_id) {
            abort(403, 'Unauthorized access');
        }

        if (!$contract->contract_file_path || !Storage::disk('public')->exists($contract->contract_file_path)) {
            abort(404, 'Contract file not found');
        }

        return Storage::disk('public')->download(
            $contract->contract_file_path,
            $contract->contract_file_name
        );
    }

    /**
     * Get contracts for API
     */
    public function apiContracts(Request $request): JsonResponse
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Remove global scope to show all contracts
        $query = Contract::withoutGlobalScope('active')
                        ->with(['employee', 'department', 'position']);

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // Role-based filtering
        if (auth()->user()->hrEmployee->hr_role === 'employee') {
            $query->where('employee_id', auth()->user()->hrEmployee->id);
        } elseif (auth()->user()->hrEmployee->hr_role === 'manager') {
            $query->where('department_id', auth()->user()->department_id);
        }

        $contracts = $query->latest()->get();

        return response()->json([
            'success' => true,
            'data' => $contracts
        ]);
    }

    /**
     * Get contract statistics for dashboard
     */
    public function statistics(): JsonResponse
    {
        // Check access permissions
        if (!auth()->user()->hrEmployee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $stats = Contract::getContractStatistics();

        // Add role-based statistics
        if (auth()->user()->hrEmployee->hr_role === 'manager') {
            $departmentId = auth()->user()->department_id;
            $stats['department_contracts'] = Contract::where('department_id', $departmentId)->count();
            $stats['department_active'] = Contract::where('department_id', $departmentId)->where('status', 'active')->count();
            $stats['department_expiring'] = Contract::where('department_id', $departmentId)->expiring(30)->count();
        }

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}































