<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SpatiePermissionCheckTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function test_a_spatie_role_permission_is_allowed_without_users_role_id(): void
    {
        $user = $this->makeUser();
        $role = Role::create(['name' => 'spatie-only-'.uniqid(), 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::findOrCreate('access-control-manage', 'web'));
        $user->assignRole($role);

        $this->assertTrue($user->can('access-control-manage'));
        $this->assertTrue($user->hasRole($role->name));
        $this->assertFalse($user->canViaLegacyRole('access-control-manage'));
    }

    public function test_a_direct_spatie_permission_is_allowed(): void
    {
        $user = $this->makeUser();
        $user->givePermissionTo(Permission::findOrCreate('modules-manage', 'web'));

        $this->assertTrue($user->fresh()->can('modules-manage'));
    }

    public function test_users_role_id_still_grants_the_permission_and_the_role_name(): void
    {
        $user = $this->makeUser();
        $role = Role::create(['name' => 'legacy-only-'.uniqid(), 'guard_name' => 'web']);
        $role->givePermissionTo(Permission::findOrCreate('system-updates.manage', 'web'));
        $user->role_id = $role->id;
        $user->save();

        $fresh = $user->fresh();
        $this->assertTrue($fresh->can('system-updates.manage'));
        $this->assertTrue($fresh->hasRole($role->name));
        $this->assertSame(0, DB::table('model_has_roles')->where('model_id', $user->id)->count());
    }

    private function makeUser(): User
    {
        $username = 'spatie_'.uniqid();

        return User::query()->forceCreate([
            'name' => $username,
            'username' => $username,
            'gender' => 'male',
            'email' => $username.'@example.com',
            'password' => Hash::make('password'),
            'status' => 1,
            'login_status' => 0,
        ]);
    }
}
