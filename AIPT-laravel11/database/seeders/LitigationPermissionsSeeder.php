<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class LitigationPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Set the next auto-increment value to start from 157 if not already set
        if (Permission::count() == 0) {
            DB::statement('ALTER TABLE permissions AUTO_INCREMENT = 157');
        }
        
        // Define all Litigation module permissions
        $permissions = [
            // Main Dashboard
            'litigation-dashboard-view',
            
            // Associates Management
            'litigation-associates-list',
            'litigation-associates-create',
            'litigation-associates-view',
            'litigation-associates-edit',
            'litigation-associates-delete',
            
            // Clients Management
            'litigation-clients-list',
            'litigation-clients-create',
            'litigation-clients-view',
            'litigation-clients-edit',
            'litigation-clients-delete',
            
            // Cases Management
            'litigation-cases-list',
            'litigation-cases-create',
            'litigation-cases-view',
            'litigation-cases-edit',
            'litigation-cases-delete',
            'litigation-cases-sync',
            'litigation-cases-result',
            'litigation-cases-audit-logs',
            
            // Procedures Management
            'litigation-procedures-list',
            'litigation-procedures-create',
            'litigation-procedures-view',
            'litigation-procedures-edit',
            'litigation-procedures-delete',
            
            // Methods Management
            'litigation-methods-list',
            'litigation-methods-create',
            'litigation-methods-view',
            'litigation-methods-edit',
            'litigation-methods-delete',
            
            // Requests Management
            'litigation-requests-list',
            'litigation-requests-create',
            'litigation-requests-view',
            'litigation-requests-edit',
            'litigation-requests-delete',
            'litigation-requests-non-respond-index',
            
            // Requirements Management
            'litigation-requirements-list',
            'litigation-requirements-create',
            'litigation-requirements-view',
            'litigation-requirements-edit',
            'litigation-requirements-delete',
            'litigation-requirements-select',
            'litigation-requirements-result',
            'litigation-requirements-approve',
            
            // Notes Management
            'litigation-notes-list',
            'litigation-notes-create',
            'litigation-notes-view',
            'litigation-notes-edit',
            'litigation-notes-delete',
            'litigation-notes-deleted-list',
            'litigation-notes-restore',
            
            // Documents Management
            'litigation-documents-list',
            'litigation-documents-create',
            'litigation-documents-view',
            'litigation-documents-edit',
            'litigation-documents-delete',
            'litigation-documents-download',
            'litigation-documents-deleted-list',
            'litigation-documents-restore',
            
            // Court Hearings Management
            'litigation-hearings-list',
            'litigation-hearings-create',
            'litigation-hearings-view',
            'litigation-hearings-edit',
            'litigation-hearings-delete',
            'litigation-hearings-download',
            'litigation-hearings-done',
            
            // Deadlines Management
            'litigation-deadlines-list',
            'litigation-deadlines-report-index',
            'litigation-deadlines-report-result',
            
            // Reports Management
            'litigation-reports-tm-request',
            'litigation-reports-tm-report',
            'litigation-reports-pt-request',
            'litigation-reports-pt-report',
            'litigation-reports-procedure-request',
            'litigation-reports-procedure-report',
            'litigation-reports-procedure-done',
            'litigation-reports-cases-select',
            'litigation-reports-cases-result',

            // Opponent Trademarks Management
            'litigation-opponent-trademarks-list',
            'litigation-opponent-trademarks-view',
            'litigation-opponent-trademarks-create',
            'litigation-opponent-trademarks-edit',
            'litigation-opponent-trademarks-delete',
            
            // Tutorial Management
            'litigation-tutorial-index',
            'litigation-tutorial-test',
            'litigation-tutorial-step',
            'litigation-tutorial-progress',
            'litigation-tutorial-update-progress',
            'litigation-tutorial-reset',
            'litigation-tutorial-analytics',
            'litigation-tutorial-export',
        ];

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web'
            ]);
        }

        // Create or get roles
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $litigationManagerRole = Role::firstOrCreate(['name' => 'litigation-manager', 'guard_name' => 'web']);
        $litigationAttorneyRole = Role::firstOrCreate(['name' => 'litigation-attorney', 'guard_name' => 'web']);
        $litigationAssistantRole = Role::firstOrCreate(['name' => 'litigation-assistant', 'guard_name' => 'web']);

        // Assign permissions to roles
        $this->assignPermissionsToRoles($adminRole, $litigationManagerRole, $litigationAttorneyRole, $litigationAssistantRole, $permissions);
    }

    /**
     * Assign permissions to different roles based on their access levels
     */
    private function assignPermissionsToRoles($adminRole, $litigationManagerRole, $litigationAttorneyRole, $litigationAssistantRole, $permissions)
    {
        // Admin gets all permissions
        $adminRole->givePermissionTo($permissions);

        // Litigation Manager gets most permissions except some restricted ones
        $litigationManagerPermissions = array_filter($permissions, function($permission) {
            return !in_array($permission, [
                'litigation-tutorial-test', // Only for testing
            ]);
        });
        $litigationManagerRole->givePermissionTo($litigationManagerPermissions);

        // Litigation Attorney gets core case management permissions
        $litigationAttorneyPermissions = [
            'litigation-dashboard-view',
            'litigation-associates-list',
            'litigation-associates-view',
            'litigation-clients-list',
            'litigation-clients-view',
            'litigation-cases-list',
            'litigation-cases-create',
            'litigation-cases-view',
            'litigation-cases-edit',
            'litigation-cases-sync',
            'litigation-cases-result',
            'litigation-cases-audit-logs',
            'litigation-procedures-list',
            'litigation-procedures-view',
            'litigation-methods-list',
            'litigation-methods-view',
            'litigation-requests-list',
            'litigation-requests-create',
            'litigation-requests-view',
            'litigation-requests-edit',
            'litigation-requests-non-respond-index',
            'litigation-requirements-list',
            'litigation-requirements-view',
            'litigation-requirements-select',
            'litigation-requirements-result',
            'litigation-notes-list',
            'litigation-notes-create',
            'litigation-notes-view',
            'litigation-notes-edit',
            'litigation-notes-delete',
            'litigation-notes-deleted-list',
            'litigation-notes-restore',
            'litigation-documents-list',
            'litigation-documents-create',
            'litigation-documents-view',
            'litigation-documents-download',
            'litigation-hearings-list',
            'litigation-hearings-create',
            'litigation-hearings-view',
            'litigation-hearings-edit',
            'litigation-hearings-done',
            'litigation-deadlines-list',
            'litigation-deadlines-report-index',
            'litigation-deadlines-report-result',
            'litigation-reports-tm-request',
            'litigation-reports-tm-report',
            'litigation-reports-pt-request',
            'litigation-reports-pt-report',
            'litigation-reports-procedure-request',
            'litigation-reports-procedure-report',
            'litigation-reports-procedure-done',
            'litigation-reports-cases-select',
            'litigation-reports-cases-result',
            'litigation-tutorial-index',
            'litigation-tutorial-step',
            'litigation-tutorial-progress',
            'litigation-tutorial-update-progress',
            'litigation-tutorial-analytics',
            'litigation-tutorial-export',
        ];
        $litigationAttorneyRole->givePermissionTo($litigationAttorneyPermissions);

        // Litigation Assistant gets limited permissions
        $litigationAssistantPermissions = [
            'litigation-dashboard-view',
            'litigation-associates-list',
            'litigation-associates-view',
            'litigation-clients-list',
            'litigation-clients-view',
            'litigation-cases-list',
            'litigation-cases-view',
            'litigation-procedures-list',
            'litigation-procedures-view',
            'litigation-methods-list',
            'litigation-methods-view',
            'litigation-requests-list',
            'litigation-requests-view',
            'litigation-requirements-list',
            'litigation-requirements-view',
            'litigation-requirements-select',
            'litigation-requirements-result',
            'litigation-notes-list',
            'litigation-notes-view',
            'litigation-documents-list',
            'litigation-documents-view',
            'litigation-documents-download',
            'litigation-hearings-list',
            'litigation-hearings-view',
            'litigation-deadlines-list',
            'litigation-deadlines-report-index',
            'litigation-deadlines-report-result',
            'litigation-tutorial-index',
            'litigation-tutorial-step',
            'litigation-tutorial-progress',
            'litigation-tutorial-update-progress',
        ];
        $litigationAssistantRole->givePermissionTo($litigationAssistantPermissions);

        $this->command->info('Litigation permissions created and assigned to roles successfully!');
    }
}
