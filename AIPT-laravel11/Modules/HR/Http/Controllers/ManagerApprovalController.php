<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\Excuse;
use Modules\HR\Entities\Performance;
use Modules\HR\Entities\Employee;

class ManagerApprovalController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display pending approvals for manager
     */
    public function index()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'manager') {
            return view('hr::access-denied');
        }

        $pendingLeaves = Leave::where('status', 'pending')
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('created_at', 'desc')
            ->get();

        $pendingExcuses = Excuse::where('status', 'pending')
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('created_at', 'desc')
            ->get();

        $pendingPerformances = Performance::where('status', 'pending')
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('review_date')
            ->get();

        $stats = [
            'pending_leaves' => $pendingLeaves->count(),
            'pending_excuses' => $pendingExcuses->count(),
            'pending_performances' => $pendingPerformances->count(),
            'total_pending' => $pendingLeaves->count() + $pendingExcuses->count() + $pendingPerformances->count(),
        ];

        return view('hr::manager-approvals.index', compact(
            'pendingLeaves',
            'pendingExcuses',
            'pendingPerformances',
            'stats'
        ));
    }

    /**
     * Approve leave request
     */
    public function approveLeave(Request $request, $id)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'manager') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $leave = Leave::findOrFail($id);

        // Check if manager can approve this leave (same department)
        if ($leave->employee->department_id !== $employee->department_id) {
            return response()->json(['error' => 'You can only approve leaves from your department'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'approval_notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $leave->update([
                'status' => 'approved',
                'approved_by' => $employee->id,
                'approved_at' => Carbon::now(),
                'approval_notes' => $request->approval_notes,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Leave request approved successfully',
                'leave' => $leave->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to approve leave request: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Reject leave request
     */
    public function rejectLeave(Request $request, $id)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'manager') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $leave = Leave::findOrFail($id);

        // Check if manager can reject this leave (same department)
        if ($leave->employee->department_id !== $employee->department_id) {
            return response()->json(['error' => 'You can only reject leaves from your department'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $leave->update([
                'status' => 'rejected',
                'rejected_by' => $employee->id,
                'rejected_at' => Carbon::now(),
                'rejection_reason' => $request->rejection_reason,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Leave request rejected successfully',
                'leave' => $leave->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to reject leave request: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Approve excuse request
     */
    public function approveExcuse(Request $request, $id)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'manager') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $excuse = Excuse::findOrFail($id);

        // Check if manager can approve this excuse (same department)
        if ($excuse->employee->department_id !== $employee->department_id) {
            return response()->json(['error' => 'You can only approve excuses from your department'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'approval_notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $excuse->update([
                'status' => 'approved',
                'approved_by' => $employee->id,
                'approved_at' => Carbon::now(),
                'approval_notes' => $request->approval_notes,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Excuse request approved successfully',
                'excuse' => $excuse->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to approve excuse request: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Reject excuse request
     */
    public function rejectExcuse(Request $request, $id)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'manager') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $excuse = Excuse::findOrFail($id);

        // Check if manager can reject this excuse (same department)
        if ($excuse->employee->department_id !== $employee->department_id) {
            return response()->json(['error' => 'You can only reject excuses from your department'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $excuse->update([
                'status' => 'rejected',
                'rejected_by' => $employee->id,
                'rejected_at' => Carbon::now(),
                'rejection_reason' => $request->rejection_reason,
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Excuse request rejected successfully',
                'excuse' => $excuse->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to reject excuse request: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Submit performance review
     */
    public function submitPerformanceReview(Request $request, $id)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'manager') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $performance = Performance::findOrFail($id);

        // Check if manager can submit this review (same department)
        if ($performance->employee->department_id !== $employee->department_id) {
            return response()->json(['error' => 'You can only submit reviews for your department'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'overall_rating' => 'required|numeric|min:1|max:5',
            'strengths' => 'required|string',
            'areas_for_improvement' => 'required|string',
            'goals' => 'required|string',
            'manager_comments' => 'required|string',
            'next_review_date' => 'required|date|after:today',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $performance->update([
                'overall_rating' => $request->overall_rating,
                'strengths' => $request->strengths,
                'areas_for_improvement' => $request->areas_for_improvement,
                'goals' => $request->goals,
                'manager_comments' => $request->manager_comments,
                'next_review_date' => $request->next_review_date,
                'status' => 'submitted_for_review',
                'submitted_by' => $employee->id,
                'submitted_at' => Carbon::now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Performance review submitted successfully',
                'performance' => $performance->fresh(),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to submit performance review: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get team overview for manager
     */
    public function teamOverview()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'manager') {
            return view('hr::access-denied');
        }

        $teamMembers = Employee::where('department_id', $employee->department_id)
            ->where('employment_status', 'active')
            ->with(['position', 'leaveBalances'])
            ->get();

        $teamStats = [
            'total_members' => $teamMembers->count(),
            'on_leave_today' => Leave::where('status', 'approved')
                ->where('start_date', '<=', Carbon::today())
                ->where('end_date', '>=', Carbon::today())
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->count(),
            'pending_approvals' => $this->getPendingApprovalsCount($employee),
            'average_performance_rating' => Performance::where('status', 'completed')
                ->whereHas('employee', function ($q) use ($employee) {
                    $q->where('department_id', $employee->department_id);
                })->avg('overall_rating'),
        ];

        $recentTeamActivities = $this->getRecentTeamActivities($employee);

        return view('hr::manager-approvals.team-overview', compact(
            'teamMembers',
            'teamStats',
            'recentTeamActivities'
        ));
    }

    /**
     * Get pending approvals count
     */
    private function getPendingApprovalsCount($employee)
    {
        $leaveCount = Leave::where('status', 'pending')
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->count();

        $excuseCount = Excuse::where('status', 'pending')
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->count();

        $performanceCount = Performance::where('status', 'pending')
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->count();

        return $leaveCount + $excuseCount + $performanceCount;
    }

    /**
     * Get recent team activities
     */
    private function getRecentTeamActivities($employee)
    {
        $activities = collect();

        // Recent leave requests
        $recentLeaves = Leave::where('created_at', '>=', Carbon::now()->subDays(7))
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentLeaves as $leave) {
            $activities->push([
                'type' => 'leave_request',
                'message' => "{$leave->employee->first_name} {$leave->employee->last_name} requested {$leave->total_days} days of {$leave->leave_type} leave",
                'timestamp' => $leave->created_at,
                'status' => $leave->status,
                'data' => $leave,
            ]);
        }

        // Recent excuse requests
        $recentExcuses = Excuse::where('created_at', '>=', Carbon::now()->subDays(7))
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentExcuses as $excuse) {
            $activities->push([
                'type' => 'excuse_request',
                'message' => "{$excuse->employee->first_name} {$excuse->employee->last_name} requested an excuse for {$excuse->date}",
                'timestamp' => $excuse->created_at,
                'status' => $excuse->status,
                'data' => $excuse,
            ]);
        }

        // Recent performance reviews
        $recentPerformances = Performance::where('updated_at', '>=', Carbon::now()->subDays(7))
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($recentPerformances as $performance) {
            $activities->push([
                'type' => 'performance_review',
                'message' => "Performance review {$performance->status} for {$performance->employee->first_name} {$performance->employee->last_name}",
                'timestamp' => $performance->updated_at,
                'status' => $performance->status,
                'data' => $performance,
            ]);
        }

        return $activities->sortByDesc('timestamp');
    }

    /**
     * Bulk approve/reject requests
     */
    public function bulkAction(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'manager') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'action' => 'required|in:approve,reject',
            'request_type' => 'required|in:leave,excuse',
            'request_ids' => 'required|array',
            'request_ids.*' => 'integer',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $successCount = 0;
            $failedCount = 0;

            if ($request->request_type === 'leave') {
                $requests = Leave::whereIn('id', $request->request_ids)
                    ->whereHas('employee', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->get();

                foreach ($requests as $leave) {
                    try {
                        if ($request->action === 'approve') {
                            $leave->update([
                                'status' => 'approved',
                                'approved_by' => $employee->id,
                                'approved_at' => Carbon::now(),
                                'approval_notes' => $request->notes,
                            ]);
                        } else {
                            $leave->update([
                                'status' => 'rejected',
                                'rejected_by' => $employee->id,
                                'rejected_at' => Carbon::now(),
                                'rejection_reason' => $request->notes,
                            ]);
                        }
                        $successCount++;
                    } catch (\Exception $e) {
                        $failedCount++;
                    }
                }
            } elseif ($request->request_type === 'excuse') {
                $requests = Excuse::whereIn('id', $request->request_ids)
                    ->whereHas('employee', function ($q) use ($employee) {
                        $q->where('department_id', $employee->department_id);
                    })->get();

                foreach ($requests as $excuse) {
                    try {
                        if ($request->action === 'approve') {
                            $excuse->update([
                                'status' => 'approved',
                                'approved_by' => $employee->id,
                                'approved_at' => Carbon::now(),
                                'approval_notes' => $request->notes,
                            ]);
                        } else {
                            $excuse->update([
                                'status' => 'rejected',
                                'rejected_by' => $employee->id,
                                'rejected_at' => Carbon::now(),
                                'rejection_reason' => $request->notes,
                            ]);
                        }
                        $successCount++;
                    } catch (\Exception $e) {
                        $failedCount++;
                    }
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Successfully {$request->action}d {$successCount} requests. {$failedCount} failed.",
                'success_count' => $successCount,
                'failed_count' => $failedCount,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to process bulk action: ' . $e->getMessage()], 500);
        }
    }
}
