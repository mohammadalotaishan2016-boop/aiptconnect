<?php

namespace Modules\Secretary\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SecretaryPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
public function run()
{
    $permissions = [

        // Dashboard Permissions
        'secretary-dashboard-view',

        // Ticket Management Permissions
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

        // Ticket Comments Permissions
        'secretary-comment-create',
        'secretary-comment-edit',
        'secretary-comment-delete',
        'secretary-comment-view',
        'secretary-comment-internal',

        // File Attachment Permissions
        'secretary-attachment-upload',
        'secretary-attachment-download',
        'secretary-attachment-delete',

        // Reporting Permissions
        'secretary-report-view',
        'secretary-report-analytics',
        'secretary-report-performance',
        'secretary-report-export',

        // Settings Permissions
        'secretary-settings-view',
        'secretary-settings-categories',
        'secretary-settings-priorities',
        'secretary-settings-update',

        // Advanced Permissions
        'secretary-ticket-bulk-actions',
        'secretary-ticket-export',
        'secretary-ticket-import',
        'secretary-ticket-merge',
        'secretary-ticket-duplicate',

        // Manager Permissions 🔥
        'secretary-manager-dashboard',
        'secretary-manager-tickets',

        // Admin Permissions
        'secretary-admin-all',
        'secretary-admin-settings',
        'secretary-admin-users',
        'secretary-admin-reports',
    ];

        // Create permissions
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // Create Secretary-specific roles
        $this->createSecretaryRoles();
    }

    /**
     * Create Secretary module specific roles
     */
    private function createSecretaryRoles()
    {
        // Secretary Admin Role - Full access
        $secretaryAdmin = Role::firstOrCreate(['name' => 'Secretary Admin']);
        $secretaryAdmin->givePermissionTo([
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
        ]);

        // Secretary Manager Role - Management access
        $secretaryManager = Role::firstOrCreate(['name' => 'Secretary Manager']);
        $secretaryManager->givePermissionTo([
            'secretary-dashboard-view',
            'secretary-ticket-list',
            'secretary-ticket-create',
            'secretary-ticket-view',
            'secretary-ticket-edit',
            'secretary-ticket-assign',
            'secretary-ticket-status-update',
            'secretary-ticket-priority-update',
            'secretary-ticket-close',
            'secretary-ticket-reopen',
            'secretary-comment-create',
            'secretary-comment-edit',
            'secretary-comment-view',
            'secretary-comment-internal',
            'secretary-attachment-upload',
            'secretary-attachment-download',
            'secretary-report-view',
            'secretary-report-analytics',
            'secretary-report-performance',
            'secretary-ticket-bulk-actions',
            'secretary-ticket-export',
        ]);

        // Secretary Agent Role - Basic ticket handling
        $secretaryAgent = Role::firstOrCreate(['name' => 'Secretary Agent']);
        $secretaryAgent->givePermissionTo([
            'secretary-dashboard-view',
            'secretary-ticket-list',
            'secretary-ticket-create',
            'secretary-ticket-view',
            'secretary-ticket-edit',
            'secretary-ticket-status-update',
            'secretary-comment-create',
            'secretary-comment-edit',
            'secretary-comment-view',
            'secretary-attachment-upload',
            'secretary-attachment-download',
        ]);

        // Secretary Viewer Role - Read-only access
        $secretaryViewer = Role::firstOrCreate(['name' => 'Secretary Viewer']);
        $secretaryViewer->givePermissionTo([
            'secretary-dashboard-view',
            'secretary-ticket-list',
            'secretary-ticket-view',
            'secretary-comment-view',
            'secretary-attachment-download',
            'secretary-report-view',
        ]);

        // Secretary Client Role - Limited access for external users
        $secretaryClient = Role::firstOrCreate(['name' => 'Secretary Client']);
        $secretaryClient->givePermissionTo([
            'secretary-ticket-create',
            'secretary-ticket-view',
            'secretary-comment-create',
            'secretary-comment-view',
            'secretary-attachment-upload',
            'secretary-attachment-download',
        ]);
    }
}
