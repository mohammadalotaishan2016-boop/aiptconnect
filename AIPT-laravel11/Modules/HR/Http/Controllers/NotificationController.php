<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Leave;
use Modules\HR\Entities\Performance;
use Modules\HR\Entities\Training;
use Modules\HR\Entities\Excuse;
use Modules\HR\Entities\SalaryConfirmation;

class NotificationController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display a listing of notifications
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        $notifications = $this->getNotifications($employee, $request);
        $unreadCount = $this->getUnreadCount($employee);

        return view('hr::notifications.index', compact('notifications', 'unreadCount'));
    }

    /**
     * Mark notification as read
     */
    public function markAsRead($id)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // In a real implementation, you would have a notifications table
        // For now, we'll just return success
        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read'
        ]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // In a real implementation, you would update all notifications
        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read'
        ]);
    }

    /**
     * Get notifications for an employee
     */
    private function getNotifications($employee, $request)
    {
        $notifications = collect();

        switch ($employee->hr_role) {
            case 'hr_team':
                case 'director':
                $notifications = $this->getHRTeamNotifications($request);
                break;
            case 'manager':
                $notifications = $this->getManagerNotifications($employee, $request);
                break;
            case 'employee':
                $notifications = $this->getEmployeeNotifications($employee, $request);
                break;
        }

        return $notifications;
    }

    /**
     * Get HR Team notifications
     */
    private function getHRTeamNotifications($request)
    {
        $notifications = collect();

        // Pending leave requests
        $pendingLeaves = Leave::where('status', 'pending')
            ->with(['employee.department'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($pendingLeaves as $leave) {
            $notifications->push([
                'id' => 'leave_' . $leave->id,
                'type' => 'leave_request',
                'title' => 'Pending Leave Request',
                'message' => "{$leave->employee->first_name} {$leave->employee->last_name} has requested {$leave->total_days} days of {$leave->leave_type} leave",
                'data' => $leave,
                'created_at' => $leave->created_at,
                'is_read' => false,
                'priority' => 'medium',
                'action_url' => route('hr.leaves.show', $leave->id),
            ]);
        }

        // Pending performance reviews
        $pendingPerformances = Performance::where('status', 'pending')
            ->with(['employee.department'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($pendingPerformances as $performance) {
            $notifications->push([
                'id' => 'performance_' . $performance->id,
                'type' => 'performance_review',
                'title' => 'Pending Performance Review',
                'message' => "Performance review pending for {$performance->employee->first_name} {$performance->employee->last_name}",
                'data' => $performance,
                'created_at' => $performance->created_at,
                'is_read' => false,
                'priority' => 'high',
                'action_url' => route('hr.performances.show', $performance->id),
            ]);
        }

        // Pending excuses
        $pendingExcuses = Excuse::where('status', 'pending')
            ->with(['employee.department'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($pendingExcuses as $excuse) {
            $notifications->push([
                'id' => 'excuse_' . $excuse->id,
                'type' => 'excuse_request',
                'title' => 'Pending Excuse Request',
                'message' => "{$excuse->employee->first_name} {$excuse->employee->last_name} has requested an excuse for {$excuse->date}",
                'data' => $excuse,
                'created_at' => $excuse->created_at,
                'is_read' => false,
                'priority' => 'medium',
                'action_url' => route('hr.excuses.show', $excuse->id),
            ]);
        }

        // Pending salary confirmations
        $pendingSalaryConfirmations = SalaryConfirmation::where('status', 'pending')
            ->with(['employee.department'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($pendingSalaryConfirmations as $confirmation) {
            $notifications->push([
                'id' => 'salary_' . $confirmation->id,
                'type' => 'salary_confirmation',
                'title' => 'Pending Salary Confirmation',
                'message' => "Salary confirmation pending for {$confirmation->employee->first_name} {$confirmation->employee->last_name}",
                'data' => $confirmation,
                'created_at' => $confirmation->created_at,
                'is_read' => false,
                'priority' => 'low',
                'action_url' => route('hr.salary-confirmations.show', $confirmation->id),
            ]);
        }

        // Expiring contracts
        $expiringContracts = Employee::where('contract_end_date', '>=', Carbon::now())
            ->where('contract_end_date', '<=', Carbon::now()->addDays(30))
            ->where('employment_status', 'active')
            ->with(['department'])
            ->orderBy('contract_end_date')
            ->limit(10)
            ->get();

        foreach ($expiringContracts as $emp) {
            $daysUntilExpiry = (int) Carbon::now()->diffInDays($emp->contract_end_date, false);
            $notifications->push([
                'id' => 'contract_' . $emp->id,
                'type' => 'contract_expiry',
                'title' => 'Contract Expiring Soon',
                'message' => "Contract for {$emp->first_name} {$emp->last_name} expires in {$daysUntilExpiry} days",
                'data' => $emp,
                'created_at' => Carbon::now(),
                'is_read' => false,
                'priority' => 'high',
                'action_url' => route('hr.employees.show', $emp->id),
            ]);
        }

        // Probation periods ending
        $probationEnding = Employee::where('probation_end_date', '>=', Carbon::now())
            ->where('probation_end_date', '<=', Carbon::now()->addDays(14))
            ->where('employment_status', 'active')
            ->with(['department'])
            ->orderBy('probation_end_date')
            ->limit(10)
            ->get();

        foreach ($probationEnding as $emp) {
            $daysUntilEnd = (int) Carbon::now()->diffInDays($emp->probation_end_date, false);
            $notifications->push([
                'id' => 'probation_' . $emp->id,
                'type' => 'probation_ending',
                'title' => 'Probation Period Ending',
                'message' => "Probation period for {$emp->first_name} {$emp->last_name} ends in {$daysUntilEnd} days",
                'data' => $emp,
                'created_at' => Carbon::now(),
                'is_read' => false,
                'priority' => 'medium',
                'action_url' => route('hr.employees.show', $emp->id),
            ]);
        }

        return $notifications->sortByDesc('created_at');
    }

    /**
     * Get Manager notifications
     */
    private function getManagerNotifications($employee, $request)
    {
        $notifications = collect();

        // Pending leave requests from team members
        $pendingTeamLeaves = Leave::where('status', 'pending')
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($pendingTeamLeaves as $leave) {
            $notifications->push([
                'id' => 'team_leave_' . $leave->id,
                'type' => 'team_leave_request',
                'title' => 'Team Member Leave Request',
                'message' => "{$leave->employee->first_name} {$leave->employee->last_name} has requested {$leave->total_days} days of {$leave->leave_type} leave",
                'data' => $leave,
                'created_at' => $leave->created_at,
                'is_read' => false,
                'priority' => 'medium',
                'action_url' => route('hr.leaves.show', $leave->id),
            ]);
        }

        // Pending excuses from team members
        $pendingTeamExcuses = Excuse::where('status', 'pending')
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($pendingTeamExcuses as $excuse) {
            $notifications->push([
                'id' => 'team_excuse_' . $excuse->id,
                'type' => 'team_excuse_request',
                'title' => 'Team Member Excuse Request',
                'message' => "{$excuse->employee->first_name} {$excuse->employee->last_name} has requested an excuse for {$excuse->date}",
                'data' => $excuse,
                'created_at' => $excuse->created_at,
                'is_read' => false,
                'priority' => 'medium',
                'action_url' => route('hr.excuses.show', $excuse->id),
            ]);
        }

        // Team performance reviews due
        $teamPerformanceDue = Performance::where('status', 'pending')
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->orderBy('review_date')
            ->limit(10)
            ->get();

        foreach ($teamPerformanceDue as $performance) {
            $notifications->push([
                'id' => 'team_performance_' . $performance->id,
                'type' => 'team_performance_review',
                'title' => 'Team Performance Review Due',
                'message' => "Performance review due for {$performance->employee->first_name} {$performance->employee->last_name}",
                'data' => $performance,
                'created_at' => Carbon::now(),
                'is_read' => false,
                'priority' => 'high',
                'action_url' => route('hr.performances.show', $performance->id),
            ]);
        }

        // Team attendance issues
        $teamAttendanceIssues = $this->getTeamAttendanceIssues($employee);

        foreach ($teamAttendanceIssues as $issue) {
            $notifications->push($issue);
        }

        return $notifications->sortByDesc('created_at');
    }

    /**
     * Get Employee notifications
     */
    private function getEmployeeNotifications($employee, $request)
    {
        $notifications = collect();

        // Leave request status updates
        $myLeaves = Leave::where('employee_id', $employee->id)
            ->whereIn('status', ['approved', 'rejected'])
            ->where('updated_at', '>=', Carbon::now()->subDays(7))
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($myLeaves as $leave) {
            $status = $leave->status === 'approved' ? 'approved' : 'rejected';
            $notifications->push([
                'id' => 'my_leave_' . $leave->id,
                'type' => 'leave_status_update',
                'title' => 'Leave Request ' . ucfirst($status),
                'message' => "Your {$leave->leave_type} leave request for {$leave->total_days} days has been {$status}",
                'data' => $leave,
                'created_at' => $leave->updated_at,
                'is_read' => false,
                'priority' => 'medium',
                'action_url' => route('hr.leaves.show', $leave->id),
            ]);
        }

        // Excuse request status updates
        $myExcuses = Excuse::where('employee_id', $employee->id)
            ->whereIn('status', ['approved', 'rejected'])
            ->where('updated_at', '>=', Carbon::now()->subDays(7))
            ->orderBy('updated_at', 'desc')
            ->limit(10)
            ->get();

        foreach ($myExcuses as $excuse) {
            $status = $excuse->status === 'approved' ? 'approved' : 'rejected';
            $notifications->push([
                'id' => 'my_excuse_' . $excuse->id,
                'type' => 'excuse_status_update',
                'title' => 'Excuse Request ' . ucfirst($status),
                'message' => "Your excuse request for {$excuse->date} has been {$status}",
                'data' => $excuse,
                'created_at' => $excuse->updated_at,
                'is_read' => false,
                'priority' => 'medium',
                'action_url' => route('hr.excuses.show', $excuse->id),
            ]);
        }

        // Performance review notifications
        $myPerformance = Performance::where('employee_id', $employee->id)
            ->where('status', 'completed')
            ->where('updated_at', '>=', Carbon::now()->subDays(7))
            ->orderBy('updated_at', 'desc')
            ->limit(5)
            ->get();

        foreach ($myPerformance as $performance) {
            $notifications->push([
                'id' => 'my_performance_' . $performance->id,
                'type' => 'performance_completed',
                'title' => 'Performance Review Completed',
                'message' => "Your performance review for {$performance->review_period} has been completed",
                'data' => $performance,
                'created_at' => $performance->updated_at,
                'is_read' => false,
                'priority' => 'medium',
                'action_url' => route('hr.performances.show', $performance->id),
            ]);
        }

        // Training notifications
        $myTraining = $this->getEmployeeTrainingNotifications($employee);

        foreach ($myTraining as $training) {
            $notifications->push($training);
        }

        // Salary confirmation reminders
        $salaryReminders = $this->getSalaryConfirmationReminders($employee);

        foreach ($salaryReminders as $reminder) {
            $notifications->push($reminder);
        }

        return $notifications->sortByDesc('created_at');
    }

    /**
     * Get team attendance issues
     */
    private function getTeamAttendanceIssues($employee)
    {
        $notifications = collect();

        // Late arrivals this week
        $lateArrivals = \Modules\HR\Entities\Attendance::where('is_late', true)
            ->where('date', '>=', Carbon::now()->startOfWeek())
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->get()
            ->groupBy('employee_id');

        foreach ($lateArrivals as $employeeId => $attendances) {
            if ($attendances->count() >= 3) {
                $emp = $attendances->first()->employee;
                $notifications->push([
                    'id' => 'attendance_late_' . $employeeId,
                    'type' => 'attendance_issue',
                    'title' => 'Frequent Late Arrivals',
                    'message' => "{$emp->first_name} {$emp->last_name} has been late {$attendances->count()} times this week",
                    'data' => $attendances,
                    'created_at' => Carbon::now(),
                    'is_read' => false,
                    'priority' => 'medium',
                    'action_url' => route('hr.employees.show', $employeeId),
                ]);
            }
        }

        // Absences without leave
        $absences = \Modules\HR\Entities\Attendance::where('status', 'absent')
            ->where('date', '>=', Carbon::now()->subDays(7))
            ->whereHas('employee', function ($q) use ($employee) {
                $q->where('department_id', $employee->department_id);
            })->with(['employee'])
            ->get()
            ->groupBy('employee_id');

        foreach ($absences as $employeeId => $attendances) {
            if ($attendances->count() >= 2) {
                $emp = $attendances->first()->employee;
                $notifications->push([
                    'id' => 'attendance_absent_' . $employeeId,
                    'type' => 'attendance_issue',
                    'title' => 'Frequent Absences',
                    'message' => "{$emp->first_name} {$emp->last_name} has been absent {$attendances->count()} times recently",
                    'data' => $attendances,
                    'created_at' => Carbon::now(),
                    'is_read' => false,
                    'priority' => 'high',
                    'action_url' => route('hr.employees.show', $employeeId),
                ]);
            }
        }

        return $notifications;
    }

    /**
     * Get employee training notifications
     */
    private function getEmployeeTrainingNotifications($employee)
    {
        $notifications = collect();

        // Upcoming training sessions
        $upcomingTraining = \Modules\HR\Entities\Training::where('start_date', '>=', Carbon::now())
            ->where('start_date', '<=', Carbon::now()->addDays(7))
            ->whereHas('enrollments', function ($q) use ($employee) {
                $q->where('employee_id', $employee->id);
            })->with(['enrollments'])
            ->orderBy('start_date')
            ->limit(5)
            ->get();

        foreach ($upcomingTraining as $training) {
            $daysUntilStart = (int) Carbon::now()->diffInDays($training->start_date, false);
            $notifications->push([
                'id' => 'training_upcoming_' . $training->id,
                'type' => 'training_reminder',
                'title' => 'Training Session Reminder',
                'message' => "Training session '{$training->name}' starts in {$daysUntilStart} days",
                'data' => $training,
                'created_at' => Carbon::now(),
                'is_read' => false,
                'priority' => 'low',
                'action_url' => route('hr.trainings.show', $training->id),
            ]);
        }

        // Training completion reminders
        $incompleteTraining = \Modules\HR\Entities\Training::where('end_date', '<', Carbon::now())
            ->whereHas('enrollments', function ($q) use ($employee) {
                $q->where('employee_id', $employee->id)
                  ->where('status', 'enrolled');
            })->with(['enrollments'])
            ->limit(5)
            ->get();

        foreach ($incompleteTraining as $training) {
            $notifications->push([
                'id' => 'training_incomplete_' . $training->id,
                'type' => 'training_completion',
                'title' => 'Training Completion Reminder',
                'message' => "Training session '{$training->name}' has ended. Please complete any pending assignments.",
                'data' => $training,
                'created_at' => Carbon::now(),
                'is_read' => false,
                'priority' => 'medium',
                'action_url' => route('hr.trainings.show', $training->id),
            ]);
        }

        return $notifications;
    }

    /**
     * Get salary confirmation reminders
     */
    private function getSalaryConfirmationReminders($employee)
    {
        $notifications = collect();

        $currentMonth = Carbon::now()->format('Y-m');
        
        // Check if salary confirmation is due for current month
        $existingConfirmation = SalaryConfirmation::where('employee_id', $employee->id)
            ->where('month', $currentMonth)
            ->first();

        if (!$existingConfirmation) {
            $notifications->push([
                'id' => 'salary_confirmation_' . $currentMonth,
                'type' => 'salary_confirmation_reminder',
                'title' => 'Salary Confirmation Due',
                'message' => "Please confirm your salary receipt for {$currentMonth}",
                'data' => ['month' => $currentMonth],
                'created_at' => Carbon::now(),
                'is_read' => false,
                'priority' => 'medium',
                'action_url' => route('hr.salary-confirmations.create'),
            ]);
        }

        return $notifications;
    }

    /**
     * Get unread notification count
     */
    private function getUnreadCount($employee)
    {
        // In a real implementation, you would query the notifications table
        // For now, we'll return a dummy count
        return rand(1, 10);
    }

    /**
     * Show notification dashboard
     */
    public function dashboard()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        $notifications = $this->getNotifications($employee, request());
        $unreadCount = $this->getUnreadCount($employee);
        $recentNotifications = $notifications->take(5);

        $stats = [
            'total_notifications' => $notifications->count(),
            'unread_count' => $unreadCount,
            'high_priority' => $notifications->where('priority', 'high')->count(),
            'medium_priority' => $notifications->where('priority', 'medium')->count(),
            'low_priority' => $notifications->where('priority', 'low')->count(),
        ];

        return view('hr::notifications.dashboard', compact('notifications', 'recentNotifications', 'unreadCount', 'stats'));
    }

    /**
     * Get notification settings
     */
    public function settings()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        // In a real implementation, you would get notification preferences from database
        $settings = [
            'email_notifications' => true,
            'push_notifications' => true,
            'sms_notifications' => false,
            'leave_request_notifications' => true,
            'performance_review_notifications' => true,
            'training_notifications' => true,
            'salary_notifications' => true,
            'attendance_notifications' => true,
        ];

        return view('hr::notifications.settings', compact('settings'));
    }

    /**
     * Update notification settings
     */
    public function updateSettings(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'email_notifications' => 'boolean',
            'push_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
            'leave_request_notifications' => 'boolean',
            'performance_review_notifications' => 'boolean',
            'training_notifications' => 'boolean',
            'salary_notifications' => 'boolean',
            'attendance_notifications' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // In a real implementation, you would save these settings to database
        return response()->json([
            'success' => true,
            'message' => 'Notification settings updated successfully'
        ]);
    }
}
