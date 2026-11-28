<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

/**
 * litigation-case-destroy is no longer used: the case Delete button and the delete route both check
 * litigation-cases-delete, and OpponentTrademarkPermissionSeeder no longer creates the old name.
 * Databases where that seeder already ran still have the row: it shows on the permissions screen and does nothing
 * when granted. It is removed here together with its role and user grants.
 */
class RemoveLitigationCaseDestroyPermission extends Migration
{
    public function up()
    {
        $ids = DB::table('permissions')->where('name', 'litigation-case-destroy')->pluck('id');

        if ($ids->isNotEmpty()) {
            DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
            DB::table('permissions')->whereIn('id', $ids)->delete();
        }

        // same as php artisan permission:cache-reset
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down()
    {
        // nothing to restore: the permission was not checked anywhere
    }
}
