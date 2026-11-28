<?php

namespace Modules\Tasks\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class TasksPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'tasks-access',
            'tasks-workspace-create',
            'tasks-workspace-edit',
            'tasks-workspace-delete',
            'tasks-task-create',
            'tasks-task-edit',
            'tasks-task-delete',
            'tasks-task-assign',
            'tasks-comment-create',
            'tasks-attachment-upload',
            'tasks-time-log',
            'tasks-sync-spawn',
            'tasks-sync-link',
            'tasks-chat-use',
            'tasks-notifications-manage',
            'tasks-dashboard-view',
            'tasks-task-template-manage',
        ];

        foreach ($permissions as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }
    }
}
