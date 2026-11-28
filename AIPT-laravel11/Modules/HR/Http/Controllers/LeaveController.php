<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\LeaveType;
use Carbon\Carbon;
use Modules\HR\Services\LeaveEntitlementService;
use Modules\HR\Services\LeavePolicyService;
use Modules\HR\Support\HrRole;

class LeaveController extends Controller
{
    /**
     * Display a listing of leaves
     */
    public function index()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $query = Leave::with(['employee.department', 'employee.position']);

        // Filter based on role
        if ($employee->hasOrganizationScope()) {
            // HR team and directors see all leaves
        } elseif ($employee->isDepartmentScoped()) {
            $query->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            });
        } else {
            $query->where('employee_id', $employee->id);
        }

        $leaves = $query->latest()->paginate(15);

        return view('hr::leaves.index', compact('leaves'));
    }

    /**
     * Show the form for creating a new leave request
     */
    public function create()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $leaveTypes = $this->leaveTypesFor($employee);
        $leaveBalance = $this->getLeaveBalance($employee);

        return view('hr::leaves.create', compact('leaveTypes', 'leaveBalance'));
    }

    /**
     * Store a newly created leave request
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $validator = Validator::make($request->all(), $this->requestRules($request));

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $check = app(LeavePolicyService::class)->check(
            $employee,
            $request->leave_type,
            Carbon::parse($request->start_date),
            Carbon::parse($request->end_date),
            $request->boolean('is_half_day'),
            $request->hasFile('attachment')
        );

        if ($check['errors']) {
            return redirect()->back()
                ->withErrors(['policy' => $check['errors']])
                ->withInput();
        }

        try {
            $leave = Leave::create(array_merge($this->requestData($request, $check['days']), [
                'employee_id' => $employee->id,
                'attachments' => $this->storeAttachment($request, []),
                'status' => 'pending',
            ]));

            return redirect()->route('hr.leaves.show', $leave)
                ->with('success', 'Leave request submitted successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error submitting leave request: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified leave request
     */
    public function show(Leave $leave)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        // Check access permissions
        if (HrRole::isEmployee($employee->hr_role) && $leave->employee_id !== $employee->id) {
            abort(403, 'Access denied');
        }

        if ($employee->isDepartmentScoped() && $leave->employee->department_id !== $employee->department_id) {
            abort(403, 'Access denied');
        }

        $leave->load(['employee.department', 'employee.position', 'approvedBy', 'rejectedBy']);

        return view('hr::leaves.show', compact('leave'));
    }

    /**
     * Show the form for editing the specified leave request
     */
    public function edit(Leave $leave)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $this->authorizeManage($employee, $leave);

        if ($this->isLocked($employee, $leave)) {
            return redirect()->route('hr.leaves.show', $leave)
                ->with('error', 'Cannot edit a leave request that has already been decided');
        }

        // Types and balance are the requester's, also when HR edits the request.
        $leaveTypes = $this->leaveTypesFor($leave->employee, $leave->leave_type);
        $leaveBalance = $this->getLeaveBalance($leave->employee, $leave->id);

        return view('hr::leaves.edit', compact('leave', 'leaveTypes', 'leaveBalance'));
    }

    /**
     * Update the specified leave request
     */
    public function update(Request $request, Leave $leave)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $this->authorizeManage($employee, $leave);

        if ($this->isLocked($employee, $leave)) {
            return redirect()->route('hr.leaves.show', $leave)
                ->with('error', 'Cannot update a leave request that has already been decided');
        }

        $validator = Validator::make($request->all(), $this->requestRules($request, $leave->leave_type));

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $check = app(LeavePolicyService::class)->check(
            $leave->employee,
            $request->leave_type,
            Carbon::parse($request->start_date),
            Carbon::parse($request->end_date),
            $request->boolean('is_half_day'),
            $request->hasFile('attachment') || !empty($leave->attachments),
            $leave->id
        );

        if ($check['errors']) {
            return redirect()->back()
                ->withErrors(['policy' => $check['errors']])
                ->withInput();
        }

        try {
            $before = clone $leave;

            $leave->update(array_merge($this->requestData($request, $check['days']), [
                'attachments' => $this->storeAttachment($request, $leave->attachments ?? []),
            ]));

            // An admin may change an approved request: rebalance the old and the new year / type.
            if ($leave->is_approved) {
                $before->updateLeaveBalance();
                $leave->updateLeaveBalance();
            }

            return redirect()->route('hr.leaves.show', $leave)
                ->with('success', 'Leave request updated successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error updating leave request: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified leave request
     */
    public function destroy(Leave $leave)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $this->authorizeManage($employee, $leave);

        if ($this->isLocked($employee, $leave)) {
            return redirect()->route('hr.leaves.show', $leave)
                ->with('error', 'Cannot delete a leave request that has already been decided');
        }

        try {
            $wasApproved = $leave->is_approved;
            $leave->delete();
            if ($wasApproved) {
                $leave->updateLeaveBalance();
            }
            
            return redirect()->route('hr.leaves.index')
                ->with('success', 'Leave request cancelled successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error cancelling leave request: ' . $e->getMessage());
        }
    }

    /**
     * Approve a leave request
     */
    public function approve(Request $request, Leave $leave)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        if (! $employee->canApproveHrRequests()) {
            abort(403, 'Access denied');
        }

        if (! $leave->canBeDecidedBy($employee)) {
            return $this->decisionRefused($request, $leave, $employee);
        }

        $validator = Validator::make($request->all(), [
            'approval_notes' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()]);
            }
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // Re-check the leave policy: the balance may have changed since the request was submitted.
        $policyErrors = $leave->policyErrors();
        if ($policyErrors) {
            $errorMessage = 'Cannot approve: ' . implode(' ', $policyErrors);

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $errorMessage]);
            }
            return redirect()->back()
                ->with('error', $errorMessage);
        }

        try {
            // Use the entity's approve method with role
            $success = $leave->approve($employee->id, $request->approval_notes, $employee->hr_role);

            if ($success) {
                $statusMessage = $employee->actsAsManagerApprover()
                    ? 'Leave request approved and sent to HR for final approval'
                    : 'Leave request approved by HR team';
                
                if ($request->expectsJson()) {
                    return response()->json(['success' => true, 'message' => $statusMessage]);
                }
                return redirect()->route('hr.leaves.show', $leave)
                    ->with('success', $statusMessage);
            } else {
                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => 'Leave request cannot be approved at this time']);
                }
                return redirect()->back()
                    ->with('error', 'Leave request cannot be approved at this time');
            }
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Error approving leave request: ' . $e->getMessage()]);
            }
            return redirect()->back()
                ->with('error', 'Error approving leave request: ' . $e->getMessage());
        }
    }

    /**
     * Reject a leave request
     */
    public function reject(Request $request, Leave $leave)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        if (! $employee->canApproveHrRequests()) {
            abort(403, 'Access denied');
        }

        // HR may also reject a request still waiting for its manager.
        $canReject = $leave->canBeDecidedBy($employee)
            || (HrRole::isHrTeam($employee->hr_role) && $leave->status === 'pending' && $leave->employee_id !== $employee->id);
        if (! $canReject) {
            return $this->decisionRefused($request, $leave, $employee);
        }

        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Validation failed', 'errors' => $validator->errors()]);
            }
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            $leave->update([
                'status' => 'rejected',
                'rejection_reason' => $request->rejection_reason,
                'rejected_by' => $employee->id,
                'rejected_at' => Carbon::now(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['success' => true, 'message' => 'Leave request rejected successfully']);
            }
            return redirect()->route('hr.leaves.show', $leave)
                ->with('success', 'Leave request rejected successfully');
        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Error rejecting leave request: ' . $e->getMessage()]);
            }
            return redirect()->back()
                ->with('error', 'Error rejecting leave request: ' . $e->getMessage());
        }
    }

    /**
     * Cancel a leave request
     */
    public function cancel(Request $request, Leave $leave)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $this->authorizeManage($employee, $leave);

        // Cannot cancel already processed leaves
        if (in_array($leave->status, ['approved', 'rejected'])) {
            return redirect()->route('hr.leaves.show', $leave)
                ->with('error', 'Cannot cancel already processed leave requests');
        }

        try {
            // Prefer entity method so balances are restored consistently.
            $leave->cancel($employee->id, $request->get('cancellation_reason', 'Cancelled by employee'));
            
            // Redirect back to my leaves page for employees
            if ($employee->hr_role === 'employee') {
                return redirect()->route('hr.employee.leaves')
                    ->with('success', 'Leave request cancelled successfully');
            }
            
            return redirect()->route('hr.leaves.index')
                ->with('success', 'Leave request cancelled successfully');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Error cancelling leave request: ' . $e->getMessage());
        }
    }

    /**
     * Show leave calendar
     */
    public function calendar()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $query = Leave::with(['employee']);

        // Filter based on role
        if ($employee->hasOrganizationScope()) {
            // HR team and directors see all leaves
        } elseif ($employee->isDepartmentScoped()) {
            $query->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            });
        } else {
            $query->where('employee_id', $employee->id);
        }

        $leaves = $query->where('status', 'approved')->get();

        return view('hr::leaves.calendar', compact('leaves'));
    }

    /**
     * Show leave balance
     */
    public function balance()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $leaveBalance = $this->getLeaveBalance($employee);
        $leaveHistory = Leave::where('employee_id', $employee->id)
            ->whereIn('status', LeaveEntitlementService::APPROVED_STATUSES)
            ->latest()
            ->paginate(15);

        return view('hr::leaves.balance', compact('employee', 'leaveBalance', 'leaveHistory'));
    }

    /**
     * Show pending approvals for managers
     */
    public function pendingApprovals()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (! $employee || ! $employee->canApproveHrRequests()) {
            abort(403, 'Access denied');
        }

        // Managers / directors: first step for their staff. HR: the final step.
        $pendingLeaves = Leave::with(['employee.department', 'employee.position'])
            ->awaitingDecisionBy($employee)
            ->latest()
            ->paginate(15);

        return view('hr::leaves.pending-approvals', compact('pendingLeaves'));
    }

    /**
     * The requester, the HR team, or an admin (who acts as HR team).
     */
    private function authorizeManage(Employee $actor, Leave $leave): void
    {
        if ($leave->employee_id !== $actor->id && ! HrRole::isHrTeam($actor->hr_role)) {
            abort(403, 'Access denied');
        }
    }

    /**
     * Decided requests can no longer be edited or deleted, except by an admin.
     */
    private function isLocked(Employee $actor, Leave $leave): bool
    {
        return ! $actor->actsAsAdmin
            && in_array($leave->status, ['approved', 'hr_approved', 'rejected', 'cancelled'], true);
    }

    /**
     * Why $actor cannot approve / reject $leave right now.
     */
    private function decisionRefused(Request $request, Leave $leave, Employee $actor)
    {
        $message = match (true) {
            $leave->employee_id === $actor->id && HrRole::isHrTeam($actor->hr_role) => 'Another HR team member has to decide on your own leave request.',
            in_array($leave->status, ['approved', 'hr_approved', 'rejected', 'cancelled'], true) => 'Leave request has already been processed.',
            HrRole::isHrTeam($actor->hr_role) && $leave->status === 'pending' => 'Leave request must be approved by the manager first.',
            $leave->status === 'manager_approved' => 'Leave request is waiting for HR approval.',
            default => 'You cannot decide on this leave request.',
        };

        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 403);
        }

        return redirect()->route('hr.leaves.show', $leave)->with('error', $message);
    }

    /**
     * Employee: Show my leaves
     */
    public function myLeaves()
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee || $employee->hr_role !== 'employee') {
            abort(403, 'Access denied');
        }

        $leaves = Leave::where('employee_id', $employee->id)
            ->latest()
            ->paginate(15);

        return view('hr::leaves.my-leaves', compact('leaves'));
    }

    /**
     * Download a leave attachment (medical report, exam schedule...)
     */
    public function attachment(Leave $leave, int $index)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;

        if (!$employee) {
            abort(403, 'Access denied');
        }

        if (HrRole::isEmployee($employee->hr_role) && $leave->employee_id !== $employee->id) {
            abort(403, 'Access denied');
        }

        if ($employee->isDepartmentScoped() && $leave->employee->department_id !== $employee->department_id) {
            abort(403, 'Access denied');
        }

        $file = ($leave->attachments ?? [])[$index] ?? null;
        if (!$file || empty($file['path']) || !Storage::disk('local')->exists($file['path'])) {
            abort(404);
        }

        return Storage::disk('local')->download($file['path'], $file['name'] ?? basename($file['path']));
    }

    /**
     * Annual and comp-off balances for the leave screens.
     */
    private function getLeaveBalance(Employee $employee, ?int $excludeLeaveId = null): array
    {
        $service = app(LeaveEntitlementService::class);
        $year = Carbon::now()->year;

        return [
            'annual' => $service->annualSummary($employee, $year, $excludeLeaveId),
            'compensatory' => $service->grantedAvailable($employee, 'compensatory_leave', $year, $excludeLeaveId),
        ];
    }

    /**
     * Active leave types the employee can request, grouped by category.
     * $keepCode keeps a request's current (possibly retired) type selectable when editing it.
     */
    private function leaveTypesFor(Employee $employee, ?string $keepCode = null)
    {
        return LeaveType::ordered()->get()
            ->filter(fn (LeaveType $type) => ($type->is_active || $type->code === $keepCode)
                && (!$type->gender || !$employee->gender || $type->gender === $employee->gender))
            ->groupBy('category');
    }

    private function requestRules(Request $request, ?string $keepCode = null): array
    {
        $codes = LeaveType::allByCode()->where('is_active', true)->keys()->push($keepCode)->filter()->unique();
        // Medical leave is often requested after the fact, with the report.
        $type = LeaveType::findByCode($request->leave_type);
        $startRule = $type && $type->category === 'medical' ? 'required|date' : 'required|date|after_or_equal:today';

        return [
            'leave_type' => 'required|in:' . $codes->implode(','),
            'start_date' => $startRule,
            'end_date' => 'required|date|after_or_equal:start_date',
            'reason' => 'required|string|max:1000',
            'is_half_day' => 'boolean',
            'half_day_type' => 'nullable|required_if:is_half_day,1|in:morning,afternoon',
            'attachment' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'is_emergency' => 'boolean',
            'priority' => 'nullable|in:low,normal,high,urgent',
            'emergency_contact_name' => 'nullable|string|max:255',
            'emergency_contact_phone' => 'nullable|string|max:50',
            'additional_info' => 'nullable|string|max:2000',
        ];
    }

    private function requestData(Request $request, float $days): array
    {
        $emergencyContact = trim($request->emergency_contact_name . ' ' . $request->emergency_contact_phone);

        return [
            'leave_type' => $request->leave_type,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'total_days' => $days,
            'reason' => $request->reason,
            'description' => $request->additional_info,
            'emergency_contact' => $emergencyContact !== '' ? $emergencyContact : null,
            'half_day' => $request->boolean('is_half_day'),
            'half_day_type' => $request->boolean('is_half_day') ? $request->half_day_type : null,
            'is_emergency' => $request->boolean('is_emergency'),
            'priority' => $request->priority ?? 'normal',
        ];
    }

    /**
     * Store the uploaded attachment on the private disk and return the attachments list.
     */
    private function storeAttachment(Request $request, array $attachments): array
    {
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachments[] = [
                'path' => $file->store('hr/leave-attachments', 'local'),
                'name' => $file->getClientOriginalName(),
            ];
        }

        return $attachments;
    }

    /**
     * Export leaves to CSV/Excel
     */
    public function export(Request $request)
    {
        $user = Auth::user();
        $employee = $user->hrEmployee;
        
        if (!$employee) {
            abort(403, 'Access denied');
        }

        $query = Leave::with(['employee.department', 'employee.position']);

        // Filter based on role
        if ($employee->hasOrganizationScope()) {
            // HR team and directors see all leaves
        } elseif ($employee->isDepartmentScoped()) {
            $query->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            });
        } else {
            $query->where('employee_id', $employee->id);
        }

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        if ($request->filled('type')) {
            $query->where('leave_type', $request->type);
        }
        
        if ($request->filled('search')) {
            $query->whereHas('employee', function($q) use ($request) {
                $q->where('first_name', 'like', '%' . $request->search . '%')
                  ->orWhere('last_name', 'like', '%' . $request->search . '%')
                  ->orWhere('employee_id', 'like', '%' . $request->search . '%');
            });
        }

        $leaves = $query->latest()->get();

        // Generate CSV content
        $filename = 'leaves_export_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($leaves) {
            $file = fopen('php://output', 'w');
            
            // CSV headers
            fputcsv($file, [
                'Employee ID',
                'Employee Name',
                'Department',
                'Position',
                'Leave Type',
                'Start Date',
                'End Date',
                'Total Days',
                'Status',
                'Reason',
                'Applied On',
                'Approved/Rejected On'
            ]);

            // CSV data
            foreach ($leaves as $leave) {
                fputcsv($file, [
                    $leave->employee->employee_id ?? 'N/A',
                    ($leave->employee ? $leave->employee->first_name . ' ' . $leave->employee->last_name : 'N/A'),
                    $leave->employee->department->name ?? 'N/A',
                    $leave->employee->position->title ?? 'N/A',
                    LeaveType::labelFor($leave->leave_type),
                    $leave->start_date ? $leave->start_date->format('Y-m-d') : 'N/A',
                    $leave->end_date ? $leave->end_date->format('Y-m-d') : 'N/A',
                    $leave->total_days ?? 'N/A',
                    ucfirst($leave->status ?? 'N/A'),
                    $leave->reason ?? 'N/A',
                    $leave->created_at ? $leave->created_at->format('Y-m-d H:i:s') : 'N/A',
                    $leave->approved_at ? $leave->approved_at->format('Y-m-d H:i:s') : 
                        ($leave->rejected_at ? $leave->rejected_at->format('Y-m-d H:i:s') : 'N/A')
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
