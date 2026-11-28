<?php

namespace Modules\TradeMarks\Tests\Statistics;

use App\Models\User;
use App\Services\TrademarkActionTimelineService;
use App\Services\TrademarkChangeEventGrouper;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Status action dates: one event (and one date) per status change, however many log rows
 * the edit wrote, across the Actions Timeline, the Details editor and the statistics.
 */
class TrademarkStatusDatesTest extends StatisticsTestCase
{
    private const REGISTERED = 2679;
    private const DONE = 2658;

    protected function setUp(): void
    {
        parent::setUp();

        config(['access_control.enabled' => false]);
        foreach ([self::REGISTERED => 'Registered', self::DONE => 'Done'] as $id => $name) {
            $this->insert('methodes', ['id' => $id, '_methode_name' => $name, 'color' => '#000000']);
        }
    }

    /**
     * The three rows one Details save writes for a status change: summary, dedicated
     * (the only one with the action date) and generic.
     *
     * @return array{summary: int, dedicated: int, generic: int}
     */
    private function statusChange(int $ticketId, ?int $from, int $to, string $enteredAt, ?string $effectiveAt = null, int $spreadSeconds = 0): array
    {
        $at = fn (int $s) => date('Y-m-d H:i:s', strtotime($enteredAt) + $s);
        $row = fn (array $values) => $this->insert('trademark_change_logs', array_merge([
            'trademark_id' => $ticketId,
            'old_methode_id' => $from,
            'new_methode_id' => $to,
            'changed_by' => 1,
            'action' => 'updated',
        ], $values));

        return [
            'summary' => $row(['changed_fields' => json_encode(['methode_id']), 'created_at' => $at(0), 'updated_at' => $at(0)]),
            'dedicated' => $row(['field_name' => 'methode_id', 'effective_at' => $effectiveAt, 'created_at' => $at(0), 'updated_at' => $at(0)]),
            'generic' => $row(['change_reason' => 'Updated via edit form', 'created_at' => $at($spreadSeconds), 'updated_at' => $at($spreadSeconds)]),
        ];
    }

    private function timeline(int $ticketId): array
    {
        return app(TrademarkActionTimelineService::class)->buildForTickets([$ticketId])[$ticketId];
    }

    private function statusEvents(int $ticketId): array
    {
        return array_values(array_filter($this->timeline($ticketId), fn ($e) => $e['type'] === 'status_change'));
    }

