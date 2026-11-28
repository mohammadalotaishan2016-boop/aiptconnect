<?php

namespace Modules\Litigation\Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Base class for Litigation feature tests.
 *
 * - Every test runs inside a transaction that is rolled back (never use RefreshDatabase:
 *   the schema comes from database/schema/mysql-schema.sql, see .github/workflows/litigation-tests.yml).
 * - Refuses to run unless the database name contains "test", so a misconfigured env can't touch real data.
 * - public_path() and the working directory point to a temporary folder, and the public disk is faked,
 *   so controllers that write uploads (logos, documents) never touch the real public/ folder.
 */
abstract class LitigationTestCase extends TestCase
{
    use DatabaseTransactions;

    protected string $sandbox;

    private string $originalCwd;

    protected function setUp(): void
    {
        parent::setUp();

        $database = DB::connection()->getDatabaseName();
        if (!str_contains(strtolower($database), 'test')) {
            $this->fail("Litigation tests only run against a test database; DB_DATABASE is \"{$database}\".");
        }

        $this->sandbox = sys_get_temp_dir() . '/litigation-tests-' . uniqid();
        File::ensureDirectoryExists($this->sandbox . '/public');
        $this->app->usePublicPath($this->sandbox . '/public');
        $this->originalCwd = getcwd();
        chdir($this->sandbox);
        Storage::fake('public');
        Storage::fake('local');

        config(['access_control.enabled' => false]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    protected function tearDown(): void
    {
        chdir($this->originalCwd);
        File::deleteDirectory($this->sandbox);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        parent::tearDown();
    }

    /**
     * A litigation attorney holding exactly the given permissions.
     */
    protected function userWith(string ...$permissions): User
    {
        return $this->userInDepartment(config('litigation.attorney_department_id'), ...$permissions);
    }

    protected function userInDepartment(?int $departmentId, string ...$permissions): User
    {
        $key = str_replace('.', '', uniqid('', true));

        $user = User::find(DB::table('users')->insertGetId([
            'name' => 'Litigation Tester ' . $key, 'username' => 'li_' . $key, 'gender' => 'male',
            'email' => 'li_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'department_id' => $departmentId, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));

        foreach ($permissions as $permission) {
            $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user;
    }
}
