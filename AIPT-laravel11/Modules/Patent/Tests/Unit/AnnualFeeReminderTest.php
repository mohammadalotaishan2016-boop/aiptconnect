<?php

namespace Modules\Patent\Tests\Unit;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Services\AnnualFeeManagementService;
use Modules\Patent\Services\AnnualFeeReminderService;
use Modules\Patent\Services\PatentNotificationReadService;
use Modules\Patent\Services\PatentNotificationService;
use Tests\TestCase;

/**
 * Annual fee reminders: stage detection, digest notifications, once-only logging, and the
 * notification pages. Everything runs inside a transaction that is rolled back.
 */
class AnnualFeeReminderTest extends TestCase
{
    private const TODAY = '2026-09-27';

    private const CALENDAR_TIERS = [
        'enabled' => true, 'period_unit' => 'months', 'count_from' => 'due_date',
        'period_calculation' => 'calendar_months_inclusive',
        'tiers' => [
            ['from' => 1, 'to' => 3, 'type' => 'multiplier', 'value' => 1, 'label' => 'Standard'],
            ['from' => 4, 'to' => 6, 'type' => 'multiplier', 'value' => 2, 'label' => 'First penalty'],
            ['from' => 7, 'to' => null, 'type' => 'multiplier', 'value' => 3, 'label' => 'Final penalty'],
        ],
    ];

    private int $countryId;

    private int $patentId;

    private int $detailId;

