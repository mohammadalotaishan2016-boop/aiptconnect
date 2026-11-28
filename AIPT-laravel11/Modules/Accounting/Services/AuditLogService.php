<?php

namespace Modules\Accounting\Services;

use Modules\Accounting\Entities\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    /**
     * Log an action
     */
    public static function log($action, $module, $description, $entityType = null, $entityId = null, $oldValues = null, $newValues = null)
    {
        $request = request();
        
        return AuditLog::create([
            'action' => $action,
            'module' => $module,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'url' => $request->fullUrl(),
            'method' => $request->method(),
            'user_id' => Auth::id(),
        ]);
    }

    /**
     * Log a create action
     */
    public static function logCreate($module, $entityType, $entityId, $description, $newValues = null)
    {
        return self::log('create', $module, $description, $entityType, $entityId, null, $newValues);
    }

    /**
     * Log an update action
     */
    public static function logUpdate($module, $entityType, $entityId, $description, $oldValues = null, $newValues = null)
    {
        return self::log('update', $module, $description, $entityType, $entityId, $oldValues, $newValues);
    }

    /**
     * Log a delete action
     */
    public static function logDelete($module, $entityType, $entityId, $description, $oldValues = null)
    {
        return self::log('delete', $module, $description, $entityType, $entityId, $oldValues);
    }

    /**
     * Log a view action
     */
    public static function logView($module, $entityType = null, $entityId = null, $description = null)
    {
        $description = $description ?? "Viewed {$module}";
        return self::log('view', $module, $description, $entityType, $entityId);
    }

    /**
     * Log an export action
     */
    public static function logExport($module, $description, $entityType = null, $entityId = null)
    {
        return self::log('export', $module, $description, $entityType, $entityId);
    }

    /**
     * Log a print action
     */
    public static function logPrint($module, $entityType, $entityId, $description)
    {
        return self::log('print', $module, $description, $entityType, $entityId);
    }

    /**
     * Log a send action
     */
    public static function logSend($module, $entityType, $entityId, $description)
    {
        return self::log('send', $module, $description, $entityType, $entityId);
    }

    /**
     * Log an approve action
     */
    public static function logApprove($module, $entityType, $entityId, $description)
    {
        return self::log('approve', $module, $description, $entityType, $entityId);
    }

    /**
     * Log a reject action
     */
    public static function logReject($module, $entityType, $entityId, $description)
    {
        return self::log('reject', $module, $description, $entityType, $entityId);
    }

    /**
     * Log a cancel action
     */
    public static function logCancel($module, $entityType, $entityId, $description)
    {
        return self::log('cancel', $module, $description, $entityType, $entityId);
    }

    /**
     * Log a restore action
     */
    public static function logRestore($module, $entityType, $entityId, $description)
    {
        return self::log('restore', $module, $description, $entityType, $entityId);
    }

    /**
     * Log a login action
     */
    public static function logLogin($description = null)
    {
        $description = $description ?? 'User logged in to accounting module';
        return self::log('login', 'auth', $description);
    }

    /**
     * Log a logout action
     */
    public static function logLogout($description = null)
    {
        $description = $description ?? 'User logged out from accounting module';
        return self::log('logout', 'auth', $description);
    }

    /**
     * Get recent activities for a specific user
     */
    public static function getRecentActivities($userId, $limit = 10)
    {
        return AuditLog::where('user_id', $userId)
            ->latest()
            ->take($limit)
            ->get();
    }

    /**
     * Get logs with filters
     */
    public static function getLogs($filters = [])
    {
        $query = AuditLog::with('user')->orderBy('created_at', 'desc');

        if (isset($filters['action'])) {
            $query->action($filters['action']);
        }

        if (isset($filters['module'])) {
            $query->module($filters['module']);
        }

        if (isset($filters['entity_type'])) {
            $query->entityType($filters['entity_type']);
        }

        if (isset($filters['user_id'])) {
            $query->user($filters['user_id']);
        }

        if (isset($filters['start_date']) && isset($filters['end_date'])) {
            $query->dateRange($filters['start_date'], $filters['end_date']);
        }

        return $query->paginate($filters['per_page'] ?? 15);
    }

    /**
     * Get audit statistics
     */
    public static function getStatistics($startDate = null, $endDate = null)
    {
        $query = AuditLog::query();

        if ($startDate && $endDate) {
            $query->dateRange($startDate, $endDate);
        }

        return [
            'total_actions' => $query->count(),
            'actions_by_type' => $query->selectRaw('action, COUNT(*) as count')
                ->groupBy('action')
                ->pluck('count', 'action'),
            'actions_by_module' => $query->selectRaw('module, COUNT(*) as count')
                ->groupBy('module')
                ->pluck('count', 'module'),
            'actions_by_user' => $query->selectRaw('user_id, COUNT(*) as count')
                ->groupBy('user_id')
                ->pluck('count', 'user_id'),
        ];
    }
} 