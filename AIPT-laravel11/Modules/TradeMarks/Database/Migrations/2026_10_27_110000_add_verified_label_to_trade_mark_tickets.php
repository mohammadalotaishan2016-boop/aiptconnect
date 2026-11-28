<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSION = 'trademark-verify';

    private const ROLES = [
        'SuperAdmin',
        'Super Admin',
        'superadmin',
        'manager',
        'TradeMarks Manager',
        'MangerTrademark',
    ];

    public function up(): void
    {
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('trade_mark_tickets', 'verified_by')) {
                $table->unsignedBigInteger('verified_by')->nullable()->after('approved_at');
                $table->foreign('verified_by')->references('id')->on('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('trade_mark_tickets', 'verified_at')) {
                $table->timestamp('verified_at')->nullable()->after('verified_by');
                $table->index('verified_at');
            }
        });

        $this->grantPermission();
    }

    public function down(): void
    {
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            if (Schema::hasColumn('trade_mark_tickets', 'verified_by')) {
                $table->dropForeign(['verified_by']);
                $table->dropColumn('verified_by');
            }
            if (Schema::hasColumn('trade_mark_tickets', 'verified_at')) {
                $table->dropIndex(['verified_at']);
                $table->dropColumn('verified_at');
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Permission::where('name', self::PERMISSION)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function grantPermission(): void
    {
        if (!Schema::hasTable('permissions') || !Schema::hasTable('roles')) {
            return;
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate([
            'name' => self::PERMISSION,
            'guard_name' => 'web',
        ]);

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->where(function ($query) {
                $query->whereIn('name', self::ROLES)->orWhere('id', 2);
            })
            ->get();

        foreach ($roles as $role) {
            if (!$role->hasPermissionTo($permission)) {
                $role->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
