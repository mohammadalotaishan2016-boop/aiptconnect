<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Recruitment;
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Branch;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RecruitmentController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of recruitment processes
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = Recruitment::with(['position', 'position.department', 'hiring_manager', 'candidates', 'branch']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by position
        if ($request->filled('position_id')) {
            $query->where('position_id', $request->position_id);
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->whereHas('position', function ($q) use ($request) {
                $q->where('department_id', $request->department_id);
            });
        }

        // Filter by branch
        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        // Filter by priority
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }

        if (!$employee) {
            // For development, show all recruitment processes
            $recruitments = $query->orderBy('created_at', 'desc')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $recruitments = $query->orderBy('created_at', 'desc')->paginate(15);
                    break;
                case 'manager':
                    $recruitments = $query->where('hiring_manager_id', $employee->id)
                        ->orderBy('created_at', 'desc')
                        ->paginate(15);
                    break;
                case 'employee':
                    // Employees can see recruitment processes for their department
                    $recruitments = $query->whereHas('position', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->orderBy('created_at', 'desc')->paginate(15);
                    break;
                default:
                    $recruitments = collect();
            }
        }

        $positions = Position::where('status', 'active')->get();
        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $priorities = ['low', 'medium', 'high', 'urgent'];

        return view('hr::recruitments.index', compact('recruitments', 'positions', 'departments', 'branches', 'priorities'));
    }

    /**
     * Show the form for creating a new recruitment process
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

        $positions = Position::where('status', 'active')
            ->where('filled_count', '<', 'headcount')
            ->get();
        $hiringManagers = Employee::whereIn('hr_role', ['hr_team', 'manager'])
            ->where('employment_status', 'active')
            ->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $priorities = ['low', 'medium', 'high', 'urgent'];
        $statuses = ['draft', 'open', 'in_progress', 'on_hold', 'closed', 'cancelled'];

        return view('hr::recruitments.create', compact('positions', 'hiringManagers', 'branches', 'priorities', 'statuses'));
    }

    /**
     * Store a newly created recruitment process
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
            'position_id' => 'required|exists:hr_positions,id',
            'hiring_manager_id' => 'required|exists:hr_employees,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'requirements' => 'required|string',
            'responsibilities' => 'required|string',
            'salary_range_min' => 'nullable|numeric|min:0',
            'salary_range_max' => 'nullable|numeric|min:0|gte:salary_range_min',
            'currency' => 'required_with:salary_range_min|string|max:3',
            'priority' => 'required|in:low,medium,high,urgent',
            'status' => 'required|in:draft,open,in_progress,on_hold,closed,cancelled',
            'branch_id' => 'nullable|exists:hr_branches,id',
            'target_start_date' => 'required|date|after:today',
            'application_deadline' => 'required|date|before:target_start_date',
            'max_candidates' => 'required|integer|min:1',
            'internal_only' => 'boolean',
            'remote_work_allowed' => 'boolean',
            'relocation_assistance' => 'boolean',
            'benefits' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if position already has an active recruitment process
        $existingRecruitment = Recruitment::where('position_id', $request->position_id)
            ->whereIn('status', ['open', 'in_progress', 'on_hold'])
            ->first();

        if ($existingRecruitment) {
            return redirect()->back()
                ->with('error', 'This position already has an active recruitment process.')
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $recruitment = Recruitment::create($request->all());

            DB::commit();

            return redirect()->route('hr.recruitments.show', $recruitment->id)
                ->with('success', 'Recruitment process created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create recruitment process: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified recruitment process
     */
    public function show($id)
    {
        $recruitment = Recruitment::with([
            'position', 'position.department', 'hiring_manager', 
            'candidates', 'interviews', 'interviews.interviewer'
        ])->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all recruitment processes
                    break;
                case 'manager':
                    // Managers can only see recruitment processes they're managing
                    if ($recruitment->hiring_manager_id !== $employee->id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can see recruitment processes for their department
                    if ($recruitment->position->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        $stats = [
            'total_candidates' => $recruitment->candidates->count(),
            'shortlisted' => $recruitment->candidates->where('status', 'shortlisted')->count(),
            'interviewed' => $recruitment->candidates->where('status', 'interviewed')->count(),
            'offered' => $recruitment->candidates->where('status', 'offered')->count(),
            'hired' => $recruitment->candidates->where('status', 'hired')->count(),
            'rejected' => $recruitment->candidates->where('status', 'rejected')->count(),
        ];

        return view('hr::recruitments.show', compact('recruitment', 'stats'));
    }

    /**
     * Show the form for editing the specified recruitment process
     */
    public function edit($id)
    {
        $recruitment = Recruitment::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $positions = Position::where('status', 'active')->get();
        $hiringManagers = Employee::whereIn('hr_role', ['hr_team', 'manager'])
            ->where('employment_status', 'active')
            ->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $priorities = ['low', 'medium', 'high', 'urgent'];
        $statuses = ['draft', 'open', 'in_progress', 'on_hold', 'closed', 'cancelled'];

        return view('hr::recruitments.edit', compact('recruitment', 'positions', 'hiringManagers', 'branches', 'priorities', 'statuses'));
    }

    /**
     * Update the specified recruitment process
     */
    public function update(Request $request, $id)
    {
        $recruitment = Recruitment::findOrFail($id);
        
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
            'position_id' => 'required|exists:hr_positions,id',
            'hiring_manager_id' => 'required|exists:hr_employees,id',
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'requirements' => 'required|string',
            'responsibilities' => 'required|string',
            'salary_range_min' => 'nullable|numeric|min:0',
            'salary_range_max' => 'nullable|numeric|min:0|gte:salary_range_min',
            'currency' => 'required_with:salary_range_min|string|max:3',
            'priority' => 'required|in:low,medium,high,urgent',
            'status' => 'required|in:draft,open,in_progress,on_hold,closed,cancelled',
            'branch_id' => 'nullable|exists:hr_branches,id',
            'target_start_date' => 'required|date',
            'application_deadline' => 'required|date|before:target_start_date',
            'max_candidates' => 'required|integer|min:1',
            'internal_only' => 'boolean',
            'remote_work_allowed' => 'boolean',
            'relocation_assistance' => 'boolean',
            'benefits' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if position already has an active recruitment process (excluding current)
        if ($request->position_id !== $recruitment->position_id) {
            $existingRecruitment = Recruitment::where('position_id', $request->position_id)
                ->whereIn('status', ['open', 'in_progress', 'on_hold'])
                ->where('id', '!=', $id)
                ->first();

            if ($existingRecruitment) {
                return redirect()->back()
                    ->with('error', 'This position already has an active recruitment process.')
                    ->withInput();
            }
        }

        try {
            DB::beginTransaction();

            $recruitment->update($request->all());

            DB::commit();

            return redirect()->route('hr.recruitments.show', $recruitment->id)
                ->with('success', 'Recruitment process updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update recruitment process: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified recruitment process
     */
    public function destroy($id)
    {
        $recruitment = Recruitment::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        // Check if recruitment has active candidates
        if ($recruitment->candidates()->whereIn('status', ['applied', 'shortlisted', 'interviewed'])->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete recruitment process with active candidates.');
        }

        try {
            DB::beginTransaction();

            $recruitment->delete();

            DB::commit();

            return redirect()->route('hr.recruitments.index')
                ->with('success', 'Recruitment process deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete recruitment process: ' . $e->getMessage());
        }
    }

    /**
     * Update recruitment status
     */
    public function updateStatus(Request $request, $id)
    {
        $recruitment = Recruitment::findOrFail($id);
        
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
            'status' => 'required|in:draft,open,in_progress,on_hold,closed,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $recruitment->update(['status' => $request->status]);
            
            return response()->json([
                'success' => true,
                'message' => 'Recruitment status updated successfully',
                'status' => $recruitment->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update status'], 500);
        }
    }

    /**
     * Show recruitment dashboard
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
     * HR Team Recruitment Dashboard
     */
    private function hrTeamDashboard()
    {
        $stats = [
            'total_recruitments' => Recruitment::count(),
            'open_positions' => Recruitment::where('status', 'open')->count(),
            'in_progress' => Recruitment::where('status', 'in_progress')->count(),
            'on_hold' => Recruitment::where('status', 'on_hold')->count(),
            'closed' => Recruitment::where('status', 'closed')->count(),
            'total_candidates' => Recruitment::with('candidates')->get()->sum(function ($recruitment) {
                return $recruitment->candidates->count();
            }),
            'recruitments_by_priority' => Recruitment::selectRaw('priority, COUNT(*) as count')
                ->groupBy('priority')
                ->get(),
            'recruitments_by_department' => Recruitment::selectRaw('hr_departments.name as department, COUNT(hr_recruitments.id) as count')
                ->join('hr_positions', 'hr_recruitments.position_id', '=', 'hr_positions.id')
                ->join('hr_departments', 'hr_positions.department_id', '=', 'hr_departments.id')
                ->groupBy('hr_departments.id', 'hr_departments.name')
                ->get(),
        ];

        $recentRecruitments = Recruitment::with(['position', 'position.department'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        $urgentRecruitments = Recruitment::where('priority', 'urgent')
            ->whereIn('status', ['open', 'in_progress'])
            ->with(['position', 'position.department'])
            ->orderBy('target_start_date')
            ->limit(10)
            ->get();

        return view('hr::recruitments.dashboard.hr-team', compact('stats', 'recentRecruitments', 'urgentRecruitments'));
    }

    /**
     * Manager Recruitment Dashboard
     */
    private function managerDashboard($employee)
    {
        $stats = [
            'managed_recruitments' => Recruitment::where('hiring_manager_id', $employee->id)->count(),
            'active_recruitments' => Recruitment::where('hiring_manager_id', $employee->id)
                ->whereIn('status', ['open', 'in_progress'])
                ->count(),
            'total_candidates' => Recruitment::where('hiring_manager_id', $employee->id)
                ->with('candidates')
                ->get()
                ->sum(function ($recruitment) {
                    return $recruitment->candidates->count();
                }),
        ];

        $managedRecruitments = Recruitment::where('hiring_manager_id', $employee->id)
            ->with(['position', 'candidates'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('hr::recruitments.dashboard.manager', compact('stats', 'managedRecruitments'));
    }

    /**
     * Employee Recruitment Dashboard
     */
    private function employeeDashboard($employee)
    {
        $departmentRecruitments = Recruitment::whereHas('position', function ($q) use ($employee) {
            $q->where('department_id', $employee->department_id);
        })->with(['position'])
            ->whereIn('status', ['open', 'in_progress'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('hr::recruitments.dashboard.employee', compact('departmentRecruitments'));
    }

    /**
     * Show recruitment report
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

        $query = Recruitment::with(['position', 'position.department', 'candidates'])
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('position', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $recruitments = $query->get();

        $report = [
            'total_recruitments' => $recruitments->count(),
            'successful_hires' => $recruitments->sum(function ($recruitment) {
                return $recruitment->candidates->where('status', 'hired')->count();
            }),
            'total_candidates' => $recruitments->sum(function ($recruitment) {
                return $recruitment->candidates->count();
            }),
            'average_time_to_hire' => $recruitments->where('status', 'closed')
                ->avg(function ($recruitment) {
                    return (int) Carbon::parse($recruitment->created_at)->diffInDays($recruitment->updated_at, true);
                }),
            'recruitments_by_status' => $recruitments->groupBy('status')
                ->map(function ($group) {
                    return $group->count();
                }),
            'recruitments_by_priority' => $recruitments->groupBy('priority')
                ->map(function ($group) {
                    return $group->count();
                }),
            'department_performance' => $recruitments->groupBy('position.department.name')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'hires' => $group->sum(function ($recruitment) {
                            return $recruitment->candidates->where('status', 'hired')->count();
                        }),
                        'candidates' => $group->sum(function ($recruitment) {
                            return $recruitment->candidates->count();
                        }),
                    ];
                }),
        ];

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();

        return view('hr::recruitments.report', compact('report', 'startDate', 'endDate', 'departments', 'departmentId'));
    }

    /**
     * Export recruitment data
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

        $query = Recruitment::with(['position', 'position.department', 'hiring_manager', 'candidates'])
            ->whereBetween('created_at', [$startDate, $endDate]);

        if ($departmentId) {
            $query->whereHas('position', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $recruitments = $query->get();

        $filename = "recruitment_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($recruitments) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Position', 'Department', 'Hiring Manager', 'Status', 'Priority', 
                'Created Date', 'Target Start Date', 'Total Candidates', 'Hired Candidates'
            ]);

            // Add data
            foreach ($recruitments as $recruitment) {
                $totalCandidates = $recruitment->candidates->count();
                $hiredCandidates = $recruitment->candidates->where('status', 'hired')->count();
                
                fputcsv($file, [
                    $recruitment->position->title,
                    $recruitment->position->department->name,
                    $recruitment->hiring_manager->first_name . ' ' . $recruitment->hiring_manager->last_name,
                    $recruitment->status,
                    $recruitment->priority,
                    $recruitment->created_at->format('Y-m-d'),
                    $recruitment->target_start_date,
                    $totalCandidates,
                    $hiredCandidates,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
