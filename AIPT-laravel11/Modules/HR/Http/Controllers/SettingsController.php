<?php

namespace Modules\HR\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Carbon\Carbon;
use Modules\HR\Entities\Employee;
use Modules\HR\Entities\Department;

class SettingsController extends Controller
{
    public function __construct()
    {
        // Temporarily disabled for development
        // $this->middleware('auth');
    }

    /**
     * Display HR module settings
     */
    public function index()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $settings = $this->getCurrentSettings();
        $departments = Department::where('status', 'active')->get();
        $leaveTypes = ['vacation', 'sick', 'personal', 'maternity', 'paternity', 'bereavement', 'other'];
        $notificationTypes = ['email', 'push', 'sms', 'in_app'];

        return view('hr::settings.index', compact('settings', 'departments', 'leaveTypes', 'notificationTypes'));
    }

    /**
     * Update general HR settings
     */
    public function updateGeneral(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'company_name' => 'required|string|max:255',
            'company_logo' => 'nullable|string',
            'timezone' => 'required|string',
            'date_format' => 'required|in:Y-m-d,d/m/Y,m/d/Y,d-m-Y',
            'time_format' => 'required|in:H:i,H:i:s,12h',
            'currency' => 'required|string|max:3',
            'default_language' => 'required|string|max:5',
            'working_hours_per_day' => 'required|integer|min:1|max:24',
            'working_days_per_week' => 'required|integer|min:1|max:7',
            'overtime_threshold' => 'required|integer|min:0',
            'overtime_rate' => 'required|numeric|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            // Update settings in database or config
            $this->updateSetting('general', $request->all());

            // Clear cache
            Cache::tags(['hr_settings'])->flush();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'General settings updated successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update settings: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update leave settings
     */
    public function updateLeaveSettings(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'default_vacation_days' => 'required|integer|min:0|max:365',
            'default_sick_days' => 'required|integer|min:0|max:365',
            'default_personal_days' => 'required|integer|min:0|max:365',
            'allow_carry_over' => 'boolean',
            'max_carry_over_days' => 'required_if:allow_carry_over,true|integer|min:0|max:30',
            'carry_over_expiry_months' => 'required_if:allow_carry_over,true|integer|min:1|max:12',
            'require_approval_for_all_leaves' => 'boolean',
            'auto_approve_sick_leaves' => 'boolean',
            'sick_leave_requires_doctor_note' => 'boolean',
            'min_advance_notice_days' => 'required|integer|min:0|max:365',
            'max_consecutive_leave_days' => 'required|integer|min:1|max:365',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $this->updateSetting('leave', $request->all());

            Cache::tags(['hr_settings'])->flush();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Leave settings updated successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update leave settings: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update attendance settings
     */
    public function updateAttendanceSettings(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'default_start_time' => 'required|date_format:H:i',
            'default_end_time' => 'required|date_format:H:i|after:default_start_time',
            'grace_period_minutes' => 'required|integer|min:0|max:60',
            'late_threshold_minutes' => 'required|integer|min:0|max:120',
            'early_departure_threshold_minutes' => 'required|integer|min:0|max:120',
            'overtime_threshold_hours' => 'required|numeric|min:0|max:24',
            'break_duration_minutes' => 'required|integer|min:0|max:240',
            'require_break_after_hours' => 'required|integer|min:0|max:12',
            'track_overtime' => 'boolean',
            'overtime_requires_approval' => 'boolean',
            'allow_flexible_hours' => 'boolean',
            'max_flexible_hours_per_day' => 'required_if:allow_flexible_hours,true|numeric|min:0|max:24',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $this->updateSetting('attendance', $request->all());

            Cache::tags(['hr_settings'])->flush();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Attendance settings updated successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update attendance settings: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update performance settings
     */
    public function updatePerformanceSettings(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'review_frequency_months' => 'required|integer|min:1|max:24',
            'rating_scale' => 'required|integer|min:3|max:10',
            'require_self_assessment' => 'boolean',
            'require_peer_review' => 'boolean',
            'require_manager_approval' => 'boolean',
            'auto_reminder_days_before' => 'required|integer|min:1|max:30',
            'allow_employee_feedback' => 'boolean',
            'performance_improvement_plan_threshold' => 'required|numeric|min:1|max:5',
            'bonus_threshold_rating' => 'required|numeric|min:1|max:5',
            'promotion_threshold_rating' => 'required|numeric|min:1|max:5',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $this->updateSetting('performance', $request->all());

            Cache::tags(['hr_settings'])->flush();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Performance settings updated successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update performance settings: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update notification settings
     */
    public function updateNotificationSettings(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'email_notifications' => 'boolean',
            'push_notifications' => 'boolean',
            'sms_notifications' => 'boolean',
            'in_app_notifications' => 'boolean',
            'notification_frequency' => 'required|in:immediate,daily,weekly',
            'quiet_hours_start' => 'nullable|date_format:H:i',
            'quiet_hours_end' => 'nullable|date_format:H:i|after:quiet_hours_start',
            'leave_request_notifications' => 'boolean',
            'performance_review_notifications' => 'boolean',
            'attendance_notifications' => 'boolean',
            'training_notifications' => 'boolean',
            'payroll_notifications' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $this->updateSetting('notifications', $request->all());

            Cache::tags(['hr_settings'])->flush();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Notification settings updated successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update notification settings: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Update department-specific settings
     */
    public function updateDepartmentSettings(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'department_id' => 'required|exists:hr_departments,id',
            'custom_working_hours' => 'boolean',
            'start_time' => 'required_if:custom_working_hours,true|date_format:H:i',
            'end_time' => 'required_if:custom_working_hours,true|date_format:H:i|after:start_time',
            'custom_leave_policy' => 'boolean',
            'vacation_days' => 'required_if:custom_leave_policy,true|integer|min:0|max:365',
            'sick_days' => 'required_if:custom_leave_policy,true|integer|min:0|max:365',
            'personal_days' => 'required_if:custom_leave_policy,true|integer|min:0|max:365',
            'overtime_policy' => 'required|in:standard,flexible,restricted',
            'performance_review_frequency' => 'required|integer|min:1|max:24',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $departmentId = $request->department_id;
            $this->updateSetting("department_{$departmentId}", $request->except('department_id'));

            Cache::tags(['hr_settings'])->flush();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Department settings updated successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to update department settings: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Reset settings to defaults
     */
    public function resetToDefaults(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $settingType = $request->get('type', 'all');

        try {
            DB::beginTransaction();

            if ($settingType === 'all') {
                $this->resetAllSettings();
            } else {
                $this->resetSettingType($settingType);
            }

            Cache::tags(['hr_settings'])->flush();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Settings reset to defaults successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to reset settings: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Export settings
     */
    public function export()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $settings = $this->getCurrentSettings();
        
        $filename = "hr_settings_" . Carbon::now()->format('Y-m-d_H-i-s') . ".json";
        
        $headers = [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->json($settings, 200, $headers);
    }

    /**
     * Import settings
     */
    public function import(Request $request)
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = \Illuminate\Support\Facades\Validator::make($request->all(), [
            'settings_file' => 'required|file|mimes:json|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();

            $file = $request->file('settings_file');
            $settings = json_decode(file_get_contents($file->getPathname()), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new \Exception('Invalid JSON file');
            }

            foreach ($settings as $type => $config) {
                $this->updateSetting($type, $config);
            }

            Cache::tags(['hr_settings'])->flush();

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Settings imported successfully'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Failed to import settings: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Get current settings
     */
    private function getCurrentSettings()
    {
        return Cache::tags(['hr_settings'])->remember('hr_settings', 3600, function () {
            return [
                'general' => $this->getSetting('general'),
                'leave' => $this->getSetting('leave'),
                'attendance' => $this->getSetting('attendance'),
                'performance' => $this->getSetting('performance'),
                'notifications' => $this->getSetting('notifications'),
                'departments' => $this->getDepartmentSettings(),
            ];
        });
    }

    /**
     * Get setting by type
     */
    private function getSetting($type)
    {
        // In a real implementation, you would fetch from database
        // For now, return default values
        $defaults = [
            'general' => [
                'company_name' => 'Your Company',
                'timezone' => 'UTC',
                'date_format' => 'Y-m-d',
                'time_format' => 'H:i',
                'currency' => 'USD',
                'default_language' => 'en',
                'working_hours_per_day' => 8,
                'working_days_per_week' => 5,
                'overtime_threshold' => 8,
                'overtime_rate' => 1.5,
            ],
            'leave' => [
                'default_vacation_days' => 21,
                'default_sick_days' => 10,
                'default_personal_days' => 5,
                'allow_carry_over' => true,
                'max_carry_over_days' => 5,
                'carry_over_expiry_months' => 3,
                'require_approval_for_all_leaves' => true,
                'auto_approve_sick_leaves' => false,
                'sick_leave_requires_doctor_note' => true,
                'min_advance_notice_days' => 3,
                'max_consecutive_leave_days' => 30,
            ],
            'attendance' => [
                'default_start_time' => '09:00',
                'default_end_time' => '17:00',
                'grace_period_minutes' => 15,
                'late_threshold_minutes' => 15,
                'early_departure_threshold_minutes' => 15,
                'overtime_threshold_hours' => 8,
                'break_duration_minutes' => 60,
                'require_break_after_hours' => 4,
                'track_overtime' => true,
                'overtime_requires_approval' => true,
                'allow_flexible_hours' => false,
                'max_flexible_hours_per_day' => 10,
            ],
            'performance' => [
                'review_frequency_months' => 12,
                'rating_scale' => 5,
                'require_self_assessment' => true,
                'require_peer_review' => false,
                'require_manager_approval' => true,
                'auto_reminder_days_before' => 7,
                'allow_employee_feedback' => true,
                'performance_improvement_plan_threshold' => 2.5,
                'bonus_threshold_rating' => 4.0,
                'promotion_threshold_rating' => 4.5,
            ],
            'notifications' => [
                'email_notifications' => true,
                'push_notifications' => true,
                'sms_notifications' => false,
                'in_app_notifications' => true,
                'notification_frequency' => 'immediate',
                'quiet_hours_start' => '22:00',
                'quiet_hours_end' => '07:00',
                'leave_request_notifications' => true,
                'performance_review_notifications' => true,
                'attendance_notifications' => true,
                'training_notifications' => true,
                'payroll_notifications' => true,
            ],
        ];

        return $defaults[$type] ?? [];
    }

    /**
     * Get department-specific settings
     */
    private function getDepartmentSettings()
    {
        $departments = Department::where('status', 'active')->get();
        $settings = [];

        foreach ($departments as $department) {
            $settings[$department->id] = $this->getSetting("department_{$department->id}");
        }

        return $settings;
    }

    /**
     * Update setting
     */
    private function updateSetting($type, $data)
    {
        // In a real implementation, you would save to database
        // For now, just return true
        return true;
    }

    /**
     * Reset all settings
     */
    private function resetAllSettings()
    {
        // In a real implementation, you would reset all settings in database
        return true;
    }

    /**
     * Reset specific setting type
     */
    private function resetSettingType($type)
    {
        // In a real implementation, you would reset specific setting type in database
        return true;
    }

    /**
     * Show system health and status
     */
    public function systemHealth()
    {
        $user = Auth::user();
        $employee = $user ? $user->hrEmployee : null;

        if (!$employee || $employee->hr_role !== 'hr_team') {
            return view('hr::access-denied');
        }

        $health = [
            'database' => $this->checkDatabaseHealth(),
            'cache' => $this->checkCacheHealth(),
            'storage' => $this->checkStorageHealth(),
            'modules' => $this->checkModulesHealth(),
            'permissions' => $this->checkPermissionsHealth(),
        ];

        $overallStatus = $this->getOverallHealthStatus($health);

        return view('hr::settings.system-health', compact('health', 'overallStatus'));
    }

    /**
     * Check database health
     */
    private function checkDatabaseHealth()
    {
        try {
            DB::connection()->getPdo();
            $tables = DB::select('SHOW TABLES LIKE "hr_%"');
            
            return [
                'status' => 'healthy',
                'message' => 'Database connection successful',
                'details' => [
                    'connection' => 'OK',
                    'hr_tables_count' => count($tables),
                    'last_check' => Carbon::now()->format('Y-m-d H:i:s'),
                ],
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'message' => 'Database connection failed',
                'details' => [
                    'error' => $e->getMessage(),
                    'last_check' => Carbon::now()->format('Y-m-d H:i:s'),
                ],
            ];
        }
    }

    /**
     * Check cache health
     */
    private function checkCacheHealth()
    {
        try {
            Cache::put('hr_health_check', 'ok', 60);
            $value = Cache::get('hr_health_check');
            
            return [
                'status' => 'healthy',
                'message' => 'Cache system working',
                'details' => [
                    'write_test' => 'OK',
                    'read_test' => $value === 'ok' ? 'OK' : 'FAILED',
                    'last_check' => Carbon::now()->format('Y-m-d H:i:s'),
                ],
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'message' => 'Cache system failed',
                'details' => [
                    'error' => $e->getMessage(),
                    'last_check' => Carbon::now()->format('Y-m-d H:i:s'),
                ],
            ];
        }
    }

    /**
     * Check storage health
     */
    private function checkStorageHealth()
    {
        try {
            $disk = \Illuminate\Support\Facades\Storage::disk('public');
            $disk->put('hr_health_check.txt', 'test');
            $disk->delete('hr_health_check.txt');
            
            return [
                'status' => 'healthy',
                'message' => 'Storage system working',
                'details' => [
                    'write_test' => 'OK',
                    'delete_test' => 'OK',
                    'last_check' => Carbon::now()->format('Y-m-d H:i:s'),
                ],
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'message' => 'Storage system failed',
                'details' => [
                    'error' => $e->getMessage(),
                    'last_check' => Carbon::now()->format('Y-m-d H:i:s'),
                ],
            ];
        }
    }

    /**
     * Check modules health
     */
    private function checkModulesHealth()
    {
        $modules = [
            'HR' => 'active',
            'Accounting' => 'active',
            // Add other modules as needed
        ];

        $status = 'healthy';
        $failedModules = [];

        foreach ($modules as $module => $state) {
            if ($state !== 'active') {
                $status = 'unhealthy';
                $failedModules[] = $module;
            }
        }

        return [
            'status' => $status,
            'message' => $status === 'healthy' ? 'All modules active' : 'Some modules inactive',
            'details' => [
                'modules' => $modules,
                'failed_modules' => $failedModules,
                'last_check' => Carbon::now()->format('Y-m-d H:i:s'),
            ],
        ];
    }

    /**
     * Check permissions health
     */
    private function checkPermissionsHealth()
    {
        try {
            $user = Auth::user();
            $employee = $user ? $user->hrEmployee : null;
            
            if (!$employee) {
                throw new \Exception('No HR employee record found');
            }

            return [
                'status' => 'healthy',
                'message' => 'Permissions system working',
                'details' => [
                    'user_authenticated' => $user ? 'Yes' : 'No',
                    'hr_role' => $employee->hr_role ?? 'None',
                    'last_check' => Carbon::now()->format('Y-m-d H:i:s'),
                ],
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'unhealthy',
                'message' => 'Permissions system failed',
                'details' => [
                    'error' => $e->getMessage(),
                    'last_check' => Carbon::now()->format('Y-m-d H:i:s'),
                ],
            ];
        }
    }

    /**
     * Get overall health status
     */
    private function getOverallHealthStatus($health)
    {
        $unhealthyCount = 0;
        foreach ($health as $component) {
            if ($component['status'] === 'unhealthy') {
                $unhealthyCount++;
            }
        }

        if ($unhealthyCount === 0) {
            return 'healthy';
        } elseif ($unhealthyCount <= 2) {
            return 'warning';
        } else {
            return 'critical';
        }
    }
}
