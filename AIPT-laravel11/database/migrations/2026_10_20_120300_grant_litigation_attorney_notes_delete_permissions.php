<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Deleting a note used to be guarded by litigation-notes-edit; it is now guarded by
     * litigation-notes-delete. litigation-attorney had edit only, so give it the delete
     * permission (plus deleted-list / restore) to keep its users able to delete notes.
     */
    private array $permissions = [
        'litigation-notes-delete',
        'litigation-notes-deleted-list',
        'litigation-notes-restore',
    ];

    public function up(): void
    {
        $role = Role::where('name', 'litigation-attorney')->where('guard_name', 'web')->first();
        if ($role) {
            $role->givePermissionTo($this->permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $role = Role::where('name', 'litigation-attorney')->where('guard_name', 'web')->first();
        if ($role) {
            foreach ($this->permissions as $permission) {
                $role->revokePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
