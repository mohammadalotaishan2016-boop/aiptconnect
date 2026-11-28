<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;
use Modules\HR\Entities\Position;
use Modules\TaskOps\Services\TaskOpsHrEmployeeStats;

class ProfileController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display employee profile
     */
    public function show($id = null, TaskOpsHrEmployeeStats $taskOpsHrEmployeeStats)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        // If no ID provided, show current user's profile
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can view this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return view('hr::access-denied');
        }

        $profileEmployee = Employee::with([
            'department',
            'position',
            'manager',
            'leaveBalances',
            'documents',
            'performance',
            'training',
            'attendance'
        ])->findOrFail($id);

        // Get additional profile data
        $profileData = $this->getProfileData($profileEmployee, $taskOpsHrEmployeeStats);

        return view('hr::profile.show', compact('profileEmployee', 'profileData'));
    }

    /**
     * Show profile edit form
     */
    public function edit($id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        // If no ID provided, edit current user's profile
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can edit this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return view('hr::access-denied');
        }

        $profileEmployee = Employee::with(['department', 'position'])->findOrFail($id);
        $departments = Department::where('status', 'active')->get();
        $positions = Position::where('status', 'active')->get();
        $managers = Employee::where('hr_role', 'manager')
            ->where('employment_status', 'active')
            ->where('id', '!=', $id)
            ->get();

        return view('hr::profile.edit', compact('profileEmployee', 'departments', 'positions', 'managers'));
    }

    /**
     * Update profile information
     */
    public function update(Request $request, $id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        // If no ID provided, update current user's profile
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can update this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return view('hr::access-denied');
        }

        $profileEmployee = Employee::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'email' => 'nullable|email|unique:hr_employees,email,' . $id,
            'phone' => 'nullable|string|max:20',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:20',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
            'nationality' => 'nullable|string|max:100',
            'passport_number' => 'nullable|string|max:100',
            'passport_expiry' => 'nullable|date|after:today',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'marital_status' => 'nullable|in:single,married,divorced,widowed',
            'spouse_name' => 'nullable|string|max:255',
            'dependents_count' => 'nullable|integer|min:0|max:10',
            'skills' => 'nullable|string',
            'certifications' => 'nullable|string',
            'languages' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            $profileEmployee->update($request->all());

            DB::commit();

            return redirect()->route('hr.profile.show', $profileEmployee->id)
                ->with('success', 'Profile updated successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Failed to update profile: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Update profile photo
     */
    public function updatePhoto(Request $request, $id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // If no ID provided, update current user's photo
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can update this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $profileEmployee = Employee::findOrFail($id);

            // Delete old photo if exists
            if ($profileEmployee->photo && Storage::disk('public')->exists($profileEmployee->photo)) {
                Storage::disk('public')->delete($profileEmployee->photo);
            }

            // Store new photo
            $photoPath = $request->file('photo')->store('hr/employees/photos', 'public');
            
            $profileEmployee->update(['photo' => $photoPath]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Profile photo updated successfully',
                'photo_url' => Storage::url($photoPath),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update photo: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update contact information
     */
    public function updateContact(Request $request, $id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // If no ID provided, update current user's contact
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can update this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'phone' => 'nullable|string|max:20',
            'emergency_contact' => 'nullable|string|max:255',
            'emergency_phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'country' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $profileEmployee = Employee::findOrFail($id);
            $profileEmployee->update($request->all());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Contact information updated successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update contact information: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update personal information
     */
    public function updatePersonal(Request $request, $id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // If no ID provided, update current user's personal info
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can update this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'nullable|in:male,female,other,prefer_not_to_say',
            'nationality' => 'nullable|string|max:100',
            'marital_status' => 'nullable|in:single,married,divorced,widowed',
            'spouse_name' => 'nullable|string|max:255',
            'dependents_count' => 'nullable|integer|min:0|max:10',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $profileEmployee = Employee::findOrFail($id);
            $profileEmployee->update($request->all());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Personal information updated successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update personal information: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update skills and certifications
     */
    public function updateSkills(Request $request, $id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // If no ID provided, update current user's skills
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can update this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'skills' => 'nullable|string',
            'certifications' => 'nullable|string',
            'languages' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $profileEmployee = Employee::findOrFail($id);
            $profileEmployee->update($request->all());

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Skills and certifications updated successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update skills: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Change password
     */
    public function changePassword(Request $request, $id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // If no ID provided, change current user's password
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can change this password
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed',
            'new_password_confirmation' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Verify current password
        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['error' => 'Current password is incorrect'], 422);
        }

        try {
            DB::beginTransaction();

            $user->update([
                'password' => Hash::make($request->new_password),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Password changed successfully',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to change password: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get profile data for display
     */
    private function getProfileData($employee, TaskOpsHrEmployeeStats $taskOpsHrEmployeeStats)
    {
        $currentYear = Carbon::now()->year;

        $data = [
            'leave_balance' => [
                'vacation' => $employee->leaveBalances()
                    ->where('leave_type', 'vacation')
                    ->where('year', $currentYear)
                    ->first(),
                'sick' => $employee->leaveBalances()
                    ->where('leave_type', 'sick')
                    ->where('year', $currentYear)
                    ->first(),
                'personal' => $employee->leaveBalances()
                    ->where('leave_type', 'personal')
                    ->where('year', $currentYear)
                    ->first(),
            ],
            'recent_leaves' => $employee->leaves()
                ->with(['manager'])
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(),
            'recent_attendance' => $employee->attendance()
                ->orderBy('date', 'desc')
                ->limit(10)
                ->get(),
            'performance_summary' => $employee->performance()
                ->where('status', 'completed')
                ->orderBy('review_date', 'desc')
                ->first(),
            'training_progress' => $employee->trainingEnrollments()
                ->with(['training'])
                ->where('status', 'enrolled')
                ->limit(5)
                ->get(),
            'documents' => $employee->documents()
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get(),
            'work_schedule' => $employee->workSchedules()
                ->where('status', 'active')
                ->first(),
        ];

        if ($employee->user_id) {
            $data['taskops'] = $taskOpsHrEmployeeStats->forUser((int) $employee->user_id);
        }

        return $data;
    }

    /**
     * Show profile dashboard
     */
    public function dashboard($id = null, TaskOpsHrEmployeeStats $taskOpsHrEmployeeStats)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        // If no ID provided, show current user's dashboard
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can view this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return view('hr::access-denied');
        }

        $profileEmployee = Employee::with([
            'department',
            'position',
            'leaveBalances',
            'leaves',
            'attendance',
            'performance',
            'trainingEnrollments',
            'documents'
        ])->findOrFail($id);

        $dashboardData = $this->getDashboardData($profileEmployee, $taskOpsHrEmployeeStats);

        return view('hr::profile.dashboard', compact('profileEmployee', 'dashboardData'));
    }

    /**
     * Get dashboard data
     */
    private function getDashboardData($employee, TaskOpsHrEmployeeStats $taskOpsHrEmployeeStats)
    {
        $currentDate = Carbon::now();
        $currentMonth = $currentDate->format('Y-m');
        $currentYear = $currentDate->year;

        $data = [
            'attendance_today' => $employee->attendance()
                ->where('date', $currentDate->format('Y-m-d'))
                ->first(),
            'this_week_hours' => $employee->attendance()
                ->whereBetween('date', [
                    $currentDate->copy()->startOfWeek()->format('Y-m-d'),
                    $currentDate->copy()->endOfWeek()->format('Y-m-d')
                ])->sum('total_hours'),
            'this_month_hours' => $employee->attendance()
                ->whereMonth('date', $currentDate->month)
                ->whereYear('date', $currentDate->year)
                ->sum('total_hours'),
            'overtime_this_month' => $employee->attendance()
                ->whereMonth('date', $currentDate->month)
                ->whereYear('date', $currentDate->year)
                ->sum('overtime_hours'),
            'leaves_this_year' => $employee->leaves()
                ->where('status', 'approved')
                ->whereYear('start_date', $currentYear)
                ->sum('total_days'),
            'pending_leaves' => $employee->leaves()
                ->where('status', 'pending')
                ->count(),
            'upcoming_leaves' => $employee->leaves()
                ->where('status', 'approved')
                ->where('start_date', '>=', $currentDate->format('Y-m-d'))
                ->orderBy('start_date')
                ->limit(5)
                ->get(),
            'recent_performance' => $employee->performance()
                ->where('status', 'completed')
                ->orderBy('review_date', 'desc')
                ->first(),
            'training_enrollments' => $employee->trainingEnrollments()
                ->with(['training'])
                ->where('status', 'enrolled')
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(),
            'recent_documents' => $employee->documents()
                ->orderBy('created_at', 'desc')
                ->limit(5)
                ->get(),
        ];

        if ($employee->user_id) {
            $data['taskops'] = $taskOpsHrEmployeeStats->forUser((int) $employee->user_id);
        }

        return $data;
    }

    /**
     * Export profile data
     */
    public function export($id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        // If no ID provided, export current user's profile
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can export this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return view('hr::access-denied');
        }

        $profileEmployee = Employee::with([
            'department',
            'position',
            'manager',
            'leaveBalances',
            'leaves',
            'attendance',
            'performance',
            'trainingEnrollments',
            'documents'
        ])->findOrFail($id);

        $filename = "employee_profile_{$profileEmployee->employee_id}_{$currentDate->format('Y-m-d')}.pdf";
        
        // In a real implementation, you would generate a PDF
        // For now, return a view
        return view('hr::profile.export', compact('profileEmployee'));
    }

    /**
     * Show profile settings
     */
    public function settings($id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return view('hr::access-denied');
        }

        // If no ID provided, show current user's settings
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can view this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return view('hr::access-denied');
        }

        $profileEmployee = Employee::findOrFail($id);
        $notificationSettings = $this->getNotificationSettings($id);
        $privacySettings = $this->getPrivacySettings($id);

        return view('hr::profile.settings', compact('profileEmployee', 'notificationSettings', 'privacySettings'));
    }

    /**
     * Get notification settings
     */
    private function getNotificationSettings($employeeId)
    {
        // In a real implementation, you would fetch from database
        return [
            'email_notifications' => true,
            'push_notifications' => true,
            'sms_notifications' => false,
            'leave_notifications' => true,
            'performance_notifications' => true,
            'training_notifications' => true,
            'attendance_notifications' => true,
        ];
    }

    /**
     * Get privacy settings
     */
    private function getPrivacySettings($employeeId)
    {
        // In a real implementation, you would fetch from database
        return [
            'profile_visible_to_colleagues' => true,
            'contact_info_visible' => false,
            'salary_info_visible' => false,
            'performance_visible_to_manager' => true,
            'attendance_visible_to_manager' => true,
        ];
    }

    /**
     * Update notification settings
     */
    public function updateNotificationSettings(Request $request, $id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // If no ID provided, update current user's settings
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can update this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'email_notifications' => 'boolean',
            'push_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
            'leave_notifications' => 'boolean',
            'performance_notifications' => 'boolean',
            'training_notifications' => 'boolean',
            'attendance_notifications' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            // In a real implementation, you would save to database
            return response()->json([
                'success' => true,
                'message' => 'Notification settings updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update notification settings: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update privacy settings
     */
    public function updatePrivacySettings(Request $request, $id = null)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // If no ID provided, update current user's settings
        if (!$id) {
            $id = $employee->id;
        }

        // Check if user can update this profile
        if ($employee->id != $id && $employee->hr_role === 'employee') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'profile_visible_to_colleagues' => 'boolean',
            'contact_info_visible' => 'boolean',
            'salary_info_visible' => 'boolean',
            'performance_visible_to_manager' => 'boolean',
            'attendance_visible_to_manager' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            // In a real implementation, you would save to database
            return response()->json([
                'success' => true,
                'message' => 'Privacy settings updated successfully',
            ]);
        } catch (\Exception $e) {
            return response()->json(['error' => 'Failed to update privacy settings: ' . $e->getMessage()], 500);
        }
    }
}
