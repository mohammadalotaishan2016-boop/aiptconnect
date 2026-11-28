<?php

namespace Modules\POA\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class POAPermissionSeeder extends Seeder
{
    /**
     * Every permission shown under POA Module on the role edit screen.
     *
     * @return array<int, string>
     */
    public static function permissionNames(): array
    {
        return [
            'poa-document-list',
            'poa-document-list-all',
            'poa-document-view',
            'poa-document-view-all',
            'poa-document-create',
            'poa-document-edit',
            'poa-document-download',
            'poa-document-sign',
            'poa-document-verify',

            'poa-report-view',
            'poa-report-export',

            'poa-agent-list',
            'poa-agent-view',
            'poa-agent-create',
            'poa-agent-edit',
            'poa-agent-delete',

            'poa-note-list',
            'poa-note-view',
            'poa-note-create',
            'poa-note-edit',
            'poa-note-delete',

            'poa-clause-list',
            'poa-clause-view',
            'poa-clause-create',
            'poa-clause-edit',
            'poa-clause-delete',

            'poa-template-list',
            'poa-template-view',
            'poa-template-create',
            'poa-template-edit',
            'poa-template-delete',

            'poa-action-list',
            'poa-action-create',
            'poa-action-edit',
            'poa-action-delete',

            'poa-subject-list',
            'poa-subject-edit',

            'poa-admin-manage',
        ];
    }

    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::permissionNames() as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $all = self::permissionNames();

        if ($superAdmin = Role::where('name', 'SuperAdmin')->first()) {
            $superAdmin->givePermissionTo($all);
        }

        if ($admin = Role::find(2)) {
            $admin->givePermissionTo($all);
        }
    }
}
