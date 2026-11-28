<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Modules\HR\Services\LeaveEntitlementService;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Branch;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\Attendance;
use Modules\HR\Entities\Performance;
use Modules\HR\Entities\Training;
use Modules\HR\Entities\SalaryConfirmation;
use Carbon\Carbon;
use App\Imports\EmployeesImport;
use App\Exports\EmployeesExport;
use Maatwebsite\Excel\Facades\Excel;
use Modules\HR\Support\HrRole;

class EmployeeController extends Controller
{
    /**
     * Display a listing of employees
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team and managers can view all employees
        if (HrRole::isEmployee($employee->hr_role)) {
            abort(403, 'Access denied. Employees cannot view the employee list.');
        }

        $query = Employee::with(['branch', 'department', 'position', 'manager'])
            ->where('employment_status', 'active');

        // $query = Employee::scopeVisibleToHrActor($query, $employee);
        $query = $query->visibleToHrActor($employee);

        // Search functionality
        if ($request->has('search') && !empty($request->search)) {
            $searchTerm = $request->search;
            $query->where(function($q) use ($searchTerm) {
                $q->where('first_name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('last_name', 'like', '%' . $searchTerm . '%')
                  ->orWhere('employee_id', 'like', '%' . $searchTerm . '%')
                  ->orWhere('email', 'like', '%' . $searchTerm . '%')
                  ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ['%' . $searchTerm . '%']);
            });
        }

        // Department filter
        if ($request->has('department') && !empty($request->department)) {
            $query->where('department_id', $request->department);
        }

        $this->applyIndexSorting($query, $request);

        $employees = $query->paginate(15)->withQueryString();
        
        // Get departments for filter dropdown
        $departments = Department::where('status', 'active')->excludeExcluded()->orderBy('name')->get();

        return view('hr::employees.index', compact('employees', 'departments'));
    }

    /**
     * Show the form for creating a new employee
     */
    public function create()
    {
        $this->requireHrTeam();

        $departments = Department::where('status', 'active')->excludeExcluded()->get();
        $positions = Position::where('status', 'active')->get();
        $managers = Employee::whereIn('hr_role', HrRole::managerAssignableRoles())
            ->where('employment_status', 'active')
            ->get();
        $users = \App\Models\User::where('status', 1)
            ->with('hrEmployee')
            ->orderBy('name')
            ->get();

        return view('hr::employees.create', compact('departments', 'positions', 'managers', 'users'));
    }

    public function import()
    {
        $this->requireHrTeam();

        $exportColumns = $this->getEmployeeColumns();
        return view('hr::employees.import', compact('exportColumns'));
    }

    public function importStore(Request $request)
    {
        $this->requireHrTeam();

        $request->validate([
            'import_file' => 'required|file|mimes:xlsx,csv',
        ]);

        try {
            Excel::import(new EmployeesImport, $request->file('import_file'));

            return response()->json(['success' => 'Employees imported successfully!']);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Error importing employees: ' . $e->getMessage()], 500);
        }
    }

    public function export(Request $request)
    {
        $this->requireOrganizationScope();

        $columns = $request->get('columns', []);
        $columns = is_array($columns) ? $columns : explode(',', $columns);

        if (empty($columns)) {
            $columns = array_keys($this->getEmployeeColumns());
        }

        return Excel::download(new EmployeesExport($columns), 'employees.xlsx');
    }

    public function downloadTemplate()
    {
        $this->requireHrTeam();

        $columns = array_keys($this->getEmployeeColumns());
        // Return an empty collection for the template
        return Excel::download(new EmployeesExport($columns, true), 'employees_template.xlsx');
    }

    private function getEmployeeColumns()
    {
        return [
            'employee_id' => 'Employee ID',
            'first_name' => 'First Name',
            'last_name' => 'Last Name',
            'email' => 'Email',
            'phone' => 'Phone',
            'department' => 'Department',
            'position' => 'Position',
            'hire_date' => 'Hire Date',
            'employment_status' => 'Employment Status',
            'image' => 'Image'
        ];
    }


