<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Performance;
use Modules\HR\Entities\Employee;
use Modules\HR\Support\HrRole;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PerformanceController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of performance reviews
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = Performance::with(['employee', 'employee.department', 'employee.position', 'reviewer']);

        // Filter by review period
        if ($request->filled('review_period')) {
            $query->where('review_period', $request->review_period);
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

        // Filter by rating
        if ($request->filled('rating')) {
            $query->where('overall_rating', $request->rating);
        }

        if (!$employee) {
            // For development, show all performance reviews
            $performances = $query->orderBy('review_date', 'desc')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $performances = $query->orderBy('review_date', 'desc')->paginate(15);
                    break;
                case 'manager':
                    $performances = $query->whereHas('employee', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->orderBy('review_date', 'desc')->paginate(15);
                    break;
                case 'employee':
                    $performances = $query->where('employee_id', $employee->id)
                        ->orderBy('review_date', 'desc')
                        ->paginate(15);
                    break;
                default:
                    $performances = collect();
            }
        }

        $employees = Employee::where('employment_status', 'active')->get();
        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $reviewPeriods = Performance::distinct()->pluck('review_period')->sort()->reverse();

        // Calculate performance statistics
        $stats = $this->calculatePerformanceStats($employee);

        return view('hr::performances.index', compact('performances', 'employees', 'departments', 'reviewPeriods', 'stats'));
    }

    /**
     * Calculate performance statistics
     */
    private function calculatePerformanceStats($employee)
    {
        $query = Performance::query();
        
        // Apply role-based filtering
        if ($employee) {
            switch ($employee->hr_role) {
                case 'manager':
                    $query->whereHas('employee', function($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    });
                    break;
                case 'employee':
                    $query->where('employee_id', $employee->id);
                    break;
                // HR team can see all
            }
        }

        $totalReviews = $query->count();
        $outstanding = (clone $query)->where('overall_rating', '>=', 4.5)->count();
        $needsImprovement = (clone $query)->where('overall_rating', '<=', 2.5)->count();
        $pendingReviews = (clone $query)->where('status', 'pending')->count();

        // Rating distribution
        $rating5 = (clone $query)->where('overall_rating', 5)->count();
        $rating4 = (clone $query)->where('overall_rating', '>=', 4)->where('overall_rating', '<', 5)->count();
        $rating3 = (clone $query)->where('overall_rating', '>=', 3)->where('overall_rating', '<', 4)->count();
        $rating2 = (clone $query)->where('overall_rating', '>=', 2)->where('overall_rating', '<', 3)->count();
        $rating1 = (clone $query)->where('overall_rating', '<', 2)->count();

        // Department performance averages
        $deptStats = \Modules\HR\Entities\Department::where('status', 'active')
            ->get()
            ->map(function($dept) use ($employee) {
                $deptQuery = Performance::whereHas('employee', function($q) use ($dept) {
                    $q->where('department_id', $dept->id);
                });
                
                // Apply role-based filtering
                if ($employee && $employee->hr_role === 'manager') {
                    $deptQuery->whereHas('employee', function($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    });
                }
                
                $avgRating = $deptQuery->avg('overall_rating');
                return [
                    'name' => $dept->name,
                    'avg_rating' => $avgRating ? round($avgRating, 1) : 0
                ];
            });

        return [
            'total_reviews' => $totalReviews,
            'outstanding' => $outstanding,
            'needs_improvement' => $needsImprovement,
            'pending_reviews' => $pendingReviews,
            'rating_5' => $rating5,
            'rating_4' => $rating4,
            'rating_3' => $rating3,
            'rating_2' => $rating2,
            'rating_1' => $rating1,
            'department_labels' => $deptStats->pluck('name')->toArray(),
            'department_ratings' => $deptStats->pluck('avg_rating')->toArray(),
        ];
    }

    /**
     * Show the form for creating a new performance review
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
        $reviewers = Employee::whereIn('hr_role', ['hr_team', 'manager'])->get();
        $currentYear = Carbon::now()->year;
        $reviewPeriods = [
            "Q1 {$currentYear}" => "Q1 {$currentYear}",
            "Q2 {$currentYear}" => "Q2 {$currentYear}",
            "Q3 {$currentYear}" => "Q3 {$currentYear}",
            "Q4 {$currentYear}" => "Q4 {$currentYear}",
            "Annual {$currentYear}" => "Annual {$currentYear}",
        ];

        return view('hr::performances.create', compact('employees', 'reviewers', 'reviewPeriods'));
    }

    /**
     * Store a newly created performance review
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
            'reviewer_id' => 'required|exists:hr_employees,id',
            'review_period' => 'required|string|max:50',
            'review_date' => 'required|date',
            'next_review_date' => 'nullable|date|after:review_date',
            'job_knowledge' => 'required|integer|between:1,5',
            'quality_of_work' => 'required|integer|between:1,5',
            'quantity_of_work' => 'required|integer|between:1,5',
            'communication_skills' => 'required|integer|between:1,5',
            'teamwork' => 'required|integer|between:1,5',
            'initiative' => 'required|integer|between:1,5',
            'problem_solving' => 'required|integer|between:1,5',
            'attendance_punctuality' => 'required|integer|between:1,5',
            'overall_rating' => 'required|integer|between:1,5',
            'strengths' => 'required|string',
            'areas_for_improvement' => 'required|string',
            'goals' => 'required|string',
            'comments' => 'nullable|string',
            'employee_comments' => 'nullable|string',
            'status' => 'required|in:draft,pending_employee_review,completed,archived',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if performance review already exists for this employee and period
        $existingReview = Performance::where('employee_id', $request->employee_id)
            ->where('review_period', $request->review_period)
            ->first();

        if ($existingReview) {
            return redirect()->back()
                ->with('error', 'Performance review already exists for this employee and period.')
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $performance = Performance::create($request->all());

            DB::commit();

            return redirect()->route('hr.performances.show', $performance->id)
                ->with('success', 'Performance review created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create performance review: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified performance review
     */
    public function show($id)
    {
        $performance = Performance::with(['employee', 'employee.department', 'employee.position', 'reviewer'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all performance reviews
                    break;
                case 'manager':
                    // Managers can only see performance reviews of employees in their department
                    if ($performance->employee->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can only see their own performance reviews
                    if ($performance->employee_id !== $employee->id) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        return view('hr::performances.show', compact('performance'));
    }

    /**
     * Show the form for editing the specified performance review
     */
    public function edit($id)
    {
        $performance = Performance::findOrFail($id);
        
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
        $reviewers = Employee::whereIn('hr_role', ['hr_team', 'manager'])->get();
        $currentYear = Carbon::now()->year;
        $reviewPeriods = [
            "Q1 {$currentYear}" => "Q1 {$currentYear}",
            "Q2 {$currentYear}" => "Q2 {$currentYear}",
            "Q3 {$currentYear}" => "Q3 {$currentYear}",
            "Q4 {$currentYear}" => "Q4 {$currentYear}",
            "Annual {$currentYear}" => "Annual {$currentYear}",
        ];

        return view('hr::performances.edit', compact('performance', 'employees', 'reviewers', 'reviewPeriods'));
    }

    /**
     * Update the specified performance review
     */
    public function update(Request $request, $id)
    {
        $performance = Performance::findOrFail($id);
        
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
            'reviewer_id' => 'required|exists:hr_employees,id',
            'review_period' => 'required|string|max:50',
            'review_date' => 'required|date',
            'next_review_date' => 'nullable|date|after:review_date',
            'job_knowledge' => 'required|integer|between:1,5',
            'quality_of_work' => 'required|integer|between:1,5',
            'quantity_of_work' => 'required|integer|between:1,5',
            'communication_skills' => 'required|integer|between:1,5',
            'teamwork' => 'required|integer|between:1,5',
            'initiative' => 'required|integer|between:1,5',
            'problem_solving' => 'required|integer|between:1,5',
            'attendance_punctuality' => 'required|integer|between:1,5',
            'overall_rating' => 'required|integer|between:1,5',
            'strengths' => 'required|string',
            'areas_for_improvement' => 'required|string',
            'goals' => 'required|string',
            'comments' => 'nullable|string',
            'employee_comments' => 'nullable|string',
            'status' => 'required|in:draft,pending_employee_review,completed,archived',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Check if performance review already exists for this employee and period (excluding current record)
        $existingReview = Performance::where('employee_id', $request->employee_id)
            ->where('review_period', $request->review_period)
            ->where('id', '!=', $id)
            ->first();

        if ($existingReview) {
            return redirect()->back()
                ->with('error', 'Performance review already exists for this employee and period.')
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $performance->update($request->all());

            DB::commit();

            return redirect()->route('hr.performances.show', $performance->id)
                ->with('success', 'Performance review updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update performance review: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified performance review
     */
    public function destroy($id)
    {
        $performance = Performance::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        try {
            DB::beginTransaction();

            $performance->delete();

            DB::commit();

            return redirect()->route('hr.performances.index')
                ->with('success', 'Performance review deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete performance review: ' . $e->getMessage());
        }
    }

    /**
     * Submit for employee review
     */
    public function submitForReview($id)
    {
        $performance = Performance::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        try {
            $performance->update(['status' => 'pending_employee_review']);
            
            return response()->json([
                'success' => true,
                'message' => 'Performance review submitted for employee review',
                'status' => $performance->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to submit for review'], 500);
        }
    }

    /**
     * Complete review
     */
    public function completeReview($id)
    {
        $performance = Performance::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return response()->json(['error' => 'Unauthorized'], 403);
            }
        }

        try {
            $performance->update(['status' => 'completed']);
            
            return response()->json([
                'success' => true,
                'message' => 'Performance review completed',
                'status' => $performance->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to complete review'], 500);
        }
    }

    /**
     * Draft → submitted (buttons on the review page)
     */
    public function submit($id)
    {
        return $this->moveStatus($id, ['draft'], 'submitted', 'Performance review submitted.');
    }

    /**
     * Submitted → completed
     */
    public function approve($id)
    {
        return $this->moveStatus($id, ['submitted', 'in_review', 'pending_employee_review'], 'completed', 'Performance review approved.');
    }

    /**
     * Submitted → back to draft
     */
    public function reject($id)
    {
        return $this->moveStatus($id, ['submitted', 'in_review', 'pending_employee_review'], 'draft', 'Performance review returned to draft.');
    }

    /**
     * HR team, or the manager / director who can see the reviewed employee.
     */
    private function moveStatus($id, array $from, string $to, string $message)
    {
        $performance = Performance::with('employee')->findOrFail($id);
        $actor = Auth::user()?->hrEmployee;

        $allowed = $actor && (
            HrRole::isHrTeam($actor->hr_role)
            || (HrRole::actsAsManagerApprover($actor->hr_role)
                && $performance->employee
                && $performance->employee_id !== $actor->id
                && $actor->canAccessEmployeeRecord($performance->employee))
        );

        if (! $allowed) {
            abort(403, 'Access denied');
        }

        if (! in_array($performance->status, $from, true)) {
            return redirect()->back()->with('error', 'This review cannot be moved from "' . $performance->status . '".');
        }

        $performance->update(['status' => $to]);

        return redirect()->route('hr.performances.show', $performance->id)->with('success', $message);
    }

    /**
     * Show performance dashboard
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
     * HR Team Performance Dashboard
     */
    private function hrTeamDashboard()
    {
        $stats = [
            'total_reviews' => Performance::count(),
            'pending_reviews' => Performance::where('status', 'pending_employee_review')->count(),
            'completed_reviews' => Performance::where('status', 'completed')->count(),
            'average_rating' => Performance::where('status', 'completed')->avg('overall_rating'),
            'reviews_by_period' => Performance::selectRaw('review_period, COUNT(*) as count')
                ->groupBy('review_period')
                ->orderBy('review_period', 'desc')
                ->get(),
            'reviews_by_department' => Performance::selectRaw('hr_departments.name as department, COUNT(hr_performances.id) as count')
                ->join('hr_employees', 'hr_performances.employee_id', '=', 'hr_employees.id')
                ->join('hr_departments', 'hr_employees.department_id', '=', 'hr_departments.id')
                ->groupBy('hr_departments.id', 'hr_departments.name')
                ->get(),
        ];

        $recentReviews = Performance::with(['employee', 'employee.department'])
            ->orderBy('review_date', 'desc')
            ->limit(10)
            ->get();

        $upcomingReviews = Performance::where('next_review_date', '>=', Carbon::now())
            ->with(['employee', 'employee.department'])
            ->orderBy('next_review_date')
            ->limit(10)
            ->get();

        return view('hr::performances.dashboard.hr-team', compact('stats', 'recentReviews', 'upcomingReviews'));
    }

    /**
     * Manager Performance Dashboard
     */
    private function managerDashboard($employee)
    {
        $stats = [
            'team_reviews' => Performance::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->count(),
            'pending_reviews' => Performance::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->where('status', 'pending_employee_review')->count(),
            'average_team_rating' => Performance::whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->where('status', 'completed')->avg('overall_rating'),
        ];

        $teamReviews = Performance::whereHas('employee', function ($q) use ($employee) {
            $q->where('department_id', $employee->department_id);
        })->with(['employee', 'employee.position'])
            ->orderBy('review_date', 'desc')
            ->limit(10)
            ->get();

        return view('hr::performances.dashboard.manager', compact('stats', 'teamReviews'));
    }

    /**
     * Employee Performance Dashboard
     */
    private function employeeDashboard($employee)
    {
        $reviews = Performance::where('employee_id', $employee->id)
            ->orderBy('review_date', 'desc')
            ->get();

        $currentReview = Performance::where('employee_id', $employee->id)
            ->where('status', 'pending_employee_review')
            ->first();

        $stats = [
            'total_reviews' => $reviews->count(),
            'completed_reviews' => $reviews->where('status', 'completed')->count(),
            'average_rating' => $reviews->where('status', 'completed')->avg('overall_rating'),
            'last_review_date' => $reviews->where('status', 'completed')->max('review_date'),
        ];

        return view('hr::performances.dashboard.employee', compact('reviews', 'currentReview', 'stats'));
    }

    /**
     * Show performance report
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

        $query = Performance::with(['employee', 'employee.department'])
            ->whereBetween('review_date', [$startDate, $endDate])
            ->where('status', 'completed');

        if ($departmentId) {
            $query->whereHas('employee', function ($q) use ($departmentId) {
                $q->where('department_id', $departmentId);
            });
        }

        $performances = $query->get();

        $report = [
            'total_reviews' => $performances->count(),
            'average_overall_rating' => $performances->avg('overall_rating'),
            'rating_distribution' => $performances->groupBy('overall_rating')
                ->map(function ($group) {
                    return $group->count();
                }),
            'department_performance' => $performances->groupBy('employee.department.name')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'average_rating' => $group->avg('overall_rating'),
                    ];
                }),
            'top_performers' => $performances->sortByDesc('overall_rating')
                ->take(10)
                ->map(function ($performance) {
                    return [
                        'employee' => $performance->employee,
                        'rating' => $performance->overall_rating,
                        'department' => $performance->employee->department->name,
                    ];
                }),
        ];

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();

        return view('hr::performances.report', compact('report', 'startDate', 'endDate', 'departments', 'departmentId'));
    }

    /**
     * Show current user's performance reviews
     */
    public function myPerformance()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        // Get all performance reviews for the current employee
        $performances = Performance::where('employee_id', $employee->id)
            ->with(['reviewer', 'employee.department', 'employee.position'])
            ->orderBy('review_date', 'desc')
            ->paginate(10);

        // Calculate performance statistics
        $stats = [
            'total_reviews' => Performance::where('employee_id', $employee->id)->count(),
            'completed_reviews' => Performance::where('employee_id', $employee->id)
                ->where('status', 'completed')
                ->count(),
            'pending_reviews' => Performance::where('employee_id', $employee->id)
                ->where('status', 'pending_employee_review')
                ->count(),
            'average_rating' => Performance::where('employee_id', $employee->id)
                ->where('status', 'completed')
                ->avg('overall_rating'),
            'last_review_date' => Performance::where('employee_id', $employee->id)
                ->where('status', 'completed')
                ->max('review_date'),
            'next_review_date' => Performance::where('employee_id', $employee->id)
                ->where('status', 'pending_employee_review')
                ->min('review_date'),
        ];

        // Get current review if any
        $currentReview = Performance::where('employee_id', $employee->id)
            ->where('status', 'pending_employee_review')
            ->first();

        // Get recent completed reviews
        $recentReviews = Performance::where('employee_id', $employee->id)
            ->where('status', 'completed')
            ->orderBy('review_date', 'desc')
            ->limit(5)
            ->get();

        return view('hr::performances.my-performance', compact(
            'performances', 
            'stats', 
            'currentReview', 
            'recentReviews', 
            'employee'
        ));
    }
}
