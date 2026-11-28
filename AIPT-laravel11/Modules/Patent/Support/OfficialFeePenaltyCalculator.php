<?php

namespace Modules\Patent\Support;

use Carbon\Carbon;

/**
 * Tiered late-payment penalty engine for pt_official_fee_rules.
 *
 * Example (Saudi-style): months 1–3 at base fee, months 4–6 at 2×, months 7–9 at 3×, etc.
 */
class OfficialFeePenaltyCalculator
{
    public const PERIOD_UNIT_MONTHS = 'months';

    public const PERIOD_UNIT_DAYS = 'days';

    public const COUNT_FROM_DUE_DATE = 'due_date';

    public const COUNT_FROM_GRACE_END = 'grace_period_end';

    public const TYPE_MULTIPLIER = 'multiplier';

    public const TYPE_SURCHARGE_PERCENT = 'surcharge_percent';

    public const TYPE_FIXED_SURCHARGE = 'fixed_surcharge';

    public const TYPE_TOTAL_FEE = 'total_fee';

    public const CALC_THIRTY_DAY_BUCKETS = 'thirty_day_buckets';

    public const CALC_CALENDAR_MONTHS = 'calendar_months';

    /**
     * Inclusive calendar months: due month = period 1.
     * e.g. due in January → Jan=1 … Mar=3 (normal), Apr=4 … Jun=6 (first penalty).
     */
    public const CALC_CALENDAR_MONTHS_INCLUSIVE = 'calendar_months_inclusive';

    /**
     * Normalize stored JSON / array config with defaults.
     */
    public static function normalizeConfig(?array $config): array
    {
        if (empty($config)) {
            return self::defaultConfig();
        }

        $tiers = $config['tiers'] ?? [];
        usort($tiers, fn ($a, $b) => ($a['from'] ?? 0) <=> ($b['from'] ?? 0));

        return [
            'enabled' => (bool) ($config['enabled'] ?? false),
            'period_unit' => in_array($config['period_unit'] ?? null, [self::PERIOD_UNIT_MONTHS, self::PERIOD_UNIT_DAYS], true)
                ? $config['period_unit']
                : self::PERIOD_UNIT_MONTHS,
            'count_from' => in_array($config['count_from'] ?? null, [self::COUNT_FROM_DUE_DATE, self::COUNT_FROM_GRACE_END], true)
                ? $config['count_from']
                : self::COUNT_FROM_DUE_DATE,
            'period_calculation' => in_array($config['period_calculation'] ?? null, [
                self::CALC_THIRTY_DAY_BUCKETS,
                self::CALC_CALENDAR_MONTHS,
                self::CALC_CALENDAR_MONTHS_INCLUSIVE,
            ], true)
                ? $config['period_calculation']
                : self::CALC_THIRTY_DAY_BUCKETS,
            'tiers' => array_values(array_map([self::class, 'normalizeTier'], $tiers)),
        ];
    }

    public static function defaultConfig(): array
    {
        return [
            'enabled' => false,
            'period_unit' => self::PERIOD_UNIT_MONTHS,
            'count_from' => self::COUNT_FROM_DUE_DATE,
            'period_calculation' => self::CALC_THIRTY_DAY_BUCKETS,
            'tiers' => [
                [
                    'from' => 1,
                    'to' => 3,
                    'type' => self::TYPE_MULTIPLIER,
                    'value' => 1.0,
                    'label' => 'Standard payment window',
                ],
                [
                    'from' => 4,
                    'to' => 6,
                    'type' => self::TYPE_MULTIPLIER,
                    'value' => 2.0,
                    'label' => 'First penalty tier (doubled)',
                ],
            ],
        ];
    }

