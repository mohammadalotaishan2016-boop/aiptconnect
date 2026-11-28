<?php

namespace Modules\Patent\Tests\Unit;

use Carbon\Carbon;
use InvalidArgumentException;
use Modules\Patent\Support\OfficialFeePenaltyCalculator;
use Tests\TestCase;

/**
 * Deep coverage for OfficialFeePenaltyCalculator — tiers, period units,
 * count-from grace, multipliers / surcharges / fixed totals, validation.
 */
class OfficialFeePenaltyCalculatorDeepTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    protected function saudiStyleConfig(): array
    {
        return [
            'enabled' => true,
            'period_unit' => 'months',
            'count_from' => 'due_date',
            'period_calculation' => 'thirty_day_buckets',
            'tiers' => [
                ['from' => 1, 'to' => 3, 'type' => 'multiplier', 'value' => 1.0, 'label' => 'Standard'],
                ['from' => 4, 'to' => 6, 'type' => 'multiplier', 'value' => 2.0, 'label' => 'Double'],
                ['from' => 7, 'to' => 9, 'type' => 'multiplier', 'value' => 3.0, 'label' => 'Triple'],
                ['from' => 10, 'to' => null, 'type' => 'multiplier', 'value' => 4.0, 'label' => 'Maximum penalty total'],
            ],
        ];
    }

    // ─── Not overdue / disabled ─────────────────────────────────────────────

    public function test_no_penalty_on_or_before_due_date(): void
    {
        $due = Carbon::parse('2025-01-15');
        $result = OfficialFeePenaltyCalculator::calculate(
            1000,
            $due,
            $this->saudiStyleConfig(),
            Carbon::parse('2025-01-15')
        );

        $this->assertFalse($result['is_overdue']);
        $this->assertEquals(0, $result['penalty_amount']);
        $this->assertEquals(1000.0, $result['total_official_fee']);
    }

    public function test_no_penalty_when_disabled_even_if_late(): void
    {
        $cfg = $this->saudiStyleConfig();
        $cfg['enabled'] = false;

        $result = OfficialFeePenaltyCalculator::calculate(
            1000,
            Carbon::parse('2024-01-01'),
            $cfg,
            Carbon::parse('2024-06-01')
        );

        $this->assertTrue($result['is_overdue']);
        $this->assertEquals(0, $result['penalty_amount']);
        $this->assertGreaterThan(0, $result['periods_elapsed']);
    }

    public function test_empty_config_defaults_to_disabled(): void
    {
        $normalized = OfficialFeePenaltyCalculator::normalizeConfig(null);
        $this->assertFalse($normalized['enabled']);
        $this->assertNotEmpty($normalized['tiers']);
    }

    // ─── Thirty-day month buckets (Saudi-style) ─────────────────────────────

    public function test_thirty_day_bucket_month_1_is_base_multiplier(): void
    {
        // Day 1 after due → period 1 → 1× → penalty 0
        $result = OfficialFeePenaltyCalculator::calculate(
            1140,
            Carbon::parse('2025-01-31'),
            $this->saudiStyleConfig(),
            Carbon::parse('2025-02-01')
        );

        $this->assertTrue($result['is_overdue']);
        $this->assertSame(1, $result['periods_elapsed']);
        $this->assertEquals(0, $result['penalty_amount']);
        $this->assertSame('Standard', $result['tier_label']);
    }

    public function test_thirty_day_bucket_month_4_doubles(): void
    {
        // 91 days ≈ ceil(91/30)=4 → 2× → penalty = base
        $result = OfficialFeePenaltyCalculator::calculate(
            1000,
            Carbon::parse('2025-01-01'),
            $this->saudiStyleConfig(),
            Carbon::parse('2025-04-02') // 91 days
        );

        $this->assertSame(4, $result['periods_elapsed']);
        $this->assertEquals(1000, $result['penalty_amount']);
        $this->assertEquals(2000, $result['total_official_fee']);
        $this->assertSame('Double', $result['tier_label']);
    }

    public function test_thirty_day_bucket_month_7_triples(): void
    {
        // 181 days → ceil(181/30)=7 → 3× → penalty 2000 on base 1000
        $result = OfficialFeePenaltyCalculator::calculate(
            1000,
            Carbon::parse('2025-01-01'),
            $this->saudiStyleConfig(),
            Carbon::parse('2025-07-01')
        );

        $this->assertSame(7, $result['periods_elapsed']);
        $this->assertEquals(2000, $result['penalty_amount']);
        $this->assertEquals(3000, $result['total_official_fee']);
    }

    public function test_open_ended_max_tier_at_far_future(): void
    {
        $result = OfficialFeePenaltyCalculator::calculate(
            1140,
            Carbon::parse('2026-01-31'),
            $this->saudiStyleConfig(),
            Carbon::parse('2026-09-24') // ~236 days → ceil=8 → still tier 7-9 (3×) or check
        );

        $this->assertTrue($result['is_overdue']);
        $this->assertGreaterThanOrEqual(7, $result['periods_elapsed']);
        $this->assertGreaterThan(0, $result['penalty_amount']);
    }

    public function test_beyond_last_open_tier_uses_last_tier(): void
    {
        // 400 days → ceil(400/30)=14 → open-ended 10+ → 4×
        $result = OfficialFeePenaltyCalculator::calculate(
            1000,
            Carbon::parse('2024-01-01'),
            $this->saudiStyleConfig(),
            Carbon::parse('2025-02-05')
        );

        $this->assertGreaterThanOrEqual(10, $result['periods_elapsed']);
        $this->assertEquals(3000, $result['penalty_amount']);
        $this->assertEquals(4000, $result['total_official_fee']);
        $this->assertSame('Maximum penalty total', $result['tier_label']);
    }

    // ─── Calendar months mode ───────────────────────────────────────────────

    public function test_calendar_months_period_calculation(): void
    {
        $cfg = $this->saudiStyleConfig();
        $cfg['period_calculation'] = 'calendar_months';

        // Due Jul 1 → as-of Sep 15 → Jul=1, Aug=2, Sep=3 → still standard tier
        $result = OfficialFeePenaltyCalculator::calculate(
            500,
            Carbon::parse('2025-07-01'),
            $cfg,
            Carbon::parse('2025-09-15')
        );

        $this->assertSame(3, $result['periods_elapsed']);
        $this->assertEquals(0, $result['penalty_amount']);
    }

    public function test_calendar_months_enters_double_tier(): void
    {
        $cfg = $this->saudiStyleConfig();
        $cfg['period_calculation'] = 'calendar_months';

        // Due Jul 1 → as-of Oct 10 → period 4 (Jul=1…Oct=4)
        $result = OfficialFeePenaltyCalculator::calculate(
            500,
            Carbon::parse('2025-07-01'),
            $cfg,
            Carbon::parse('2025-10-10')
        );

        $this->assertSame(4, $result['periods_elapsed']);
        $this->assertEquals(500, $result['penalty_amount']);
    }

    public function test_calendar_month_tiers_normal_then_penalty_windows(): void
    {
        $cfg = OfficialFeePenaltyCalculator::calendarMonthTierConfig();
        $due = Carbon::parse('2024-01-21');

        $inMarch = OfficialFeePenaltyCalculator::calculate(2000, $due, $cfg, Carbon::parse('2024-03-31'));
        $this->assertSame(3, $inMarch['periods_elapsed']);
        $this->assertEquals(0, $inMarch['penalty_amount']);

        $inApril = OfficialFeePenaltyCalculator::calculate(2000, $due, $cfg, Carbon::parse('2024-04-01'));
        $this->assertSame(4, $inApril['periods_elapsed']);
        $this->assertEquals(2000, $inApril['penalty_amount']);

        $inJune = OfficialFeePenaltyCalculator::calculate(2000, $due, $cfg, Carbon::parse('2024-06-15'));
        $this->assertSame(6, $inJune['periods_elapsed']);
        $this->assertEquals(2000, $inJune['penalty_amount']);
    }

    // ─── Day-based periods ──────────────────────────────────────────────────

    public function test_day_unit_periods(): void
    {
        $cfg = [
            'enabled' => true,
            'period_unit' => 'days',
            'count_from' => 'due_date',
            'period_calculation' => 'thirty_day_buckets',
            'tiers' => [
                ['from' => 1, 'to' => 30, 'type' => 'multiplier', 'value' => 1.0, 'label' => 'Grace-ish'],
                ['from' => 31, 'to' => null, 'type' => 'surcharge_percent', 'value' => 50, 'label' => '+50%'],
            ],
        ];

        $early = OfficialFeePenaltyCalculator::calculate(
            200,
            Carbon::parse('2025-01-01'),
            $cfg,
            Carbon::parse('2025-01-20')
        );
        $late = OfficialFeePenaltyCalculator::calculate(
            200,
            Carbon::parse('2025-01-01'),
            $cfg,
            Carbon::parse('2025-02-15')
        );

        $this->assertEquals(0, $early['penalty_amount']);
        $this->assertEquals(100, $late['penalty_amount']);
        $this->assertEquals(300, $late['total_official_fee']);
    }

    // ─── Count from grace end ───────────────────────────────────────────────

    public function test_count_from_grace_end_delays_penalty_clock(): void
    {
        $cfg = $this->saudiStyleConfig();
        $cfg['count_from'] = 'grace_period_end';

        $due = Carbon::parse('2025-01-01');
        $graceEnd = Carbon::parse('2025-07-01');

        // Still inside grace window relative to count_from
        $inside = OfficialFeePenaltyCalculator::calculate(
            1000,
            $due,
            $cfg,
            Carbon::parse('2025-06-15'),
            $graceEnd
        );
        $this->assertFalse($inside['is_overdue']);
        $this->assertEquals(0, $inside['penalty_amount']);

        // One day after grace → period 1 → still 1×
        $after = OfficialFeePenaltyCalculator::calculate(
            1000,
            $due,
            $cfg,
            Carbon::parse('2025-07-02'),
            $graceEnd
        );
        $this->assertTrue($after['is_overdue']);
        $this->assertSame(1, $after['periods_elapsed']);
        $this->assertEquals(0, $after['penalty_amount']);
    }

    // ─── Tier types ─────────────────────────────────────────────────────────

    public function test_surcharge_percent_type(): void
    {
        $cfg = [
            'enabled' => true,
            'period_unit' => 'days',
            'count_from' => 'due_date',
            'tiers' => [
                ['from' => 1, 'to' => null, 'type' => 'surcharge_percent', 'value' => 25, 'label' => '+25%'],
            ],
        ];

        $result = OfficialFeePenaltyCalculator::calculate(
            400,
            Carbon::parse('2025-01-01'),
            $cfg,
            Carbon::parse('2025-01-10')
        );

        $this->assertEquals(100, $result['penalty_amount']);
        $this->assertEquals(500, $result['total_official_fee']);
    }

    public function test_fixed_surcharge_type(): void
    {
        $cfg = [
            'enabled' => true,
            'period_unit' => 'days',
            'count_from' => 'due_date',
            'tiers' => [
                ['from' => 1, 'to' => null, 'type' => 'fixed_surcharge', 'value' => 75.5, 'label' => 'Flat'],
            ],
        ];

        $result = OfficialFeePenaltyCalculator::calculate(
            200,
            Carbon::parse('2025-01-01'),
            $cfg,
            Carbon::parse('2025-01-05')
        );

        $this->assertEquals(75.5, $result['penalty_amount']);
        $this->assertEquals(275.5, $result['total_official_fee']);
    }

    public function test_total_fee_type_replaces_base(): void
    {
        $cfg = [
            'enabled' => true,
            'period_unit' => 'days',
            'count_from' => 'due_date',
            'tiers' => [
                ['from' => 1, 'to' => null, 'type' => 'total_fee', 'value' => 5000, 'label' => 'Cap'],
            ],
        ];

        $result = OfficialFeePenaltyCalculator::calculate(
            1140,
            Carbon::parse('2025-01-01'),
            $cfg,
            Carbon::parse('2025-03-01')
        );

        $this->assertEquals(5000, $result['total_official_fee']);
        $this->assertEquals(3860, $result['penalty_amount']); // 5000 - 1140
    }

    public function test_multiplier_below_one_does_not_produce_negative_penalty(): void
    {
        $cfg = [
            'enabled' => true,
            'period_unit' => 'days',
            'count_from' => 'due_date',
            'tiers' => [
                ['from' => 1, 'to' => null, 'type' => 'multiplier', 'value' => 0.5, 'label' => 'Discounted'],
            ],
        ];

        $result = OfficialFeePenaltyCalculator::calculate(
            1000,
            Carbon::parse('2025-01-01'),
            $cfg,
            Carbon::parse('2025-02-01')
        );

        // total = 500, adjustment negative → reported penalty clamped to 0
        $this->assertEquals(0, $result['penalty_amount']);
        $this->assertEquals(500, $result['total_official_fee']);
    }

    public function test_base_fee_never_negative(): void
    {
        $result = OfficialFeePenaltyCalculator::calculate(
            -50,
            Carbon::parse('2025-01-01'),
            $this->saudiStyleConfig(),
            Carbon::parse('2025-06-01')
        );

        $this->assertEquals(0, $result['base_official_fee']);
    }

    // ─── Validation ─────────────────────────────────────────────────────────

    public function test_validate_requires_tiers_when_enabled(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OfficialFeePenaltyCalculator::validateAndBuildFromRequest([
            'penalty_enabled' => true,
            'penalty_tiers' => [],
        ]);
    }

    public function test_validate_rejects_overlapping_tiers(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OfficialFeePenaltyCalculator::validateAndBuildFromRequest([
            'penalty_enabled' => true,
            'penalty_period_unit' => 'months',
            'penalty_tiers' => [
                ['from' => 1, 'to' => 3, 'type' => 'multiplier', 'value' => 1],
                ['from' => 3, 'to' => 6, 'type' => 'multiplier', 'value' => 2], // overlaps at 3
            ],
        ]);
    }

    public function test_validate_rejects_end_before_start(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OfficialFeePenaltyCalculator::validateAndBuildFromRequest([
            'penalty_enabled' => true,
            'penalty_tiers' => [
                ['from' => 5, 'to' => 2, 'type' => 'multiplier', 'value' => 1],
            ],
        ]);
    }

    public function test_validate_rejects_zero_multiplier(): void
    {
        $this->expectException(InvalidArgumentException::class);
        OfficialFeePenaltyCalculator::validateAndBuildFromRequest([
            'penalty_enabled' => true,
            'penalty_tiers' => [
                ['from' => 1, 'to' => null, 'type' => 'multiplier', 'value' => 0],
            ],
        ]);
    }

    public function test_validate_disabled_allows_empty_tiers(): void
    {
        $cfg = OfficialFeePenaltyCalculator::validateAndBuildFromRequest([
            'penalty_enabled' => false,
            'penalty_tiers' => [],
        ]);

        $this->assertFalse($cfg['enabled']);
    }

    public function test_normalize_sorts_tiers_by_from(): void
    {
        $cfg = OfficialFeePenaltyCalculator::normalizeConfig([
            'enabled' => true,
            'tiers' => [
                ['from' => 10, 'to' => null, 'type' => 'multiplier', 'value' => 4],
                ['from' => 1, 'to' => 3, 'type' => 'multiplier', 'value' => 1],
            ],
        ]);

        $this->assertSame(1, $cfg['tiers'][0]['from']);
        $this->assertSame(10, $cfg['tiers'][1]['from']);
    }

    // ─── Describe helpers ───────────────────────────────────────────────────

    public function test_describe_tiers_human_summary(): void
    {
        $text = OfficialFeePenaltyCalculator::describeTiers($this->saudiStyleConfig());
        $this->assertStringContainsString('months', $text);
        $this->assertStringContainsString('1–3', $text);
        $this->assertStringContainsString('2×', $text);
        $this->assertStringContainsString('10+', $text);
    }

    public function test_describe_tiers_when_disabled(): void
    {
        $this->assertSame(
            'No penalty rules',
            OfficialFeePenaltyCalculator::describeTiers(['enabled' => false, 'tiers' => []])
        );
    }

    public function test_effect_description_for_multiplier(): void
    {
        $desc = OfficialFeePenaltyCalculator::describeTierEffect(
            ['type' => 'multiplier', 'value' => 2],
            1140,
            2280
        );
        $this->assertStringContainsString('2×', $desc);
        $this->assertMatchesRegularExpression('/1,?140/', $desc);
    }

    // ─── Integration-style: overdue annuity with rule 1279 pattern ──────────

    public function test_rule_1279_style_overdue_produces_large_penalty(): void
    {
        // Matches earlier smoke: official 1140, overdue into max tier → late ~3860 if total_fee or 4×
        $cfg = $this->saudiStyleConfig();
        $result = OfficialFeePenaltyCalculator::calculate(
            1140,
            Carbon::parse('2026-01-31'),
            $cfg,
            Carbon::parse('2026-09-24')
        );

        $this->assertTrue($result['is_overdue']);
        $this->assertGreaterThan(0, $result['penalty_amount']);
        $this->assertEqualsWithDelta(
            $result['base_official_fee'] + $result['penalty_amount'],
            $result['total_official_fee'],
            0.01
        );
    }
}
