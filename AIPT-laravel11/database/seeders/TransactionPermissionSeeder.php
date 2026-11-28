<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class TransactionPermissionSeeder extends Seeder
{
    public function run(): void
    {
        // ✅ Permissions الخاصة بالـ Transactions
        $permissions = [
            'transaction-list',
            'transaction-create',
            'transaction-edit',
            'transaction-view',
            'transaction-approve',
            'transaction-reject',
            'transaction-delete',
            'transaction-toggle-bill',
            'transaction-report',
            'transaction-export',
        ];

        // ✅ إنشاء Permissions لو مش موجودة
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        // ✅ إنشاء Role Admin وإعطاؤه كل الصلاحيات
        $adminRole = Role::firstOrCreate(['name' => 'Admin']);

        $adminRole->givePermissionTo($permissions);

        // ✅ رسالة تأكيد
        $this->command->info("Transaction Permissions Seeded Successfully ✅");
    }
}
