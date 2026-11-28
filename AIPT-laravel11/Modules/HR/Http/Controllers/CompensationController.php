<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Compensation;
use Modules\HR\Entities\Employee;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CompensationController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of compensation records
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = Compensation::with(['employee', 'employee.department', 'employee.position']);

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

        // Filter by compensation type
        if ($request->filled('compensation_type')) {
            $query->where('compensation_type', $request->compensation_type);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->where('effective_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('effective_date', '<=', $request->end_date);
        }

        if (!$employee) {
            // For development, show all compensation records
            $compensations = $query->orderBy('effective_date', 'desc')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $compensations = $query->orderBy('effective_date', 'desc')->paginate(15);
                    break;
                case 'manager':
                    $compensations = $query->whereHas('employee', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->orderBy('effective_date', 'desc')->paginate(15);
                    break;
                case 'employee':
                    $compensations = $query->where('employee_id', $employee->id)
                        ->orderBy('effective_date', 'desc')
                        ->paginate(15);
                    break;
                default:
                    $compensations = collect();
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $compensationTypes = ['salary_increase', 'bonus', 'allowance', 'commission', 'overtime', 'other'];

        return view('hr::compensations.index', compact('compensations', 'employees', 'departments', 'compensationTypes'));
    }

    /**
     * Show the form for creating a new compensation record
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $compensationTypes = ['salary_increase', 'bonus', 'allowance', 'commission', 'overtime', 'other'];
        $statuses = ['pending', 'approved', 'rejected', 'implemented'];
        $frequencies = ['one_time', 'monthly', 'quarterly', 'annually'];

        return view('hr::compensations.create', compact('employees', 'compensationTypes', 'statuses', 'frequencies'));
    }

    /**
     * Store a newly created compensation record
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:hr_employees,id',
            'compensation_type' => 'required|in:salary_increase,bonus,allowance,commission,overtime,other',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'effective_date' => 'required|date',
            'end_date' => 'nullable|date|after:effective_date',
            'frequency' => 'required|in:one_time,monthly,quarterly,annually',
            'status' => 'required|in:pending,approved,rejected,implemented',
            'reason' => 'required|string',
            'justification' => 'nullable|string',
            'approved_by' => 'nullable|exists:hr_employees,id',
            'approval_date' => 'nullable|date',
            'implementation_date' => 'nullable|date|after_or_equal:effective_date',
            'notes' => 'nullable|string',
            'taxable' => 'boolean',
            'benefits_impact' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $compensation = Compensation::create($request->all());

            DB::commit();

            return redirect()->route('hr.compensations.show', $compensation->id)
                ->with('success', 'Compensation record created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create compensation record: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified compensation record
     */
    public function show($id)
    {
        $compensation = Compensation::with(['employee', 'employee.department', 'employee.position', 'approvedBy'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all compensation records
                    break;
                case 'manager':
                    // Managers can only see compensation records of employees in their department
                    if ($compensation->employee->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can only see their own compensation records
                    if ($compensation->employee_id !== $employee->id) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        return view('hr::compensations.show', compact('compensation'));
    }

    /**
     * Show the form for editing the specified compensation record
     */
    public function edit($id)
    {
        $compensation = Compensation::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $compensationTypes = ['salary_increase', 'bonus', 'allowance', 'commission', 'overtime', 'other'];
        $statuses = ['pending', 'approved', 'rejected', 'implemented'];
        $frequencies = ['one_time', 'monthly', 'quarterly', 'annually'];

        return view('hr::compensations.edit', compact('compensation', 'employees', 'compensationTypes', 'statuses', 'frequencies'));
    }

    /**
     * Update the specified compensation record
     */
    public function update(Request $request, $id)
    {
        $compensation = Compensation::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $validator = Validator::make($request->all(), [
            'employee_id' => 'required|exists:hr_employees,id',
            'compensation_type' => 'required|in:salary_increase,bonus,allowance,commission,overtime,other',
            'amount' => 'required|numeric|min:0',
            'currency' => 'required|string|max:3',
            'effective_date' => 'required|date',
            'end_date' => 'nullable|date|after:effective_date',
            'frequency' => 'required|in:one_time,monthly,quarterly,annually',
            'status' => 'required|in:pending,approved,rejected,implemented',
            'reason' => 'required|string',
            'justification' => 'nullable|string',
            'approved_by' => 'nullable|exists:hr_employees,id',
            'approval_date' => 'nullable|date',
            'implementation_date' => 'nullable|date|after_or_equal:effective_date',
            'notes' => 'nullable|string',
            'taxable' => 'boolean',
            'benefits_impact' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $compensation->update($request->all());

            DB::commit();

            return redirect()->route('hr.compensations.show', $compensation->id)
                ->with('success', 'Compensation record updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update compensation record: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified compensation record
     */
    public function destroy($id)
    {
        $compensation = Compensation::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        // Check if compensation is already implemented
        if ($compensation->status === 'implemented') {
            return redirect()->back()
                ->with('error', 'Cannot delete compensation record that is already implemented.');
        }

        try {
            DB::beginTransaction();

            $compensation->delete();

            DB::commit();

            return redirect()->route('hr.compensations.index')
                ->with('success', 'Compensation record deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete compensation record: ' . $e->getMessage());
        }
    }

    /**
     * Approve compensation
     */
    public function approve(Request $request, $id)
    {
        $compensation = Compensation::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'approval_notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $compensation->update([
                'status' => 'approved',
                'approved_by' => $employee->id,
                'approval_date' => Carbon::now(),
                'notes' => $request->approval_notes ? $compensation->notes . "\n\nApproval Notes: " . $request->approval_notes : $compensation->notes,
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Compensation approved successfully',
                'status' => $compensation->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to approve compensation'], 500);
        }
    }

    /**
     * Reject compensation
     */
    public function reject(Request $request, $id)
    {
        $compensation = Compensation::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $compensation->update([
                'status' => 'rejected',
                'notes' => $compensation->notes . "\n\nRejection Reason: " . $request->rejection_reason,
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Compensation rejected successfully',
                'status' => $compensation->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to reject compensation'], 500);
        }
    }

    /**
     * Implement compensation
     */
    public function implement(Request $request, $id)
    {
        $compensation = Compensation::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        if ($compensation->status !== 'approved') {
            return response()->json(['error' => 'Only approved compensation can be implemented'], 422);
        }

        try {
            $compensation->update([
                'status' => 'implemented',
                'implementation_date' => Carbon::now(),
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Compensation implemented successfully',
                'status' => $compensation->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to implement compensation'], 500);
        }
    }

    /**
     * Show compensation dashboard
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
     * HR Team Compensation Dashboard
     */
    private function hrTeamDashboard()
    {
        $stats = [
            'total_compensations' => Compensation::count(),
            'pending_compensations' => Compensation::where('status', 'pending')->count(),
            'approved_compensations' => Compensation::where('status', 'approved')->count(),
            'implemented_compensations' => Compensation::where('status', 'implemented')->count(),
            'total_amount' => Compensation::where('status', 'implemented')->sum('amount'),
            'compensations_by_type' => Compensation::selectRaw('compensation_type, COUNT(*) as count, SUM(amount) as total_amount')
                ->groupBy('compensation_type')
                ->get(),
            'compensations_by_department' => Compensation::selectRaw('hr_departments.name as department, COUNT(hr_compensations.id) as count, SUM(hr_compensations.amount) as total_amount')
                ->join('hr_employees', 'hr_compensations.employee_id', '=', 'hr_employees.id')
                ->join('hr_departments', 'hr_employees.department_id', '=', 'hr_departments.id')
                ->groupBy('hr_departments.id', 'hr_departments.name')
                ->get(),
        ];

        $recentCompensations = Compensation::with(['employee', 'employee.department'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $pendingApprovals = Compensation::where('status', 'pending')
            ->with(['employee', 'employee.department'])
            ->orderBy('created_at')
            ->limit(10)
            ->get();

        return view('hr::compensations.dashboard.hr-team', compact('stats', 'recentCompensations', 'pendingApprovals'));
    }

    /**
     * Manager Compensation Dashboard
     */
    private function managerDashboard($employee)
    {
        $stats = [
            'department_compensations' => Compensation::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->count(),
            'pending_department_compensations' => Compensation::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->where('status', 'pending')->count(),
            'total_department_amount' => Compensation::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->where('status', 'implemented')->sum('amount'),
        ];

        $departmentCompensations = Compensation::whereHas('employee', function ($q) use ($employee) {
            $q->where('department_id', $employee->department_id);
        })->with(['employee', 'employee.position'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('hr::compensations.dashboard.manager', compact('stats', 'departmentCompensations'));
    }

    /**
     * Employee Compensation Dashboard
     */
    private function employeeDashboard($employee)
    {
        $compensations = Compensation::where('employee_id', $employee->id)
            ->orderBy('effective_date', 'desc')
            ->get();

        $stats = [
            'total_compensations' => $compensations->count(),
            'total_amount' => $compensations->where('status', 'implemented')->sum('amount'),
            'pending_compensations' => $compensations->where('status', 'pending')->count(),
            'approved_compensations' => $compensations->where('status', 'approved')->count(),
        ];

        return view('hr::compensations.dashboard.employee', compact('compensations', 'stats'));
    }

    /**
     * Show compensation report
     */
    public function report(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $startDate = $request->get('start_date', Carbon::now()->startOfYear()->format('Y-m-d'));
        $endDate = $request->get('end_date', Carbon::now()->endOfYear()->format('Y-m-d'));
        $departmentId = $request->get('department_id');
        $compensationType = $request->get('compensation_type');

        $query = Compensation::with(['employee', 'employee.department'])
            ->whereBetween('effective_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        if ($compensationType) {
            $query->where('compensation_type', $compensationType);
        }

        $compensations = $query->get();

        $report = [
            'total_compensations' => $compensations->count(),
            'total_amount' => $compensations->where('status', 'implemented')->sum('amount'),
            'compensations_by_status' => $compensations->groupBy('status')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('amount'),
                    ];
                }),
            'compensations_by_type' => $compensations->groupBy('compensation_type')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'amount' => $group->sum('amount'),
                        'implemented_amount' => $group->where('status', 'implemented')->sum('amount'),
                    ];
                }),
            'department_performance' => $compensations->groupBy('employee.department.name')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_amount' => $group->sum('amount'),
                        'implemented_amount' => $group->where('status', 'implemented')->sum('amount'),
                        'pending_amount' => $group->where('status', 'pending')->sum('amount'),
                    ];
                }),
            'monthly_trends' => $compensations->groupBy(function ($compensation) {
                return Carbon::parse($compensation->effective_date)->format('Y-m');
            })->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'amount' => $group->sum('amount'),
                ];
            }),
        ];

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $compensationTypes = ['salary_increase', 'bonus', 'allowance', 'commission', 'overtime', 'other'];

        return view('hr::compensations.report', compact('report', 'startDate', 'endDate', 'departments', 'departmentId', 'compensationTypes', 'compensationType'));
    }

    /**
     * Export compensation data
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
        $compensationType = $request->get('compensation_type');

        $query = Compensation::with(['employee', 'employee.department', 'approvedBy'])
            ->whereBetween('effective_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        if ($compensationType) {
            $query->where('compensation_type', $compensationType);
        }

        $compensations = $query->get();

        $filename = "compensation_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($compensations) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Employee', 'Department', 'Compensation Type', 'Amount', 'Currency', 
                'Effective Date', 'Status', 'Reason', 'Approved By', 'Implementation Date'
            ]);

            // Add data
            foreach ($compensations as $compensation) {
                fputcsv($file, [
                    $compensation->employee->first_name . ' ' . $compensation->employee->last_name,
                    $compensation->employee->department->name,
                    $compensation->compensation_type,
                    $compensation->amount,
                    $compensation->currency,
                    $compensation->effective_date,
                    $compensation->status,
                    $compensation->reason,
                    $compensation->approvedBy ? $compensation->approvedBy->first_name . ' ' . $compensation->approvedBy->last_name : 'N/A',
                    $compensation->implementation_date ?? 'N/A',
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
