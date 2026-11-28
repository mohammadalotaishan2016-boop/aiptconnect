<?php

namespace Modules\Patent\Tests\Unit;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Modules\Patent\Services\ApplicationChangeService;
use Modules\Patent\Services\PatentNotificationService;
use Tests\TestCase;

/**
 * ApplicationChangeService read methods used by ApplicationChangeController: application lookup,
 * filter options, top applications, single / recent changes, version comparison.
 * Everything runs inside a transaction that is rolled back.
 */
class ApplicationChangeServiceTest extends TestCase
{
    private const MISSING_ID = 999999999;

    private ApplicationChangeService $service;

    private User $user;

    private int $applicationId;

    private int $otherApplicationId;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['pt_application_changes', 'pt_patent_tkts', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} missing — the testing DB needs the Patent schema.");
            }
        }

        DB::beginTransaction();
        $this->service = new ApplicationChangeService(Mockery::mock(PatentNotificationService::class));

        $this->user = User::find(DB::table('users')->insertGetId([
            'name' => 'Changer', 'username' => 'changer_' . uniqid(), 'gender' => 'male',
            'email' => 'changer_' . uniqid() . '@example.test', 'password' => bcrypt('secret'),
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]));
        $this->applicationId = $this->patent('Change test', 'CHG-1');
        $this->otherApplicationId = $this->patent('Other application', 'CHG-2');
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    public function test_find_application_returns_the_patent_or_null(): void
    {
        $this->assertSame('CHG-1', $this->service->findApplication($this->applicationId)->aipt_ref);
        $this->assertNull($this->service->findApplication(self::MISSING_ID));
    }

    public function test_filter_options_list_sections_and_types_of_one_application(): void
    {
        $this->change($this->applicationId, ['section' => 'main_application', 'change_type' => 'update']);
        $this->change($this->applicationId, ['section' => 'country_details', 'change_type' => 'status_change']);
        $this->change($this->applicationId, ['section' => 'main_application', 'change_type' => 'update']);
        $this->change($this->applicationId, ['section' => null, 'change_type' => 'create']);
        $this->change($this->otherApplicationId, ['section' => 'clients', 'change_type' => 'delete']);

        $options = $this->service->getFilterOptions($this->applicationId);

        // distinct, without empty values, sorted
        $this->assertSame(['country_details', 'main_application'], $options['sections']->values()->all());
        $this->assertSame(['create', 'status_change', 'update'], $options['changeTypes']->values()->all());
    }

    public function test_top_applications_add_title_and_ref_and_keep_the_order(): void
    {
        $top = $this->service->getTopApplications(collect([$this->applicationId => 5, self::MISSING_ID => 2]));

        $this->assertSame([
            ['id' => $this->applicationId, 'title' => 'Change test', 'aipt_ref' => 'CHG-1', 'change_count' => 5],
            ['id' => self::MISSING_ID, 'title' => 'N/A', 'aipt_ref' => 'N/A', 'change_count' => 2],
        ], $top->all());
    }

    public function test_find_change_loads_the_user(): void
    {
        $changeId = $this->change($this->applicationId);

        $change = $this->service->findChange($changeId);

        $this->assertTrue($change->relationLoaded('user'));
        $this->assertSame($this->user->id, $change->user->id);
    }

    public function test_find_change_fails_for_a_missing_change(): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->service->findChange(self::MISSING_ID);
    }

    public function test_recent_changes_are_newest_first_and_limited(): void
    {
        $this->change($this->applicationId, ['changed_at' => '2099-01-01 10:00:00']);
        $newest = $this->change($this->applicationId, ['changed_at' => '2099-01-03 10:00:00']);
        $middle = $this->change($this->applicationId, ['changed_at' => '2099-01-02 10:00:00']);
        $otherApp = $this->change($this->otherApplicationId, ['changed_at' => '2099-01-04 10:00:00']);

        $this->assertSame([$newest, $middle], $this->service->getRecentChanges(2, $this->applicationId)->pluck('id')->all());
        // Without an application: every application
        $this->assertSame([$otherApp], $this->service->getRecentChanges(1)->pluck('id')->all());
    }

    public function test_compare_versions_reports_first_and_last_value_per_field(): void
    {
        $this->change($this->applicationId, ['field_name' => 'application_status', 'old_value' => 'Pending', 'new_value' => 'Filed', 'changed_at' => '2026-01-05 10:00:00']);
        $this->change($this->applicationId, ['field_name' => 'application_title', 'old_value' => 'A', 'new_value' => 'B', 'changed_at' => '2026-01-10 10:00:00']);
        $this->change($this->applicationId, ['field_name' => 'application_status', 'old_value' => 'Filed', 'new_value' => 'Active', 'changed_at' => '2026-01-20 10:00:00']);
        // Outside the period / another application
        $this->change($this->applicationId, ['field_name' => 'application_status', 'old_value' => 'Active', 'new_value' => 'Closed', 'changed_at' => '2026-03-01 10:00:00']);
        $this->change($this->otherApplicationId, ['field_name' => 'application_status', 'old_value' => 'X', 'new_value' => 'Y', 'changed_at' => '2026-01-15 10:00:00']);

        $comparison = $this->service->compareVersions(
            $this->applicationId,
            Carbon::parse('2026-01-01 00:00:00'),
            Carbon::parse('2026-01-31 23:59:59')
        );

        $this->assertSame(['application_status', 'application_title'], array_keys($comparison));

        $status = $comparison['application_status'];
        $this->assertSame('Pending', $status['initial_value']);
        $this->assertSame('Active', $status['final_value']);
        $this->assertSame(2, $status['change_count']);
        $this->assertSame($this->user->username, $status['changes'][0]['changed_by']);

        $this->assertSame(1, $comparison['application_title']['change_count']);
    }

    private function patent(string $title, string $aiptRef): int
    {
        return (int) DB::table('pt_patent_tkts')->insertGetId([
            'application_title' => $title, 'aipt_ref' => $aiptRef, 'application_status' => 'Active', 'route' => 'PCT',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function change(int $applicationId, array $attributes = []): int
    {
        return (int) DB::table('pt_application_changes')->insertGetId(array_merge([
            'application_id' => $applicationId,
            'application_type' => 'pt_patent_tkts',
            'change_type' => 'update',
            'section' => 'main_application',
            'severity' => 'medium',
            'is_system_change' => 0,
            'changed_by' => $this->user->id,
            'changed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