    /**
     * Store a newly created employee
     */
    public function store(Request $request)
    {
        $this->requireHrTeam();

        $validator = Validator::make($request->all(), [
            'user_id' => 'nullable|exists:users,id|unique:hr_employees,user_id',
            'employee_id' => 'required|string|unique:hr_employees,employee_id',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:hr_employees,email',
            'department_id' => 'required|exists:hr_departments,id',
            'position_id' => 'required|exists:hr_positions,id',
            'manager_id' => 'nullable|exists:hr_employees,id',
            'branch_id' => 'nullable|exists:hr_branches,id',
            'hr_role' => 'required|' . HrRole::validationRule(),
            'employment_type' => 'required|in:full_time,part_time,contract,internship,freelance',
            'hire_date' => 'required|date',
            'social_insurance_status' => 'nullable|in:' . implode(',', array_keys(Employee::socialInsuranceStatuses())),
            'base_salary' => 'required|numeric|min:0',
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'nationality' => 'nullable|string|max:100',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
        ]);
        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $data = $request->all();
            
            // Handle image upload - Following TradeMarks pattern
            if ($request->hasFile('image')) {
                $file = $request->file('image');
                $extension = $file->getClientOriginalExtension();
                $filename = 'employee_' . time() . '_' . uniqid() . '.' . $extension;
                
                // Move to public/employee_images/ folder (matching TradeMarks pattern)
                $file->move('public/employee_images/', $filename);
                
                // Store just the filename (matching TradeMarks pattern)
                $data['image'] = $filename;
            }
            
            $employee = Employee::create($data);
            
            return redirect()->route('hr.employees.show', $employee)
                ->with('success', 'Employee created successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error creating employee: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified employee
     */
    public function show(Employee $employee)
    {
        $this->authorizeRecord($employee);

        $employee->load(['branch', 'department', 'position', 'manager', 'user']);
        
        $recentLeaves = Leave::where('employee_id', $employee->id)
            ->latest()
            ->take(5)
            ->get();
            
        $recentAttendances = Attendance::where('employee_id', $employee->id)
            ->latest()
            ->take(7)
            ->get();
            
        $recentPerformances = Performance::where('employee_id', $employee->id)
            ->latest()
            ->take(3)
            ->get();
            
        $recentTrainings = Training::where('status', 'completed')
            ->latest()
            ->take(5)
            ->get();
        
        // Load employee contracts
        $contracts = \Modules\HR\Entities\Contract::where('employee_id', $employee->id)
            ->with(['department', 'position'])
            ->latest()
            ->get();

        $taskopsStats = \Modules\HR\Support\TaskOpsStats::forEmployee($employee);

        return view('hr::employees.show', compact(
            'employee',
            'recentLeaves',
            'recentAttendances',
            'recentPerformances',
            'recentTrainings',
            'contracts',
            'taskopsStats'
        ));
    }

    /**
     * Show the form for editing the specified employee
     */
    public function edit(Employee $employee)
    {
        $this->authorizeRecord($employee);

        $departments = Department::where('status', 'active')->excludeExcluded()->get();
        $positions = Position::where('status', 'active')->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();
        $managers = Employee::whereIn('hr_role', HrRole::managerAssignableRoles())
            ->where('employment_status', 'active')
            ->where('id', '!=', $employee->id)
            ->get();
        $users = \App\Models\User::where('status', 1)
            ->with('hrEmployee')
            ->orderBy('name')
            ->get();

        return view('hr::employees.edit', compact('employee', 'departments', 'positions', 'branches', 'managers', 'users'));
    }

    /**
     * Update the specified employee
     */
    public function update(Request $request, Employee $employee)
    {
        $actor = Auth::user();
        $actorEmployee = $actor?->hrEmployee;
        $isHrTeam = $actorEmployee && HrRole::isHrTeam($actorEmployee->hr_role);

        $this->authorizeRecord($employee);

        // Non-HR-team users may only update contact details (UI also disables other fields).
        // Hire date drives the annual-leave tier, so only HR may change it.
        if (! $isHrTeam) {
            $validator = Validator::make($request->all(), [
                'email' => 'nullable|email|unique:hr_employees,email,' . $employee->id,
                'phone' => 'nullable|string|max:20',
                'date_of_birth' => 'nullable|date',
            ]);

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            $employee->update($request->only(['date_of_birth', 'email', 'phone']));

            return redirect()->route('hr.employees.show', $employee)
                ->with('success', 'Employee updated successfully');
        }

        $validator = Validator::make($request->all(), [
            'user_id' => 'nullable|exists:users,id|unique:hr_employees,user_id,' . $employee->id,
            'employee_id' => 'required|string|unique:hr_employees,employee_id,' . $employee->id,
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:hr_employees,email,' . $employee->id,
            'department_id' => 'required|exists:hr_departments,id',
            'position_id' => 'required|exists:hr_positions,id',
            'manager_id' => 'nullable|exists:hr_employees,id',
            'branch_id' => 'nullable|exists:hr_branches,id',
            'hr_role' => 'required|' . HrRole::validationRule(),
            'employment_status' => 'required|in:active,inactive,terminated,resigned,retired,suspended',
            'employment_type' => 'required|in:full_time,part_time,contract,internship,freelance',
            'hire_date' => 'required|date',
            'social_insurance_status' => 'nullable|in:' . implode(',', array_keys(Employee::socialInsuranceStatuses())),
            'base_salary' => 'required|numeric|min:0',
            'phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date',
            'nationality' => 'nullable|string|max:100',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $data = $request->all();
            
            // Handle image upload - Following TradeMarks pattern
            if ($request->hasFile('image')) {
                // Delete old image if exists
                if ($employee->image && file_exists('public/employee_images/' . $employee->image)) {
                    @unlink('public/employee_images/' . $employee->image);
                }
                
                $file = $request->file('image');
                $extension = $file->getClientOriginalExtension();
                $filename = 'employee_' . $employee->id . '_' . time() . '.' . $extension;
                
                // Move to public/employee_images/ folder (matching TradeMarks pattern)
                $file->move('public/employee_images/', $filename);
                
                // Store just the filename (matching TradeMarks pattern)
                $data['image'] = $filename;
            }
            
            $employee->update($data);
            
            return redirect()->route('hr.employees.show', $employee)
                ->with('success', 'Employee updated successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating employee: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified employee
     */
    public function destroy(Employee $employee)
    {
        $this->requireHrTeam();

        try {
            // Soft delete the employee
            $employee->update(['employment_status' => 'terminated']);
            $employee->delete();
            
            return redirect()->route('hr.employees.index')
                ->with('success', 'Employee terminated successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error terminating employee: ' . $e->getMessage());
        }
    }

    /**
     * Show employee profile
     */
    public function profile(Employee $employee)
    {
        $this->authorizeRecord($employee);

        $employee->load(['department', 'position', 'manager', 'user']);
        
        $leaveBalance = $this->getLeaveBalance($employee->id);
        $attendanceStats = $this->getAttendanceStats($employee->id);
        $performanceStats = $this->getPerformanceStats($employee->id);
        $trainingProgress = $this->getTrainingProgress($employee->id);

        return view('hr::employees.profile', compact(
            'employee', 
            'leaveBalance', 
            'attendanceStats', 
            'performanceStats', 
            'trainingProgress'
        ));
    }

    /**
     * Show employee documents
     */
    public function documents(Employee $employee)
    {
        $this->authorizeRecord($employee);

        // Get documents related to this employee
        $documents = \Modules\HR\Entities\Document::where(function ($q) use ($employee) {
                $q->where(function ($q) use ($employee) {
                    $q->where('documentable_type', Employee::class)
                        ->where('documentable_id', $employee->id);
                });
                if ($employee->user_id) {
                    $q->orWhere('uploaded_by', $employee->user_id);
                }
            })
            ->with(['uploader', 'approver'])
            ->latest()
            ->paginate(15);

        // Get document statistics
        $stats = [
            'total_documents' => $documents->total(),
            'public_documents' => $documents->where('is_public', true)->count(),
            'confidential_documents' => $documents->where('is_confidential', true)->count(),
            'expired_documents' => $documents->where('expiry_date', '<', now())->count(),
            'pending_approval' => $documents->where('status', 'pending')->count(),
            'approved_documents' => $documents->where('status', 'approved')->count(),
        ];

        // Get document categories
        $categories = $documents->pluck('category')->unique()->filter()->values();
        $documentTypes = $documents->pluck('document_type')->unique()->filter()->values();

        return view('hr::employees.documents', compact('employee', 'documents', 'stats', 'categories', 'documentTypes'));
    }

    /**
     * Show employee performance
     */
    public function performance(Employee $employee)
    {
        $this->authorizeRecord($employee);

        $performances = Performance::where('employee_id', $employee->id)
            ->with('reviewer')
            ->latest()
            ->paginate(10);

        $taskopsStats = \Modules\HR\Support\TaskOpsStats::forEmployee($employee);

        return view('hr::employees.performance', compact('employee', 'performances', 'taskopsStats'));
    }

    /**
     * Show employee attendance
     */
    public function attendance(Employee $employee)
    {
        $this->authorizeRecord($employee);

        $attendances = Attendance::where('employee_id', $employee->id)
            ->latest()
            ->paginate(15);

        // Calculate attendance statistics
        $stats = $this->getAttendanceStats($employee->id);

        return view('hr::employees.attendance', compact('employee', 'attendances', 'stats'));
    }

    /**
     * Show employee leaves
     */
    public function leaves(Employee $employee)
    {
        $this->authorizeRecord($employee);

        $leaves = Leave::where('employee_id', $employee->id)
            ->latest()
            ->paginate(15);

        return view('hr::employees.leaves', compact('employee', 'leaves'));
    }

    /**
     * Show employee training
     */
    public function training(Employee $employee)
    {
        $this->authorizeRecord($employee);

        $trainings = Training::where('status', '!=', 'cancelled')
            ->latest()
            ->paginate(15);

        return view('hr::employees.training', compact('employee', 'trainings'));
    }

    /**
     * Manager: Show team employees
     */
    public function teamIndex()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Check if user is a department manager (by user_id)
        $department = \Modules\HR\Entities\Department::where('manager_id', $employee->user_id)->first();
        
        // If not a department manager, check if they have manager role
        if (! $department && ! HrRole::isManager($employee->hr_role)) {
            abort(403, 'Access denied');
        }

        // If they're a department manager but not assigned to a department, use their managed department
        if ($department && ! $employee->department_id) {
            $employee->department_id = $department->id;
        }

        $employees = Employee::with(['department', 'position'])
            ->where('department_id', $employee->department_id)
            ->where('employment_status', 'active')
            ->where('id', '!=', $employee->id)
            ->paginate(15);

        return view('hr::manager.employees.index', compact('employees'));
    }

    /**
     * Manager: Show team employee details
     */
    public function teamEmployeeShow(Employee $employee)
    {
        $user = Auth::user();
        $currentEmployee = $user->hrEmployee;
        
        if (!$currentEmployee) {
            abort(403, 'Access denied');
        }

        // Check if user is a department manager (by user_id)
        $department = \Modules\HR\Entities\Department::where('manager_id', $currentEmployee->user_id)->first();
        
        // If not a department manager, check if they have manager role
        if (! $department && ! HrRole::isManager($currentEmployee->hr_role)) {
            abort(403, 'Access denied');
        }

        // If they're a department manager but not assigned to a department, use their managed department
        if ($department && ! $currentEmployee->department_id) {
            $currentEmployee->department_id = $department->id;
        }

        if (! $currentEmployee->canAccessEmployeeRecord($employee)) {
            abort(403, 'Access denied');
        }

        $employee->load(['department', 'position', 'manager']);
        
        $recentLeaves = Leave::where('employee_id', $employee->id)
            ->latest()
            ->take(5)
            ->get();
            
        $recentAttendances = Attendance::where('employee_id', $employee->id)
            ->latest()
            ->take(7)
            ->get();

        return view('hr::manager.employees.show', compact('employee', 'recentLeaves', 'recentAttendances'));
    }

    /**
     * Manager: Show team employee performance
     */
    public function teamEmployeePerformance(Employee $employee)
    {
        $user = Auth::user();
        $currentEmployee = $user->hrEmployee;
        
        if (!$currentEmployee) {
            abort(403, 'Access denied');
        }

        // Check if user is a department manager (by user_id)
        $department = \Modules\HR\Entities\Department::where('manager_id', $currentEmployee->user_id)->first();
        
        // If not a department manager, check if they have manager role
        if (! $department && ! HrRole::isManager($currentEmployee->hr_role)) {
            abort(403, 'Access denied');
        }

        // If they're a department manager but not assigned to a department, use their managed department
        if ($department && ! $currentEmployee->department_id) {
            $currentEmployee->department_id = $department->id;
        }

        if (! $currentEmployee->canAccessEmployeeRecord($employee)) {
            abort(403, 'Access denied');
        }

        $performances = Performance::where('employee_id', $employee->id)
            ->with('reviewer')
            ->latest()
            ->paginate(10);

        $taskopsStats = \Modules\HR\Support\TaskOpsStats::forEmployee($employee);

        return view('hr::manager.employees.performance', compact('employee', 'performances', 'taskopsStats'));
    }

    /**
     * Manager: Show team employee attendance
     */
    public function teamEmployeeAttendance(Employee $employee)
    {
        $user = Auth::user();
        $currentEmployee = $user->hrEmployee;
        
        if (!$currentEmployee) {
            abort(403, 'Access denied');
        }

        // Check if user is a department manager (by user_id)
        $department = \Modules\HR\Entities\Department::where('manager_id', $currentEmployee->user_id)->first();
        
        // If not a department manager, check if they have manager role
        if (! $department && ! HrRole::isManager($currentEmployee->hr_role)) {
            abort(403, 'Access denied');
        }

        // If they're a department manager but not assigned to a department, use their managed department
        if ($department && ! $currentEmployee->department_id) {
            $currentEmployee->department_id = $department->id;
        }

        if (! $currentEmployee->canAccessEmployeeRecord($employee)) {
            abort(403, 'Access denied');
        }

        $attendances = Attendance::where('employee_id', $employee->id)
            ->latest()
            ->paginate(15);

        return view('hr::manager.employees.attendance', compact('employee', 'attendances'));
    }

    /**
     * Manager: Show team employee leaves
     */
    public function teamEmployeeLeaves(Employee $employee)
    {
        $user = Auth::user();
        $currentEmployee = $user->hrEmployee;
        
        if (!$currentEmployee) {
            abort(403, 'Access denied');
        }

        // Check if user is a department manager (by user_id)
        $department = \Modules\HR\Entities\Department::where('manager_id', $currentEmployee->user_id)->first();
        
        // If not a department manager, check if they have manager role
        if (! $department && ! HrRole::isManager($currentEmployee->hr_role)) {
            abort(403, 'Access denied');
        }

        // If they're a department manager but not assigned to a department, use their managed department
        if ($department && ! $currentEmployee->department_id) {
            $currentEmployee->department_id = $department->id;
        }

        if (! $currentEmployee->canAccessEmployeeRecord($employee)) {
            abort(403, 'Access denied');
        }

        $leaves = Leave::where('employee_id', $employee->id)
            ->latest()
            ->paginate(15);

        return view('hr::manager.employees.leaves', compact('employee', 'leaves'));
    }

    /**
     * Employee: Show my profile
     */
    public function myProfile()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        // Allow all employees to view their own profile
        if (!$employee) {
            abort(403, 'Access denied');
        }

        return $this->profile($employee);
    }

    /**
     * Employee: Show my documents
     */
    public function myDocuments()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        // Allow all employees to view their own documents
        if (!$employee) {
            abort(403, 'Access denied');
        }

        return $this->documents($employee);
    }

    /**
     * Employee: Show my performance
     */
    public function myPerformance()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        // Allow all employees to view their own performance
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Get performance data for the employee
        $performances = Performance::where('employee_id', $employee->id)
            ->with('reviewer')
            ->latest()
            ->get();

        // Calculate performance statistics
        $stats = [
            'total_reviews' => $performances->count(),
            'completed_reviews' => $performances->where('status', 'completed')->count(),
            'pending_reviews' => $performances->where('status', 'pending')->count(),
            'average_rating' => $performances->where('overall_rating', '>', 0)->avg('overall_rating') ?: 0,
            'last_review_date' => $performances->where('review_date', '!=', null)->sortByDesc('review_date')->first()?->review_date,
            'next_review_date' => $performances->where('next_review_date', '>', now())->sortBy('next_review_date')->first()?->next_review_date,
        ];

        // Get current pending review
        $currentReview = $performances->where('status', 'pending')->first();

        // Get recent reviews (last 5)
        $recentReviews = $performances->take(5);

        // The full list on the page is paginated
        $performances = Performance::where('employee_id', $employee->id)
            ->with('reviewer')
            ->latest()
            ->paginate(10);

        return view('hr::performances.my-performance', compact(
            'employee', 
            'stats', 
            'currentReview', 
            'recentReviews',
            'performances'
        ));
    }

    /**
     * Employee: Show my attendance
     */
    public function myAttendance()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        // Allow all employees to view their own attendance
        if (!$employee) {
            abort(403, 'Access denied');
        }

        return $this->attendance($employee);
    }

    /**
     * Employee: Show my leaves
     */
    public function myLeaves()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        // Allow all employees to view their own leaves
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $leaves = Leave::where('employee_id', $employee->id)
            ->latest()
            ->paginate(15);

        return view('hr::leaves.my-leaves', compact('leaves'));
    }