    private function editor(): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (['trademark-edit', 'trademark-list'] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
        $id = $this->insert('users', [
            'name' => 'Editor', 'username' => 'editor_' . uniqid(), 'email' => uniqid() . '@example.test',
            'gender' => 'male', 'password' => bcrypt('secret'), 'status' => 1, 'login_status' => 0,
        ]);
        $user = User::findOrFail($id);
        $user->givePermissionTo(['trademark-edit', 'trademark-list']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $user->fresh();
    }

    /** A ticket the Details form can be submitted for, unchanged apart from the status dates. */
    private function editableTicket(int $methodeId): int
    {
        $client = $this->insert('clients', ['client_name' => 'Client']);
        $associate = $this->insert('associates', ['associate_name' => 'Associate']);
        $applicant = $this->insert('applicants', ['name' => 'Applicant']);

        return $this->ticket([
            'procedure_id' => self::SEARCH,
            'methode_id' => $methodeId,
            'client_id' => $client,
            'associate_id' => $associate,
            'applicant_id' => $applicant,
            'received_date' => '2025-10-01',
        ]);
    }

    private function submitDetails(User $user, int $ticketId, array $statusDates)
    {
        $t = DB::table('trade_mark_tickets')->find($ticketId);

        return $this->actingAs($user)->patch(route('trademarkstkts.update', $ticketId), [
            'aiptref' => $t->aiptref,
            'clientref' => $t->clientref,
            'Name_TradeMark' => $t->trademark_name,
            'client' => $t->client_id,
            'associate' => $t->associate_id,
            'applicant' => $t->applicant_id,
            'country' => $t->country_id,
            'procedure' => $t->procedure_id,
            'methode' => $t->methode_id,
            'received_date' => $t->received_date,
            'status_dates' => $statusDates,
        ]);
    }

    private function effectiveDates(array $logIds): array
    {
        return DB::table('trademark_change_logs')->whereIn('id', $logIds)->orderBy('id')->pluck('effective_at')
            ->map(fn ($d) => $d === null ? null : substr((string) $d, 0, 10))->all();
    }

    // ------------------------------------------------------------ grouping / timeline

    public function test_the_rows_of_one_save_are_one_timeline_event_dated_by_the_action_date(): void
    {
        $ticket = $this->ticket(['procedure_id' => self::SEARCH]);
        $rows = $this->statusChange($ticket, self::REGISTERED, self::DONE, '2025-11-13 08:03:29', '2025-11-10 00:00:00');

        $events = $this->statusEvents($ticket);

        $this->assertCount(1, $events, 'Before grouping, the action-dated row and the two undated rows showed as two events');
        $this->assertSame('Registered', $events[0]['from']);
        $this->assertSame('Done', $events[0]['to']);
        $this->assertSame('2025-11-10 00:00:00', $events[0]['done_at']);
        $this->assertSame('2025-11-13 08:03:29', $events[0]['entered_at']);
        $this->assertSame($rows['dedicated'], $events[0]['log_id']);
        $this->assertEqualsCanonicalizing(array_values($rows), $events[0]['log_ids']);
    }

    public function test_rows_written_up_to_two_minutes_apart_are_one_event_but_later_changes_are_not(): void
    {
        $ticket = $this->ticket(['procedure_id' => self::SEARCH]);
        $this->statusChange($ticket, self::REGISTERED, self::DONE, '2026-01-05 10:00:59', null, 110);
        $this->statusChange($ticket, self::DONE, self::REGISTERED, '2026-01-05 10:30:00');
        $this->statusChange($ticket, self::REGISTERED, self::DONE, '2026-01-05 10:33:00');

        $events = $this->statusEvents($ticket);

        $this->assertCount(3, $events);
        $this->assertSame(['Done', 'Registered', 'Done'], array_column($events, 'to'), 'Newest first');
        $this->assertSame([3, 3, 3], array_map('count', array_column($events, 'log_ids')));
    }

    public function test_repeating_the_same_change_in_separate_saves_shows_and_counts_each_save(): void
    {
        $ticket = $this->ticket(['procedure_id' => self::SEARCH]);
        $this->statusChange($ticket, self::REGISTERED, self::FILED, '2026-05-04 07:37:00', '2026-04-04 00:00:00');
        $this->statusChange($ticket, self::FILED, self::REGISTERED, '2026-05-04 07:37:36', '2026-04-04 00:00:00');
        $this->statusChange($ticket, self::REGISTERED, self::FILED, '2026-05-04 07:40:51', '2026-04-04 00:00:00');

        $this->assertCount(3, $this->statusEvents($ticket), 'Same user, same Status Date, but three saves');
        $this->assertSame(2, $this->service()->buildSheet('other_procedures', 2026)['row_totals'][4], 'Set to Filed in two separate saves');
    }

    public function test_the_latest_edited_date_wins_when_legacy_rows_disagree(): void
    {
        $ticket = $this->ticket(['procedure_id' => self::SEARCH]);
        $rows = $this->statusChange($ticket, self::REGISTERED, self::DONE, '2026-02-10 09:00:00', '2026-02-01 00:00:00');
        DB::table('trademark_change_logs')->where('id', $rows['generic'])->update(['effective_at' => '2026-02-03 00:00:00', 'updated_at' => '2026-02-11 09:00:00']);

        $events = $this->statusEvents($ticket);

        $this->assertCount(1, $events);
        $this->assertSame('2026-02-03 00:00:00', $events[0]['done_at']);
    }

    public function test_grouper_ignores_rows_without_a_change(): void
    {
        $events = TrademarkChangeEventGrouper::group([
            (object) ['id' => 1, 'trademark_id' => 5, 'field_name' => null, 'old_methode_id' => 3, 'new_methode_id' => 3, 'effective_at' => null, 'changed_by' => 1, 'created_at' => '2026-01-01 00:00:00', 'updated_at' => null],
            (object) ['id' => 2, 'trademark_id' => 5, 'field_name' => null, 'old_methode_id' => null, 'new_methode_id' => null, 'effective_at' => null, 'changed_by' => 1, 'created_at' => '2026-01-01 00:00:00', 'updated_at' => null],
        ], TrademarkChangeEventGrouper::FIELD_STATUS);

        $this->assertSame([], $events);
    }

    // ------------------------------------------------------------ editing

    public function test_editing_a_status_date_updates_every_row_of_the_event_and_audits_once(): void
    {
        $ticket = $this->editableTicket(self::DONE);
        $rows = $this->statusChange($ticket, self::REGISTERED, self::DONE, '2025-11-13 08:03:29');
        $user = $this->editor();

        $response = $this->submitDetails($user, $ticket, [$rows['dedicated'] => '2025-11-02']);

        $response->assertRedirect(route('trademarkstkts.show', $ticket) . '#details');
        $this->assertSame(['2025-11-02', '2025-11-02', '2025-11-02'], $this->effectiveDates(array_values($rows)));
        $this->assertSame(1, DB::table('audit_logs')->where('event', 'status_date_updated')->where('auditable_id', $rows['dedicated'])->count());
        $events = $this->statusEvents($ticket);
        $this->assertCount(1, $events);
        $this->assertSame('2025-11-02 00:00:00', $events[0]['done_at']);
    }

    public function test_editing_through_any_row_of_the_event_reaches_the_whole_event(): void
    {
        $ticket = $this->editableTicket(self::DONE);
        $rows = $this->statusChange($ticket, self::REGISTERED, self::DONE, '2025-11-13 08:03:29');

        $this->submitDetails($this->editor(), $ticket, [$rows['generic'] => '2025-11-04']);

        $this->assertSame(['2025-11-04', '2025-11-04', '2025-11-04'], $this->effectiveDates(array_values($rows)));
    }

    public function test_an_unchanged_date_writes_nothing(): void
    {
        $ticket = $this->editableTicket(self::DONE);
        $rows = $this->statusChange($ticket, self::REGISTERED, self::DONE, '2025-11-13 08:03:29');

        $this->submitDetails($this->editor(), $ticket, [$rows['dedicated'] => '2025-11-13'])->assertRedirect();

        $this->assertSame([null, null, null], $this->effectiveDates(array_values($rows)));
        $this->assertSame(0, DB::table('audit_logs')->where('event', 'status_date_updated')->count());
        $this->assertSame('2025-11-13 08:03:29', $this->statusEvents($ticket)[0]['done_at'], 'The entered time is kept');
    }

    public function test_status_dates_of_another_ticket_or_a_non_status_row_are_rejected(): void
    {
        $ticket = $this->editableTicket(self::DONE);
        $other = $this->ticket(['procedure_id' => self::SEARCH]);
        $foreign = $this->statusChange($other, self::REGISTERED, self::DONE, '2025-11-13 08:03:29');
        $procedureOnly = $this->insert('trademark_change_logs', [
            'trademark_id' => $ticket, 'field_name' => 'procedure_id', 'old_procedure_id' => self::FILING, 'new_procedure_id' => self::SEARCH,
            'changed_by' => 1, 'action' => 'updated', 'created_at' => '2025-11-13 08:03:29', 'updated_at' => '2025-11-13 08:03:29',
        ]);
        $user = $this->editor();

        $this->submitDetails($user, $ticket, [$foreign['dedicated'] => '2025-11-01'])->assertNotFound();
        $this->submitDetails($user, $ticket, [$procedureOnly => '2025-11-01'])->assertNotFound();
        $this->submitDetails($user, $ticket, [$foreign['dedicated'] => 'not-a-date'])->assertSessionHasErrors('status_dates.' . $foreign['dedicated']);
        $this->submitDetails($user, $ticket, [$foreign['dedicated'] => '01/11/2025'])->assertSessionHasErrors('status_dates.' . $foreign['dedicated']);

        $this->assertSame([null, null, null], $this->effectiveDates(array_values($foreign)));
    }

    public function test_one_rejected_status_date_saves_none_of_them(): void
    {
        $ticket = $this->editableTicket(self::DONE);
        $own = $this->statusChange($ticket, self::REGISTERED, self::DONE, '2025-11-13 08:03:29');
        $foreign = $this->statusChange($this->ticket(['procedure_id' => self::SEARCH]), self::REGISTERED, self::DONE, '2025-11-13 08:03:29');

        $this->submitDetails($this->editor(), $ticket, [
            $own['dedicated'] => '2025-11-01',
            $foreign['dedicated'] => '2025-11-01',
        ])->assertNotFound();

        $this->assertSame([null, null, null], $this->effectiveDates(array_values($own)));
        $this->assertSame(0, DB::table('audit_logs')->where('event', 'status_date_updated')->count());
    }

    /** The Details editor lists the timeline's status events that have a destination status. */
    public function test_details_editor_has_one_date_per_status_event(): void
    {
        $ticket = $this->editableTicket(self::DONE);
        $first = $this->statusChange($ticket, self::FILED, self::REGISTERED, '2025-11-10 08:00:00', '2025-11-09 00:00:00');
        $second = $this->statusChange($ticket, self::REGISTERED, self::DONE, '2025-11-13 08:03:29');
        $this->insert('trademark_change_logs', [
            'trademark_id' => $ticket, 'field_name' => 'methode_id', 'old_methode_id' => self::DONE, 'new_methode_id' => null,
            'changed_by' => 1, 'action' => 'updated', 'created_at' => '2025-11-14 08:00:00', 'updated_at' => '2025-11-14 08:00:00',
        ]);

        $editors = app(TrademarkActionTimelineService::class)->editableStatusEvents($this->timeline($ticket));

        $this->assertSame([$first['dedicated'], $second['dedicated']], array_column($editors, 'log_id'), 'Oldest first; the change to no status is not editable');
        $this->assertSame(['2025-11-09 00:00:00', '2025-11-13 08:03:29'], array_column($editors, 'done_at'));
    }

    public function test_empty_status_date_fields_keep_the_current_dates(): void
    {
        $ticket = $this->editableTicket(self::DONE);
        $first = $this->statusChange($ticket, self::FILED, self::REGISTERED, '2025-11-10 08:00:00', '2025-11-09 00:00:00');
        $second = $this->statusChange($ticket, self::REGISTERED, self::DONE, '2025-11-13 08:03:29', '2025-11-12 00:00:00');

        $this->submitDetails($this->editor(), $ticket, [
            $first['dedicated'] => '',
            $second['dedicated'] => '2025-11-01',
        ])->assertSessionHasNoErrors();

        $this->assertSame([null, '2025-11-09', null], $this->effectiveDates(array_values($first)), 'Untouched');
        $this->assertSame(['2025-11-01', '2025-11-01', '2025-11-01'], $this->effectiveDates(array_values($second)));

        $this->submitDetails($this->editor(), $ticket, [$first['dedicated'] => null, $second['dedicated'] => null])->assertSessionHasNoErrors();
        $this->assertSame(['2025-11-01', '2025-11-01', '2025-11-01'], $this->effectiveDates(array_values($second)));
    }

    // ------------------------------------------------------------ statistics: other procedures

    public function test_renewals_and_other_procedures_are_counted_on_each_filed_status_date(): void
    {
        $renewal = $this->ticket(['procedure_id' => self::RENEWAL, 'methode_id' => self::FILED, 'country_id' => self::QA, 'renewal_date' => '2027-01-01']);
        $this->statusChange($renewal, self::REGISTERED, self::FILED, '2026-03-20 08:00:00', '2026-03-05 00:00:00', 110);
        $this->statusChange($renewal, self::FILED, self::DONE, '2026-04-10 08:00:00');
        $this->statusChange($renewal, self::DONE, self::FILED, '2026-05-11 08:00:00');

        $search = $this->ticket(['procedure_id' => self::SEARCH, 'methode_id' => self::FILED, 'country_id' => self::UAE]);
        $this->statusChange($search, null, self::FILED, '2026-05-02 08:00:00');
        $this->statusChange($search, self::FILED, self::REGISTERED, '2026-06-02 08:00:00');

        $filing = $this->ticket(['methode_id' => self::FILED, 'filing_date' => '2026-03-15']);
        $this->statusChange($filing, self::REGISTERED, self::FILED, '2026-07-20 08:00:00');

        $this->statusChange($this->ticket(['procedure_id' => self::RENEWAL, 'approval_status' => 'rejected']), self::REGISTERED, self::FILED, '2026-03-20 08:00:00');
        $this->statusChange($this->ticket(['procedure_id' => self::SEARCH, 'deleted_at' => '2026-06-01 00:00:00']), self::REGISTERED, self::FILED, '2026-03-20 08:00:00');
        $this->statusChange($this->ticket(['procedure_id' => self::SEARCH]), self::FILED, self::FILED, '2026-06-20 08:00:00');

        $book = $this->service()->buildWorkbook(2026);
        foreach ($book as $report) {
            $this->assertReportConsistent($report);
        }

        $this->assertSame(2, $book['renewal']['grand_total'], 'Each change to Filed, however many log rows the save wrote');
        $this->assertSame(1, $this->cell($book['renewal'], 'QA', 3), 'Status Date, not entry date nor Renewal Date');
        $this->assertSame(1, $this->cell($book['renewal'], 'QA', 5), 'Filed again later: counted again');
        $this->assertSame(1, $book['other_procedures']['grand_total'], 'Other statuses are not counted');
        $this->assertSame(1, $this->cell($book['other_procedures'], 'UAE', 5));
        $this->assertSame(1, $this->cell($book['local_filing'], 'KSA', 3), 'A filing is counted on its Filing Date only');
        $this->assertSame(0, $book['local_filing']['row_totals'][7]);
        $this->assertSame(4, $book['general']['grand_total']);

        $this->assertSame(0, $this->service()->buildWorkbook(2025)['renewal']['grand_total']);

        $renewalText = implode(' | ', array_column($book['renewal']['notices'], 'text'));
        $this->assertStringContainsString('Renewal trademarks are counted in the month of the Status Date of their change to "Filed"', $renewalText);
        $this->assertStringNotContainsString('Renewal Date', $renewalText);
        $this->assertStringContainsString('Other-procedure trademarks are counted', implode(' | ', array_column($book['other_procedures']['notices'], 'text')));
    }

    public function test_other_procedures_are_split_by_procedure_and_every_status_named_filed_counts(): void
    {
        $this->insert('methodes', ['id' => 1326, '_methode_name' => ' FILED ', 'color' => '#000000']);
        $this->insert('procedures', ['id' => 923, 'procedure_name' => 'TM - Assignment']);

        $this->statusChange($this->ticket(['procedure_id' => self::SEARCH]), self::REGISTERED, self::FILED, '2026-02-01 08:00:00');
        $this->statusChange($this->ticket(['procedure_id' => 923]), self::REGISTERED, 1326, '2026-02-02 08:00:00');
        $this->statusChange($this->ticket(['procedure_id' => 923]), self::REGISTERED, self::DONE, '2026-02-03 08:00:00');
        $this->ticket();

        $service = $this->service();
        $this->assertSame([923 => 'TM - Assignment', self::SEARCH => 'TM - Search'], $service->proceduresForSheet('other_procedures'));
        $this->assertArrayHasKey(self::FILING, $service->proceduresForSheet('general'));
        $this->assertArrayHasKey(923, $service->proceduresForSheet('general'));
        $this->assertSame([], $service->proceduresForSheet('renewal'));

        $this->assertSame(2, $service->buildSheet('other_procedures', 2026)['row_totals'][2], '"Filed" and " FILED " are both Filed');
        $this->assertSame(1, $service->buildSheet('other_procedures', 2026, 923)['grand_total']);
        $this->assertSame(1, $service->buildSheet('general', 2026, self::SEARCH)['grand_total']);

        $this->expectException(\InvalidArgumentException::class);
        $service->buildSheet('local_filing', 2026, 923);
    }

    public function test_a_procedure_can_be_selected_on_the_other_procedures_page(): void
    {
        $ticket = $this->ticket(['procedure_id' => self::SEARCH]);
        $this->statusChange($ticket, self::REGISTERED, self::FILED, '2026-02-01 08:00:00');

        $user = $this->editor();
        $user->givePermissionTo(Permission::findOrCreate('trademark-statistics-view', 'web'));
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $response = $this->actingAs($user->fresh())
            ->get(route('trademarks.statistics.index', ['sheet' => 'other_procedures', 'year' => 2026, 'procedure' => self::SEARCH]))
            ->assertOk()
            ->assertSee('Other Procedures (all)')
            ->assertSee('TM - Search');
        $this->assertSame(1, $response->viewData('report')['grand_total']);
    }

    public function test_editing_a_status_date_moves_the_change_in_the_statistics(): void
    {
        $ticket = $this->editableTicket(self::FILED);
        $rows = $this->statusChange($ticket, self::REGISTERED, self::FILED, '2026-05-20 08:00:00');

        $this->assertSame(1, $this->service()->buildSheet('other_procedures', 2026)['row_totals'][5]);

        $this->submitDetails($this->editor(), $ticket, [$rows['dedicated'] => '2026-02-14']);

        $report = $this->service()->buildSheet('other_procedures', 2026);
        $this->assertSame(1, $report['row_totals'][2]);
        $this->assertSame(0, $report['row_totals'][5]);
        $this->assertSame(1, $report['grand_total']);
    }

    public function test_status_change_years_and_future_dates(): void
    {
        $ticket = $this->ticket(['procedure_id' => self::SEARCH]);
        $next = (int) date('Y') + 1;
        $this->statusChange($ticket, self::REGISTERED, self::FILED, '2026-10-01 08:00:00', $next . '-12-01 00:00:00');
        $old = $this->ticket(['procedure_id' => self::SEARCH]);
        $this->statusChange($old, self::REGISTERED, self::FILED, '2026-10-01 08:00:00', '2023-04-01 00:00:00');
        $tooFar = $this->ticket(['procedure_id' => self::SEARCH]);
        $this->statusChange($tooFar, self::REGISTERED, self::FILED, '2026-10-01 08:00:00', '2099-12-01 00:00:00');

        $years = $this->service()->availableYears();
        $this->assertContains(2023, $years);
        $this->assertContains($next, $years);
        $this->assertNotContains(2099, $years, 'Years stop at the future-year limit');

        $notices = implode(' | ', array_column($this->service()->buildSheet('other_procedures', $next)['notices'], 'text'));
        $this->assertStringContainsString('1 other-procedure "Filed" Status Date(s) are after today', $notices);
        $this->assertSame(1, $this->service()->buildSheet('other_procedures', 2023, self::SEARCH)['grand_total']);
    }
}
