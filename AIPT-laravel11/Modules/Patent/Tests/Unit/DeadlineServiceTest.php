<?php

namespace Modules\Patent\Tests\Unit;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery;
use Mockery\MockInterface;
use Modules\Patent\Services\DeadlineService;
use Modules\Patent\Services\PatentNotificationService;
use Tests\TestCase;

/**
 * DeadlineService: open deadlines with computed dates, filters, and marking a deadline done
 * (history row + notification). The notification service is mocked.
 * Everything runs inside a transaction that is rolled back.
 *
 * tableRows() (deadlines/ajax) is not covered: it reads columns pt_patent_tkts may not have (P-15).
 */
class DeadlineServiceTest extends TestCase
{
    private const TODAY = '2026-01-21';

    private DeadlineService $service;

    /** @var PatentNotificationService&MockInterface */
    private $notifications;

    private User $user;

    private string $aiptRef;

    private int $countryId;

    private int $otherCountryId;

    private int $methodId;

    private int $detailId;

    private int $otherDetailId;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['pt_method_deadline_fks', 'pt_country_details_tkts', 'pt_patent_tkts', 'pt_countries', 'pt_methodes',
            'pt_country_deadlines', 'pt_histories', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} missing — the testing DB needs the Patent schema.");
            }
        }

        Carbon::setTestNow(Carbon::parse(self::TODAY . ' 00:00:00'));
        DB::beginTransaction();

        $this->notifications = Mockery::mock(PatentNotificationService::class);
        $this->service = new DeadlineService($this->notifications);

        $this->user = User::find(DB::table('users')->insertGetId([
            'name' => 'Deadline Tester', 'username' => 'dl_' . uniqid(), 'gender' => 'male',
            'email' => 'dl_' . uniqid() . '@example.test', 'password' => bcrypt('secret'),
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]));

        $this->countryId = (int) DB::table('pt_countries')->insertGetId(['name' => 'Deadlineland', 'code' => 'DX']);
        $this->otherCountryId = (int) DB::table('pt_countries')->insertGetId(['name' => 'Otherland', 'code' => 'OX']);
        $this->methodId = $this->method('Examination DL');

        // Deadline rules: 30 days in Deadlineland, 60 days in Otherland
        DB::table('pt_country_deadlines')->insert([
            ['country_id' => $this->countryId, 'methode_id' => $this->methodId, 'deadline_value' => '30 days'],
            ['country_id' => $this->otherCountryId, 'methode_id' => $this->methodId, 'deadline_value' => '60 days'],
        ]);

        // A unique ref keeps the results apart from other rows in the testing DB
        $this->aiptRef = 'DL-' . uniqid();
        $patentId = (int) DB::table('pt_patent_tkts')->insertGetId([
            'application_title' => 'Deadline test', 'aipt_ref' => $this->aiptRef, 'application_status' => 'Active',
            'route' => 'PCT', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->detailId = $this->countryDetail($patentId, $this->countryId);
        $this->otherDetailId = $this->countryDetail($patentId, $this->otherCountryId);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_open_deadlines_compute_the_deadline_date(): void
    {
        $fromRule = $this->deadline(['date' => '2026-01-01']);
        $manual = $this->deadline(['date' => '2026-01-01', 'deadline_add' => '2026-03-15']);
        $this->deadline(['date' => '2026-01-01', 'is_done' => 1]); // done → hidden
        $this->deadline(['date' => null]);                         // no date → skipped

        $results = collect($this->service->openDeadlines(['aipt_ref' => $this->aiptRef]))->keyBy('id_methode');

        $this->assertCount(2, $results);

        // filing date + 30 days from the country rule
        $this->assertSame($this->detailId, (int) $results[$fromRule]['id']);
        $this->assertSame('2026-01-01', $results[$fromRule]['filing_date']);
        $this->assertSame('30 days', $results[$fromRule]['deadline_value']);
        $this->assertSame('2026-01-31', $results[$fromRule]['deadline_date']);
        $this->assertSame(10, $results[$fromRule]['remaining_days']);
        $this->assertSame('Deadlineland', $results[$fromRule]['country']);
        $this->assertSame('Examination DL', $results[$fromRule]['method']);

        // the manual date wins over the rule
        $this->assertSame('2026-03-15', $results[$manual]['deadline_date']);
    }

    public function test_open_deadlines_filter_by_country_and_method(): void
    {
        $this->deadline(['date' => '2026-01-01']);
        $this->deadline(['date' => '2026-01-01', 'table_id' => $this->otherDetailId, 'country_id' => $this->otherCountryId]);

        $results = $this->service->openDeadlines(['aipt_ref' => $this->aiptRef, 'country_id' => $this->otherCountryId]);

        $this->assertCount(1, $results);
        $this->assertSame('Otherland', $results[0]['country']);
        $this->assertSame('60 days', $results[0]['deadline_value']);
        $this->assertSame('2026-03-02', $results[0]['deadline_date']);

        $otherMethod = $this->method('Other DL');
        $this->assertSame([], $this->service->openDeadlines(['aipt_ref' => $this->aiptRef, 'method_id' => $otherMethod]));
    }

    public function test_open_deadlines_skip_methods_without_a_country_rule(): void
    {
        $this->deadline(['date' => '2026-01-01', 'method_id' => $this->method('No rule DL')]);

        $this->assertSame([], $this->service->openDeadlines(['aipt_ref' => $this->aiptRef]));
    }

    public function test_mark_done_writes_history_and_notifies(): void
    {
        $id = $this->deadline(['date' => '2026-01-01']);
        $comment = 'Marked as done: Examination DL Deadlineland';

        $this->notifications->shouldReceive('notifyFromHistory')
            ->once()
            ->with($this->detailId, 'pt_country_details_tkts', 'deadline done', $comment);

        $this->assertSame($comment, $this->service->markDone($id, true, $this->user));

        $this->assertDatabaseHas('pt_method_deadline_fks', ['id' => $id, 'is_done' => 1, 'done_by' => $this->user->id]);
        $this->assertDatabaseHas('pt_histories', [
            'type' => 'deadline done', 'comment' => $comment, 'table_id' => $this->detailId,
            'table_type' => 'pt_country_details_tkts', 'added_by' => $this->user->id,
        ]);
        // A done deadline is no longer listed
        $this->assertSame([], $this->service->openDeadlines(['aipt_ref' => $this->aiptRef]));
    }

    public function test_mark_done_can_be_undone(): void
    {
        $id = $this->deadline(['date' => '2026-01-01', 'is_done' => 1]);
        $comment = 'Unmarked done: Examination DL Deadlineland';

        $this->notifications->shouldReceive('notifyFromHistory')
            ->once()
            ->with($this->detailId, 'pt_country_details_tkts', 'deadline done', $comment);

        $this->assertSame($comment, $this->service->markDone($id, false, $this->user));

        $this->assertDatabaseHas('pt_method_deadline_fks', ['id' => $id, 'is_done' => 0]);
        $this->assertCount(1, $this->service->openDeadlines(['aipt_ref' => $this->aiptRef]));
    }

    public function test_filter_options_list_countries_and_methods(): void
    {
        $options = $this->service->filterOptions();

        $this->assertTrue($options['countries']->contains('id', $this->countryId));
        $this->assertTrue($options['methods']->contains('id', $this->methodId));
    }

    private function method(string $name): int
    {
        return (int) DB::table('pt_methodes')->insertGetId([
            'methode_name' => $name, 'table_type' => 'pt_patent_tkts', 'has_deadline' => 1,
        ]);
    }

    private function countryDetail(int $patentId, int $countryId): int
    {
        return (int) DB::table('pt_country_details_tkts')->insertGetId([
            'table_id' => $patentId, 'table_type' => 'pt_patent_tkts', 'country_id' => $countryId,
            'client_ref' => '', 'aipt_ref' => $this->aiptRef, 'filing_no' => 'DL/' . $countryId, 'filing_date' => '2026-01-01',
            'route' => 'PCT', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function deadline(array $attributes): int
    {
        return (int) DB::table('pt_method_deadline_fks')->insertGetId(array_merge([
            'table_id' => $this->detailId,
            'table_type' => 'pt_country_details_tkts',
            'method_id' => $this->methodId,
            'country_id' => $this->countryId,
            'date_type' => 'manual',
            'is_done' => 0,
            'added_by' => $this->user->id,
            'created_at' => now(),
            'updated_at' => now(),
        ], $attributes));
    }
}
