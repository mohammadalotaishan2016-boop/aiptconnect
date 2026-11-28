<?php

namespace Modules\Litigation\Tests\Feature;

use Database\Seeders\LitigationPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Modules\Litigation\Tests\LitigationTestCase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * php artisan db:seed (DatabaseSeeder → LitigationPermissionsSeeder) must create every permission that the Litigation
 * controllers and routes check with `permission:` middleware, and give them to the admin and litigation-manager roles.
 * A permission the seeder does not create answers 403 for everyone on a freshly seeded server.
 */
class SeededPermissionsTest extends LitigationTestCase
{
    public function test_the_seeder_creates_every_permission_the_controllers_check(): void
    {
        $checked = $this->checkedPermissions();
        $this->assertContains('litigation-reports-procedure-done', $checked, 'the permission:… parser found nothing');

        $this->seedFromScratch();

        $missing = array_values(array_diff($checked, Permission::pluck('name')->all()));
        $this->assertSame([], $missing, 'Checked by a Litigation controller/route but not created by LitigationPermissionsSeeder');
    }

    public function test_admin_and_litigation_manager_get_the_checked_permissions(): void
    {
        $checked = $this->checkedPermissions();

        $this->seedFromScratch();

        $this->assertSame([], array_values(array_diff($checked, $this->rolePermissions('admin'))));
        // the manager gets everything except the tutorial test page
        $this->assertSame(['litigation-tutorial-test'], array_values(array_diff($checked, $this->rolePermissions('litigation-manager'))));
    }

    public function test_an_admin_can_open_the_opponent_trademarks_page_after_seeding(): void
    {
        $this->seedFromScratch();
        $admin = $this->userWith();
        $admin->assignRole('admin');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->actingAs($admin)->get(route('litigation.opponent-trademarks.index'))->assertOk();
    }

    /** every name used in permission:… middleware by the Litigation controllers and routes */
    private function checkedPermissions(): array
    {
        $files = array_merge(
            glob(base_path('Modules/Litigation/Http/Controllers') . '/*.php'),
            glob(base_path('Modules/Litigation/Routes') . '/*.php'),
        );

        $names = [];
        foreach ($files as $file) {
            preg_match_all('/permission:([A-Za-z0-9._|-]+)/', file_get_contents($file), $matches);
            foreach ($matches[1] as $group) {
                array_push($names, ...explode('|', $group));
            }
        }
        $names = array_values(array_unique($names));
        sort($names);

        return $names;
    }

    /** runs the seeder with no litigation permission in the table, so it has to create each of them */
    private function seedFromScratch(): void
    {
        DB::table('permissions')->where('name', 'like', 'litigation-%')->delete();
        // the seeder runs ALTER TABLE on an empty permissions table, which would commit the test transaction
        Permission::findOrCreate('seeded-permissions-test-placeholder', 'web');

        $this->seed(LitigationPermissionsSeeder::class);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function rolePermissions(string $role): array
    {
        return Role::findByName($role, 'web')->permissions()->pluck('name')->all();
    }
}
