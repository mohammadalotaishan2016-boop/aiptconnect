<?php

namespace Modules\Patent\Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PatentPermissionSeederTableSeeder extends Seeder
{
    public function run()
    {
        // إنشاء الصلاحيات
$permissions = [
    'application-list',
    'application-create',
    'application-edit',
    'application-editCountry',
    'application-delete',
    'application-upload',

    'applicant-list',
    'applicant-create',
    'applicant-edit',
    'applicant-delete',

    'associate-list',
    'associate-create',
    'associate-edit',
    'associate-delete',
    'associate-SendEmail',

    'client-list',
    'client-create',
    'client-edit',
    'client-delete',
    'client-SendEmail',


      'clientType-list',
    'clientType-create',
    'clientType-edit',
    'clientType-delete',


    'countryDeadline-list',
    'countryDeadline-update',
    'countryDeadline-updateDeadline',

    'Deadline-list',
    'Deadline-markDone',

    'patent-list',
    'patent-create',
    'patent-edit',
    'patent-delete',

    'procedure-list',
    'procedure-create',
    'procedure-edit',
    'procedure-delete',

    'requirment-list',
    'requirment-create',
    'requirment-edit',
    'requirment-delete',

    'servicetype-list',
    'servicetype-create',
    'servicetype-edit',
    'servicetype-delete',

    'status-list',
    'status-create',
    'status-edit',
    'status-delete',

  'Team-list',
'Team-create',
'Team-edit',
'Team-delete',
'pt-applicant-verify',
'pt-transaction-edit-client',
'PT-View-Status-&-Actions',
'PT-Approve-Transaction',
'PT-Reject-Transaction',
'PT-Mark-Transaction-Paid',
'PT-Accounting-Approve-Transaction',
'PT-Accounting-Reject-Transaction',
];

// Apply the "patents-" prefix to all permissions
$permissions = array_map(fn($permission) => 'patents-' . $permission, $permissions);

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // إنشاء الرولز

    }
}
