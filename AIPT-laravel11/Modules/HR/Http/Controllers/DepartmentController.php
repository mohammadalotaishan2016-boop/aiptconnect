<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Branch;
use Modules\HR\Support\HrRole;

class DepartmentController extends Controller
{
    /**
     * Display a listing of departments
     */
    public function index()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can see all departments
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        $departments = Department::with(['manager', 'employees', 'branch'])
            ->excludeExcluded()
            ->withCount(['employees' => function($query) {
                $query->where('employment_status', 'active');
            }])
            ->latest()
            ->paginate(15);

        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('hr::departments.index', compact('departments', 'branches'));
    }

    /**
     * Show the form for creating a new department
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can create departments
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        $managers = Employee::where('hr_role', HrRole::MANAGER)
            ->where('employment_status', 'active')
            ->orderBy('first_name')
            ->get();

        $directors = Employee::where('hr_role', HrRole::DIRECTOR)
            ->where('employment_status', 'active')
            ->orderBy('first_name')
            ->get();

        $parentDepartments = Department::where('status', 'active')->excludeExcluded()->get();
        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('hr::departments.create', compact('managers', 'directors', 'parentDepartments', 'branches'));
    }

    /**
     * Store a newly created department
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can create departments
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:hr_departments,name',
            'code' => 'required|string|max:50|unique:hr_departments,code',
            'description' => 'nullable|string|max:1000',
            'location' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:20',
            'manager_id' => 'nullable|exists:hr_employees,id',
            'director_id' => 'nullable|exists:hr_employees,id',
            'parent_department_id' => 'nullable|exists:hr_departments,id',
            'branch_id' => 'nullable|exists:hr_branches,id',
            'status' => 'required|in:active,inactive,suspended',
            'established_date' => 'nullable|date',
            'budget' => 'nullable|integer|min:0',
            'color_code' => 'nullable|string|max:7',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $department = Department::create($request->only([
                'name', 'code', 'description', 'location', 'contact_person', 'contact_email',
                'contact_phone', 'manager_id', 'director_id', 'parent_department_id', 'branch_id',
                'status', 'established_date', 'budget', 'color_code',
            ]));
            
            return redirect()->route('hr.departments.show', $department)
                ->with('success', 'Department created successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error creating department: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified department
     */
    public function show(Department $department)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Check access permissions
        if ($employee->hr_role === 'employee' && $employee->department_id !== $department->id) {
            abort(403, 'Access denied');
        }

        if ($employee->isDepartmentScoped() && $employee->department_id !== $department->id) {
            abort(403, 'Access denied');
        }

        $department->load(['manager', 'parentDepartment', 'employees.position']);

        $activeEmployees = $department->employees()
            ->where('employment_status', 'active')
            ->with('position')
            ->get();

        $positions = Position::where('department_id', $department->id)
            ->where('status', 'active')
            ->get();

        $departmentStats = [
            'total_employees' => $activeEmployees->count(),
            'male_employees' => $activeEmployees->where('gender', 'male')->count(),
            'female_employees' => $activeEmployees->where('gender', 'female')->count(),
            'avg_salary' => $activeEmployees->avg('base_salary'),
            'total_positions' => $positions->count(),
            'filled_positions' => $positions->where('status', 'filled')->count(),
        ];

        return view('hr::departments.show', compact('department', 'activeEmployees', 'positions', 'departmentStats'));
    }

    /**
     * Show the form for editing the specified department
     */
    public function edit(Department $department)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can edit departments
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        $managers = Employee::where('hr_role', HrRole::MANAGER)
            ->where('employment_status', 'active')
            ->orderBy('first_name')
            ->get();

        $directors = Employee::where('hr_role', HrRole::DIRECTOR)
            ->where('employment_status', 'active')
            ->orderBy('first_name')
            ->get();

        $parentDepartments = Department::where('status', 'active')
            ->where('id', '!=', $department->id)
            ->excludeExcluded()
            ->get();

        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('hr::departments.edit', compact('department', 'managers', 'directors', 'parentDepartments', 'branches'));
    }

    /**
     * Update the specified department
     */
    public function update(Request $request, Department $department)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can update departments
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:hr_departments,name,' . $department->id,
            'code' => 'required|string|max:50|unique:hr_departments,code,' . $department->id,
            'description' => 'nullable|string|max:1000',
            'location' => 'nullable|string|max:255',
            'contact_person' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email|max:255',
            'contact_phone' => 'nullable|string|max:20',
            'manager_id' => 'nullable|exists:hr_employees,id',
            'director_id' => 'nullable|exists:hr_employees,id',
            'parent_department_id' => 'nullable|exists:hr_departments,id',
            'branch_id' => 'nullable|exists:hr_branches,id',
            'status' => 'required|in:active,inactive,suspended',
            'established_date' => 'nullable|date',
            'budget' => 'nullable|integer|min:0',
            'color_code' => 'nullable|string|max:7',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $department->update($request->only([
                'name', 'code', 'description', 'location', 'contact_person', 'contact_email',
                'contact_phone', 'manager_id', 'director_id', 'parent_department_id', 'branch_id',
                'status', 'established_date', 'budget', 'color_code',
            ]));
            
            return redirect()->route('hr.departments.show', $department)
                ->with('success', 'Department updated successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating department: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified department
     */
    public function destroy(Department $department)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team can delete departments
        if ($employee->hr_role !== 'hr_team') {
            abort(403, 'Access denied');
        }

        // Prevent deletion of excluded departments
        if ($department->name === 'Shanxi Yanchang Petroleum Group Repair Co., Ltd') {
            return redirect()->back()
                ->with('error', 'This department cannot be deleted');
        }

        // Check if department has active employees
        $activeEmployees = $department->employees()
            ->where('employment_status', 'active')
            ->count();

        if ($activeEmployees > 0) {
            return redirect()->back()
                ->with('error', 'Cannot delete department with active employees');
        }

        // Check if department has active positions
        $activePositions = Position::where('department_id', $department->id)
            ->where('status', 'active')
            ->count();

        if ($activePositions > 0) {
            return redirect()->back()
                ->with('error', 'Cannot delete department with active positions');
        }

        try {
            $department->delete();
            
            return redirect()->route('hr.departments.index')
                ->with('success', 'Department deleted successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error deleting department: ' . $e->getMessage());
        }
    }

    /**
     * Show department employees
     */
    public function employees(Department $department)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Check access permissions
        if ($employee->hr_role === 'employee' && $employee->department_id !== $department->id) {
            abort(403, 'Access denied');
        }

        if ($employee->isDepartmentScoped() && $employee->department_id !== $department->id) {
            abort(403, 'Access denied');
        }

        $employees = $department->employees()
            ->with(['position', 'manager'])
            ->latest()
            ->paginate(15);

        return view('hr::departments.employees', compact('department', 'employees'));
    }

    /**
     * Show department structure
     */
    public function structure(Department $department)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Check access permissions
        if ($employee->hr_role === 'employee' && $employee->department_id !== $department->id) {
            abort(403, 'Access denied');
        }

        if ($employee->isDepartmentScoped() && $employee->department_id !== $department->id) {
            abort(403, 'Access denied');
        }

        $department->load(['manager', 'parentDepartment', 'employees.position']);

        $hierarchy = $this->buildDepartmentHierarchy($department);

        return view('hr::departments.structure', compact('department', 'hierarchy'));
    }

    /**
     * Show department budget
     */
    public function budget(Department $department)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Only HR team and department managers can view budget
        if (!$employee->canManageEmployees()) {
            abort(403, 'Access denied');
        }

        if ($employee->isDepartmentScoped() && $employee->department_id !== $department->id) {
            abort(403, 'Access denied');
        }

        $department->load(['employees']);

        $budgetData = [
            'total_budget' => $department->budget ?? 0,
            'salary_expenses' => $department->employees()
                ->where('employment_status', 'active')
                ->sum('base_salary'),
            'employee_count' => $department->employees()
                ->where('employment_status', 'active')
                ->count(),
            'avg_salary' => $department->employees()
                ->where('employment_status', 'active')
                ->avg('base_salary'),
        ];

        $budgetData['remaining_budget'] = $budgetData['total_budget'] - $budgetData['salary_expenses'];

        return view('hr::departments.budget', compact('department', 'budgetData'));
    }

    /**
     * Build department hierarchy
     */
    private function buildDepartmentHierarchy(Department $department)
    {
        $hierarchy = [
            'department' => $department,
            'manager' => $department->manager,
            'employees' => $department->employees()
                ->where('employment_status', 'active')
                ->with('position')
                ->get()
                ->groupBy('position_id'),
            'sub_departments' => Department::where('parent_department_id', $department->id)
                ->where('status', 'active')
                ->excludeExcluded()
                ->with(['manager', 'employees' => function($query) {
                    $query->where('employment_status', 'active');
                }])
                ->get(),
        ];

        return $hierarchy;
    }
}
