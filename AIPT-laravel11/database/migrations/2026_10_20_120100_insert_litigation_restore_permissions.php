<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Restore permission => the delete permission whose roles receive it.
     */
    private array $permissions = [
        'litigation-notes-restore'     => 'litigation-notes-delete',
        'litigation-documents-restore' => 'litigation-documents-delete',
    ];

    public function up(): void
    {
        foreach ($this->permissions as $name => $deletePermission) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);

            // Whoever can delete can also undo a delete.
            $source = Permission::where('name', $deletePermission)->where('guard_name', 'web')->first();
            if ($source) {
                foreach ($source->roles as $role) {
                    $role->givePermissionTo($permission);
                }
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', array_keys($this->permissions))->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
