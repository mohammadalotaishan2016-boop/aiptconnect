<?php

namespace Modules\TradeMarks\Tests\Statistics;

use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Modules\TradeMarks\Services\Statistics\TrademarkStatisticsService;
use Tests\TestCase;

/**
 * Base for the trademark statistics tests.
 *
 * Runs against the schema-only `aipt_testing` database inside a transaction that is
 * rolled back after every test. Foreign keys are disabled for the session so tests can
 * reproduce orphan rows that exist in production (deleted countries, missing procedures).
 */
abstract class StatisticsTestCase extends TestCase
{
    use DatabaseTransactions;

    protected const TODAY = '2026-10-09 10:00:00';

    protected const KSA = 34;
    protected const UAE = 134;
    protected const QA = 200;
    protected const DZ = 59;
    protected const UNMAPPED = 9001;
    protected const MISSING_COUNTRY = 9002;

    protected const FILING = 209;
    protected const RENEWAL = 951;
    protected const RENEWAL_DELETED = 86;
    protected const RENEWAL_LOOKALIKE = 919;
    protected const SEARCH = 300;

    protected const FILED = 7;

    private static array $requiredColumns = [];

    private int $nextTicketId = 1000;

    protected function setUp(): void
    {
        parent::setUp();

        $database = DB::connection()->getDatabaseName();
        if ($database !== 'aipt_testing') {
            $this->fail("Statistics tests must run on aipt_testing, not [{$database}].");
        }
        if (!DB::getSchemaBuilder()->hasTable('trade_mark_tickets')) {
            $this->markTestSkipped('aipt_testing has no trademark schema.');
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        Carbon::setTestNow(Carbon::parse(self::TODAY));
        $this->seedReferenceData();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        parent::tearDown();
    }

    protected function service(): TrademarkStatisticsService
    {
        return new TrademarkStatisticsService();
    }

    private function seedReferenceData(): void
    {
        foreach ([self::KSA => 'SA', self::UAE => 'AE', self::QA => 'QA', self::DZ => 'DZ', self::UNMAPPED => 'CX'] as $id => $code) {
            $this->insert('countries', ['id' => $id, 'country_name' => 'Country ' . $code, 'code' => $code]);
        }

        $this->insert('procedures', ['id' => self::FILING, 'procedure_name' => 'TM - Application']);
        $this->insert('procedures', ['id' => self::RENEWAL, 'procedure_name' => '  tm -  RENEWAL ']);
        $this->insert('procedures', ['id' => self::RENEWAL_DELETED, 'procedure_name' => 'TM - Renewal', 'deleted_at' => '2025-01-01 00:00:00']);
        $this->insert('procedures', ['id' => self::RENEWAL_LOOKALIKE, 'procedure_name' => 'Renewal']);
        $this->insert('procedures', ['id' => self::SEARCH, 'procedure_name' => 'TM - Search']);
        $this->insert('methodes', ['id' => self::FILED, '_methode_name' => 'Filed', 'color' => '#000000']);
    }

    /**
     * Insert a row, filling NOT NULL columns without a default so the fixture only
     * has to state what the test is about.
     */
    protected function insert(string $table, array $values): int
    {
        foreach ($this->requiredColumns($table) as $column => $type) {
            if (!array_key_exists($column, $values)) {
                $values[$column] = preg_match('/int|decimal|float|double/i', $type) ? 0 : '';
            }
        }

        return DB::table($table)->insertGetId($values);
    }

    private function requiredColumns(string $table): array
    {
        return self::$requiredColumns[$table] ??= collect(DB::select(
            "SELECT column_name AS name, data_type AS type FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = ? AND is_nullable = 'NO'
               AND column_default IS NULL AND extra NOT LIKE '%auto_increment%'",
            [$table]
        ))->mapWithKeys(fn ($c) => [$c->name => $c->type])->all();
    }

    /**
     * An approved filing ticket in KSA, filed (and due for renewal) on 15 Mar 2026.
     */
    protected function ticket(array $attributes = []): int
    {
        $id = $attributes['id'] ?? ++$this->nextTicketId;
        $this->nextTicketId = max($this->nextTicketId, $id);

        return $this->insert('trade_mark_tickets', array_merge([
            'id' => $id,
            'TKT_Type' => 'TM',
            'trademark_name' => 'Mark ' . $id,
            'country_id' => self::KSA,
            'procedure_id' => self::FILING,
            'filing_date' => '2026-03-15',
            'renewal_date' => '2026-03-15',
            'approval_status' => 'approved',
            'assigned_to' => null,
            'added_by' => null,
            'created_at' => '2026-03-15 10:00:00',
            'updated_at' => '2026-03-15 10:00:00',
        ], $attributes));
    }

    protected function history(int $ticketId, string $at): void
    {
        $this->insert('trademark_ticket_histories', [
            'related_TKT' => $ticketId,
            'type' => 'note',
            'comment' => 'test',
            'status' => 'open',
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }

    /**
     * A status-change audit row. Pass `dedicated: false` for the generic duplicate row
     * that edits used to write without effective_at / methode IDs.
     */
    protected function statusLog(int $ticketId, string $createdAt, ?string $effectiveAt = null, string $old = '1', string $new = '2', bool $dedicated = true): int
    {
        return $this->insert('trademark_change_logs', [
            'trademark_id' => $ticketId,
            'changed_by' => 1,
            'field_name' => 'methode_id',
            'old_value' => $old,
            'new_value' => $new,
            'old_methode_id' => $dedicated ? (int) $old : null,
            'new_methode_id' => $dedicated ? (int) $new : null,
            'effective_at' => $effectiveAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    /**
     * A change to "Filed" with the given Status Date, entered in the system a few days later.
     */
    protected function filed(int $ticketId, string $statusDate, string $from = '1'): int
    {
        $enteredAt = date('Y-m-d H:i:s', strtotime($statusDate . ' 10:00:00 +3 days'));

        return $this->statusLog($ticketId, $enteredAt, $statusDate . ' 00:00:00', $from, (string) self::FILED);
    }

    protected function cell(array $report, string $label, int $month): int
    {
        return $this->column($report, $label)['months'][$month];
    }

    protected function column(array $report, string $label): array
    {
        foreach ($report['groups'] as $group) {
            foreach ($group['columns'] as $column) {
                if ($column['label'] === $label) {
                    return $column;
                }
            }
        }
        $this->fail("Column [{$label}] not found on sheet [{$report['sheet_key']}].");
    }

    protected function hasColumn(array $report, string $label): bool
    {
        foreach ($report['groups'] as $group) {
            foreach ($group['columns'] as $column) {
                if ($column['label'] === $label) {
                    return true;
                }
            }
        }

        return false;
    }

    protected function groupKeys(array $report): array
    {
        return array_column($report['groups'], 'key');
    }

    /**
     * Every sheet must add up: columns to row totals, row totals to the grand total.
     */
    protected function assertReportConsistent(array $report): void
    {
        $rowTotals = array_fill(1, 12, 0);
        $grand = 0;
        foreach ($report['groups'] as $group) {
            foreach ($group['columns'] as $column) {
                $this->assertSame(array_sum($column['months']), $column['total'], "Column {$column['label']} total");
                foreach ($column['months'] as $m => $n) {
                    $this->assertGreaterThanOrEqual(0, $n);
                    $rowTotals[$m] += $n;
                }
                $grand += $column['total'];
            }
        }
        $this->assertSame($rowTotals, $report['row_totals'], 'Row totals');
        $this->assertSame($grand, $report['grand_total'], 'Grand total');
        $this->assertSame(array_sum($report['row_totals']), $report['grand_total']);
    }
}