    /**
     * Inclusive calendar months: due month = period 1.
     * Useful when due is e.g. January → periods 1–3 = Jan–Mar (normal), 4–6 = Apr–Jun (penalty).
     */
    public static function calendarMonthTierConfig(): array
    {
        return self::normalizeConfig([
            'enabled' => true,
            'period_unit' => self::PERIOD_UNIT_MONTHS,
            'count_from' => self::COUNT_FROM_DUE_DATE,
            'period_calculation' => self::CALC_CALENDAR_MONTHS_INCLUSIVE,
            'tiers' => [
                [
                    'from' => 1,
                    'to' => 3,
                    'type' => self::TYPE_MULTIPLIER,
                    'value' => 1.0,
                    'label' => 'Normal payment window',
                ],
                [
                    'from' => 4,
                    'to' => 6,
                    'type' => self::TYPE_MULTIPLIER,
                    'value' => 2.0,
                    'label' => 'First penalty period',
                ],
                [
                    'from' => 7,
                    'to' => 9,
                    'type' => self::TYPE_SURCHARGE_PERCENT,
                    'value' => 10,
                    'label' => 'Second penalty period',
                ],
                [
                    'from' => 10,
                    'to' => null,
                    'type' => self::TYPE_MULTIPLIER,
                    'value' => 3.0,
                    'label' => 'Final penalty period',
                ],
            ],
        ]);
    }

    /** @deprecated Use calendarMonthTierConfig() */
    public static function saudiGccJanMarConfig(): array
    {
        return self::calendarMonthTierConfig();
    }

    public static function normalizeTier(array $tier): array
    {
        $type = $tier['type'] ?? self::TYPE_MULTIPLIER;
        if (! in_array($type, [self::TYPE_MULTIPLIER, self::TYPE_SURCHARGE_PERCENT, self::TYPE_FIXED_SURCHARGE, self::TYPE_TOTAL_FEE], true)) {
            $type = self::TYPE_MULTIPLIER;
        }

        $to = isset($tier['to']) && $tier['to'] !== '' && $tier['to'] !== null
            ? (int) $tier['to']
            : null;

        return [
            'from' => max(1, (int) ($tier['from'] ?? 1)),
            'to' => $to,
            'type' => $type,
            'value' => (float) ($tier['value'] ?? 1),
            'label' => trim((string) ($tier['label'] ?? '')),
        ];
    }

