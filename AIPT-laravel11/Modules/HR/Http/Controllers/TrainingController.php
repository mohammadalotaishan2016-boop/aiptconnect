<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Training;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\TrainingEnrollment;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class TrainingController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of training programs
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $query = Training::with(['department', 'instructor', 'enrollments']);

        // Filter by status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Filter by department
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by date range
        if ($request->filled('start_date')) {
            $query->where('start_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('end_date', '<=', $request->end_date);
        }

        if (!$employee) {
            // For development, show all training programs
            $trainings = $query->orderBy('start_date', 'desc')->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $trainings = $query->orderBy('start_date', 'desc')->paginate(15);
                    break;
                case 'manager':
                    $trainings = $query->where('department_id', $employee->department_id)
                        ->orderBy('start_date', 'desc')
                        ->paginate(15);
                    break;
                case 'employee':
                    $trainings = $query->whereHas('enrollments', function ($q) use ($employee) {
                        $q->where('hr_training_enrollments.employee_id', $employee->id);
                    })->orderBy('start_date', 'desc')->paginate(15);
                    break;
                default:
                    $trainings = collect();
            }
        }

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $types = ['workshop', 'seminar', 'online_course', 'certification', 'on_the_job', 'mentoring'];

        return view('hr::trainings.index', compact('trainings', 'departments', 'types'));
    }

    /**
     * Show the form for creating a new training program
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

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $instructors = Employee::whereIn('hr_role', ['hr_team', 'manager'])
            ->where('employment_status', 'active')
            ->get();
        $types = ['workshop', 'seminar', 'online_course', 'certification', 'on_the_job', 'mentoring'];
        $statuses = ['draft', 'published', 'in_progress', 'completed', 'cancelled'];

        return view('hr::trainings.create', compact('departments', 'instructors', 'types', 'statuses'));
    }

    /**
     * Store a newly created training program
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
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'department_id' => 'nullable|exists:hr_departments,id',
            'instructor_id' => 'nullable|exists:hr_employees,id',
            'type' => 'required|in:workshop,seminar,online_course,certification,on_the_job,mentoring,conference,webinar',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'duration_hours' => 'required|integer|min:1',
            'max_participants' => 'required|integer|min:1',
            'location' => 'nullable|string|max:255',
            'cost' => 'nullable|numeric|min:0',
            'currency' => 'nullable|string|max:3',
            'objectives' => 'nullable|string',
            'prerequisites' => 'nullable|string',
            'materials_provided' => 'nullable|string',
            'notes' => 'nullable|string',
            'status' => 'required|in:draft,published,in_progress,completed,cancelled',
            'certification_available' => 'nullable|boolean',
            'ce_credits' => 'nullable|numeric|min:0',
            'format' => 'nullable|in:in_person,virtual,hybrid,self_paced',
            'code' => 'nullable|string|max:50|unique:hr_trainings,code',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $training = Training::create($request->all());

            DB::commit();

            return redirect()->route('hr.trainings.show', $training->id)
                ->with('success', 'Training program created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create training program: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified training program
     */
    public function show($id)
    {
        $training = Training::with(['department', 'instructor', 'enrollments.employee', 'enrollments.employee.department'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all training programs
                    break;
                case 'manager':
                    // Managers can only see training programs in their department
                    if ($training->department_id !== $employee->department_id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can only see training programs they're enrolled in
                    if (!$training->enrollments->where('employee_id', $employee->id)->count()) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        $enrollmentStats = [
            'total_enrolled' => $training->enrollments->count(),
            'completed' => $training->enrollments->where('status', 'completed')->count(),
            'in_progress' => $training->enrollments->where('status', 'in_progress')->count(),
            'not_started' => $training->enrollments->where('status', 'not_started')->count(),
            'available_spots' => $training->max_participants - $training->enrollments->count(),
        ];

        return view('hr::trainings.show', compact('training', 'enrollmentStats'));
    }

    /**
     * Show the form for editing the specified training program
     */
    public function edit($id)
    {
        $training = Training::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team' && $employee->hr_role !== 'manager') {
                return view('hr::access-denied');
            }
        }

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();
        $instructors = Employee::whereIn('hr_role', ['hr_team', 'manager'])
            ->where('employment_status', 'active')
            ->get();
        $types = ['workshop', 'seminar', 'online_course', 'certification', 'on_the_job', 'mentoring'];
        $statuses = ['draft', 'published', 'in_progress', 'completed', 'cancelled'];

        return view('hr::trainings.edit', compact('training', 'departments', 'instructors', 'types', 'statuses'));
    }

    /**
     * Update the specified training program
     */
    public function update(Request $request, $id)
    {
        $training = Training::findOrFail($id);
        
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
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'department_id' => 'required|exists:hr_departments,id',
            'instructor_id' => 'required|exists:hr_employees,id',
            'type' => 'required|in:workshop,seminar,online_course,certification,on_the_job,mentoring',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after:start_date',
            'duration_hours' => 'required|integer|min:1',
            'max_participants' => 'required|integer|min:' . $training->enrollments->count(),
            'location' => 'nullable|string|max:255',
            'cost' => 'nullable|numeric|min:0',
            'currency' => 'required_with:cost|string|max:3',
            'objectives' => 'required|string',
            'prerequisites' => 'nullable|string',
            'materials' => 'nullable|string',
            'status' => 'required|in:draft,published,in_progress,completed,cancelled',
            'certification_required' => 'boolean',
            'passing_score' => 'nullable|integer|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $training->update($request->all());

            DB::commit();

            return redirect()->route('hr.trainings.show', $training->id)
                ->with('success', 'Training program updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update training program: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified training program
     */
    public function destroy($id)
    {
        $training = Training::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            if ($employee->hr_role !== 'hr_team') {
                return view('hr::access-denied');
            }
        }

        // Check if training has active enrollments
        if ($training->enrollments()->whereIn('status', ['not_started', 'in_progress'])->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete training program with active enrollments.');
        }

        try {
            DB::beginTransaction();

            $training->delete();

            DB::commit();

            return redirect()->route('hr.trainings.index')
                ->with('success', 'Training program deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete training program: ' . $e->getMessage());
        }
    }

    /**
     * Enroll employees in training
     */
    public function enroll(Request $request, $id)
    {
        $training = Training::findOrFail($id);
        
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
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check if training is full
        $currentEnrollments = $training->enrollments->count();
        $requestedEnrollments = count($request->employee_ids);
        
        if (($currentEnrollments + $requestedEnrollments) > $training->max_participants) {
            return response()->json(['error' => 'Training program is full or would exceed maximum participants.'], 422);
        }

        try {
            DB::beginTransaction();

            $enrolled = 0;
            $alreadyEnrolled = 0;

            foreach ($request->employee_ids as $employeeId) {
                $existingEnrollment = TrainingEnrollment::where('training_id', $training->id)
                    ->where('employee_id', $employeeId)
                    ->first();

                if (!$existingEnrollment) {
                    TrainingEnrollment::create([
                        'training_id' => $training->id,
                        'employee_id' => $employeeId,
                        'enrollment_date' => Carbon::now(),
                        'status' => 'not_started',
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
     * Update enrollment status
     */
    public function updateEnrollmentStatus(Request $request, $id)
    {
        $training = Training::findOrFail($id);
        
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
            'enrollment_id' => 'required|exists:hr_training_enrollments,id',
            'status' => 'required|in:not_started,in_progress,completed,failed,withdrawn',
            'completion_date' => 'nullable|date',
            'score' => 'nullable|integer|min:0|max:100',
            'certificate_issued' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $enrollment = TrainingEnrollment::findOrFail($request->enrollment_id);
            
            // Verify the enrollment belongs to this training
            if ($enrollment->training_id !== $training->id) {
                return response()->json(['error' => 'Invalid enrollment for this training.'], 422);
            }

            $enrollment->update($request->all());

            return response()->json([
                'success' => true,
                'message' => 'Enrollment status updated successfully',
                'status' => $enrollment->status,
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update enrollment status: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Show training calendar
     */
    public function calendar(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        $month = $request->get('month', Carbon::now()->format('Y-m'));
        $startDate = Carbon::parse($month . '-01');
        $endDate = $startDate->copy()->endOfMonth();

        $query = Training::with(['department', 'instructor'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if (!$employee) {
            // For development, show all training programs
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all training programs
                    break;
                case 'manager':
                    $query->where('department_id', $employee->department_id);
                    break;
                case 'employee':
                    $query->whereHas('enrollments', function ($q) use ($employee) {
                        $q->where('employee_id', $employee->id);
                    });
                    break;
                default:
                    $query->where('id', 0); // No results
            }
        }

        $trainings = $query->get()->groupBy('start_date');

        return view('hr::trainings.calendar', compact('trainings', 'month', 'startDate', 'endDate'));
    }

    /**
     * Show training report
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

        $query = Training::with(['department', 'enrollments.employee'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        $trainings = $query->get();

        $report = [
            'total_programs' => $trainings->count(),
            'total_enrollments' => $trainings->sum(function ($training) {
                return $training->enrollments->count();
            }),
            'completed_programs' => $trainings->where('status', 'completed')->count(),
            'total_hours' => $trainings->sum('duration_hours'),
            'programs_by_type' => $trainings->groupBy('type')
                ->map(function ($group) {
                    return $group->count();
                }),
            'programs_by_department' => $trainings->groupBy('department.name')
                ->map(function ($group) {
                    return [
                        'count' => $group->count(),
                        'total_hours' => $group->sum('duration_hours'),
                        'total_enrollments' => $group->sum(function ($training) {
                            return $training->enrollments->count();
                        }),
                    ];
                }),
            'enrollment_success_rate' => $trainings->map(function ($training) {
                $totalEnrollments = $training->enrollments->count();
                $completedEnrollments = $training->enrollments->where('status', 'completed')->count();
                
                return [
                    'training' => $training,
                    'success_rate' => $totalEnrollments > 0 ? ($completedEnrollments / $totalEnrollments) * 100 : 0,
                ];
            })->sortByDesc('success_rate'),
        ];

        $departments = \Modules\HR\Entities\Department::where('status', 'active')->get();

        return view('hr::trainings.report', compact('report', 'startDate', 'endDate', 'departments', 'departmentId'));
    }

    /**
     * Export training data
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

        $query = Training::with(['department', 'instructor', 'enrollments.employee'])
            ->whereBetween('start_date', [$startDate, $endDate]);

        if ($departmentId) {
            $query->where('department_id', $departmentId);
        }

        $trainings = $query->get();

        $filename = "training_report_{$startDate}_to_{$endDate}.csv";
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function() use ($trainings) {
            $file = fopen('php://output', 'w');
            
            // Add headers
            fputcsv($file, [
                'Training Title', 'Department', 'Instructor', 'Type', 'Start Date', 
                'End Date', 'Duration (Hours)', 'Status', 'Total Enrollments', 'Completed Enrollments'
            ]);

            // Add data
            foreach ($trainings as $training) {
                $totalEnrollments = $training->enrollments->count();
                $completedEnrollments = $training->enrollments->where('status', 'completed')->count();
                
                fputcsv($file, [
                    $training->title,
                    $training->department->name,
                    $training->instructor->first_name . ' ' . $training->instructor->last_name,
                    $training->type,
                    $training->start_date,
                    $training->end_date,
                    $training->duration_hours,
                    $training->status,
                    $totalEnrollments,
                    $completedEnrollments,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Show current user's training records
     */
    public function myTraining()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        // Get current month's training enrollments
        $currentMonth = Carbon::now()->startOfMonth();
        $currentDate = Carbon::now();

        // Get all training enrollments for the current employee
        $enrollments = TrainingEnrollment::where('employee_id', $employee->id)
            ->with(['training.department', 'training.instructor'])
            ->orderBy('enrollment_date', 'desc')
            ->paginate(15);

        // Calculate training statistics
        $stats = [
            'total_enrollments' => TrainingEnrollment::where('employee_id', $employee->id)->count(),
            'completed_trainings' => TrainingEnrollment::where('hr_training_enrollments.employee_id', $employee->id)
                ->where('hr_training_enrollments.status', 'completed')
                ->count(),
            'in_progress_trainings' => TrainingEnrollment::where('hr_training_enrollments.employee_id', $employee->id)
                ->where('hr_training_enrollments.status', 'in_progress')
                ->count(),
            'pending_trainings' => TrainingEnrollment::where('hr_training_enrollments.employee_id', $employee->id)
                ->where('hr_training_enrollments.status', 'enrolled')
                ->count(),
            'total_hours_completed' => TrainingEnrollment::where('hr_training_enrollments.employee_id', $employee->id)
                ->where('hr_training_enrollments.status', 'completed')
                ->join('hr_trainings', 'hr_training_enrollments.training_id', '=', 'hr_trainings.id')
                ->sum('hr_trainings.duration_hours'),
            'certifications_earned' => TrainingEnrollment::where('employee_id', $employee->id)
                ->where('status', 'completed')
                ->where('is_certified', true)
                ->count(),
        ];

        // Get upcoming trainings
        $upcomingTrainings = TrainingEnrollment::where('hr_training_enrollments.employee_id', $employee->id)
            ->where('hr_training_enrollments.status', 'enrolled')
            ->with(['training.department', 'training.instructor'])
            ->whereHas('training', function($query) use ($currentDate) {
                $query->where('start_date', '>=', $currentDate->format('Y-m-d'));
            })
            ->get()
            ->sortBy('training.start_date')
            ->take(5);

        // Get recent completed trainings
        $recentCompleted = TrainingEnrollment::where('employee_id', $employee->id)
            ->where('status', 'completed')
            ->with(['training.department', 'training.instructor'])
            ->orderBy('completion_date', 'desc')
            ->limit(5)
            ->get();

        // Get training progress by category
        $progressByCategory = TrainingEnrollment::where('employee_id', $employee->id)
            ->with(['training'])
            ->get()
            ->groupBy('training.category')
            ->map(function($categoryEnrollments) {
                $total = $categoryEnrollments->count();
                $completed = $categoryEnrollments->where('status', 'completed')->count();
                
                return [
                    'total' => $total,
                    'completed' => $completed,
                    'percentage' => $total > 0 ? round(($completed / $total) * 100, 1) : 0,
                ];
            });

        return view('hr::trainings.my-training', compact(
            'enrollments', 
            'stats', 
            'upcomingTrainings', 
            'recentCompleted', 
            'progressByCategory', 
            'employee'
        ));
    }
}
