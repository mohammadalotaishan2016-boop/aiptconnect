<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates trademark-verify and gives it to the trademark manager roles.
 *
 * php artisan db:seed --class=TrademarkVerifyPermissionsSeeder
 */
class TrademarkVerifyPermissionsSeeder extends Seeder
{
    private const PERMISSION = 'trademark-verify';

    private const ROLES = [
        'manager',
        'Manager',
        'TradeMarks Manager',
        'MangerTrademark',
        'SuperAdmin',
        'Super Admin',
        'superadmin',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate([
            'name' => self::PERMISSION,
            'guard_name' => 'web',
        ]);

        $this->command->info($permission->wasRecentlyCreated
            ? 'Created permission: trademark-verify'
            : 'Permission already exists: trademark-verify');

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->where(function ($query) {
                $query->whereIn('name', self::ROLES)->orWhere('id', 2);
            })
            ->get();

        foreach ($roles as $role) {
            if ($role->hasPermissionTo($permission)) {
                $this->command->line("  - {$role->name} already has trademark-verify");
                continue;
            }

            $role->givePermissionTo($permission);
            $this->command->info("  ✓ Assigned trademark-verify to {$role->name}");
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
