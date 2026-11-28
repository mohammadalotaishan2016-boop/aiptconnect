<?php

namespace Modules\Litigation\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;

class OpponentTrademarkPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'litigation-opponent-trademarks-list',
            'litigation-opponent-trademarks-view',
            'litigation-opponent-trademarks-create',
            'litigation-opponent-trademarks-edit',
            'litigation-opponent-trademarks-delete'
            
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(
                ['name' => $permission, 'guard_name' => 'web'],
                ['name' => $permission, 'guard_name' => 'web']
            );
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
}

