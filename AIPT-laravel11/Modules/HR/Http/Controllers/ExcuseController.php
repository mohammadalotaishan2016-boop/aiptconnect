<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Modules\HR\Entities\Excuse;
use Modules\HR\Entities\Employee;
use Carbon\Carbon;
use Modules\HR\Support\HrRole;

class ExcuseController extends Controller
{
    /**
     * Display a listing of excuses
     */
    public function index()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Load employees with soft deletes to handle deleted employee records
        $query = Excuse::query();
        
        // Use a custom eager load that includes soft-deleted employees
        $query->with(['employee' => function($q) {
            $q->withTrashed(); // Include soft-deleted employees
        }, 'employee.department', 'employee.position']);

        if ($employee->hasOrganizationScope()) {
            // HR team and directors see all excuses
        } elseif ($employee->isDepartmentScoped()) {
            $query->where(function ($q) use ($employee) {
                $q->whereHas('employee', function ($subQ) use ($employee) {
                    $subQ->withTrashed()->where('department_id', $employee->department_id);
                });
            });
        } else {
            $query->where('employee_id', $employee->id);
        }

        $excuses = $query->latest()->paginate(15);

        return view('hr::excuses.index', compact('excuses'));
    }

    /**
     * Show the form for creating a new excuse
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Check monthly limit
        $monthlyLimit = $this->checkMonthlyLimit($employee->id);
        if (!$monthlyLimit['can_submit']) {
            return redirect()->route('hr.excuses.index')
                ->with('error', $monthlyLimit['message']);
        }

        $excuseTypes = [
            'late_arrival' => 'Late Arrival',
            'early_departure' => 'Early Departure',
            'absence' => 'Absence',
            'other' => 'Other'
        ];

        $priorities = [
            'low' => 'Low',
            'normal' => 'Normal',
            'high' => 'High'
        ];

        return view('hr::excuses.create', compact('excuseTypes', 'priorities', 'monthlyLimit'));
    }

    /**
     * Store a newly created excuse
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Check monthly limit
        $monthlyLimit = $this->checkMonthlyLimit($employee->id);
        if (!$monthlyLimit['can_submit']) {
            return redirect()->route('hr.excuses.index')
                ->with('error', $monthlyLimit['message']);
        }

        $validator = Validator::make($request->all(), [
            'date' => 'required|date|before_or_equal:today',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'duration_hours' => 'required|numeric|min:0.5|max:24',
            'type' => 'required|in:late_arrival,early_departure,absence,other',
            'reason' => 'required|string|max:1000',
            'is_emergency' => 'boolean',
            'priority' => 'required|in:low,normal,high',
            'attachment_path' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $excuse = Excuse::create([
                'employee_id' => $employee->id,
                'date' => $request->date,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'duration_hours' => $request->duration_hours,
                'type' => $request->type,
                'reason' => $request->reason,
                'is_emergency' => $request->is_emergency ?? false,
                'priority' => $request->priority,
                'attachment_path' => $request->attachment_path,
                'status' => 'pending',
            ]);

            return redirect()->route('hr.excuses.show', $excuse)
                ->with('success', 'Excuse submitted successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error submitting excuse: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified excuse
     */
    public function show(Excuse $excuse)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Load excuse employee with soft deletes
        $excuse->load(['employee' => function($q) {
            $q->withTrashed();
        }, 'employee.department', 'employee.position', 'approvedBy', 'rejectedBy']);

        // Check access permissions only if employee exists
        if ($excuse->employee) {
            if (HrRole::isEmployee($employee->hr_role) && $excuse->employee_id !== $employee->id) {
                abort(403, 'Access denied');
            }

            if ($employee->isDepartmentScoped() && $excuse->employee->department_id !== $employee->department_id) {
                abort(403, 'Access denied');
            }
        } else {
            if (! $employee->hasOrganizationScope()) {
                abort(403, 'Access denied - Employee record not found');
            }
        }

        return view('hr::excuses.show', compact('excuse'));
    }

    /**
     * Show the form for editing the specified excuse
     */
    public function edit(Excuse $excuse)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // The employee who created the excuse, the HR team or an admin can edit it
        if ($excuse->employee_id !== $employee->id && ! HrRole::isHrTeam($employee->hr_role)) {
            abort(403, 'Access denied');
        }

        // Cannot edit approved or rejected excuses
        if (! $employee->actsAsAdmin && in_array($excuse->status, ['approved', 'rejected'])) {
            return redirect()->route('hr.excuses.show', $excuse)
                ->with('error', 'Cannot edit approved or rejected excuses');
        }

        $excuseTypes = [
            'late_arrival' => 'Late Arrival',
            'early_departure' => 'Early Departure',
            'absence' => 'Absence',
            'other' => 'Other'
        ];

        $priorities = [
            'low' => 'Low',
            'normal' => 'Normal',
            'high' => 'High'
        ];

        return view('hr::excuses.edit', compact('excuse', 'excuseTypes', 'priorities'));
    }

    /**
     * Update the specified excuse
     */
    public function update(Request $request, Excuse $excuse)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // The employee who created the excuse, the HR team or an admin can update it
        if ($excuse->employee_id !== $employee->id && ! HrRole::isHrTeam($employee->hr_role)) {
            abort(403, 'Access denied');
        }

        // Cannot update approved or rejected excuses
        if (! $employee->actsAsAdmin && in_array($excuse->status, ['approved', 'rejected'])) {
            return redirect()->route('hr.excuses.show', $excuse)
                ->with('error', 'Cannot update approved or rejected excuses');
        }

        $validator = Validator::make($request->all(), [
            'date' => 'required|date|before_or_equal:today',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'duration_hours' => 'required|numeric|min:0.5|max:24',
            'type' => 'required|in:late_arrival,early_departure,absence,other',
            'reason' => 'required|string|max:1000',
            'is_emergency' => 'boolean',
            'priority' => 'required|in:low,normal,high',
            'attachment_path' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $excuse->update([
                'date' => $request->date,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'duration_hours' => $request->duration_hours,
                'type' => $request->type,
                'reason' => $request->reason,
                'is_emergency' => $request->is_emergency ?? false,
                'priority' => $request->priority,
                'attachment_path' => $request->attachment_path,
            ]);

            return redirect()->route('hr.excuses.show', $excuse)
                ->with('success', 'Excuse updated successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating excuse: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified excuse
     */
    public function destroy(Excuse $excuse)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // The employee who created the excuse, the HR team or an admin can delete it
        if ($excuse->employee_id !== $employee->id && ! HrRole::isHrTeam($employee->hr_role)) {
            abort(403, 'Access denied');
        }

        // Cannot delete approved or rejected excuses
        if (! $employee->actsAsAdmin && in_array($excuse->status, ['approved', 'rejected'])) {
            return redirect()->route('hr.excuses.show', $excuse)
                ->with('error', 'Cannot delete approved or rejected excuses');
        }

        try {
            $excuse->delete();
            
            return redirect()->route('hr.excuses.index')
                ->with('success', 'Excuse cancelled successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error cancelling excuse: ' . $e->getMessage());
        }
    }

    /**
     * Approve an excuse
     */
    public function approve(Request $request, Excuse $excuse)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        if (! $employee->canApproveHrRequests()) {
            abort(403, 'Access denied');
        }

        $excuse->load(['employee' => function ($q) {
            $q->withTrashed();
        }]);

        if ($employee->isDepartmentScoped()) {
            if (! $excuse->employee || $excuse->employee->department_id !== $employee->department_id) {
                abort(403, 'Access denied');
            }
        }

        if ($employee->actsAsManagerApprover()) {
            if ($excuse->status !== 'pending') {
                return redirect()->route('hr.excuses.show', $excuse)
                    ->with('error', 'Excuse is not pending manager approval');
            }
        } elseif (HrRole::isHrTeam($employee->hr_role)) {
            // HR can only approve manager-approved excuses
            if ($excuse->status !== 'manager_approved') {
                return redirect()->back()
                    ->with('error', 'Excuse must be approved by manager first');
            }
        }

        // Cannot approve already processed excuses
        if (in_array($excuse->status, ['hr_approved', 'approved', 'rejected'])) {
            return redirect()->route('hr.excuses.show', $excuse)
                ->with('error', 'Excuse has already been processed');
        }

        $validator = Validator::make($request->all(), [
            'approval_notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            // Use the entity's approve method with role
            $success = $excuse->approve($employee->id, $request->approval_notes, $employee->hr_role);

            if ($success) {
                $statusMessage = $employee->actsAsManagerApprover()
                    ? 'Excuse approved and sent to HR for final approval'
                    : 'Excuse approved by HR team';
                
                return redirect()->route('hr.excuses.show', $excuse)
                    ->with('success', $statusMessage);
            } else {
                return redirect()->back()
                    ->with('error', 'Excuse cannot be approved at this time');
            }
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error approving excuse: ' . $e->getMessage());
        }
    }

    /**
     * Reject an excuse
     */
    public function reject(Request $request, Excuse $excuse)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        if (! $employee->canApproveHrRequests()) {
            abort(403, 'Access denied');
        }

        $excuse->load(['employee' => function ($q) {
            $q->withTrashed();
        }]);

        if ($employee->isDepartmentScoped()) {
            if (! $excuse->employee || $excuse->employee->department_id !== $employee->department_id) {
                abort(403, 'Access denied');
            }
        }

        // Cannot reject already processed excuses
        if (in_array($excuse->status, ['approved', 'rejected'])) {
            return redirect()->route('hr.excuses.show', $excuse)
                ->with('error', 'Excuse has already been processed');
        }

        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $excuse->update([
                'status' => 'rejected',
                'rejection_reason' => $request->rejection_reason,
                'rejected_by' => $employee->id,
                'rejected_at' => Carbon::now(),
            ]);

            return redirect()->route('hr.excuses.show', $excuse)
                ->with('success', 'Excuse rejected successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error rejecting excuse: ' . $e->getMessage());
        }
    }

    /**
     * Show monthly limit information
     */
    public function monthlyLimit()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $monthlyLimit = $this->checkMonthlyLimit($employee->id);
        $monthlyExcuses = Excuse::where('employee_id', $employee->id)
            ->whereMonth('date', Carbon::now()->month)
            ->whereYear('date', Carbon::now()->year)
            ->latest()
            ->get();

        return view('hr::excuses.monthly-limit', compact('monthlyLimit', 'monthlyExcuses'));
    }

    /**
     * Check monthly limit for employee
     */
    private function checkMonthlyLimit($employeeId): array
    {
        return Excuse::monthlySubmissionBalance((int) $employeeId);
    }
}
