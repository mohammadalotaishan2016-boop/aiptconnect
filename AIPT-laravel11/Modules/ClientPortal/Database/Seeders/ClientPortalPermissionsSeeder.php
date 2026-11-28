<?php

namespace Modules\ClientPortal\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class ClientPortalPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Create permissions for Client Portal Module
        $permissions = [
            // Admin Dashboard
            'client-portal-admin-dashboard' => 'Access Client Portal Admin Dashboard',
            
            // Client Management (CRUD)
            'client-portal-clients-list' => 'View Portal Clients List',
            'client-portal-clients-view' => 'View Portal Client Details',
            'client-portal-clients-create' => 'Create Portal Clients',
            'client-portal-clients-edit' => 'Edit Portal Clients',
            'client-portal-clients-delete' => 'Delete Portal Clients',
            
            // Department Access Control
            'client-portal-access-grant' => 'Grant Department Access to Clients',
            'client-portal-access-revoke' => 'Revoke Department Access from Clients',
            'client-portal-access-manage' => 'Manage Client Department Access',
            
            // Client Notes Management
            'client-portal-notes-view' => 'View Client Notes',
            'client-portal-notes-resolve' => 'Resolve Client Notes',
            'client-portal-notes-response' => 'Respond to Client Notes',
            'client-portal-notes-delete' => 'Delete Client Notes',
            
            // Activity Logs
            'client-portal-activity-logs-view' => 'View Client Activity Logs',
            'client-portal-activity-logs-export' => 'Export Activity Logs',
            
            // Notifications
            'client-portal-notifications-send' => 'Send Notifications to Clients',
            'client-portal-notifications-manage' => 'Manage Client Notifications',
            
            // WhatsApp Configuration
            'client-portal-whatsapp-configure' => 'Configure WhatsApp Settings for Clients',
            
            // Reports & Analytics
            'client-portal-reports-view' => 'View Client Portal Reports',
            'client-portal-analytics-view' => 'View Portal Analytics',
        ];

        $createdCount = 0;
        foreach ($permissions as $name => $description) {
            $permission = Permission::firstOrCreate(
                ['name' => $name],
                ['guard_name' => 'web']
            );
            
            if ($permission->wasRecentlyCreated) {
                $createdCount++;
            }
        }

        echo "✅ Client Portal permissions created successfully!\n";
        echo "   - Total permissions: " . count($permissions) . "\n";
        echo "   - Newly created: {$createdCount}\n";

        // Assign to SuperAdmin role (main admin role in system)
        $superAdminRole = Role::where('name', 'SuperAdmin')->first();
        if ($superAdminRole) {
            $superAdminRole->givePermissionTo(array_keys($permissions));
            echo "✅ Permissions assigned to SuperAdmin role!\n";
        } else {
            echo "⚠️  SuperAdmin role not found. Please assign permissions manually.\n";
        }

        // Assign to admin role (if exists)
        $adminRole = Role::where('name', 'admin')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo(array_keys($permissions));
            echo "✅ Permissions assigned to admin role!\n";
        }

        // Assign to manager role (if exists)
        $managerRole = Role::where('name', 'manager')->first();
        if ($managerRole) {
            // Managers get read-only access
            $managerPermissions = [
                'client-portal-admin-dashboard',
                'client-portal-clients-list',
                'client-portal-clients-view',
                'client-portal-notes-view',
                'client-portal-activity-logs-view',
                'client-portal-reports-view',
            ];
            $managerRole->givePermissionTo($managerPermissions);
            echo "✅ Read-only permissions assigned to manager role!\n";
        }

        echo "\n📋 Created Permissions:\n";
        foreach ($permissions as $name => $description) {
            echo "   ✓ {$name}\n";
        }
    }
}

