<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Benefit;
use Modules\HR\Entities\Employee;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BenefitController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of benefits
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = Benefit::with(['employees', 'department']);

        // Filter by benefit type
        if ($request->filled('benefit_type')) {
            $query->where('benefit_type', $request->benefit_type);
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by cost range
        if ($request->filled('min_cost')) {
            $query->where('cost', '>=', $request->min_cost);
        }
        if ($request->filled('max_cost')) {
            $query->where('cost', '<=', $request->max_cost);
        }

        if (!$employee) {
            // For development, show all benefits
            $benefits = $query->orderBy('name')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $benefits = $query->orderBy('name')->paginate(15);
                    break;
                case 'manager':
                    $benefits = $query->where(function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id)
                          ->orWhere('department_id', null); // Company-wide benefits
                    })->orderBy('name')->paginate(15);
                    break;
                case 'employee':
                    $benefits = $query->where(function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id)
                          ->orWhere('department_id', null); // Company-wide benefits
                    })->where('status', 'active')->orderBy('name')->paginate(15);
                    break;
                default:
                    $benefits = collect();
            }
        }

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $benefitTypes = ['health_insurance', 'dental_insurance', 'vision_insurance', 'life_insurance', 'retirement', 'paid_time_off', 'education', 'transportation', 'meal', 'other'];

        return view('hr::benefits.index', compact('benefits', 'departments', 'benefitTypes'));
    }

    /**
     * Show the form for creating a new benefit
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

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $benefitTypes = ['health_insurance', 'dental_insurance', 'vision_insurance', 'life_insurance', 'retirement', 'paid_time_off', 'education', 'transportation', 'meal', 'other'];
        $statuses = ['draft', 'active', 'inactive', 'discontinued'];
        $costTypes = ['fixed', 'percentage', 'per_employee', 'tiered'];

        return view('hr::benefits.create', compact('departments', 'benefitTypes', 'statuses', 'costTypes'));
    }

    /**
     * Store a newly created benefit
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
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'benefit_type' => 'required|in:health_insurance,dental_insurance,vision_insurance,life_insurance,retirement,paid_time_off,education,transportation,meal,other',
            'department_id' => 'nullable|exists:hr_departments,id',
            'cost' => 'required|numeric|min:0',
            'cost_type' => 'required|in:fixed,percentage,per_employee,tiered',
            'currency' => 'required|string|max:3',
            'status' => 'required|in:draft,active,inactive,discontinued',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'eligibility_criteria' => 'nullable|string',
            'enrollment_period' => 'nullable|string',
            'provider' => 'nullable|string|max:255',
            'contact_info' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'notes' => 'nullable|string',
            'is_taxable' => 'boolean',
            'requires_enrollment' => 'boolean',
            'auto_enroll' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $benefit = Benefit::create($request->all());

            DB::commit();

            return redirect()->route('hr.benefits.show', $benefit->id)
                ->with('success', 'Benefit created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create benefit: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified benefit
     */
    public function show($id)
    {
        $benefit = Benefit::with(['employees', 'department', 'enrollments'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all benefits
                    break;
                case 'manager':
                    // Managers can see benefits for their department or company-wide
                    if ($benefit->department_id && $benefit->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can see benefits for their department or company-wide
                    if ($benefit->department_id && $benefit->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    if ($benefit->status !== 'active') {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        $enrollmentStats = [
            'total_eligible' => $this->getEligibleEmployeeCount($benefit),
            'enrolled_count' => $benefit->enrollments->where('status', 'active')->count(),
            'enrollment_rate' => $this->getEligibleEmployeeCount($benefit) > 0 ? 
                round(($benefit->enrollments->where('status', 'active')->count() / $this->getEligibleEmployeeCount($benefit)) * 100, 2) : 0,
        ];

        return view('hr::benefits.show', compact('benefit', 'enrollmentStats'));
    }

    /**
     * Show the form for editing the specified benefit
     */
    public function edit($id)
    {
        $benefit = Benefit::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $benefitTypes = ['health_insurance', 'dental_insurance', 'vision_insurance', 'life_insurance', 'retirement', 'paid_time_off', 'education', 'transportation', 'meal', 'other'];
        $statuses = ['draft', 'active', 'inactive', 'discontinued'];
        $costTypes = ['fixed', 'percentage', 'per_employee', 'tiered'];

        return view('hr::benefits.edit', compact('benefit', 'departments', 'benefitTypes', 'statuses', 'costTypes'));
    }

    /**
     * Update the specified benefit
     */
    public function update(Request $request, $id)
    {
        $benefit = Benefit::findOrFail($id);
        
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
            'name' => 'required|string|max:255',
            'description' => 'required|string',
            'benefit_type' => 'required|in:health_insurance,dental_insurance,vision_insurance,life_insurance,retirement,paid_time_off,education,transportation,meal,other',
            'department_id' => 'nullable|exists:hr_departments,id',
            'cost' => 'required|numeric|min:0',
            'cost_type' => 'required|in:fixed,percentage,per_employee,tiered',
            'currency' => 'required|string|max:3',
            'status' => 'required|in:draft,active,inactive,discontinued',
            'start_date' => 'required|date',
            'end_date' => 'nullable|date|after:start_date',
            'eligibility_criteria' => 'nullable|string',
            'enrollment_period' => 'nullable|string',
            'provider' => 'nullable|string|max:255',
            'contact_info' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'notes' => 'nullable|string',
            'is_taxable' => 'boolean',
            'requires_enrollment' => 'boolean',
            'auto_enroll' => 'boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $benefit->update($request->all());

            DB::commit();

            return redirect()->route('hr.benefits.show', $benefit->id)
                ->with('success', 'Benefit updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update benefit: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified benefit
     */
    public function destroy($id)
    {
        $benefit = Benefit::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        // Check if benefit has active enrollments
        if ($benefit->enrollments()->where('status', 'active')->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete benefit with active enrollments.');
        }

        try {
            DB::beginTransaction();

            $benefit->delete();

            DB::commit();

            return redirect()->route('hr.benefits.index')
                ->with('success', 'Benefit deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete benefit: ' . $e->getMessage());
        }
    }

    /**
     * Update benefit status
     */
    public function updateStatus(Request $request, $id)
    {
        $benefit = Benefit::findOrFail($id);
        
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
            'status' => 'required|in:draft,active,inactive,discontinued'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $benefit->update(['status' => $request->status]);
            
            return response()->json([
                'success' => true,
                'message' => 'Benefit status updated successfully',
                'status' => $benefit->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update status'], 500);
        }
    }

    /**
     * Enroll employees in benefit
     */
    public function enroll(Request $request, $id)
    {
        $benefit = Benefit::findOrFail($id);
        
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
            'employee_ids' => 'required|array',
            'employee_ids.*' => 'exists:hr_employees,id',
            'enrollment_date' => 'required|date',
            'effective_date' => 'required|date|after_or_equal:enrollment_date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $enrolled = 0;
            $alreadyEnrolled = 0;

            foreach ($request->employee_ids as $employeeId) {
                $existingEnrollment = $benefit->enrollments()
                    ->where('employee_id', $employeeId)
                    ->where('status', 'active')
                    ->first();

                if (!$existingEnrollment) {
                    $benefit->enrollments()->create([
                        'employee_id' => $employeeId,
                        'enrollment_date' => $request->enrollment_date,
                        'effective_date' => $request->effective_date,
                        'status' => 'active',
                        'notes' => $request->notes,
                    ]);
                    $enrolled++;
                } else {
                    $alreadyEnrolled++;
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully enrolled {$enrolled} employees. {$alreadyEnrolled} were already enrolled.",
                'enrolled_count' => $enrolled,
                'already_enrolled_count' => $alreadyEnrolled,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to enroll employees: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get eligible employee count for a benefit
     */
    private function getEligibleEmployeeCount($benefit)
    {
        $query = Employee::where('employment_status', 'active');
        
        if ($benefit->department_id) {
            $query->where('department_id', $benefit->department_id);
        }
        
        return $query->count();
    }

    /**
     * Show benefit dashboard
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
     * HR Team Benefit Dashboard
     */
    private function hrTeamDashboard()
    {
        $stats = [
            'total_benefits' => Benefit::count(),
            'active_benefits' => Benefit::where('status', 'active')->count(),
            'total_cost' => Benefit::where('status', 'active')->sum('cost'),
            'benefits_by_type' => Benefit::selectRaw('benefit_type, COUNT(*) as count, SUM(cost) as total_cost')
                ->groupBy('benefit_type')
                ->get(),
            'benefits_by_department' => Benefit::selectRaw('hr_departments.name as department, COUNT(hr_benefits.id) as count, SUM(hr_benefits.cost) as total_cost')
                ->leftJoin('hr_departments', 'hr_benefits.department_id', '=', 'hr_departments.id')
                ->groupBy('hr_departments.id', 'hr_departments.name')
                ->get(),
        ];

        $recentBenefits = Benefit::with(['department'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $expiringBenefits = Benefit::where('end_date', '>=', Carbon::now())
            ->where('end_date', '<=', Carbon::now()->addDays(90))
            ->with(['department'])
            ->orderBy('end_date')
            ->limit(10)
            ->get();

        return view('hr::benefits.dashboard.hr-team', compact('stats', 'recentBenefits', 'expiringBenefits'));
    }

    /**
     * Manager Benefit Dashboard
     */
    private function managerDashboard($employee)
    {
        $stats = [
            'department_benefits' => Benefit::where(function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id)
                  ->orWhere('department_id', null); // Company-wide benefits
            })->count(),
            'active_department_benefits' => Benefit::where(function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id)
                  ->orWhere('department_id', null);
            })->where('status', 'active')->count(),
            'total_department_cost' => Benefit::where(function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id)
                  ->orWhere('department_id', null);
            })->where('status', 'active')->sum('cost'),
        ];

        $departmentBenefits = Benefit::where(function ($q) use ($employee) {
            $q->where('department_id', $employee->department_id)
              ->orWhere('department_id', null);
        })->with(['department', 'enrollments'])
            ->orderBy('name')
            ->limit(10)
            ->get();

        return view('hr::benefits.dashboard.manager', compact('stats', 'departmentBenefits'));
    }

    /**
     * Employee Benefit Dashboard
     */
    private function employeeDashboard($employee)
    {
        $availableBenefits = Benefit::where(function ($q) use ($employee) {
            $q->where('department_id', $employee->department_id)
              ->orWhere('department_id', null);
        })->where('status', 'active')
            ->with(['enrollments' => function ($q) use ($employee) {
                $q->where('employee_id', $employee->id);
            }])
            ->get();

        $enrolledBenefits = $availableBenefits->filter(function ($benefit) {
            return $benefit->enrollments->where('status', 'active')->count() > 0;
        });

        $stats = [
            'available_benefits' => $availableBenefits->count(),
            'enrolled_benefits' => $enrolledBenefits->count(),
            'total_value' => $enrolledBenefits->sum('cost'),
        ];

        return view('hr::benefits.dashboard.employee', compact('availableBenefits', 'enrolledBenefits', 'stats'));
    }

    /**
     * Show benefit report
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
        $benefitType = $request->get('benefit_type');

        $query = Benefit::with(['department', 'enrollments.employee'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($benefitType) {
            $query->where('benefit_type', $benefitType);
        }

        $benefits = $query->get();

        $report = [
            'total_benefits' => $benefits->count(),
            'total_cost' => $benefits->where('status', 'active')->sum('cost'),
            'benefits_by_type' => $benefits->groupBy('benefit_type')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_cost' => $group->sum('cost'),
                        'active_count' => $group->where('status', 'active')->count(),
                    ];
                }),
            'benefits_by_status' => $benefits->groupBy('status')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_cost' => $group->sum('cost'),
                    ];
                }),
            'enrollment_analysis' => $benefits->map(function ($benefit) {
                $eligibleCount = $this->getEligibleEmployeeCount($benefit);
                $enrolledCount = $benefit->enrollments->where('status', 'active')->count();
                
                return [
                    'benefit' => $benefit,
                    'eligible_count' => $eligibleCount,
                    'enrolled_count' => $enrolledCount,
                    'enrollment_rate' => $eligibleCount > 0 ? round(($enrolledCount / $eligibleCount) * 100, 2) : 0,
                ];
            })->sortByDesc('enrollment_rate'),
        ];

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $benefitTypes = ['health_insurance', 'dental_insurance', 'vision_insurance', 'life_insurance', 'retirement', 'paid_time_off', 'education', 'transportation', 'meal', 'other'];

        return view('hr::benefits.report', compact('report', 'startDate', 'endDate', 'departments', 'departmentId', 'benefitTypes', 'benefitType'));
    }

    /**
     * Export benefit data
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
        $benefitType = $request->get('benefit_type');

        $query = Benefit::with(['department', 'enrollments.employee'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        if ($benefitType) {
            $query->where('benefit_type', $benefitType);
        }

        $benefits = $query->get();

        $filename = "benefit_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($benefits) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Benefit Name', 'Type', 'Department', 'Cost', 'Cost Type', 'Currency', 
                'Status', 'Start Date', 'End Date', 'Provider', 'Enrolled Employees'
            ]);

            // Add data
            foreach ($benefits as $benefit) {
                $enrolledCount = $benefit->enrollments->where('status', 'active')->count();
                
                fputcsv($file, [
                    $benefit->name,
                    $benefit->benefit_type,
                    $benefit->department ? $benefit->department->name : 'Company-wide',
                    $benefit->cost,
                    $benefit->cost_type,
                    $benefit->currency,
                    $benefit->status,
                    $benefit->start_date,
                    $benefit->end_date ?? 'N/A',
                    $benefit->provider ?? 'N/A',
                    $enrolledCount,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
