<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Litigation\Database\Seeders\OpponentTrademarkPermissionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * One permission, litigation-cases-delete, controls case deletion: the Delete button on the cases list and on the
 * case edit page (@can) and the route that deletes (CasesController::destroyCase). Before, the button asked for
 * litigation-case-destroy, which no role had, so nobody saw it although admins were allowed to delete.
 *
 * Runs inside a rolled-back transaction (destroyCase moves the case to the trash; every table written here is
 * InnoDB). Never add RefreshDatabase here.
 */
class CaseDeletePermissionTest extends TestCase
{
    private const PAGE_PERMISSIONS = ['litigation-cases-list', 'litigation-cases-edit'];

    private int $caseId;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->caseId = (int) DB::table('li_cases')->insertGetId([
            'aiptref' => 'LI-' . uniqid(), 'title' => 'Case ' . uniqid(), 'department' => 1,
            'next_procedure_date' => '2020-02-01 09:00:00', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        parent::tearDown();
    }

    public function test_with_litigation_cases_delete_the_button_shows_and_the_case_is_deleted(): void
    {
        $this->actingAs($this->userWith([...self::PAGE_PERMISSIONS, 'litigation-cases-delete']));

        $this->assertDeleteButton(true);

        $this->delete(route('litigation.cases.destroy', $this->caseId))->assertRedirect();
        // soft delete: the case stays in li_cases, moved to the trash
        $this->assertNotNull(DB::table('li_cases')->where('id', $this->caseId)->value('deleted_at'));
    }

    public function test_without_it_the_button_is_hidden_and_the_route_says_403(): void
    {
        // also with the old name, which no longer means anything
        $this->actingAs($this->userWith([...self::PAGE_PERMISSIONS, 'litigation-case-destroy']));

        $this->assertDeleteButton(false);

        $this->delete(route('litigation.cases.destroy', $this->caseId))->assertForbidden();
        $this->assertDatabaseHas('li_cases', ['id' => $this->caseId]);
    }

    public function test_the_old_permission_name_is_absent_from_source_and_seeder(): void
    {
        $this->assertSame([], $this->filesUsing('litigation-case-destroy'));

        // start without the row: firstOrCreate never adds a second one, so only an empty table shows
        // whether the seeder still creates the old name
        DB::table('permissions')->where('name', 'litigation-case-destroy')->delete();
        (new OpponentTrademarkPermissionSeeder())->run();
        $this->assertSame(0, DB::table('permissions')->where('name', 'litigation-case-destroy')->count());
    }

    /** The Delete form (route litigation.cases.destroy) on the cases list and on the case edit page. */
    private function assertDeleteButton(bool $shown): void
    {
        $form = 'action="' . route('litigation.cases.destroy', $this->caseId) . '"';

        foreach (['list' => route('litigation.cases.index'), 'edit' => route('litigation.cases.edit', $this->caseId)] as $page => $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $shown
                ? $this->assertStringContainsString($form, $html, "$page page: no Delete button")
                : $this->assertStringNotContainsString($form, $html, "$page page: Delete button shown");
        }
    }

    /** Litigation files (PHP and Blade) that still mention $text, apart from the tests and the migration that removes it. */
    private function filesUsing(string $text): array
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path('Modules/Litigation'), \FilesystemIterator::SKIP_DOTS));
        $found = [];
        foreach ($files as $file) {
            if (str_ends_with($file->getFilename(), '.php') && ! str_contains($file->getPathname(), DIRECTORY_SEPARATOR . 'Tests' . DIRECTORY_SEPARATOR)
                && ! str_ends_with($file->getFilename(), '_remove_litigation_case_destroy_permission.php')
                && str_contains(file_get_contents($file->getPathname()), $text)) {
                $found[] = str_replace(base_path() . DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }

        return $found;
    }

    private function userWith(array $permissions): User
    {
        $key = str_replace('.', '', uniqid('', true));
        $user = User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation Tester', 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => 8, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }

        return $user;
    }
}
