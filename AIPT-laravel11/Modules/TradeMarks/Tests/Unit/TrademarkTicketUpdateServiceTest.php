<?php

namespace Modules\TradeMarks\Tests\Unit;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\TradeMarks\Exceptions\TrademarkUpdateException;
use Modules\TradeMarks\Services\TrademarkStatusDeadlineService;
use Modules\TradeMarks\Services\TrademarkTicketUpdateService;
use Tests\TestCase;

/**
 * Runs in a rolled-back transaction against a test database; never use RefreshDatabase here.
 */
class TrademarkTicketUpdateServiceTest extends TestCase
{
    use DatabaseTransactions;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();

        $database = DB::connection()->getDatabaseName();
        if (!str_contains(strtolower($database), 'test')) {
            $this->fail("These tests only run against a test database; DB_DATABASE is \"{$database}\".");
        }

        $key = str_replace('.', '', uniqid('', true));
        $this->userId = DB::table('users')->insertGetId([
            'name' => 'TM Tester', 'username' => 'tm_' . $key, 'gender' => 'male',
            'email' => 'tm_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_changing_the_trademark_country_updates_its_transactions(): void
    {
        $kuwaitName = 'Kuwait ' . substr(uniqid(), -6);
        $qatarName = 'Qatar ' . substr(uniqid(), -6);
        $kuwait = $this->country($kuwaitName);
        $qatar = $this->country($qatarName);
        $ticketId = $this->ticket('Mark');
        DB::table('trade_mark_tickets')->where('id', $ticketId)->update(['country_id' => $kuwait]);

        $linked = $this->transaction($ticketId, $kuwaitName);
        $otherTicket = $this->ticket('Other');
        $unrelated = $this->transaction($otherTicket, $kuwaitName);

        $this->service()->update(
            $ticketId,
            ['country' => $qatar] + $this->input('Mark'),
            [],
            $this->userId,
            'Tester',
            '127.0.0.1',
            'phpunit'
        );

        $this->assertDatabaseHas('acc_transactions', ['id' => $linked, 'country' => $qatarName]);
        $this->assertDatabaseHas('acc_transactions', ['id' => $unrelated, 'country' => $kuwaitName]);
    }

    public function test_a_verified_trademark_keeps_its_details(): void
    {
        if (!Schema::hasColumn('trade_mark_tickets', 'verified_at')) {
            $this->markTestSkipped('verified_at column is not present.');
        }

        $ticketId = $this->ticket('Before');
        $originalRef = DB::table('trade_mark_tickets')->where('id', $ticketId)->value('aiptref');
        DB::table('trade_mark_tickets')->where('id', $ticketId)->update([
            'verified_at' => now(),
        ]);

        $this->service()->update(
            $ticketId,
            ['aiptref' => 'HACKED'] + $this->input('After'),
            [999999999 => '2026-01-01'],
            $this->userId,
            'Tester',
            '127.0.0.1',
            'phpunit'
        );

        $this->assertDatabaseHas('trade_mark_tickets', [
            'id' => $ticketId,
            'trademark_name' => 'Before',
            'aiptref' => $originalRef,
        ]);
    }

    public function test_a_verified_trademark_still_saves_status_deadline_and_procedure(): void
    {
        if (!Schema::hasColumn('trade_mark_tickets', 'verified_at')) {
            $this->markTestSkipped('verified_at column is not present.');
        }

        [$from, $to] = $this->twoMethodes();
        $procedures = DB::table('procedures')->orderBy('id')->limit(2)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (count($procedures) < 2) {
            $this->markTestSkipped('The test database needs at least two procedures.');
        }

        $ticketId = $this->ticket('Before', $from);
        DB::table('trade_mark_tickets')->where('id', $ticketId)->update([
            'verified_at' => now(),
            'procedure_id' => $procedures[0],
        ]);
        $oldDeadlineId = $this->deadline($ticketId, $from, completed: false);

        $this->service()->update($ticketId, [
            'methode' => $to,
            'procedure' => $procedures[1],
            'status_action_date' => '2026-01-01',
            'status_change_confirmed' => '1',
            'status_deadline_done' => '1',
            'status_deadline_id' => $oldDeadlineId,
            'status_deadline_date' => '2026-02-01',
        ] + $this->input('After'), [], $this->userId, 'Tester', '127.0.0.1', 'phpunit');

        $this->assertDatabaseHas('trade_mark_tickets', [
            'id' => $ticketId,
            'trademark_name' => 'Before',
            'methode_id' => $to,
            'procedure_id' => $procedures[1],
        ]);
        $this->assertDatabaseHas('deadline_dates_messages', ['id' => $oldDeadlineId, 'completed_by' => $this->userId]);
        $this->assertDatabaseHas('deadline_dates_messages', [
            'related_TKT' => $ticketId, 'methode_id' => $to, 'date' => '2026-02-01', 'current_status' => 1,
        ]);
    }

    public function test_update_saves_the_ticket_and_its_history(): void
    {
        $ticketId = $this->ticket('Before');

        $this->service()->update($ticketId, $this->input('After'), [], $this->userId, 'Tester', '127.0.0.1', 'phpunit');

        $this->assertDatabaseHas('trade_mark_tickets', ['id' => $ticketId, 'trademark_name' => 'After']);
        $this->assertDatabaseHas('trademark_ticket_histories', ['related_TKT' => $ticketId, 'comment' => 'updated the trademark']);
    }

    public function test_an_unknown_status_date_log_leaves_nothing_half_saved(): void
    {
        $ticketId = $this->ticket('Before');

        try {
            $this->service()->update($ticketId, $this->input('After'), [999999999 => '2026-01-01'], $this->userId, 'Tester', '127.0.0.1', 'phpunit');
            $this->fail('An unknown status_dates log id should be rejected.');
        } catch (ModelNotFoundException $exception) {
            // expected
        }

        $this->assertDatabaseHas('trade_mark_tickets', ['id' => $ticketId, 'trademark_name' => 'Before']);
        $this->assertDatabaseMissing('trademark_ticket_histories', ['related_TKT' => $ticketId]);
        $this->assertDatabaseMissing('trademark_change_logs', ['trademark_id' => $ticketId]);
    }

    public function test_done_without_confirmation_does_not_change_the_status(): void
    {
        [$from, $to] = $this->twoMethodes();
        $ticketId = $this->ticket('Before', $from);
        $this->deadline($ticketId, $from, completed: true);

        $input = ['methode' => $to, 'status_action_date' => '2026-01-01', 'status_deadline_done' => '1']
            + $this->input('Before');
        $result = $this->service()->update($ticketId, $input, [], $this->userId, 'Tester', '127.0.0.1', 'phpunit');

        $this->assertTrue($result['status_change_not_confirmed']);
        $this->assertDatabaseHas('trade_mark_tickets', ['id' => $ticketId, 'methode_id' => $from]);
        $this->assertDatabaseMissing('trademark_change_logs', ['trademark_id' => $ticketId, 'new_methode_id' => $to]);
        $this->assertDatabaseMissing('deadline_dates_messages', ['related_TKT' => $ticketId, 'methode_id' => $to]);
    }

    public function test_confirmed_change_with_done_completes_the_previous_deadline(): void
    {
        [$from, $to] = $this->twoMethodes();
        $ticketId = $this->ticket('Before', $from);
        $oldDeadlineId = $this->deadline($ticketId, $from, completed: false);

        $input = [
            'methode' => $to,
            'status_action_date' => '2026-01-01',
            'status_change_confirmed' => '1',
            'status_deadline_done' => '1',
            'status_deadline_id' => $oldDeadlineId,
            'status_deadline_date' => '2026-02-01',
        ] + $this->input('Before');
        $this->service()->update($ticketId, $input, [], $this->userId, 'Tester', '127.0.0.1', 'phpunit');

        $this->assertDatabaseHas('trade_mark_tickets', ['id' => $ticketId, 'methode_id' => $to]);
        $this->assertDatabaseHas('deadline_dates_messages', ['id' => $oldDeadlineId, 'completed_by' => $this->userId]);
        $this->assertDatabaseHas('deadline_dates_messages', [
            'related_TKT' => $ticketId, 'methode_id' => $to, 'date' => '2026-02-01', 'current_status' => 1,
        ]);
    }

    public function test_a_failed_deadline_rolls_back_the_ticket(): void
    {
        [$from, $to] = $this->twoMethodes();
        $ticketId = $this->ticket('Before', $from);
        $this->mock(TrademarkStatusDeadlineService::class, function ($mock) {
            $mock->shouldReceive('findForTicketStatus')->andReturn(null);
            $mock->shouldReceive('record')->andThrow(new \RuntimeException('deadline insert failed'));
        });

        $input = ['methode' => $to, 'status_action_date' => '2026-01-01', 'status_change_confirmed' => '1']
            + $this->input('After');
        try {
            $this->service()->update($ticketId, $input, [], $this->userId, 'Tester', '127.0.0.1', 'phpunit');
            $this->fail('A failed status deadline should reject the update.');
        } catch (TrademarkUpdateException $exception) {
            // expected
        }

        $this->assertDatabaseHas('trade_mark_tickets', ['id' => $ticketId, 'trademark_name' => 'Before', 'methode_id' => $from]);
        $this->assertDatabaseMissing('trademark_change_logs', ['trademark_id' => $ticketId]);
        $this->assertDatabaseMissing('trademark_ticket_histories', ['related_TKT' => $ticketId]);
    }

    private function service(): TrademarkTicketUpdateService
    {
        return app(TrademarkTicketUpdateService::class);
    }

    private function ticket(string $name, ?int $methodeId = null): int
    {
        return DB::table('trade_mark_tickets')->insertGetId([
            'TKT_Type' => 1,
            'aiptref' => 'T-UPD-' . uniqid(),
            'trademark_name' => $name,
            'methode_id' => $methodeId,
            'added_by' => $this->userId,
            'assigned_to' => $this->userId,
            'created_at' => now(),
        ]);
    }

    /** @return array{0: int, 1: int} */
    private function twoMethodes(): array
    {
        $ids = DB::table('methodes')->orderBy('id')->limit(2)->pluck('id')->map(fn ($id) => (int) $id)->all();
        if (count($ids) < 2) {
            $this->markTestSkipped('The test database needs at least two methodes.');
        }

        return $ids;
    }

    private function deadline(int $ticketId, int $methodeId, bool $completed): int
    {
        return DB::table('deadline_dates_messages')->insertGetId([
            'predate' => '2025-12-20',
            'date' => '2025-12-22',
            'action_date' => '2025-12-01',
            'current_status' => $completed ? 0 : 1,
            'completed_at' => $completed ? now() : null,
            'completed_by' => $completed ? $this->userId : null,
            'noti_to' => $this->userId,
            'methode_id' => $methodeId,
            'related_TKT' => $ticketId,
            'added_by' => $this->userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function country(string $name): int
    {
        return DB::table('countries')->insertGetId([
            'country_name' => $name,
            'code' => strtoupper(substr($name, 0, 2)) . substr(uniqid(), -4),
            'languages' => 'ar',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function transaction(int $ticketId, string $country): int
    {
        return DB::table('acc_transactions')->insertGetId([
            'type_transactions_id' => 1,
            'department_id' => 1,
            'country' => $country,
            'type' => 'clients',
            'id_type' => 1,
            'procedure' => 'TM - Application',
            'exchangeRate' => '1',
            'related_table' => 'trade_mark_tickets',
            'related_id' => $ticketId,
            'has_bills' => 0,
            'InvoiceNo' => '',
            'created_by' => $this->userId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** Edit-form fields that leave status and procedure unchanged. */
    private function input(string $name): array
    {
        return ['aiptref' => 'T-UPD-1', 'Name_TradeMark' => $name];
    }
}
