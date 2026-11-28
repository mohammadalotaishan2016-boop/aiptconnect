<?php

namespace Modules\Patent\Tests\Unit;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Services\PatentNotificationReadService;
use Tests\TestCase;

/**
 * PatentNotificationReadService: event lookup, opening an event, read receipts grouped by role.
 * Everything runs inside a transaction that is rolled back.
 */
class PatentNotificationReadServiceTest extends TestCase
{
    private const MISSING_ID = 999999999;

    private PatentNotificationReadService $service;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['pt_patent_notification_events', 'pt_patent_notification_reads', 'users'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("{$table} missing — the testing DB needs the Patent schema.");
            }
        }

        DB::beginTransaction();
        $this->service = new PatentNotificationReadService();
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    public function test_find_event_returns_the_event_or_null(): void
    {
        $eventId = $this->event('Status changed', '/patents/applications/1/edit');

        $this->assertSame('Status changed', $this->service->findEvent($eventId)->title);
        $this->assertNull($this->service->findEvent(self::MISSING_ID));
    }

    public function test_open_event_records_the_read_and_returns_the_url(): void
    {
        $user = $this->user('Opener');
        $eventId = $this->event('Deadline soon', '/patents/deadlines');

        $this->assertSame('/patents/deadlines', $this->service->openEvent($eventId, $user));
        $this->assertDatabaseHas('pt_patent_notification_reads', [
            'event_id' => $eventId, 'user_id' => $user->id, 'user_name' => 'Opener',
        ]);
    }

    public function test_open_event_returns_null_for_a_missing_event(): void
    {
        $this->assertNull($this->service->openEvent(self::MISSING_ID, $this->user('Opener')));
    }

    public function test_reads_by_event_are_grouped_by_role_in_read_order(): void
    {
        $first = $this->event('First', '/a');
        $second = $this->event('Second', '/b');
        $notAsked = $this->event('Not asked', '/c');

        $this->read($first, 1, 'Mona', 'PT Manager', '2026-10-01 10:00:00');
        $this->read($first, 2, 'Ali', 'PT Manager', '2026-10-01 09:00:00');
        $this->read($first, 3, 'Sara', null, '2026-10-01 11:00:00');
        $this->read($second, 4, 'Omar', 'Accountant', '2026-10-02 08:00:00');
        $this->read($notAsked, 5, 'Hidden', 'PT Manager', '2026-10-02 08:00:00');

        $reads = $this->service->getReadsByEventGroupedByRole(collect([$first, $second]));

        $this->assertEqualsCanonicalizing([$first, $second], array_keys($reads));
        $this->assertSame(['Ali', 'Mona'], $reads[$first]['PT Manager']->pluck('user_name')->all());
        // No role → grouped under "User"
        $this->assertSame(['Sara'], $reads[$first][__('User')]->pluck('user_name')->all());
        $this->assertSame(['Omar'], $reads[$second]['Accountant']->pluck('user_name')->all());
    }

    public function test_reads_by_event_is_empty_without_events(): void
    {
        $this->assertSame([], $this->service->getReadsByEventGroupedByRole(collect()));
    }

    public function test_reads_by_event_skips_events_nobody_read(): void
    {
        $unread = $this->event('Unread', '/u');

        $this->assertSame([], $this->service->getReadsByEventGroupedByRole(collect([$unread])));
    }

    private function event(string $title, string $url): int
    {
        return (int) DB::table('pt_patent_notification_events')->insertGetId([
            'type' => 'update', 'application_type' => 'pt_patent_tkts', 'title' => $title,
            'message' => $title . ' message', 'url' => $url, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function read(int $eventId, int $userId, string $name, ?string $role, string $readAt): void
    {
        DB::table('pt_patent_notification_reads')->insert([
            'event_id' => $eventId, 'user_id' => $userId, 'user_name' => $name, 'user_role' => $role,
            'read_at' => $readAt, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function user(string $name): User
    {
        return User::find(DB::table('users')->insertGetId([
            'name' => $name, 'username' => 'notif_' . uniqid(), 'gender' => 'male',
            'email' => 'notif_' . uniqid() . '@example.test', 'password' => bcrypt('secret'),
            'status' => 1, 'login_status' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]));
    }
}