    /** @var int[] */
    private array $mine = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse(self::TODAY . ' 08:05:00'));

        foreach (['pt_patent_tkts', 'pt_country_details_tkts', 'pt_official_fee_rules', 'pt_annual_fee_deadlines', 'pt_countries',
            'pt_annual_fee_reminder_logs', 'pt_patent_notification_events', 'pt_patent_notification_reads', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} missing — the testing DB needs the Patent schema.");
            }
        }

        DB::beginTransaction();
        $this->countryId = (int) DB::table('pt_countries')->insertGetId(['name' => 'Reminderland', 'code' => 'RL']);
        $this->patentId = (int) DB::table('pt_patent_tkts')->insertGetId([
            'application_title' => 'Reminder test', 'aipt_ref' => 'REM-P', 'application_status' => 'Active', 'route' => 'PCT',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->detailId = (int) DB::table('pt_country_details_tkts')->insertGetId([
            'table_id' => $this->patentId, 'table_type' => 'pt_patent_tkts', 'country_id' => $this->countryId,
            'client_ref' => '', 'aipt_ref' => 'REM-1', 'filing_no' => 'RL/2023/1', 'filing_date' => '2023-12-21', 'route' => 'PCT',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        foreach (['corporate' => 800, 'individual' => 400] as $type => $fee) {
            DB::table('pt_official_fee_rules')->insert([
                'country_id' => $this->countryId, 'applicant_type' => $type, 'fee_year' => 3, 'due_date_month' => 1,
                'due_date_rules' => json_encode(['version' => 2, 'base_date' => 'filing_date']),
                'penalty_rules' => json_encode(self::CALENDAR_TIERS), 'official_fee' => $fee, 'currency' => 'SAR',
                'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function deadline(array $attrs = []): int
    {
        $id = (int) DB::table('pt_annual_fee_deadlines')->insertGetId(array_merge([
            'patent_id' => $this->patentId, 'country_id' => $this->countryId, 'country_detail_id' => $this->detailId,
            'fee_year' => 3, 'due_date' => '2027-01-21', 'official_fee' => 400, 'service_fee' => 0, 'late_fees' => 0,
            'base_fee_amount' => 0, 'total_amount_due' => 400, 'amount_usd' => 0, 'currency' => 'SAR', 'status' => 'pending',
            'created_at' => now(), 'updated_at' => now(),
        ], $attrs));
        $this->mine[] = $id;

        return $id;
    }

    private function dueIn(int $days, array $attrs = []): int
    {
        return $this->deadline(array_merge(['due_date' => Carbon::parse(self::TODAY)->addDays((int) $days)->toDateString()], $attrs));
    }

    private function reminders(): AnnualFeeReminderService
    {
        return app(AnnualFeeReminderService::class);
    }

    /** @return array<int, string[]> deadline id => stages pending on $date (fixture fees only) */
    private function stagesOn(?string $date = null): array
    {
        $out = [];
        foreach ($this->reminders()->pending($date ? Carbon::parse($date) : null) as $stage => $items) {
            foreach ($items as $item) {
                if (in_array($item['deadline_id'], $this->mine, true)) {
                    $out[$item['deadline_id']][] = $stage;
                }
            }
        }
        ksort($out);

        return $out;
    }

    private function send(?string $date = null, bool $dryRun = false): array
    {
        return $this->reminders()->send($date ? Carbon::parse($date) : null, $dryRun);
    }

    private function events(): \Illuminate\Support\Collection
    {
        return DB::table('pt_patent_notification_events')->where('type', 'annual_fee_reminder')->orderBy('id')->get()
            ->filter(fn ($e) => array_intersect(array_column(json_decode($e->metadata, true)['items'], 'deadline_id'), $this->mine))
            ->values();
    }

    private function logs(int $deadlineId): array
    {
        return DB::table('pt_annual_fee_reminder_logs')->where('deadline_id', $deadlineId)->orderBy('id')
            ->get()->map(fn ($r) => $r->stage . '@' . substr($r->reference_date, 0, 10))->all();
    }

    // ------------------------------------------------------------------ stage detection

    public function test_each_fee_is_placed_in_the_most_urgent_window_it_has_reached(): void
    {
        $far = $this->dueIn(91);
        $d90 = $this->dueIn(90);
        $d31 = $this->dueIn(31);
        $d30 = $this->dueIn(30);
        $d8 = $this->dueIn(8);
        $d7 = $this->dueIn(7);
        $d1 = $this->dueIn(1);
        $today = $this->dueIn(0);
        $late = $this->dueIn(-1);

        $this->assertSame([
            $d90 => ['due_90'], $d31 => ['due_90'], $d30 => ['due_30'], $d8 => ['due_30'],
            $d7 => ['due_7'], $d1 => ['due_7'], $today => ['due_today'], $late => ['overdue'],
        ], $this->stagesOn());
        $this->assertArrayNotHasKey($far, $this->stagesOn());
    }

    public function test_only_open_fees_are_reminded(): void
    {
        $pending = $this->dueIn(5);
        $overdue = $this->dueIn(-3, ['status' => 'overdue']);
        $partial = $this->dueIn(5, ['status' => 'partially_paid']);
        foreach (['paid', 'paid_by_third_party', 'waived', 'cancelled'] as $status) {
            $this->dueIn(5, ['status' => $status]);
        }
        $this->dueIn(5, ['is_closed' => 1]);

        $this->assertSame([$pending, $overdue, $partial], array_keys($this->stagesOn()));
    }

    public function test_grace_period_stages(): void
    {
        $farGrace = $this->dueIn(-10, ['grace_period_end' => Carbon::parse(self::TODAY)->addDays(20)->toDateString()]);
        $ending = $this->dueIn(-10, ['grace_period_end' => Carbon::parse(self::TODAY)->addDays(7)->toDateString()]);
        $endsToday = $this->dueIn(-10, ['grace_period_end' => self::TODAY]);
        $expired = $this->dueIn(-10, ['grace_period_end' => Carbon::parse(self::TODAY)->subDay()->toDateString()]);
        $bogus = $this->dueIn(-10, ['grace_period_end' => Carbon::parse(self::TODAY)->subDays(30)->toDateString()]);

        $stages = $this->stagesOn();
        $this->assertSame('overdue', $stages[$farGrace][0]);
        $this->assertSame('grace_ending', $stages[$ending][0]);
        $this->assertSame('grace_ending', $stages[$endsToday][0]);
        $this->assertSame('grace_expired', $stages[$expired][0]);
        $this->assertSame('overdue', $stages[$bogus][0], 'a grace end before the due date is ignored');
    }

    public function test_penalty_rising_warning_uses_the_rule_schedule(): void
    {
        // Due 2026-07-21, calendar months: tier 2 (×2 → +400) starts 2026-10-01, 4 days after today.
        $id = $this->deadline(['due_date' => '2026-07-21']);

        $pending = $this->reminders()->pending();
        $this->assertSame(['penalty_rising', 'overdue'], $this->stagesOn()[$id], 'most urgent first');

        $item = collect($pending['penalty_rising'])->firstWhere('deadline_id', $id);
        $this->assertSame('2026-10-01', $item['reference_date']);
        $this->assertSame(400.0, $item['next_penalty']);
        $this->assertSame(0.0, $item['penalty']);

        $this->assertSame(['overdue'], $this->stagesOn('2026-09-23')[$id], '8 days before the tier: outside the 7-day window');
    }

    public function test_reference_falls_back_to_patent_ref_then_filing_number_then_fee_id(): void
    {
        $bare = (int) DB::table('pt_patent_tkts')->insertGetId([
            'application_title' => 'No ref', 'application_status' => 'Active', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $patentRef = $this->dueIn(5, ['country_detail_id' => null]);
        $filingNo = $this->dueIn(5, ['patent_id' => $bare, 'country_detail_id' => null, 'filing_no' => " \nFN-77\n"]);
        $nothing = $this->dueIn(5, ['patent_id' => $bare, 'country_detail_id' => null]);

        $refs = collect($this->reminders()->pending()['due_7'])->pluck('ref', 'deadline_id');
        $this->assertSame('REM-P', $refs[$patentRef]);
        $this->assertSame('FN-77', $refs[$filingNo]);
        $this->assertSame('#' . $nothing, $refs[$nothing]);
    }

    public function test_windows_follow_config(): void
    {
        config(['patent.annual_fee_reminders.days_before' => [14, 60, 0, -5, 60]]);
        $a = $this->dueIn(60);
        $b = $this->dueIn(14);
        $c = $this->dueIn(3);
        $this->dueIn(61);

        $this->assertSame([60, 14], $this->reminders()->windows());
        $this->assertSame([$a => ['due_60'], $b => ['due_14'], $c => ['due_14']], $this->stagesOn());
    }

    // ------------------------------------------------------------------ sending

    public function test_one_digest_per_stage_with_logs_metadata_and_links(): void
    {
        $a = $this->dueIn(20);
        $b = $this->dueIn(25);
        $solo = $this->dueIn(-2);

        $result = $this->send();

        $this->assertSame(0, $result['errors']);
        $events = $this->events();
        $this->assertCount(2, $events);

        $due30 = $events->first(fn ($e) => json_decode($e->metadata, true)['stage'] === 'due_30');
        $meta = json_decode($due30->metadata, true);
        $this->assertSame('Annual fees due within 30 days (2)', $due30->title);
        $this->assertSame([$a, $b], array_column($meta['items'], 'deadline_id'));
        $this->assertSame('REM-1', $meta['items'][0]['ref']);
        $this->assertSame('RL/2023/1', $meta['items'][0]['filing_no']);
        $this->assertStringContainsString('REM-1 — Reminderland (year 3) due ' . Carbon::parse(self::TODAY)->addDays(20)->toDateString(), $due30->message);
        $this->assertSame(Carbon::parse(self::TODAY)->addDays(20)->toDateString(), $due30->deadline_date);
        $this->assertSame('pt_annual_fee_deadlines', $due30->application_type);
        $this->assertNull($due30->actor_id);
        $this->assertStringContainsString('/annual-fees-management/list?', $due30->url);
        $this->assertStringContainsString('due_date_from=' . Carbon::parse(self::TODAY)->addDays(20)->toDateString(), $due30->url);
        $this->assertStringContainsString('due_date_to=' . Carbon::parse(self::TODAY)->addDays(25)->toDateString(), $due30->url);

        $overdue = $events->first(fn ($e) => json_decode($e->metadata, true)['stage'] === 'overdue');
        $this->assertSame('/patents/annual-fees-management/' . $solo, $overdue->url, 'a single fee links to its page, host-relative');
        $this->assertStringStartsWith('/patents/annual-fees-management/list?', $due30->url);
        $this->assertStringContainsString('2 days late', $overdue->message);

        $this->assertSame(['due_30@' . Carbon::parse(self::TODAY)->addDays(20)->toDateString()], $this->logs($a));
        $this->assertSame(
            [$due30->id],
            DB::table('pt_annual_fee_reminder_logs')->where('deadline_id', $a)->pluck('event_id')->map(fn ($v) => (int) $v)->all()
        );
    }

    public function test_a_stage_is_sent_only_once(): void
    {
        $this->dueIn(20);
        $this->send();
        $second = $this->send();

        $this->assertSame(0, $second['notifications']);
        $this->assertCount(1, $this->events());
    }

    public function test_a_fee_moves_through_the_windows_over_time(): void
    {
        $id = $this->deadline(['due_date' => '2027-01-21']);
        $timeline = [];
        foreach (['2026-10-20', '2026-10-23', '2026-11-30', '2026-12-22', '2027-01-10', '2027-01-14', '2027-01-15', '2027-01-21', '2027-01-22', '2027-01-25'] as $day) {
            Carbon::setTestNow(Carbon::parse($day . ' 08:05:00'));
            $this->send($day);
            $timeline[$day] = $this->logs($id);
        }

        $this->assertSame([], $timeline['2026-10-20']);
        $this->assertSame(['due_90@2027-01-21'], $timeline['2026-10-23']);
        $this->assertSame(['due_90@2027-01-21'], $timeline['2026-11-30']);
        $this->assertSame(['due_90@2027-01-21', 'due_30@2027-01-21'], $timeline['2026-12-22']);
        $this->assertSame(['due_90@2027-01-21', 'due_30@2027-01-21', 'due_7@2027-01-21'], $timeline['2027-01-14']);
        $this->assertSame(['due_90@2027-01-21', 'due_30@2027-01-21', 'due_7@2027-01-21', 'due_today@2027-01-21'], $timeline['2027-01-21']);
        $this->assertSame(
            ['due_90@2027-01-21', 'due_30@2027-01-21', 'due_7@2027-01-21', 'due_today@2027-01-21', 'overdue@2027-01-21'],
            $timeline['2027-01-25']
        );
        $this->assertCount(5, $this->events(), 'five notifications for the whole life of the fee');
    }

    public function test_a_late_created_fee_skips_windows_it_never_reached(): void
    {
        $id = $this->dueIn(5);
        $this->send();
        Carbon::setTestNow(Carbon::parse('2026-09-30 08:05:00'));
        $this->send('2026-09-30');

        $this->assertSame(['due_7@2026-10-02'], $this->logs($id));
    }

    public function test_a_changed_due_date_re_arms_the_stage(): void
    {
        $id = $this->dueIn(20);
        $this->send();
        DB::table('pt_annual_fee_deadlines')->where('id', $id)->update(['due_date' => '2026-10-27']);
        $this->send();

        $this->assertSame(['due_30@2026-10-17', 'due_30@2026-10-27'], $this->logs($id));
    }

    public function test_paying_a_fee_stops_further_reminders(): void
    {
        $id = $this->dueIn(20);
        $this->send();
        DB::table('pt_annual_fee_deadlines')->where('id', $id)->update(['status' => 'paid']);
        Carbon::setTestNow(Carbon::parse('2026-10-12 08:05:00'));
        $this->send('2026-10-12');

        $this->assertSame(['due_30@2026-10-17'], $this->logs($id));
    }

    public function test_long_digests_are_truncated_in_the_text_but_complete_in_metadata(): void
    {
        config(['patent.annual_fee_reminders.message_items' => 3]);
        foreach (range(10, 14) as $d) {
            $this->dueIn($d);
        }

        $this->send();
        $event = $this->events()->first();

        $this->assertSame('Annual fees due within 30 days (5)', $event->title);
        $this->assertSame(3, substr_count($event->message, 'REM-1 —'));
        $this->assertStringEndsWith('and 2 more', $event->message);
        $this->assertCount(5, json_decode($event->metadata, true)['items']);
    }

    public function test_penalty_rising_message(): void
    {
        $this->deadline(['due_date' => '2026-07-21']);
        $this->send();

        $rising = $this->events()->first(fn ($e) => json_decode($e->metadata, true)['stage'] === 'penalty_rising');
        $this->assertStringContainsString('penalty rises to 400.00 SAR on 2026-10-01', $rising->message);
        $this->assertSame('2026-10-01', $rising->deadline_date);
    }

    public function test_dry_run_posts_nothing(): void
    {
        $this->dueIn(20);
        $result = $this->send(null, true);

        $this->assertGreaterThanOrEqual(1, $result['stages']['due_30'] ?? 0);
        $this->assertCount(0, $this->events());
        $this->assertSame([], $this->logs($this->mine[0]));
    }

    public function test_a_failed_notification_rolls_back_its_logs_and_other_stages_continue(): void
    {
        $upcoming = $this->dueIn(20);
        $late = $this->dueIn(-2);

        $notifications = new class(app(PatentNotificationReadService::class)) extends PatentNotificationService {
            public function createEvent(...$args): ?int
            {
                return ($args['metadata']['stage'] ?? null) === 'overdue' ? null : parent::createEvent(...$args);
            }
        };
        $service = new AnnualFeeReminderService(app(AnnualFeeManagementService::class), $notifications);

        $result = $service->send(Carbon::parse(self::TODAY));

        $this->assertSame(1, $result['errors']);
        $this->assertSame([], $this->logs($late), 'retried on the next run');
        $this->assertSame(['due_30@2026-10-17'], $this->logs($upcoming));
    }

    // ------------------------------------------------------------------ command & schedule

    public function test_command_sends_and_reports(): void
    {
        $this->dueIn(20);

        $this->assertSame(0, Artisan::call('patent:annual-fees:send-reminders', ['--date' => self::TODAY]));
        $this->assertStringContainsString('due_30', Artisan::output());
        $this->assertCount(1, $this->events());

        $this->assertSame(0, Artisan::call('patent:annual-fees:send-reminders', ['--date' => self::TODAY, '--dry-run' => true]));
        $this->assertStringNotContainsString('due_30', Artisan::output(), 'nothing left to send');
    }

    public function test_command_rejects_a_bad_date_and_honours_the_switch(): void
    {
        $this->assertSame(2, Artisan::call('patent:annual-fees:send-reminders', ['--date' => '27/09/2026']));

        config(['patent.annual_fee_reminders.enabled' => false]);
        $this->dueIn(20);
        $this->assertSame(0, Artisan::call('patent:annual-fees:send-reminders'));
        $this->assertStringContainsString('disabled', Artisan::output());
        $this->assertCount(0, $this->events());
    }

    public function test_command_is_scheduled_every_morning(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command ?? '', 'patent:annual-fees:send-reminders'));

        $this->assertCount(1, $events);
        $this->assertSame('5 8 * * *', $events->first()->expression);
    }

    // ------------------------------------------------------------------ pages

    public function test_reminder_shows_as_unread_in_the_feed_and_details_list_every_fee(): void
    {
        $user = $this->user();
        $a = $this->dueIn(20);
        $this->dueIn(-2, ['grace_period_end' => Carbon::parse(self::TODAY)->addDays(3)->toDateString()]);
        $before = app(PatentNotificationReadService::class)->getUnreadCount($user->id);

        $this->send();
        app(PatentNotificationReadService::class)->clearUnreadCache($user->id);
        $this->assertSame($before + 2, app(PatentNotificationReadService::class)->getUnreadCount($user->id));

        $index = $this->actingAs($user)->withSession(['patent_locale' => 'en'])->get(route('patent.notifications.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Annual fee reminder', $index);
        $this->assertStringContainsString('Annual fees due within 30 days (1)', $index);
        $this->assertStringContainsString('Annual fees: grace period ending soon (1)', $index);

        $event = $this->events()->first(fn ($e) => json_decode($e->metadata, true)['stage'] === 'due_30');
        $this->assertStringContainsString(route('patent.notifications.show', $event->id), $index, 'details link for every user');

        $show = $this->actingAs($user)->withSession(['patent_locale' => 'en'])->get(route('patent.notifications.show', $event->id))->assertOk()->getContent();
        $this->assertStringContainsString('id="annualFeeReminderItems"', $show);
        $this->assertStringContainsString('RL/2023/1', $show);
        $this->assertStringContainsString(route('patent.annual-fees-management.show', $a), $show);
        $this->assertStringContainsString('Open annual fees', $show);

        $this->actingAs($user)->withSession(['patent_locale' => 'en'])->get(route('patent.notifications.open', $event->id))
            ->assertRedirect(route('patent.annual-fees-management.show', $a));
    }

    public function test_reminder_text_follows_the_viewer_locale(): void
    {
        $this->dueIn(20);
        $this->send();
        $event = $this->events()->first();
        $this->assertSame('Annual fees due within 30 days (1)', $event->title, 'stored in the console locale');

        $user = $this->user();
        $index = $this->actingAs($user)->withSession(['patent_locale' => 'ar'])->get(route('patent.notifications.index'))->assertOk()->getContent();
        $this->assertStringContainsString('رسوم سنوية مستحقة خلال 30 يوماً (1)', $index);
        $this->assertStringContainsString('تذكير بالرسوم السنوية', $index);
        $this->assertStringContainsString('REM-1 — Reminderland (السنة 3) مستحقة 2026-10-17', $index);

        $show = $this->actingAs($user)->withSession(['patent_locale' => 'ar'])->get(route('patent.notifications.show', $event->id))->assertOk()->getContent();
        $this->assertStringContainsString('فتح الرسوم السنوية', $show);

        $this->assertNull($this->reminders()->presentation((object) ['type' => 'update', 'metadata' => null]));
        $this->assertNull($this->reminders()->presentation((object) ['type' => 'annual_fee_reminder', 'metadata' => '{broken']));
    }

    public function test_the_list_link_filters_to_the_digest_range(): void
    {
        $this->dueIn(20);
        $this->dueIn(25);
        $this->dueIn(40);
        $this->send();
        $event = $this->events()->first(fn ($e) => json_decode($e->metadata, true)['stage'] === 'due_30');

        $html = $this->actingAs($this->user())->withSession(['patent_locale' => 'en'])->get($event->url)->assertOk()->getContent();
        $this->assertStringContainsString(Carbon::parse(self::TODAY)->addDays(20)->format('Y-m-d'), $html);
    }

    private function user(): User
    {
        $user = new User();
        $user->id = (int) DB::table('users')->insertGetId([
            'name' => 'Reminder Tester', 'username' => 'rem_' . uniqid(), 'gender' => 'male',
            'email' => 'rem_' . uniqid() . '@example.test', 'password' => bcrypt('secret'),
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $user->exists = true;

        return $user;
    }
}
