<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Modules\HR\Entities\SalaryConfirmation;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;

class SalaryConfirmationController extends Controller
{
    /**
     * Display a listing of salary confirmations
     */
    public function index()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $query = SalaryConfirmation::with(['employee.department', 'employee.position']);

        // Filter based on role
        if ($employee->hasOrganizationScope()) {
            // HR team can see all salary confirmations
        } elseif ($employee->isDepartmentScoped()) {
            // Managers can see salary confirmations from their department
            $query->whereHas('employee', function($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            });
        } else {
            // Employees can only see their own salary confirmations
            $query->where('employee_id', $employee->id);
        }

        $salaryConfirmations = $query->latest()->paginate(15);

        return view('hr::salary-confirmations.index', compact('salaryConfirmations'));
    }

    /**
     * Show the form for creating a new salary confirmation
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can create salary confirmations
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $months = $this->getAvailableMonths();

        return view('hr::salary-confirmations.create', compact('employees', 'months'));
    }

    /**
     * Store a newly created salary confirmation
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can create salary confirmations
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:hr_employees,id',
            'month_year' => 'required|string|max:7', // Format: YYYY-MM
            'salary_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'payment_method' => 'required|in:bank_transfer,check,cash,other',
            'payment_date' => 'nullable|date',
            'bank_transaction_id' => 'nullable|string|max:255',
            'salary_breakdown' => 'nullable|array',
            'deductions' => 'nullable|array',
            'bonuses' => 'nullable|array',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if salary confirmation already exists for this employee and month
        $existingConfirmation = SalaryConfirmation::where('employee_id', $request->employee_id)
            ->where('month_year', $request->month_year)
            ->first();

        if ($existingConfirmation) {
            return redirect()->back()
                ->with('error', 'Salary confirmation already exists for this employee and month')
                ->withInput();
        }

        try {
            $salaryConfirmation = SalaryConfirmation::create([
                'employee_id' => $request->employee_id,
                'month_year' => $request->month_year,
                'salary_amount' => $request->salary_amount,
                'currency' => $request->currency,
                'payment_method' => $request->payment_method,
                'payment_date' => $request->payment_date,
                'bank_transaction_id' => $request->bank_transaction_id,
                'salary_breakdown' => $request->salary_breakdown,
                'deductions' => $request->deductions,
                'bonuses' => $request->bonuses,
                'notes' => $request->notes,
                'status' => 'pending',
            ]);

            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('success', 'Salary confirmation created successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error creating salary confirmation: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified salary confirmation
     */
    public function show(SalaryConfirmation $salaryConfirmation)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Check access permissions
        if ($employee->hr_role === 'employee' && $salaryConfirmation->employee_id !== $employee->id) {
            abort(403, 'Access denied');
        }

        if ($employee->isDepartmentScoped() && $salaryConfirmation->employee->department_id !== $employee->department_id) {
            abort(403, 'Access denied');
        }

        $salaryConfirmation->load(['employee.department', 'employee.position', 'processedBy']);

        return view('hr::salary-confirmations.show', compact('salaryConfirmation'));
    }

    /**
     * Show the form for editing the specified salary confirmation
     */
    public function edit(SalaryConfirmation $salaryConfirmation)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can edit salary confirmations
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        // Cannot edit confirmed or disputed salary confirmations
        if (in_array($salaryConfirmation->status, ['confirmed', 'disputed'])) {
            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('error', 'Cannot edit confirmed or disputed salary confirmations');
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $months = $this->getAvailableMonths();

        return view('hr::salary-confirmations.edit', compact('salaryConfirmation', 'employees', 'months'));
    }

    /**
     * Update the specified salary confirmation
     */
    public function update(Request $request, SalaryConfirmation $salaryConfirmation)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can update salary confirmations
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        // Cannot update confirmed or disputed salary confirmations
        if (in_array($salaryConfirmation->status, ['confirmed', 'disputed'])) {
            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('error', 'Cannot update confirmed or disputed salary confirmations');
        }

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:hr_employees,id',
            'month_year' => 'required|string|max:7',
            'salary_amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'payment_method' => 'required|in:bank_transfer,check,cash,other',
            'payment_date' => 'nullable|date',
            'bank_transaction_id' => 'nullable|string|max:255',
            'salary_breakdown' => 'nullable|array',
            'deductions' => 'nullable|array',
            'bonuses' => 'nullable|array',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if salary confirmation already exists for this employee and month (excluding current)
        $existingConfirmation = SalaryConfirmation::where('employee_id', $request->employee_id)
            ->where('month_year', $request->month_year)
            ->where('id', '!=', $salaryConfirmation->id)
            ->first();

        if ($existingConfirmation) {
            return redirect()->back()
                ->with('error', 'Salary confirmation already exists for this employee and month')
                ->withInput();
        }

        try {
            $salaryConfirmation->update([
                'employee_id' => $request->employee_id,
                'month_year' => $request->month_year,
                'salary_amount' => $request->salary_amount,
                'currency' => $request->currency,
                'payment_method' => $request->payment_method,
                'payment_date' => $request->payment_date,
                'bank_transaction_id' => $request->bank_transaction_id,
                'salary_breakdown' => $request->salary_breakdown,
                'deductions' => $request->deductions,
                'bonuses' => $request->bonuses,
                'notes' => $request->notes,
            ]);

            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('success', 'Salary confirmation updated successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating salary confirmation: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified salary confirmation
     */
    public function destroy(SalaryConfirmation $salaryConfirmation)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can delete salary confirmations
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        // Cannot delete confirmed or disputed salary confirmations
        if (in_array($salaryConfirmation->status, ['confirmed', 'disputed'])) {
            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('error', 'Cannot delete confirmed or disputed salary confirmations');
        }

        try {
            $salaryConfirmation->delete();
            
            return redirect()->route('hr.salary-confirmations.index')
                ->with('success', 'Salary confirmation deleted successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error deleting salary confirmation: ' . $e->getMessage());
        }
    }

    /**
     * Confirm salary receipt
     */
    public function confirm(Request $request, SalaryConfirmation $salaryConfirmation)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only the employee (or an admin) can confirm their own salary
        if ($salaryConfirmation->employee_id !== $employee->id && ! $employee->actsAsAdmin) {
            abort(403, 'Access denied');
        }

        // Cannot confirm already processed salary confirmations
        if (in_array($salaryConfirmation->status, ['confirmed', 'disputed'])) {
            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('error', 'Salary confirmation has already been processed');
        }

        try {
            $updateData = [
                'status' => 'confirmed',
                'confirmed_at' => Carbon::now(),
            ];
            
            // Add notes if provided
            if ($request->has('notes') && !empty($request->notes)) {
                $updateData['notes'] = $request->notes;
            }
            
            $salaryConfirmation->update($updateData);

            // Return JSON response for AJAX requests
            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Salary receipt confirmed successfully'
                ]);
            }

            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('success', 'Salary receipt confirmed successfully');
        } catch (\Exception $e) {
            $errorMessage = 'Error confirming salary receipt: ' . $e->getMessage();
            
            // Return JSON response for AJAX requests
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage
                ], 500);
            }

            return redirect()->back()
                ->with('error', $errorMessage);
        }
    }

    /**
     * Dispute salary confirmation
     */
    public function dispute(Request $request, SalaryConfirmation $salaryConfirmation)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only the employee (or an admin) can dispute their own salary
        if ($salaryConfirmation->employee_id !== $employee->id && ! $employee->actsAsAdmin) {
            abort(403, 'Access denied');
        }

        // Cannot dispute already processed salary confirmations
        if (in_array($salaryConfirmation->status, ['confirmed', 'disputed'])) {
            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('error', 'Salary confirmation has already been processed');
        }

        $validator = Validator::make($request->all(), [
            'dispute_reason' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $updateData = [
                'status' => 'disputed',
                'dispute_reason' => $request->dispute_reason,
                'disputed_at' => Carbon::now(),
            ];
            
            // Combine dispute reason and details into notes if details provided
            if ($request->has('dispute_details') && !empty($request->dispute_details)) {
                $notes = 'Dispute Reason: ' . $request->dispute_reason;
                if (!empty($request->dispute_details)) {
                    $notes .= '\n\nAdditional Details: ' . $request->dispute_details;
                }
                $updateData['notes'] = $notes;
            }
            
            $salaryConfirmation->update($updateData);

            // Return JSON response for AJAX requests
            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Salary dispute submitted successfully'
                ]);
            }

            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('success', 'Salary dispute submitted successfully');
        } catch (\Exception $e) {
            $errorMessage = 'Error submitting salary dispute: ' . $e->getMessage();
            
            // Return JSON response for AJAX requests
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $errorMessage
                ], 500);
            }

            return redirect()->back()
                ->with('error', $errorMessage);
        }
    }

    /**
     * Mark salary as set (HR team action)
     */
    public function markSet(Request $request, SalaryConfirmation $salaryConfirmation)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can mark salary as set
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        // Cannot mark already processed salary confirmations
        if (in_array($salaryConfirmation->status, ['confirmed', 'disputed'])) {
            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('error', 'Salary confirmation has already been processed');
        }

        try {
            $salaryConfirmation->update([
                'is_processed' => true,
                'processed_at' => Carbon::now(),
                'processed_by' => $employee->id,
            ]);

            return redirect()->route('hr.salary-confirmations.show', $salaryConfirmation)
                ->with('success', 'Salary marked as set successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error marking salary as set: ' . $e->getMessage());
        }
    }

    /**
     * Show monthly salary confirmations
     */
    public function monthly()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $currentMonth = Carbon::now()->format('Y-m');
        $salaryConfirmations = SalaryConfirmation::with(['employee.department', 'employee.position'])
            ->where('month_year', $currentMonth)
            ->latest()
            ->paginate(15);

        return view('hr::salary-confirmations.monthly', compact('salaryConfirmations', 'currentMonth'));
    }

    /**
     * Employee: Show my salary confirmations
     */
    public function mySalary()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee || $employee->hr_role !== 'employee') {
            abort(403, 'Access denied');
        }

        $salaryConfirmations = SalaryConfirmation::where('employee_id', $employee->id)
            ->latest()
            ->paginate(15);

        return view('hr::salary-confirmations.my-salary', compact('salaryConfirmations'));
    }

    /**
     * Generate monthly salary confirmations for all active employees
     */
    public function generateMonthly(Request $request)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can generate monthly salary confirmations
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        $validator = Validator::make($request->all(), [
            'month_year' => 'required|string|max:7', // Format: YYYY-MM
            'default_salary' => 'nullable|numeric|min:0',
            'default_currency' => 'nullable|string|max:3',
            'payment_method' => 'nullable|in:bank_transfer,check,cash,other',
            'payment_date' => 'nullable|date',
            'notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        $monthYear = $request->month_year;
        $defaultSalary = $request->default_salary;
        $defaultCurrency = $request->default_currency ?? 'EGP';
        $paymentMethod = $request->payment_method ?? 'bank_transfer';
        $paymentDate = $request->payment_date ?? now()->format('Y-m-d');
        $notes = $request->notes;

        try {
            // Check if confirmations already exist for this month
            $existingCount = SalaryConfirmation::where('month_year', $monthYear)->count();
            if ($existingCount > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Salary confirmations already exist for {$monthYear}. Cannot generate duplicates."
                ], 400);
            }

            // Get all active employees
            $activeEmployees = Employee::where('employment_status', 'active')->get();
            
            if ($activeEmployees->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No active employees found to generate salary confirmations for.'
                ], 400);
            }

            $generatedCount = 0;
            $errors = [];

            foreach ($activeEmployees as $employee) {
                try {
                    // Determine salary amount
                    $salaryAmount = $defaultSalary;
                    if (!$salaryAmount) {
                        // Use employee's current salary if available
                        $salaryAmount = $employee->salary ?? 0;
                    }

                    if ($salaryAmount <= 0) {
                        $errors[] = "Employee {$employee->full_name} has no valid salary amount";
                        continue;
                    }

                    // Create salary confirmation
                    SalaryConfirmation::create([
                        'employee_id' => $employee->id,
                        'month_year' => $monthYear,
                        'salary_amount' => $salaryAmount,
                        'currency' => $defaultCurrency,
                        'payment_method' => $paymentMethod,
                        'payment_date' => $paymentDate,
                        'notes' => $notes,
                        'status' => 'pending',
                        'created_by' => $user->id,
                    ]);

                    $generatedCount++;
                } catch (\Exception $e) {
                    $errors[] = "Failed to create confirmation for {$employee->full_name}: " . $e->getMessage();
                }
            }

            $message = "Successfully generated {$generatedCount} salary confirmations for {$monthYear}";
            if (!empty($errors)) {
                $message .= ". Some errors occurred: " . implode(', ', array_slice($errors, 0, 3));
                if (count($errors) > 3) {
                    $message .= " and " . (count($errors) - 3) . " more";
                }
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'generated_count' => $generatedCount,
                'errors' => $errors
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating salary confirmations: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get available months for salary confirmations
     */
    private function getAvailableMonths()
    {
        $months = [];
        $currentDate = Carbon::now();
        
        // Generate last 12 months
        for ($i = 0; $i < 12; $i++) {
            $date = $currentDate->copy()->subMonths($i);
            $months[$date->format('Y-m')] = $date->format('F Y');
        }
        
        return $months;
    }
}
