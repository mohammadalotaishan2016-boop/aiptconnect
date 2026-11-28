<?php

namespace Modules\Litigation\Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * TeamWatch API (Routes/api.php): order_by / order_dir only accept whitelisted columns and asc/desc.
 * Anything else falls back to the default order (it used to sort by any joined column or answer 500).
 * Each test creates its own trademarks / cases with a unique prefix and filters on it, so the order is known.
 * Runs inside a rolled-back transaction (every table written here is InnoDB). Never add RefreshDatabase here.
 */
class TeamWatchApiSortTest extends TestCase
{
    private const SEARCH = '/api/litigation/teamwatch/trademarks/search';
    private const CASES = '/api/litigation/teamwatch/cases/with-trademarks';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();

        // teamwatch.access lets in department 7 (TeamWatch)
        $this->user = $this->makeUser();
        Sanctum::actingAs($this->user, ['*']);
    }

    protected function tearDown(): void
    {
        while (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    // ---- GET trademarks/search ----

    public function test_search_ignores_an_unknown_column(): void
    {
        [$prefix, $ids] = $this->makeTrademarks();

        $this->assertSame([$ids['B'], $ids['A'], $ids['C']], $this->searchIds($prefix, ['order_by' => 'not_a_column']));
    }

    public function test_search_ignores_a_column_outside_the_list(): void
    {
        [$prefix, $ids] = $this->makeTrademarks();

        // c.code is a real column of a joined table, but it is not returned, so sorting by it is not allowed:
        // the column falls back to created_at, the valid direction (asc) is kept
        $this->assertSame([$ids['C'], $ids['A'], $ids['B']], $this->searchIds($prefix, ['order_by' => 'c.code', 'order_dir' => 'asc']));
    }

    public function test_search_ignores_an_invalid_direction(): void
    {
        [$prefix, $ids] = $this->makeTrademarks();

        $this->assertSame([$ids['C'], $ids['B'], $ids['A']], $this->searchIds($prefix, ['order_by' => 'tm.trademark_name', 'order_dir' => 'sideways']));
    }

    public function test_search_still_sorts_by_an_allowed_column(): void
    {
        [$prefix, $ids] = $this->makeTrademarks();

        $this->assertSame([$ids['A'], $ids['B'], $ids['C']], $this->searchIds($prefix, ['order_by' => 'tm.trademark_name', 'order_dir' => 'asc']));
    }

    // ---- GET cases/with-trademarks ----

    public function test_cases_ignore_an_unknown_column_and_direction(): void
    {
        [$prefix, $caseIds] = $this->makeCasesWithTrademarks();

        $response = $this->getJson(self::CASES . '?' . http_build_query([
            'case_aiptref' => $prefix, 'order_by' => 'not_a_column', 'order_dir' => 'sideways',
        ]));

        $response->assertOk()->assertJson(['success' => true]);
        $this->assertEqualsCanonicalizing(array_values($caseIds), collect($response->json('data'))->pluck('case_id')->all());
    }

    public function test_cases_still_sort_by_an_allowed_column(): void
    {
        [$prefix, $caseIds] = $this->makeCasesWithTrademarks();

        foreach (['asc' => [$caseIds['A'], $caseIds['B']], 'desc' => [$caseIds['B'], $caseIds['A']]] as $dir => $expected) {
            $response = $this->getJson(self::CASES . '?' . http_build_query([
                'case_aiptref' => $prefix, 'order_by' => 'lc.aiptref', 'order_dir' => $dir,
            ]));

            $response->assertOk();
            $this->assertSame($expected, collect($response->json('data'))->pluck('case_id')->all());
        }
    }

    // ---- helpers ----

    /** ids of the search results for this test's trademarks, in the order the API returns them */
    private function searchIds(string $prefix, array $params): array
    {
        $response = $this->getJson(self::SEARCH . '?' . http_build_query(['q' => $prefix] + $params));
        $response->assertOk()->assertJson(['success' => true]);

        return collect($response->json('data'))->pluck('id')->all();
    }

    /**
     * Three trademarks linked to one case. Name order A, B, C; creation order C (oldest), A, B (newest),
     * so the default order (created_at desc) is B, A, C.
     */
    private function makeTrademarks(): array
    {
        $prefix = 'SortTest' . uniqid();
        $caseId = $this->makeCase('LI-' . uniqid());
        $ids = [];
        foreach (['C' => 3, 'A' => 2, 'B' => 1] as $letter => $daysAgo) {
            $ids[$letter] = $this->makeTrademark("$prefix $letter", now()->subDays($daysAgo));
            $this->link($caseId, $ids[$letter]);
        }

        return [$prefix, $ids];
    }

    /** two cases (aiptref ...-A and ...-B), each with one linked trademark */
    private function makeCasesWithTrademarks(): array
    {
        $prefix = 'SORTCASE' . uniqid();
        $caseIds = [];
        foreach (['A', 'B'] as $letter) {
            $caseIds[$letter] = $this->makeCase("$prefix-$letter");
            $this->link($caseIds[$letter], $this->makeTrademark("$prefix mark $letter", now()));
        }

        return [$prefix, $caseIds];
    }

    private function makeTrademark(string $name, $createdAt): int
    {
        return (int) DB::table('trade_mark_tickets')->insertGetId([
            'TKT_Type' => 1, 'aiptref' => 'TM-' . uniqid(), 'trademark_name' => $name,
            'assigned_to' => null, 'created_at' => $createdAt, 'updated_at' => $createdAt,
        ]);
    }

    private function makeCase(string $aiptref): int
    {
        return (int) DB::table('li_cases')->insertGetId([
            'aiptref' => $aiptref, 'title' => 'Case ' . uniqid(), 'department' => 2, 'status' => 'Open',
            'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** li_cases_ids type 2 = trademark */
    private function link(int $caseId, int $trademarkId): void
    {
        DB::table('li_cases_ids')->insert([
            'case_id' => $caseId, 'id_tkt' => $trademarkId, 'type' => 2, 'created_at' => now(),
        ]);
    }

    private function makeUser(): User
    {
        $key = str_replace('.', '', uniqid('', true));

        return User::find(DB::table('users')->insertGetId([
            'name' => 'TeamWatch Tester', 'username' => 'tw_' . $key, 'gender' => 'male',
            'email' => 'tw_' . $key . '@example.test', 'password' => bcrypt('secret'),
            'role_id' => 13, 'department_id' => 7, 'status' => 1, 'login_status' => 0,
            'created_at' => now(), 'updated_at' => now(),
        ]));
    }
}
