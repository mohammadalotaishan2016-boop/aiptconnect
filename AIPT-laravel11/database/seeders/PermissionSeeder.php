<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            'role-list',
            'role-create',
            'role-edit',
            'role-delete',

            'user-list',
            'user-create',
            'user-edit',
            'user-delete',

            'applicant-list',
            'applicant-create',
            'applicant-edit',
            'applicant-delete',
            'access-to-applicants',

            'associate-list',
            'associate-create',
            'associate-edit',
            'associate-delete',
            'access-to-associates',

            'client-list',
            'client-create',
            'client-edit',
            'client-delete',
            'access-to-clients',

            'department-list',
            'department-create',
            'department-edit',
            'department-delete',

            'methode-list',
            'methode-create',
            'methode-edit',
            'methode-delete',

            'procedure-list',
            'procedure-create',
            'procedure-edit',
            'procedure-delete',

            'trademark-list',
            'trademark-create',
            'trademark-edit',
            'trademark-delete',
            'trademark-request_report', 
            'trademark-exportExcel',
            'trademark-approve',
            'trademark-pending-list',
            'trademark-verify',

            // Transaction Management Permissions
            'transaction-list',
            'transaction-create',
            'transaction-edit',
            'transaction-delete',
            'transaction-view',
            'transaction-approve',
            'transaction-reject',
            'transaction-toggle-bill',
            'transaction-export',
            'transaction-report',
            
            // Action Type Transaction Permissions
            'action-type-list',
            'action-type-create',
            'action-type-edit',
            'action-type-delete',

            // Secretary Module Permissions
            'secretary-dashboard-view',
            'secretary-ticket-list',
            'secretary-ticket-create',
            'secretary-ticket-view',
            'secretary-ticket-edit',
            'secretary-ticket-delete',
            'secretary-ticket-assign',
            'secretary-ticket-status-update',
            'secretary-ticket-priority-update',
            'secretary-ticket-close',
            'secretary-ticket-reopen',
            'secretary-comment-create',
            'secretary-comment-edit',
            'secretary-comment-delete',
            'secretary-comment-view',
            'secretary-comment-internal',
            'secretary-attachment-upload',
            'secretary-attachment-download',
            'secretary-attachment-delete',
            'secretary-report-view',
            'secretary-report-analytics',
            'secretary-report-performance',
            'secretary-report-export',
            'secretary-settings-view',
            'secretary-settings-categories',
            'secretary-settings-priorities',
            'secretary-settings-update',
            'secretary-ticket-bulk-actions',
            'secretary-ticket-export',
            'secretary-ticket-import',
            'secretary-ticket-merge',
            'secretary-ticket-duplicate',
            'secretary-admin-all',
            'secretary-admin-settings',
            'secretary-admin-users',
            'secretary-admin-reports',

            // TaskOps / Operations Hub
            'taskops-dashboard-view',
            'taskops-work-item-list',
            'taskops-work-item-create',
            'taskops-work-item-view',
            'taskops-work-item-edit',
            'taskops-work-item-delete',
            'taskops-work-item-assign',
            'taskops-work-item-transition',
            'taskops-work-item-review',
            'taskops-work-item-comment',
            'taskops-reports-view',
            'taskops-task-template-manage',
            'taskops-assistant-use',
            'taskops-responsibility-manage',
            'taskops-responsibility-evaluate',
            'taskops-chat-use',
            'taskops-chat-thread-create',
            'taskops-chat-admin',

            // CompanyTasks (new company task/ticket system)
            'companytasks-dashboard-view',
            'companytasks-teams-manage',
            'companytasks-ticket-list',
            'companytasks-ticket-create',
            'companytasks-ticket-view',
            'companytasks-ticket-edit',
            'companytasks-ticket-delete',
            'companytasks-ticket-assign',
            'companytasks-ticket-kanban-move',
            'companytasks-template-manage',
            'companytasks-chat-use',
            'companytasks-audit-view',
            'companytasks-review',
            'companytasks-recurring-manage',
            'companytasks-responsibility-manage',
         ];
 
          // Looping and Inserting Array's Permissions into Permission Table
         foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission], ['guard_name' => 'web']);
          }

         // Ensure SuperAdmin always has all permissions (including newly added ones)
         $super = Role::where('name', 'SuperAdmin')->first();
         if ($super) {
            $super->syncPermissions(Permission::all());
         }
    }
}
