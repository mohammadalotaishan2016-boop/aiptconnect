<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\HR\Entities\Branch;
use Modules\HR\Entities\Employee;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Modules\HR\Support\HrRole;

class BranchController extends Controller
{
    /**
     * Display a listing of branches
     */
    public function index()
    {
        // Clear cache to ensure fresh data
        \Cache::forget('branches_list');
        
        // Use fresh() to get data directly from database, bypassing any model cache
        $branches = Branch::withCount(['employees', 'activeEmployees'])
            ->orderBy('is_head_office', 'desc')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15);

        $stats = [
            'total_branches' => Branch::count(),
            'active_branches' => Branch::active()->count(),
            'head_offices' => Branch::headOffice()->count(),
            'total_employees' => Employee::count(),
        ];

        return view('hr::branches.index', compact('branches', 'stats'));
    }

    /**
     * Show the form for creating a new branch
     */
    public function create()
    {
        $this->requireHrTeam();

        return view('hr::branches.create');
    }

    /**
     * Store a newly created branch
     */
    public function store(Request $request)
    {
        $this->requireHrTeam();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:hr_branches,code',
            'description' => 'nullable|string',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'manager_name' => 'nullable|string|max:255',
            'manager_email' => 'nullable|email|max:255',
            'manager_phone' => 'nullable|string|max:20',
            'opening_time' => 'nullable|date_format:H:i',
            'closing_time' => 'nullable|date_format:H:i',
            'working_days' => 'nullable|array',
            'working_days.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_active' => 'boolean',
            'is_head_office' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // If this is set as head office, unset other head offices
            if ($request->boolean('is_head_office')) {
                Branch::where('is_head_office', true)->update(['is_head_office' => false]);
            }

            $branch = Branch::create($request->all());

            DB::commit();

            return redirect()->route('hr.branches.show', $branch)
                ->with('success', 'Branch created successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error creating branch: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified branch
     */
    public function show(Branch $branch)
    {
        // Lists staff and average salary
        if (! Auth::user()?->hrEmployee?->hasOrganizationScope()) {
            abort(403, 'Access denied');
        }

        $branch->load(['employees.department', 'employees.position', 'employees.manager']);
        
        $recentEmployees = $branch->employees()
            ->with(['department', 'position'])
            ->latest()
            ->take(10)
            ->get();

        $stats = [
            'total_employees' => $branch->employee_count,
            'active_employees' => $branch->active_employee_count,
            'departments' => $branch->employees()->distinct('department_id')->count(),
            'avg_salary' => $branch->employees()->avg('base_salary') ?? 0,
        ];

        return view('hr::branches.show', compact('branch', 'recentEmployees', 'stats'));
    }

    /**
     * Show the form for editing the specified branch
     */
    public function edit(Branch $branch)
    {
        $this->requireHrTeam();

        return view('hr::branches.edit', compact('branch'));
    }

    /**
     * Update the specified branch
     */
    public function update(Request $request, Branch $branch)
    {
        $this->requireHrTeam();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:hr_branches,code,' . $branch->id,
            'description' => 'nullable|string',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'manager_name' => 'nullable|string|max:255',
            'manager_email' => 'nullable|email|max:255',
            'manager_phone' => 'nullable|string|max:20',
            'opening_time' => 'nullable|date_format:H:i',
            'closing_time' => 'nullable|date_format:H:i',
            'working_days' => 'nullable|array',
            'working_days.*' => 'in:monday,tuesday,wednesday,thursday,friday,saturday,sunday',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'is_active' => 'boolean',
            'is_head_office' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // If this is set as head office, unset other head offices
            if ($request->boolean('is_head_office') && !$branch->is_head_office) {
                Branch::where('is_head_office', true)->update(['is_head_office' => false]);
            }

            $branch->update($request->all());

            DB::commit();

            return redirect()->route('hr.branches.show', $branch)
                ->with('success', 'Branch updated successfully');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Error updating branch: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified branch
     */
    public function destroy(Branch $branch)
    {
        $this->requireHrTeam();

        try {
            // Check if branch has employees
            if ($branch->employees()->count() > 0) {
                return redirect()->back()
                    ->with('error', 'Cannot delete branch with assigned employees. Please reassign employees first.');
            }

            // Check if this is the only head office
            if ($branch->is_head_office && Branch::where('is_head_office', true)->count() <= 1) {
                return redirect()->back()
                    ->with('error', 'Cannot delete the only head office. Please set another branch as head office first.');
            }

            $branch->delete();

            return redirect()->route('hr.branches.index')
                ->with('success', 'Branch deleted successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error deleting branch: ' . $e->getMessage());
        }
    }

    /**
     * Get branches for API/select options
     */
    public function getBranches(Request $request)
    {
        $query = Branch::active();
        
        if ($request->has('include_inactive')) {
            $query = Branch::query();
        }

        $branches = $query->orderBy('name')->get(['id', 'name', 'code', 'is_head_office']);

        return response()->json($branches);
    }

    /**
     * Toggle branch status
     */
    public function toggleStatus(Branch $branch)
    {
        $this->requireHrTeam();

        try {
            $branch->update(['is_active' => !$branch->is_active]);

            $status = $branch->is_active ? 'activated' : 'deactivated';
            
            return redirect()->back()
                ->with('success', "Branch {$status} successfully");
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating branch status: ' . $e->getMessage());
        }
    }

    /**
     * Set as head office
     */
    public function setHeadOffice(Branch $branch)
    {
        $this->requireHrTeam();

        try {
            DB::beginTransaction();

            // Unset current head office (excluding the current branch to avoid conflict)
            Branch::where('is_head_office', true)
                ->where('id', '!=', $branch->id)
                ->update(['is_head_office' => false]);

            // Set new head office using direct update to ensure it persists
            $branch->is_head_office = true;
            $branch->save();

            DB::commit();

            // Clear any model cache
            \Cache::forget('branches_list');
            \Cache::forget('head_office_branch');
            if (\Cache::getStore() instanceof \Illuminate\Cache\TaggableStore) {
                \Cache::tags(['branches'])->flush();
            }

            // Log for debugging
            \Log::info("Head office set successfully", [
                'branch_id' => $branch->id,
                'branch_name' => $branch->name,
                'is_head_office' => $branch->is_head_office,
                'is_head_office_from_db' => DB::table('hr_branches')->where('id', $branch->id)->value('is_head_office')
            ]);

            return redirect()->route('hr.branches.index')
                ->with('success', 'Head office updated successfully. ' . $branch->name . ' is now the head office.');
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error("Error setting head office", [
                'branch_id' => $branch->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()
                ->with('error', 'Error setting head office: ' . $e->getMessage());
        }
    }

    private function requireHrTeam(): void
    {
        $actor = Auth::user()?->hrEmployee;

        if (! $actor || ! HrRole::isHrTeam($actor->hr_role)) {
            abort(403, 'Access denied. HR team only.');
        }
    }
}
