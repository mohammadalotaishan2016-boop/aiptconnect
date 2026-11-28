<?php

namespace Modules\HR\Support;

use Illuminate\Support\Facades\Schema;
use Modules\HR\Entities\Employee;

/**
 * TaskOps figures shown on HR employee pages. Returns null (the views then hide the panel)
 * when the TaskOps module or its tables are not installed, instead of breaking the page.
 */
class TaskOpsStats
{
    public static function forEmployee(Employee $employee): ?array
    {
        $service = \Modules\TaskOps\Services\TaskOpsHrEmployeeStats::class;

        if (! $employee->user_id || ! class_exists($service) || ! Schema::hasTable('task_ops_work_items')) {
            return null;
        }

        return app($service)->forUser((int) $employee->user_id);
    }
}
