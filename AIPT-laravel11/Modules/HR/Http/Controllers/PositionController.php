<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Position;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Employee;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PositionController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of positions
     */
    public function index()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, show all positions
            $positions = Position::with(['department', 'employees'])
                ->orderBy('title')
                ->paginate(15);
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    $positions = Position::with(['department', 'employees'])
                        ->orderBy('title')
                        ->paginate(15);
                    break;
                case 'manager':
                    $positions = Position::with(['department', 'employees'])
                        ->whereHas('department', function ($query) use ($employee) {
                            $query->where('manager_id', $employee->id);
                        })
                        ->orderBy('title')
                        ->paginate(15);
                    break;
                case 'employee':
                    $positions = Position::with(['department'])
                        ->where('id', $employee->position_id)
                        ->paginate(15);
                    break;
                default:
                    $positions = Position::whereRaw('1 = 0')->paginate(15);
            }
        }

        return view('hr::positions.index', compact('positions'));
    }

    /**
     * Show the form for creating a new position
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $departments = Department::where('status', 'active')->excludeExcluded()->get();
        $levels = ['entry', 'junior', 'mid', 'senior', 'lead', 'manager', 'director', 'executive'];
        $types = ['full_time', 'part_time', 'contract', 'internship', 'freelance'];

        return view('hr::positions.create', compact('departments', 'levels', 'types'));
    }

    /**
     * Store a newly created position
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:hr_positions,code',
            'department_id' => 'required|exists:hr_departments,id',
            'description' => 'nullable|string',
            'requirements' => 'nullable|string',
            'responsibilities' => 'nullable|string',
            'level' => 'required|in:entry,junior,mid,senior,lead,manager,director,executive',
            'type' => 'required|in:full_time,part_time,contract,internship,freelance',
            'min_salary' => 'nullable|integer|min:0',
            'max_salary' => 'nullable|integer|min:0|gte:min_salary',
            'currency' => 'required|string|max:3',
            'headcount' => 'required|integer|min:1',
            'open_date' => 'nullable|date',
            'close_date' => 'nullable|date|after:open_date',
            'benefits' => 'nullable|array',
            'skills_required' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $position = Position::create($request->all());

            DB::commit();

            return redirect()->route('hr.positions.show', $position->id)
                ->with('success', 'Position created successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to create position: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified position
     */
    public function show($id)
    {
        $position = Position::with(['department', 'employees', 'employees.user'])
            ->findOrFail($id);

        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            // For development, allow access
        } else {
            switch ($employee->hr_role) {
                case 'hr_team':
                case 'director':
                    // HR team can see all positions
                    break;
                case 'manager':
                    // Managers can only see positions in their department
                    if ($position->department->manager_id !== $employee->id) {
                        return view('hr::access-denied');
                    }
                    break;
                case 'employee':
                    // Employees can only see their own position
                    if ($position->id !== $employee->position_id) {
                        return view('hr::access-denied');
                    }
                    break;
                default:
                    return view('hr::access-denied');
            }
        }

        $availablePositions = $position->headcount - $position->employees->count();
        $isRecruiting = $position->status === 'active' && $availablePositions > 0;

        return view('hr::positions.show', compact('position', 'availablePositions', 'isRecruiting'));
    }

    /**
     * Show the form for editing the specified position
     */
    public function edit($id)
    {
        $position = Position::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $departments = Department::where('status', 'active')->excludeExcluded()->get();
        $levels = ['entry', 'junior', 'mid', 'senior', 'lead', 'manager', 'director', 'executive'];
        $types = ['full_time', 'part_time', 'contract', 'internship', 'freelance'];

        return view('hr::positions.edit', compact('position', 'departments', 'levels', 'types'));
    }

    /**
     * Update the specified position
     */
    public function update(Request $request, $id)
    {
        $position = Position::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:hr_positions,code,' . $id,
            'department_id' => 'required|exists:hr_departments,id',
            'description' => 'nullable|string',
            'requirements' => 'nullable|string',
            'responsibilities' => 'nullable|string',
            'level' => 'required|in:entry,junior,mid,senior,lead,manager,director,executive',
            'type' => 'required|in:full_time,part_time,contract,internship,freelance',
            'min_salary' => 'nullable|integer|min:0',
            'max_salary' => 'nullable|integer|min:0|gte:min_salary',
            'currency' => 'required|string|max:3',
            'headcount' => 'required|integer|min:' . $position->employees->count(),
            'open_date' => 'nullable|date',
            'close_date' => 'nullable|date|after:open_date',
            'benefits' => 'nullable|array',
            'skills_required' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $position->update($request->all());

            DB::commit();

            return redirect()->route('hr.positions.show', $position->id)
                ->with('success', 'Position updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update position: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified position
     */
    public function destroy($id)
    {
        $position = Position::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        // Check if position has active employees
        if ($position->employees()->where('employment_status', 'active')->exists()) {
            return redirect()->back()
                ->with('error', 'Cannot delete position with active employees.');
        }

        try {
            DB::beginTransaction();

            $position->delete();

            DB::commit();

            return redirect()->route('hr.positions.index')
                ->with('success', 'Position deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to delete position: ' . $e->getMessage());
        }
    }

    /**
     * Show positions by department
     */
    public function byDepartment($departmentId)
    {
        $department = Department::findOrFail($departmentId);
        $positions = Position::where('department_id', $departmentId)
            ->with(['employees'])
            ->orderBy('title')
            ->get();

        return view('hr::positions.by-department', compact('department', 'positions'));
    }

    /**
     * Show open positions for recruitment
     */
    public function openPositions()
    {
        $positions = Position::where('status', 'active')
            ->where('filled_count', '<', 'headcount')
            ->with(['department'])
            ->orderBy('open_date', 'desc')
            ->paginate(15);

        return view('hr::positions.open', compact('positions'));
    }

    /**
     * Update position status
     */
    public function updateStatus(Request $request, $id)
    {
        $position = Position::findOrFail($id);
        
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:active,inactive,filled,closed'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $position->update(['status' => $request->status]);
            
            return response()->json([
                'success' => true,
                'message' => 'Position status updated successfully',
                'status' => $position->status
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update status'], 500);
        }
    }

    /**
     * Get position statistics
     */
    public function statistics()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $stats = [
            'total_positions' => Position::count(),
            'active_positions' => Position::where('status', 'active')->count(),
            'filled_positions' => Position::where('status', 'filled')->count(),
            'open_positions' => Position::where('status', 'active')
                ->whereRaw('filled_count < headcount')
                ->count(),
            'positions_by_level' => Position::selectRaw('level, COUNT(*) as count')
                ->groupBy('level')
                ->get(),
            'positions_by_type' => Position::selectRaw('type, COUNT(*) as count')
                ->groupBy('type')
                ->get(),
            'positions_by_department' => Position::selectRaw('hr_departments.name as department, COUNT(hr_positions.id) as count')
                ->join('hr_departments', 'hr_positions.department_id', '=', 'hr_departments.id')
                ->groupBy('hr_departments.id', 'hr_departments.name')
                ->get(),
        ];

        return view('hr::positions.statistics', compact('stats'));
    }
}