    /**
     * Validate tiers from HTTP request; returns normalized config or throws InvalidArgumentException.
     */
    public static function validateAndBuildFromRequest(array $input): array
    {
        $enabled = filter_var($input['penalty_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if (! $enabled) {
            return self::normalizeConfig(['enabled' => false, 'tiers' => []]);
        }

        $config = self::normalizeConfig([
            'enabled' => true,
            'period_unit' => $input['penalty_period_unit'] ?? self::PERIOD_UNIT_MONTHS,
            'count_from' => $input['penalty_count_from'] ?? self::COUNT_FROM_DUE_DATE,
            'period_calculation' => $input['penalty_period_calculation'] ?? self::CALC_THIRTY_DAY_BUCKETS,
            'tiers' => $input['penalty_tiers'] ?? [],
        ]);

        if (empty($config['tiers'])) {
            throw new \InvalidArgumentException('At least one penalty tier is required when penalties are enabled.');
        }

        self::assertValidTiers($config['tiers'], $config['period_unit']);

        return $config;
    }

    public static function assertValidTiers(array $tiers, string $periodUnit): void
    {
        $unitLabel = $periodUnit === self::PERIOD_UNIT_DAYS ? 'day' : 'month';
        $previousTo = 0;

        foreach ($tiers as $index => $tier) {
            $row = $index + 1;
            $from = (int) $tier['from'];
            $to = $tier['to'] !== null ? (int) $tier['to'] : null;

            if ($from < 1) {
                throw new \InvalidArgumentException("Tier {$row}: start {$unitLabel} must be at least 1.");
            }

            if ($to !== null && $to < $from) {
                throw new \InvalidArgumentException("Tier {$row}: end {$unitLabel} cannot be before start {$unitLabel}.");
            }

            if ($from <= $previousTo) {
                throw new \InvalidArgumentException("Tier {$row}: periods must not overlap (starts at {$from}, previous tier ends at {$previousTo}).");
            }

            if ($tier['type'] === self::TYPE_MULTIPLIER && $tier['value'] <= 0) {
                throw new \InvalidArgumentException("Tier {$row}: multiplier must be greater than zero.");
            }

            if (in_array($tier['type'], [self::TYPE_SURCHARGE_PERCENT, self::TYPE_FIXED_SURCHARGE, self::TYPE_TOTAL_FEE], true) && $tier['value'] < 0) {
                throw new \InvalidArgumentException("Tier {$row}: value cannot be negative.");
            }

            $previousTo = $to ?? PHP_INT_MAX;
        }
    }

    /**
     * @return array{
     *   is_overdue: bool,
     *   periods_elapsed: int,
     *   period_unit: string,
     *   active_tier: ?array,
     *   base_official_fee: float,
     *   total_official_fee: float,
     *   penalty_amount: float,
     *   tier_label: ?string
     * }
     */
    public static function calculate(
        float $baseOfficialFee,
        Carbon $dueDate,
        ?array $penaltyConfig,
        ?Carbon $asOfDate = null,
        ?Carbon $gracePeriodEnd = null
    ): array {
        $asOfDate = ($asOfDate ?? Carbon::today())->copy()->startOfDay();
        $config = self::normalizeConfig($penaltyConfig);
        $baseOfficialFee = max(0, round($baseOfficialFee, 2));

        $countFrom = $dueDate->copy()->startOfDay();
        if ($config['count_from'] === self::COUNT_FROM_GRACE_END && $gracePeriodEnd) {
            $countFrom = Carbon::parse($gracePeriodEnd)->startOfDay();
        }

        if ($asOfDate->lte($countFrom)) {
            return self::result($baseOfficialFee, 0, 0, false, $config['period_unit'], null);
        }

        $periodsElapsed = self::periodsElapsed($countFrom, $asOfDate, $config);
        $activeTier = self::resolveTier($config['tiers'], $periodsElapsed);

        if (! $config['enabled'] || ! $activeTier) {
            return self::result($baseOfficialFee, $periodsElapsed, 0, true, $config['period_unit'], null);
        }

        $totalOfficialFee = self::applyTier($baseOfficialFee, $activeTier);
        $adjustmentAmount = round($totalOfficialFee - $baseOfficialFee, 2);
        // Late-fee reporting: positive adjustment only (surcharges / multipliers above base)
        $penaltyAmount = max(0, $adjustmentAmount);

        return [
            'is_overdue' => true,
            'periods_elapsed' => $periodsElapsed,
            'period_unit' => $config['period_unit'],
            'active_tier' => $activeTier,
            'tier_type' => $activeTier['type'],
            'tier_from' => (int) $activeTier['from'],
            'tier_to' => $activeTier['to'] !== null ? (int) $activeTier['to'] : null,
            'base_official_fee' => $baseOfficialFee,
            'total_official_fee' => $totalOfficialFee,
            'adjustment_amount' => $adjustmentAmount,
            'penalty_amount' => $penaltyAmount,
            'tier_label' => $activeTier['label'] ?: null,
            'effect_description' => self::describeTierEffect($activeTier, $baseOfficialFee, $totalOfficialFee),
        ];
    }

    protected static function periodsElapsed(Carbon $countFrom, Carbon $asOfDate, array $config): int
    {
        if ($config['period_unit'] === self::PERIOD_UNIT_DAYS) {
            return max(1, (int) $countFrom->diffInDays($asOfDate, true));
        }

        if ($config['period_calculation'] === self::CALC_CALENDAR_MONTHS
            || $config['period_calculation'] === self::CALC_CALENDAR_MONTHS_INCLUSIVE
        ) {
            // Month boundaries from due month.
            // Inclusive: due month = period 1 (e.g. due Jan → Jan=1 … Mar=3 normal, Apr=4 … Jun=6 penalty).
            // Legacy calendar_months uses the same inclusive counting.
            $dueMonth = $countFrom->copy()->startOfMonth();
            $asOfMonth = $asOfDate->copy()->startOfMonth();
            $elapsed = (int) $dueMonth->diffInMonths($asOfMonth, true) + 1;

            return max(1, $elapsed);
        }

        // thirty_day_buckets: period 1 = days 1–30, period 2 = 31–60, etc.
        $days = (int) $countFrom->diffInDays($asOfDate, true);

        return max(1, (int) ceil($days / 30));
    }

    protected static function resolveTier(array $tiers, int $periodsElapsed): ?array
    {
        foreach ($tiers as $tier) {
            $from = (int) $tier['from'];
            $to = $tier['to'] !== null ? (int) $tier['to'] : null;

            if ($periodsElapsed >= $from && ($to === null || $periodsElapsed <= $to)) {
                return $tier;
            }
        }

        // Beyond last open-ended tier: use the last tier
        if (! empty($tiers)) {
            return $tiers[count($tiers) - 1];
        }

        return null;
    }

    protected static function applyTier(float $baseOfficialFee, array $tier): float
    {
        return match ($tier['type']) {
            self::TYPE_MULTIPLIER => round($baseOfficialFee * (float) $tier['value'], 2),
            self::TYPE_SURCHARGE_PERCENT => round($baseOfficialFee * (1 + ((float) $tier['value'] / 100)), 2),
            self::TYPE_FIXED_SURCHARGE => round($baseOfficialFee + (float) $tier['value'], 2),
            self::TYPE_TOTAL_FEE => round((float) $tier['value'], 2),
            default => $baseOfficialFee,
        };
    }

    protected static function result(
        float $baseOfficialFee,
        int $periodsElapsed,
        float $penaltyAmount,
        bool $isOverdue,
        string $periodUnit,
        ?array $activeTier
    ): array {
        return [
            'is_overdue' => $isOverdue,
            'periods_elapsed' => $periodsElapsed,
            'period_unit' => $periodUnit,
            'active_tier' => $activeTier,
            'base_official_fee' => $baseOfficialFee,
            'total_official_fee' => round($baseOfficialFee + $penaltyAmount, 2),
            'penalty_amount' => $penaltyAmount,
            'tier_label' => $activeTier['label'] ?? null,
        ];
    }

    /**
     * Human-readable summary for a tier list (used in show/index).
     */
    public static function describeTiers(?array $penaltyConfig): string
    {
        $config = self::normalizeConfig($penaltyConfig);
        if (! $config['enabled'] || empty($config['tiers'])) {
            return 'No penalty rules';
        }

        $unit = $config['period_unit'] === self::PERIOD_UNIT_DAYS ? 'days' : 'months';
        $parts = [];

        foreach ($config['tiers'] as $tier) {
            $range = $tier['to'] !== null
                ? "{$tier['from']}–{$tier['to']}"
                : "{$tier['from']}+";
            $effect = match ($tier['type']) {
                self::TYPE_MULTIPLIER => ($tier['value'] == 1.0 ? 'base fee' : ($tier['value'] . '× base')),
                self::TYPE_SURCHARGE_PERCENT => '+' . rtrim(rtrim(number_format((float) $tier['value'], 2), '0'), '.') . '% on base',
                self::TYPE_FIXED_SURCHARGE => '+' . number_format($tier['value'], 2) . ' fixed',
                self::TYPE_TOTAL_FEE => 'fixed total ' . number_format($tier['value'], 2),
                default => (string) $tier['value'],
            };
            $parts[] = "{$unit} {$range}: {$effect}";
        }

        return implode('; ', $parts);
    }

    /**
     * Human-readable description of how the active tier affects the fee.
     */
    public static function describeTierEffect(array $tier, float $baseOfficialFee, float $totalOfficialFee): string
    {
        return match ($tier['type']) {
            self::TYPE_MULTIPLIER => sprintf(
                '%s× base fee (%s → %s)',
                rtrim(rtrim(number_format((float) $tier['value'], 2), '0'), '.'),
                number_format($baseOfficialFee, 2),
                number_format($totalOfficialFee, 2)
            ),
            self::TYPE_SURCHARGE_PERCENT => sprintf(
                '+%s%% on base (+%s surcharge → total %s)',
                rtrim(rtrim(number_format((float) $tier['value'], 2), '0'), '.'),
                number_format(max(0, $totalOfficialFee - $baseOfficialFee), 2),
                number_format($totalOfficialFee, 2)
            ),
            self::TYPE_FIXED_SURCHARGE => sprintf(
                '+%s fixed surcharge on base (%s → %s)',
                number_format((float) $tier['value'], 2),
                number_format($baseOfficialFee, 2),
                number_format($totalOfficialFee, 2)
            ),
            self::TYPE_TOTAL_FEE => sprintf(
                'fixed total amount %s (base was %s)',
                number_format($totalOfficialFee, 2),
                number_format($baseOfficialFee, 2)
            ),
            default => number_format($totalOfficialFee, 2),
        };
    }

    /**
     * End date of the free / ×1 (normal) payment window after the due date.
     * Falls back to grace end when rules have no explicit ×1 tier.
     */
    public static function normalPeriodEnd(
        Carbon $dueDate,
        mixed $penaltyRules,
        ?Carbon $gracePeriodEnd = null
    ): ?Carbon {
        $config = self::normalizeConfig(
            is_array($penaltyRules) ? $penaltyRules : (
                is_string($penaltyRules) ? (json_decode($penaltyRules, true) ?: []) : []
            )
        );

        // Periods are counted from the same origin calculate() uses
        $due = ($config['count_from'] === self::COUNT_FROM_GRACE_END && $gracePeriodEnd)
            ? $gracePeriodEnd->copy()->startOfDay()
            : $dueDate->copy()->startOfDay();
        $normalTo = null;

        foreach ($config['tiers'] as $tier) {
            $isNormal = ($tier['type'] ?? '') === self::TYPE_MULTIPLIER
                && (float) ($tier['value'] ?? 0) == 1.0;
            if (! $isNormal) {
                continue;
            }
            $to = $tier['to'] !== null ? (int) $tier['to'] : null;
            if ($to === null) {
                // Open-ended normal window — use grace if present, else null
                return $gracePeriodEnd?->copy()->startOfDay();
            }
            $normalTo = max($normalTo ?? 0, $to);
        }

        if ($normalTo !== null) {
            return self::endDateForPeriodIndex($due, $normalTo, $config);
        }

        // No ×1 tier: grace period is the basic payment window when penalties count from grace end
        if ($gracePeriodEnd) {
            return $gracePeriodEnd->copy()->startOfDay();
        }

        return null;
    }

    /**
     * Last calendar day covered by period index N (1-based from due).
     */
    public static function endDateForPeriodIndex(Carbon $dueDate, int $periodIndex, array $config): Carbon
    {
        $due = $dueDate->copy()->startOfDay();
        $periodIndex = max(1, $periodIndex);

        // Must agree with periodsElapsed(): the due day is day 0, so day N after due is still period N.
        if (($config['period_unit'] ?? self::PERIOD_UNIT_MONTHS) === self::PERIOD_UNIT_DAYS) {
            return $due->copy()->addDays((int) $periodIndex)->startOfDay();
        }

        if (($config['period_calculation'] ?? '') === self::CALC_CALENDAR_MONTHS
            || ($config['period_calculation'] ?? '') === self::CALC_CALENDAR_MONTHS_INCLUSIVE
        ) {
            return $due->copy()->startOfMonth()->addMonths((int) ($periodIndex - 1))->endOfMonth()->startOfDay();
        }

        // thirty_day_buckets: period N ends at day 30*N from due
        return $due->copy()->addDays((int) ($periodIndex * 30))->startOfDay();
    }

    /**
     * Start date of the free / ×1 (normal) payment window.
     * For calendar-month modes, period 1 is the full due month → starts on the 1st.
     */
    public static function normalPeriodStart(
        Carbon $dueDate,
        mixed $penaltyRules,
        ?Carbon $normalPeriodEnd = null
    ): ?Carbon {
        if (! $normalPeriodEnd) {
            return null;
        }

        $config = self::normalizeConfig(
            is_array($penaltyRules) ? $penaltyRules : (
                is_string($penaltyRules) ? (json_decode($penaltyRules, true) ?: []) : []
            )
        );

        $due = $dueDate->copy()->startOfDay();
        $calc = $config['period_calculation'] ?? '';

        if ($calc === self::CALC_CALENDAR_MONTHS
            || $calc === self::CALC_CALENDAR_MONTHS_INCLUSIVE
        ) {
            return $due->copy()->startOfMonth();
        }

        return $due;
    }

    /**
     * Compact windows for UI tables: due, normal start/end, grace end.
     *
     * @return array{due_date: Carbon, normal_period_start: ?Carbon, normal_period_end: ?Carbon, grace_period_end: ?Carbon}
     */
    public static function paymentWindows(
        Carbon $dueDate,
        mixed $dueDateRules = null,
        mixed $penaltyRules = null,
        ?Carbon $storedGraceEnd = null,
        array $designationContext = []
    ): array {
        $due = $dueDate->copy()->startOfDay();
        $grace = $storedGraceEnd
            ? $storedGraceEnd->copy()->startOfDay()
            : OfficialFeeDueDateCalculator::gracePeriodEndFromDueDate($due, $dueDateRules, $designationContext);
        $normalEnd = self::normalPeriodEnd($due, $penaltyRules, $grace);
        $normalStart = self::normalPeriodStart($due, $penaltyRules, $normalEnd);

        return [
            'due_date' => $due,
            'normal_period_start' => $normalStart,
            'normal_period_end' => $normalEnd,
            'grace_period_end' => $grace,
        ];
    }
}
