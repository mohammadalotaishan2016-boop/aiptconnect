<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PersonalUserRoleTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \App\Http\Middleware\VerifyCsrfToken::class,
            \App\Http\Middleware\RestrictAccess::class,
        ]);

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function test_creating_a_user_creates_an_empty_personal_role_named_as_the_username(): void
    {
        $manager = $this->makeUser('manager');
        $creator = $this->makeUser('creator', ['user-create']);
        $departmentId = $this->makeDepartment();

        $this->actingAs($creator)->post('/users/store', [
            'fname' => 'Ada',
            'lname' => 'Lovelace'.uniqid(),
            'email' => 'ada-form-'.uniqid().'@example.com',
            'gender' => 'female',
            'departments' => $departmentId,
            'manger' => $manager->id,
            'image' => UploadedFile::fake()->image('ada.jpg'),
        ])->assertRedirect(route('users.index'));

        $created = User::query()->where('manger_id', $manager->id)->where('name', 'like', 'Ada  Lovelace%')->first();
        $this->assertNotNull($created);

        $role = Role::query()->where('name', $created->username)->where('guard_name', 'web')->first();
        $this->assertNotNull($role);
        $this->assertSame((int) $role->id, (int) $created->role_id);
        $this->assertSame(0, $role->permissions()->count());
        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => $role->id,
            'model_type' => User::class,
            'model_id' => $created->id,
        ]);
        $this->assertSame(0, DB::table('model_has_permissions')->where('model_id', $created->id)->count());
    }

    public function test_team_page_lists_only_users_managed_by_the_signed_in_user(): void
    {
        $manager = $this->makeUser('manager');
        $otherManager = $this->makeUser('other-manager');
        $mine = $this->makeUser('mine');
        $mine->manger_id = $manager->id;
        $mine->save();
        $theirs = $this->makeUser('theirs');
        $theirs->manger_id = $otherManager->id;
        $theirs->save();

        $this->actingAs($manager)
            ->get(route('my-team.index'))
            ->assertOk()
            ->assertSee($mine->username)
            ->assertDontSee($theirs->username)
            ->assertDontSee($otherManager->username);

        $this->get('/users/'.$mine->id.'/permissions')->assertNotFound();
    }

    public function test_manager_can_sync_permissions_onto_the_personal_role(): void
    {
        $permission = Permission::findOrCreate('personal-role-sample', 'web');
        $direct = Permission::findOrCreate('personal-role-direct', 'web');
        $userPermission = Permission::findOrCreate('user-list', 'web');
        $hidden = Permission::findOrCreate('personal-role-hidden', 'web');
        $manager = $this->makeUser('manager', ['personal-role-sample']);
        $staff = $this->makeUser('staff');
        $staff->manger_id = $manager->id;
        $staff->save();
        $role = Role::create(['name' => $staff->username, 'guard_name' => 'web']);
        $staff->role_id = $role->id;
        $staff->save();
        DB::table('model_has_roles')->insert([
            'role_id' => $role->id,
            'model_type' => User::class,
            'model_id' => $staff->id,
        ]);
        $role->givePermissionTo($hidden);
        DB::table('model_has_permissions')->insert([
            ['permission_id' => $direct->id, 'model_type' => User::class, 'model_id' => $manager->id],
            ['permission_id' => $userPermission->id, 'model_type' => User::class, 'model_id' => $manager->id],
        ]);

        $this->actingAs($manager)
            ->get(route('my-team.permissions.show', $staff->id))
            ->assertOk()
            ->assertSee($staff->name)
            ->assertSee($staff->username)
            ->assertSee('personal-role-sample')
            ->assertSee('personal-role-direct')
            ->assertDontSee('>user-list<')
            ->assertDontSee('personal-role-hidden');

        $this->actingAs($manager)
            ->from(route('my-team.permissions.show', $staff->id))
            ->put(route('my-team.permissions.update', $staff->id), [
                'permission' => [$userPermission->id],
            ])
            ->assertRedirect(route('my-team.permissions.show', $staff->id))
            ->assertSessionHasErrors('permission');

        $this->actingAs($manager)
            ->put(route('my-team.permissions.update', $staff->id), [
                'permission' => [$permission->id, $direct->id],
            ])
            ->assertRedirect(route('my-team.permissions.show', $staff->id))
            ->assertSessionHas('success');

        $this->assertTrue($role->fresh()->hasPermissionTo('personal-role-sample'));
        $this->assertTrue($role->fresh()->hasPermissionTo('personal-role-direct'));
        $this->assertFalse($role->fresh()->hasPermissionTo('user-list'));
        $this->assertTrue($role->fresh()->hasPermissionTo('personal-role-hidden'));
        $this->assertSame(0, DB::table('model_has_permissions')->where('model_id', $staff->id)->count());

        $this->actingAs($manager)
            ->from(route('my-team.permissions.show', $staff->id))
            ->put(route('my-team.permissions.update', $staff->id), [
                'permission' => [$hidden->id],
            ])
            ->assertRedirect(route('my-team.permissions.show', $staff->id))
            ->assertSessionHasErrors('permission');

        $this->actingAs($manager)
            ->put(route('my-team.permissions.update', $staff->id), [])
            ->assertRedirect(route('my-team.permissions.show', $staff->id));

        $this->assertFalse($role->fresh()->hasPermissionTo('personal-role-sample'));
        $this->assertFalse($role->fresh()->hasPermissionTo('personal-role-direct'));
        $this->assertTrue($role->fresh()->hasPermissionTo('personal-role-hidden'));
    }

    public function test_a_different_user_receives_403_on_show_and_update(): void
    {
        $manager = $this->makeUser('manager');
        $other = $this->makeUser('other');
        $staff = $this->makeUser('staff');
        $staff->manger_id = $manager->id;
        $staff->save();
        Role::create(['name' => $staff->username, 'guard_name' => 'web']);
        $permission = Permission::findOrCreate('personal-role-denied', 'web');

        $this->actingAs($other)
            ->get(route('my-team.permissions.show', $staff->id))
            ->assertForbidden();

        $this->actingAs($other)
            ->put(route('my-team.permissions.update', $staff->id), [
                'permission' => [$permission->id],
            ])
            ->assertForbidden();

        $this->assertSame(0, DB::table('role_has_permissions')
            ->where('permission_id', $permission->id)
            ->count());
    }

    public function test_guest_is_sent_to_login_and_a_missing_personal_role_is_404(): void
    {
        $manager = $this->makeUser('manager');
        $staff = $this->makeUser('staff');
        $staff->manger_id = $manager->id;
        $staff->save();

        $this->get(route('my-team.permissions.show', $staff->id))
            ->assertRedirect(route('login'));

        $this->actingAs($manager)
            ->get(route('my-team.permissions.show', $staff->id))
            ->assertNotFound();

        $this->actingAs($manager)
            ->get(route('my-team.permissions.show', 99999999))
            ->assertNotFound();

        $this->actingAs($manager)
            ->put(route('my-team.permissions.update', $staff->id), [
                'permission' => [99999999],
            ])
            ->assertNotFound();
    }

    public function test_unknown_permission_ids_are_rejected_and_do_not_change_the_role(): void
    {
        $manager = $this->makeUser('manager');
        $staff = $this->makeUser('staff');
        $staff->manger_id = $manager->id;
        $staff->save();
        $role = Role::create(['name' => $staff->username, 'guard_name' => 'web']);
        $kept = Permission::findOrCreate('personal-role-kept', 'web');
        $role->givePermissionTo($kept);

        $this->actingAs($manager)
            ->from(route('my-team.permissions.show', $staff->id))
            ->put(route('my-team.permissions.update', $staff->id), [
                'permission' => [99999999],
            ])
            ->assertRedirect(route('my-team.permissions.show', $staff->id))
            ->assertSessionHasErrors('permission.0');

        $this->assertTrue($role->fresh()->hasPermissionTo('personal-role-kept'));
    }

    public function test_updating_the_username_renames_the_personal_role_and_keeps_its_permissions(): void
    {
        $editor = $this->makeUser('editor', ['user-edit']);
        $manager = $this->makeUser('manager');
        $departmentId = $this->makeDepartment();
        $staff = $this->makeUser('staff');
        $role = Role::create(['name' => $staff->username, 'guard_name' => 'web']);
        $permission = Permission::findOrCreate('personal-role-keep', 'web');
        $role->givePermissionTo($permission);
        $staff->forceFill([
            'role_id' => $role->id,
            'manger_id' => $manager->id,
            'department_id' => $departmentId,
        ])->save();
        DB::table('model_has_roles')->insert([
            'role_id' => $role->id,
            'model_type' => User::class,
            'model_id' => $staff->id,
        ]);

        $newUsername = 'renamed_'.$staff->username;

        $this->actingAs($editor)->put(route('users.update', $staff->id), [
            'name' => 'Renamed Person',
            'username' => $newUsername,
            'gender' => 'female',
            'departments' => $departmentId,
            'manger' => $manager->id,
            'email' => $staff->email,
            'status' => 1,
        ])->assertRedirect(route('users.index'));

        $staff->refresh();
        $role->refresh();
        $this->assertSame($newUsername, $staff->username);
        $this->assertSame($newUsername, $role->name);
        $this->assertSame((int) $role->id, (int) $staff->role_id);
        $this->assertTrue($role->hasPermissionTo('personal-role-keep'));
        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => $role->id,
            'model_type' => User::class,
            'model_id' => $staff->id,
        ]);
        $this->assertSame(0, DB::table('model_has_permissions')->where('model_id', $staff->id)->count());
    }

    public function test_username_update_is_rejected_when_another_role_already_uses_that_name(): void
    {
        $editor = $this->makeUser('editor', ['user-edit']);
        $manager = $this->makeUser('manager');
        $departmentId = $this->makeDepartment();
        $staff = $this->makeUser('staff');
        $role = Role::create(['name' => $staff->username, 'guard_name' => 'web']);
        $staff->forceFill([
            'role_id' => $role->id,
            'manger_id' => $manager->id,
            'department_id' => $departmentId,
        ])->save();
        Role::create(['name' => 'taken-username', 'guard_name' => 'web']);

        $this->actingAs($editor)->from(route('users.edit', $staff->id))->put(route('users.update', $staff->id), [
            'name' => $staff->name,
            'username' => 'taken-username',
            'gender' => 'male',
            'departments' => $departmentId,
            'manger' => $manager->id,
            'email' => $staff->email,
            'status' => 1,
        ])->assertRedirect(route('users.edit', $staff->id))
            ->assertSessionHasErrors('username');

        $this->assertSame($staff->username, $staff->fresh()->username);
        $this->assertSame($staff->username, $role->fresh()->name);
    }

    public function test_backfill_command_creates_missing_personal_roles_and_is_idempotent(): void
    {
        $shared = Role::create(['name' => 'shared-department-'.uniqid(), 'guard_name' => 'web']);
        $sharedPermission = Permission::findOrCreate('shared-role-perm-'.uniqid(), 'web');
        $shared->givePermissionTo($sharedPermission);

        $staff = $this->makeUser('legacy');
        $staff->role_id = $shared->id;
        $staff->save();
        DB::table('model_has_roles')->insert([
            'role_id' => $shared->id,
            'model_type' => User::class,
            'model_id' => $staff->id,
        ]);

        $this->artisan('users:backfill-personal-roles')
            ->expectsOutputToContain('Dry run')
            ->assertSuccessful();

        $this->assertNull(Role::query()->where('name', $staff->username)->first());

        $this->artisan('users:backfill-personal-roles', ['--apply' => true])
            ->expectsOutputToContain('Created:')
            ->assertSuccessful();

        $personal = Role::query()->where('name', $staff->username)->where('guard_name', 'web')->first();
        $this->assertNotNull($personal);
        $this->assertSame((int) $personal->id, (int) $staff->fresh()->role_id);
        $this->assertSame(0, $personal->permissions()->count());
        $this->assertTrue($shared->fresh()->hasPermissionTo($sharedPermission->name));
        $this->assertDatabaseHas('model_has_roles', [
            'role_id' => $personal->id,
            'model_type' => User::class,
            'model_id' => $staff->id,
        ]);
        $this->assertDatabaseMissing('model_has_roles', [
            'role_id' => $shared->id,
            'model_type' => User::class,
            'model_id' => $staff->id,
        ]);
        $this->assertSame(0, DB::table('model_has_permissions')->where('model_id', $staff->id)->count());

        $this->artisan('users:backfill-personal-roles', ['--apply' => true])
            ->expectsOutputToContain('Created: 0')
            ->assertSuccessful();

        $this->assertSame(1, Role::query()->where('name', $staff->username)->count());
    }

    public function test_backfill_skips_duplicate_usernames(): void
    {
        $username = 'dup_'.uniqid();
        $first = $this->makeUser('one');
        $second = $this->makeUser('two');
        $first->username = $username;
        $second->username = $username;
        $first->save();
        $second->save();

        $this->artisan('users:backfill-personal-roles', ['--apply' => true])
            ->expectsOutputToContain('Skipped duplicate username '.$username)
            ->assertSuccessful();

        $this->assertNull(Role::query()->where('name', $username)->first());
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function makeUser(string $label, array $permissions = []): User
    {
        $username = $label.'_'.uniqid();
        $user = User::query()->forceCreate([
            'name' => $label,
            'username' => $username,
            'gender' => 'male',
            'email' => $username.'@example.com',
            'password' => Hash::make('password'),
            'status' => 1,
            'login_status' => 0,
        ]);

        if ($permissions !== []) {
            $role = Role::create(['name' => 'actor-'.$username, 'guard_name' => 'web']);
            foreach ($permissions as $permission) {
                $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
            }
            $user->role_id = $role->id;
            $user->save();
            DB::table('model_has_roles')->insert([
                'role_id' => $role->id,
                'model_type' => User::class,
                'model_id' => $user->id,
            ]);
        }

        return $user;
    }

    private function makeDepartment(): int
    {
        return (int) DB::table('departments')->insertGetId([
            'department_name' => 'Dept '.uniqid(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
