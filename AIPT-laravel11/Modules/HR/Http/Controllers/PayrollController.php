<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Payroll;
use Modules\HR\Entities\Employee;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PayrollController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of payrolls
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = Payroll::with(['employee', 'employee.department', 'employee.position']);

        // Filter by payroll period
        if ($request->filled('payroll_period')) {
            $query->where('month_year', $request->payroll_period);
        }

        // Filter by employee
        if ($request->filled('employee_id')) {
            $query->where('employee_id', $request->employee_id);
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->whereHas('employee', function ($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->where('pay_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('pay_date', '<=', $request->end_date);
        }

        if (!$employee) {
            // For development, show all payrolls
            $payrolls = $query->orderBy('pay_date', 'desc')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $payrolls = $query->orderBy('pay_date', 'desc')->paginate(15);
                    break;
                case 'manager':
                    $payrolls = $query->whereHas('employee', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->orderBy('pay_date', 'desc')->paginate(15);
                    break;
                case 'employee':
                    $payrolls = $query->where('employee_id', $employee->id)
                        ->orderBy('pay_date', 'desc')
                        ->paginate(15);
                    break;
                default:
                    $payrolls = collect();
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $payrollPeriods = Payroll::distinct()->pluck('month_year')->sort()->reverse();

        return view('hr::payrolls.index', compact('payrolls', 'employees', 'departments', 'payrollPeriods'));
    }

    /**
     * Show the form for creating a new payroll
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $currentMonth = Carbon::now()->format('Y-m');
        $payrollPeriods = [
            $currentMonth => $currentMonth,
            Carbon::now()->subMonth()->format('Y-m') => Carbon::now()->subMonth()->format('Y-m'),
            Carbon::now()->addMonth()->format('Y-m') => Carbon::now()->addMonth()->format('Y-m'),
        ];
        $statuses = ['draft', 'calculated', 'approved', 'processed', 'paid', 'cancelled'];

        return view('hr::payrolls.create', compact('employees', 'payrollPeriods', 'statuses'));
    }

    /**
     * Store a newly created payroll
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:hr_employees,id',
            'month_year' => 'required|string|max:50',
            'pay_date' => 'required|date',
            'basic_salary' => 'required|numeric|min:0',
            'allowances' => 'nullable|numeric|min:0',
            'overtime_pay' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'commission' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'insurance_deduction' => 'nullable|numeric|min:0',
            'loan_deduction' => 'nullable|numeric|min:0',
            'other_deductions' => 'nullable|numeric|min:0',
            'net_salary' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'payment_method' => 'required|in:bank_transfer,cash,check,digital_wallet',
            'bank_account' => 'nullable|string|max:255',
            'status' => 'required|in:draft,calculated,approved,processed,paid,cancelled',
            'notes' => 'nullable|string',
            'working_days' => 'required|integer|min:1|max:31',
            'overtime_hours' => 'nullable|numeric|min:0',
            'leave_days' => 'nullable|integer|min:0',
            'late_days' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if payroll already exists for this employee and period
        $existingPayroll = Payroll::where('employee_id', $request->employee_id)
            ->where('month_year', $request->month_year)
            ->first();

        if ($existingPayroll) {
            return redirect()->back()
                ->with('error', 'Payroll already exists for this employee and period.')
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $payroll = Payroll::create($request->all());

            DB::commit();

            return redirect()->route('hr.payrolls.show', $payroll->id)
                ->with('success', 'Payroll created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create payroll: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified payroll
     */
    public function show($id)
    {
        $payroll = Payroll::with(['employee', 'employee.department', 'employee.position'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all payrolls
                    break;
                case 'manager':
                    // Managers can only see payrolls of employees in their department
                    if ($payroll->employee->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can only see their own payrolls
                    if ($payroll->employee_id !== $employee->id) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        // Calculate summary
        $summary = [
            'gross_salary' => $payroll->basic_salary + $payroll->allowances + $payroll->overtime_pay + $payroll->bonus + $payroll->commission,
            'total_deductions' => $payroll->deductions + $payroll->tax_amount + $payroll->insurance_deduction + $payroll->loan_deduction + $payroll->other_deductions,
            'net_pay' => $payroll->net_salary,
        ];

        return view('hr::payrolls.show', compact('payroll', 'summary'));
    }

    /**
     * Show the form for editing the specified payroll
     */
    public function edit($id)
    {
        $payroll = Payroll::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $currentMonth = Carbon::now()->format('Y-m');
        $payrollPeriods = [
            $currentMonth => $currentMonth,
            Carbon::now()->subMonth()->format('Y-m') => Carbon::now()->subMonth()->format('Y-m'),
            Carbon::now()->addMonth()->format('Y-m') => Carbon::now()->addMonth()->format('Y-m'),
        ];
        $statuses = ['draft', 'calculated', 'approved', 'processed', 'paid', 'cancelled'];

        return view('hr::payrolls.edit', compact('payroll', 'employees', 'payrollPeriods', 'statuses'));
    }

    /**
     * Update the specified payroll
     */
    public function update(Request $request, $id)
    {
        $payroll = Payroll::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:hr_employees,id',
            'month_year' => 'required|string|max:50',
            'pay_date' => 'required|date',
            'basic_salary' => 'required|numeric|min:0',
            'allowances' => 'nullable|numeric|min:0',
            'overtime_pay' => 'nullable|numeric|min:0',
            'bonus' => 'nullable|numeric|min:0',
            'commission' => 'nullable|numeric|min:0',
            'deductions' => 'nullable|numeric|min:0',
            'tax_amount' => 'nullable|numeric|min:0',
            'insurance_deduction' => 'nullable|numeric|min:0',
            'loan_deduction' => 'nullable|numeric|min:0',
            'other_deductions' => 'nullable|numeric|min:0',
            'net_salary' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'payment_method' => 'required|in:bank_transfer,cash,check,digital_wallet',
            'bank_account' => 'nullable|string|max:255',
            'status' => 'required|in:draft,calculated,approved,processed,paid,cancelled',
            'notes' => 'nullable|string',
            'working_days' => 'required|integer|min:1|max:31',
            'overtime_hours' => 'nullable|numeric|min:0',
            'leave_days' => 'nullable|integer|min:0',
            'late_days' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if payroll already exists for this employee and period (excluding current)
        if ($request->employee_id !== $payroll->employee_id || $request->payroll_period !== $payroll->month_year) {
            $existingPayroll = Payroll::where('employee_id', $request->employee_id)
                ->where('month_year', $request->payroll_period)
                ->where('id', '!=', $id)
                ->first();

            if ($existingPayroll) {
                return redirect()->back()
                    ->with('error', 'Payroll already exists for this employee and period.')
                    ->withInput();
            }
        }

        try {
            DB::beginTransaction();

            $payroll->update($request->all());

            DB::commit();

            return redirect()->route('hr.payrolls.show', $payroll->id)
                ->with('success', 'Payroll updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update payroll: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified payroll
     */
    public function destroy($id)
    {
        $payroll = Payroll::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        // Check if payroll is already processed or paid
        if (in_array($payroll->status, ['processed', 'paid'])) {
            return redirect()->back()
                ->with('error', 'Cannot delete payroll that is already processed or paid.');
        }

        try {
            DB::beginTransaction();

            $payroll->delete();

            DB::commit();

            return redirect()->route('hr.payrolls.index')
                ->with('success', 'Payroll deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete payroll: ' . $e->getMessage());
        }
    }

    /**
     * Update payroll status
     */
    public function updateStatus(Request $request, $id)
    {
        $payroll = Payroll::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:draft,calculated,approved,processed,paid,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $data = ['status' => $request->status];
            
            // Set payment date if status is paid
            if ($request->status === 'paid') {
                $data['payment_date'] = Carbon::now();
            }

            $payroll->update($data);
            
            return response()->json([
                'success' => true,
                'message' => 'Payroll status updated successfully',
                'status' => $payroll->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update status'], 500);
        }
    }

    /**
     * Bulk generate payrolls
     */
    public function bulkGenerate(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        if ($request->isMethod('post')) {
            $validator = Validator::make($request->all(), [
                'month_year' => 'required|string|max:50',
                'pay_date' => 'required|date',
                'employee_ids' => 'required|array',
                'employee_ids.*' => 'exists:hr_employees,id',
                'include_allowances' => 'boolean',
                'include_overtime' => 'boolean',
                'include_bonus' => 'boolean',
                'include_commission' => 'boolean',
            ]);

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            try {
                DB::beginTransaction();

                $generated = 0;
                $errors = [];

                foreach ($request->employee_ids as $employeeId) {
                    // Check if payroll already exists
                    $existingPayroll = Payroll::where('employee_id', $employeeId)
                        ->where('month_year', $request->payroll_period)
                        ->first();

                    if ($existingPayroll) {
                        $errors[] = "Payroll already exists for employee ID: {$employeeId}";
                        continue;
                    }

                    $employee = Employee::find($employeeId);
                    
                    // Calculate basic payroll
                    $basicSalary = $employee->base_salary;
                    $allowances = $request->boolean('include_allowances') ? ($employee->allowances ?? 0) : 0;
                    $overtimePay = $request->boolean('include_overtime') ? 0 : 0; // Calculate based on attendance
                    $bonus = $request->boolean('include_bonus') ? 0 : 0;
                    $commission = $request->boolean('include_commission') ? 0 : 0;
                    
                    // Basic deductions (simplified)
                    $taxAmount = $basicSalary * 0.1; // 10% tax
                    $insuranceDeduction = $basicSalary * 0.05; // 5% insurance
                    
                    $grossSalary = $basicSalary + $allowances + $overtimePay + $bonus + $commission;
                    $totalDeductions = $taxAmount + $insuranceDeduction;
                    $netSalary = $grossSalary - $totalDeductions;

                    Payroll::create([
                        'employee_id' => $employeeId,
                        'month_year' => $request->payroll_period,
                        'pay_date' => $request->pay_date,
                        'basic_salary' => $basicSalary,
                        'allowances' => $allowances,
                        'overtime_pay' => $overtimePay,
                        'bonus' => $bonus,
                        'commission' => $commission,
                        'deductions' => 0,
                        'tax_amount' => $taxAmount,
                        'insurance_deduction' => $insuranceDeduction,
                        'loan_deduction' => 0,
                        'other_deductions' => 0,
                        'net_salary' => $netSalary,
                        'currency' => $employee->currency ?? 'USD',
                        'payment_method' => 'bank_transfer',
                        'status' => 'draft',
                        'working_days' => 22, // Default working days
                        'overtime_hours' => 0,
                        'leave_days' => 0,
                        'late_days' => 0,
                    ]);

                    $generated++;
                }

                DB::commit();

                return redirect()->route('hr.payrolls.index')
                    ->with('success', "Successfully generated {$generated} payrolls.")
                    ->with('errors', $errors);
            } catch (\Exception $e) {
                DB::rollBack();
                return redirect()->back()
                    ->with('error', 'Failed to generate payrolls: ' . $e->getMessage());
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $currentMonth = Carbon::now()->format('Y-m');

        return view('hr::payrolls.bulk-generate', compact('employees', 'currentMonth'));
    }

    /**
     * Show payroll dashboard
     */
    public function dashboard()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        switch ($employee->hr_role) {
            case 'hr_team':
                case 'director':
                return $this->hrTeamDashboard();
            case 'manager':
                return $this->managerDashboard($employee);
            case 'employee':
                return $this->employeeDashboard($employee);
            default:
                return view('hr::access-denied');
        }
    }

    /**
     * HR Team Payroll Dashboard
     */
    private function hrTeamDashboard()
    {
        $stats = [
            'total_payrolls' => Payroll::count(),
            'total_paid_amount' => Payroll::where('status', 'paid')->sum('net_salary'),
            'pending_payrolls' => Payroll::whereIn('status', ['draft', 'calculated', 'approved'])->count(),
            'processed_payrolls' => Payroll::where('status', 'processed')->count(),
            'paid_payrolls' => Payroll::where('status', 'paid')->count(),
            'payrolls_by_status' => Payroll::selectRaw('status, COUNT(*) as count, SUM(net_salary) as total_amount')
                ->groupBy('status')
                ->get(),
            'monthly_totals' => Payroll::selectRaw('month_year, COUNT(*) as count, SUM(net_salary) as total_amount')
                ->groupBy('month_year')
                ->orderBy('month_year', 'desc')
                ->limit(12)
                ->get(),
        ];

        $recentPayrolls = Payroll::with(['employee', 'employee.department'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $pendingApprovals = Payroll::where('status', 'approved')
            ->with(['employee', 'employee.department'])
            ->orderBy('created_at')
            ->limit(10)
            ->get();

        return view('hr::payrolls.dashboard.hr-team', compact('stats', 'recentPayrolls', 'pendingApprovals'));
    }

    /**
     * Manager Payroll Dashboard
     */
    private function managerDashboard($employee)
    {
        $stats = [
            'department_payrolls' => Payroll::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->count(),
            'department_total_paid' => Payroll::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->where('status', 'paid')->sum('net_salary'),
            'pending_department_payrolls' => Payroll::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->whereIn('status', ['draft', 'calculated', 'approved'])->count(),
        ];

        $departmentPayrolls = Payroll::whereHas('employee', function ($q) use ($employee) {
            $q->where('department_id', $employee->department_id);
        })->with(['employee', 'employee.position'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('hr::payrolls.dashboard.manager', compact('stats', 'departmentPayrolls'));
    }

    /**
     * Employee Payroll Dashboard
     */
    private function employeeDashboard($employee)
    {
        $payrolls = Payroll::where('employee_id', $employee->id)
            ->orderBy('pay_date', 'desc')
            ->get();

        $stats = [
            'total_payrolls' => $payrolls->count(),
            'total_earned' => $payrolls->where('status', 'paid')->sum('net_salary'),
            'pending_payrolls' => $payrolls->whereIn('status', ['draft', 'calculated', 'approved'])->count(),
            'last_payroll_date' => $payrolls->where('status', 'paid')->max('pay_date'),
        ];

        return view('hr::payrolls.dashboard.employee', compact('payrolls', 'stats'));
    }

    /**
     * Show payroll report
     */
    public function report(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $employee->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');
        $status = $request->get('status');

        $query = Payroll::with(['employee', 'employee.department'])
            ->whereBetween('pay_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        $payrolls = $query->get();

        $report = [
            'total_payrolls' => $payrolls->count(),
            'total_paid_amount' => $payrolls->where('status', 'paid')->sum('net_salary'),
            'total_basic_salary' => $payrolls->sum('basic_salary'),
            'total_allowances' => $payrolls->sum('allowances'),
            'total_overtime' => $payrolls->sum('overtime_pay'),
            'total_bonus' => $payrolls->sum('bonus'),
            'total_commission' => $payrolls->sum('commission'),
            'total_deductions' => $payrolls->sum('deductions') + $payrolls->sum('tax_amount') + $payrolls->sum('insurance_deduction'),
            'payrolls_by_status' => $payrolls->groupBy('status')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_amount' => $group->sum('net_salary'),
                    ];
                }),
            'payrolls_by_department' => $payrolls->groupBy('employee.department.name')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_amount' => $group->sum('net_salary'),
                        'avg_salary' => $group->avg('net_salary'),
                    ];
                }),
            'monthly_trends' => $payrolls->groupBy(function ($payroll) {
                return Carbon::parse($payroll->pay_date)->format('Y-m');
            })->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('net_salary'),
                ];
            }),
        ];

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $statuses = ['draft', 'calculated', 'approved', 'processed', 'paid', 'cancelled'];

        return view('hr::payrolls.report', compact('report', 'startDate', 'endDate', 'departments', 'departmentId', 'statuses', 'status'));
    }

    /**
     * Export payroll data
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');
        $status = $request->get('status');

        $query = Payroll::with(['employee', 'employee.department'])
            ->whereBetween('pay_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        if ($status) {
            $query->where('status', $status);
        }

        $payrolls = $query->get();

        $filename = "payroll_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($payrolls) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Employee', 'Department', 'Payroll Period', 'Payroll Date', 'Basic Salary', 
                'Allowances', 'Overtime Pay', 'Bonus', 'Commission', 'Total Deductions', 'Net Salary', 'Status'
            ]);

            // Add data
            foreach ($payrolls as $payroll) {
                $totalDeductions = $payroll->deductions + $payroll->tax_amount + $payroll->insurance_deduction + $payroll->loan_deduction + $payroll->other_deductions;
                
                fputcsv($file, [
                    $payroll->employee->first_name . ' ' . $payroll->employee->last_name,
                    $payroll->employee->department->name,
                    $payroll->month_year,
                    $payroll->pay_date,
                    $payroll->basic_salary,
                    $payroll->allowances,
                    $payroll->overtime_pay,
                    $payroll->bonus,
                    $payroll->commission,
                    $totalDeductions,
                    $payroll->net_salary,
                    $payroll->status,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Process payroll
     */
    public function process(Request $request, $id)
    {
        $payroll = Payroll::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        if (!$payroll->canBeProcessed()) {
            return redirect()->back()
                ->with('error', 'Payroll cannot be processed in its current status.');
        }

        try {
            $payroll->process($employee->id ?? null);
            
            return redirect()->back()
                ->with('success', 'Payroll processed successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to process payroll: ' . $e->getMessage());
        }
    }

    /**
     * Approve payroll
     */
    public function approve(Request $request, $id)
    {
        $payroll = Payroll::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        if ($payroll->status !== 'processed') {
            return redirect()->back()
                ->with('error', 'Only processed payrolls can be approved.');
        }

        try {
            $payroll->approve();
            
            return redirect()->back()
                ->with('success', 'Payroll approved successfully.');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Failed to approve payroll: ' . $e->getMessage());
        }
    }
}