    /**
     * Employee: Show my training
     */
    public function myTraining()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        // Allow all employees to view their own training
        if (!$employee) {
            abort(403, 'Access denied');
        }

        return $this->training($employee);
    }

    /**
     * Employee: Show my salary information
     */
    public function mySalary()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        // Allow all employees to view their own salary information
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $salaryConfirmations = SalaryConfirmation::where('employee_id', $employee->id)
            ->latest()
            ->paginate(15);

        return view('hr::salary-confirmations.my-salary', compact('salaryConfirmations'));
    }

    /**
     * Get leave balance for employee
     */
    private function getLeaveBalance($employeeId)
    {
        $employee = Employee::find($employeeId);
        $summary = $employee ? app(LeaveEntitlementService::class)->annualSummary($employee) : null;

        return [
            'vacation' => $summary ? $summary['entitlement'] + $summary['carried_over'] : 0,
            'sick_leave' => 0, // per medical report, no fixed balance
            'personal_leave' => 0, // replaced by casual leave (part of the annual balance)
            'used_vacation' => $summary['used'] ?? 0,
            'annual' => $summary,
        ];
    }

    /**
     * Get attendance stats for employee
     */
    private function getAttendanceStats($employeeId)
    {
        $currentMonth = Carbon::now()->startOfMonth();
        $currentYear = Carbon::now()->year;
        
        // Get current month attendance
        $monthlyAttendance = Attendance::where('employee_id', $employeeId)
            ->whereMonth('date', $currentMonth->month)
            ->whereYear('date', $currentYear)
            ->get();
        
        // Calculate working days in current month (excluding weekends)
        $workingDays = 0;
        $currentDate = $currentMonth->copy();
        while ($currentDate->month === $currentMonth->month) {
            if ($currentDate->isWeekday()) {
                $workingDays++;
            }
            $currentDate->addDay();
        }
        
        // Calculate statistics
        $daysWorked = $monthlyAttendance->where('status', '!=', 'absent')->count();
        $totalHours = $monthlyAttendance->sum('total_working_hours');
        $overtimeHours = $monthlyAttendance->sum('overtime_hours');
        $attendanceRate = $workingDays > 0 ? round(($daysWorked / $workingDays) * 100, 1) : 0;
        
        return [
            'days_worked' => $daysWorked,
            'total_hours' => round($totalHours, 1),
            'overtime_hours' => round($overtimeHours, 1),
            'attendance_rate' => $attendanceRate,
            'working_days' => $workingDays,
            'present_days' => $monthlyAttendance->where('status', 'present')->count(),
            'absent_days' => $monthlyAttendance->where('status', 'absent')->count(),
            'late_days' => $monthlyAttendance->where('status', 'late')->count(),
            'remote_days' => $monthlyAttendance->where('status', 'remote')->count(),
        ];
    }

    /**
     * Get performance stats for employee
     */
    private function getPerformanceStats($employeeId)
    {
        $latestPerformance = Performance::where('employee_id', $employeeId)
            ->where('status', 'completed')
            ->latest()
            ->first();

        return [
            'latest_rating' => $latestPerformance ? $latestPerformance->overall_rating : 'N/A',
            'latest_score' => $latestPerformance ? $latestPerformance->overall_score : null,
            'total_reviews' => Performance::where('employee_id', $employeeId)
                ->where('status', 'completed')
                ->count(),
            'next_review_date' => $latestPerformance ? $latestPerformance->next_review_date : null,
        ];
    }

    /**
     * Get training progress for employee
     */
    private function getTrainingProgress($employeeId)
    {
        return [
            'completed_trainings' => Training::where('status', 'completed')->count(),
            'in_progress_trainings' => Training::where('status', 'in_progress')->count(),
            'planned_trainings' => Training::where('status', 'planned')->count(),
            'total_certificates' => 0, // Placeholder for certificate count
        ];
    }

    private function requireHrTeam(): void
    {
        $actor = Auth::user()?->hrEmployee;

        if (! $actor || ! HrRole::isHrTeam($actor->hr_role)) {
            abort(403, 'Access denied. HR team only.');
        }
    }

    private function requireOrganizationScope(): void
    {
        $actor = Auth::user()?->hrEmployee;

        if (! $actor || ! $actor->hasOrganizationScope()) {
            abort(403, 'Access denied');
        }
    }

    /** Self, the department manager, or organization-wide roles (director / HR). */
    private function authorizeRecord(Employee $employee): void
    {
        $actor = Auth::user()?->hrEmployee;

        if (! $actor || ! $actor->canAccessEmployeeRecord($employee)) {
            abort(403, 'Access denied');
        }
    }

    /**
     * Apply sorting for the employees index table.
     */
    private function applyIndexSorting($query, Request $request): void
    {
        $direction = strtolower((string) $request->input('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        $sort = (string) $request->input('sort', '');

        switch ($sort) {
            case 'employee_id':
                $query->orderBy('employee_id', $direction);
                break;
            case 'name':
                $query->orderBy('first_name', $direction)
                    ->orderBy('last_name', $direction);
                break;
            case 'branch':
                $query->orderBy(
                    Branch::select('name')
                        ->whereColumn('hr_branches.id', 'hr_employees.branch_id')
                        ->limit(1),
                    $direction
                );
                break;
            case 'department':
                $query->orderBy(
                    Department::select('name')
                        ->whereColumn('hr_departments.id', 'hr_employees.department_id')
                        ->limit(1),
                    $direction
                );
                break;
            case 'position':
                $query->orderBy(
                    Position::select('title')
                        ->whereColumn('hr_positions.id', 'hr_employees.position_id')
                        ->limit(1),
                    $direction
                );
                break;
            case 'hr_role':
                $query->orderBy('hr_role', $direction);
                break;
            case 'status':
                $query->orderBy('employment_status', $direction);
                break;
            case 'hire_date':
                $query->orderBy('hire_date', $direction);
                break;
            default:
                $query->orderBy('created_at', 'desc');
                break;
        }
    }
}
