<?php

namespace Modules\Patent\Support;

use Carbon\Carbon;
use InvalidArgumentException;

/**
 * Production due-date engine for patent official / annuity fees.
 *
 * Real-world offices do NOT all use a fixed calendar month. Common patterns:
 * - Anniversary of local filing / PCT international filing / priority / grant / publication
 * - Fee year N due on (N)th or (N-1)th anniversary (paid in advance)
 * - Extra year offsets (e.g. first fee at PCT+2 years)
 * - Day alignment: same day, end of month (EPO Rule 51), start of month, fixed day
 * - Optional force calendar month (legacy / some national practices)
 * - Fallback chain when preferred base date is missing
 *
 * Config is stored as JSON on pt_official_fee_rules.due_date_rules.
 *
 * One rule row per country + applicant type + fee year. The top-level template is the
 * default; optional ordered "cases" override it for designations matching their
 * conditions (route, main vs divisional, dates present/absent, date range).
 * First enabled matching case wins. Any template may "combine" with a second
 * calculation and take the later or earlier date (e.g. anniversary vs grant + 3 months).
 */
class OfficialFeeDueDateCalculator
{
    public const VERSION = 2;

    public const MAX_CASES = 20;

    public const KIND_ANY = 'any';

    public const KIND_MAIN = 'main';

    public const KIND_DIVISIONAL = 'divisional';

    public const COMBINE_NONE = 'none';

    public const COMBINE_LATER = 'later';

    public const COMBINE_EARLIER = 'earlier';

    /** Base date keys resolved from a filing context array. */
    public const BASE_FILING_DATE = 'filing_date';

    public const BASE_PCT_DATE = 'pct_date';

    public const BASE_PRIORITY_DATE = 'priority_date';

    public const BASE_GRANT_DATE = 'grant_date';

    public const BASE_PUBLICATION_DATE = 'publication_date';

    public const BASE_NATIONAL_PHASE_ENTRY = 'national_phase_entry_date';

    public const BASE_CUSTOM = 'custom_date';

    /** years_added = fee_year (year 3 → +3 years from base) */
    public const FORMULA_FEE_YEAR = 'fee_year';

    /** years_added = fee_year - 1 (EPO-style: 3rd year fee on 2nd anniversary) */
    public const FORMULA_FEE_YEAR_MINUS_ONE = 'fee_year_minus_one';

    /** years_added = fee_year + offset */
    public const FORMULA_FEE_YEAR_PLUS_OFFSET = 'fee_year_plus_offset';

    /** years_added = fixed offset only (ignore fee year for year component; rare) */
    public const FORMULA_FIXED_OFFSET = 'fixed_offset';

    public const DAY_SAME = 'same_day';

    public const DAY_END_OF_MONTH = 'end_of_month';

    public const DAY_START_OF_MONTH = 'start_of_month';

    public const DAY_FIXED = 'fixed_day';

    public const DAY_END_OF_YEAR = 'end_of_year';

    public const GRACE_SAME_DAY = 'same_day';

    public const GRACE_END_OF_MONTH = 'end_of_month';

    /**
     * Human labels for UI.
     */
    public static function baseDateOptions(): array
    {
        return [
            self::BASE_FILING_DATE => 'National / local filing date',
            self::BASE_PCT_DATE => 'PCT international filing date',
            self::BASE_PRIORITY_DATE => 'Earliest priority date',
            self::BASE_GRANT_DATE => 'Grant / registration date',
            self::BASE_PUBLICATION_DATE => 'Publication date',
            self::BASE_NATIONAL_PHASE_ENTRY => 'National-phase entry date',
            self::BASE_CUSTOM => 'Custom date (manual override)',
        ];
    }

    public static function formulaOptions(): array
    {
        return [
            self::FORMULA_FEE_YEAR => 'Fee year N → add N years (year 1 = +1 year)',
            self::FORMULA_FEE_YEAR_MINUS_ONE => 'Fee year N → add N−1 years (EPO-style: year 3 on 2nd anniversary)',
            self::FORMULA_FEE_YEAR_PLUS_OFFSET => 'Fee year N → add N + extra years (e.g. PCT+2 for year 1)',
            self::FORMULA_FIXED_OFFSET => 'Fixed years from base (ignore fee year for anniversary count)',
        ];
    }

    public static function dayRuleOptions(): array
    {
        return [
            self::DAY_SAME => 'Same calendar day as base date',
            self::DAY_END_OF_MONTH => 'Last day of the anniversary month (EPO Rule 51)',
            self::DAY_START_OF_MONTH => 'First day of the anniversary month',
            self::DAY_FIXED => 'Fixed day of month',
            self::DAY_END_OF_YEAR => '31 December of the anniversary year',
        ];
    }

    public static function routeOptions(): array
    {
        return [
            'PCT' => 'PCT (national phase)',
            'Regular' => 'Regular / Paris',
            'Validation' => 'Validation (EP)',
            'Local' => 'Local',
            'Other' => 'Other',
        ];
    }

    public static function applicationKindOptions(): array
    {
        return [
            self::KIND_ANY => 'Any application',
            self::KIND_MAIN => 'Main application only',
            self::KIND_DIVISIONAL => 'Divisional / sub-application only',
        ];
    }

    public static function combineModeOptions(): array
    {
        return [
            self::COMBINE_NONE => 'No — use this calculation only',
            self::COMBINE_LATER => 'Take the LATER of this and a second calculation',
            self::COMBINE_EARLIER => 'Take the EARLIER of this and a second calculation',
        ];
    }

    /**
     * Map free-form route values (designation or parent patent) to routeOptions() keys.
     */
    public static function normalizeRoute(mixed $route): ?string
    {
        if (! is_string($route) || trim($route) === '') {
            return null;
        }

        $value = strtolower(trim($route));

        return match (true) {
            $value === 'pct' => 'PCT',
            in_array($value, ['regular', 'paris', 'national', 'direct'], true) => 'Regular',
            in_array($value, ['validation', 'ep', 'epo'], true) => 'Validation',
            $value === 'local' => 'Local',
            str_starts_with($value, 'oth') => 'Other',
            default => null,
        };
    }

    public static function defaultConfig(?int $legacyDueMonth = null): array
    {
        return [
            'version' => self::VERSION,
            'base_date' => self::BASE_FILING_DATE,
            'base_date_fallbacks' => [
                self::BASE_PCT_DATE,
                self::BASE_PRIORITY_DATE,
                self::BASE_GRANT_DATE,
            ],
            'years_formula' => self::FORMULA_FEE_YEAR,
            'years_offset' => 0,
            'months_offset' => 0,
            'days_offset' => 0,
            'day_rule' => self::DAY_SAME,
            'fixed_day' => null,
            // Legacy Saudi-style: force a calendar month while keeping anniversary year/day logic
            'force_month' => $legacyDueMonth ? max(1, min(12, $legacyDueMonth)) : null,
            'grace_period' => [
                'enabled' => false,
                'unit' => 'months',
                'amount' => 0,
                'end_rule' => self::GRACE_SAME_DAY,
            ],
            'notes' => null,
            'combine' => self::defaultCombine(),
            'cases' => [],
        ];
    }

    public static function defaultCombine(): array
    {
        return [
            'mode' => self::COMBINE_NONE,
            'base_date' => self::BASE_GRANT_DATE,
            'base_date_fallbacks' => [],
            'years_formula' => self::FORMULA_FIXED_OFFSET,
            'years_offset' => 0,
            'months_offset' => 0,
            'days_offset' => 0,
            'day_rule' => self::DAY_SAME,
            'fixed_day' => null,
        ];
    }

    public static function defaultConditions(): array
    {
        return [
            'routes' => [],
            'application_kind' => self::KIND_ANY,
            'dates_present' => [],
            'dates_absent' => [],
            'date_range' => ['field' => null, 'from' => null, 'to' => null],
        ];
    }

    /**
     * Normalize / migrate stored JSON (and legacy month-only rules).
     */
    public static function normalizeConfig(?array $config, ?int $legacyDueMonth = null): array
    {
        $normalized = self::normalizeTemplate($config, $legacyDueMonth);
        $normalized['combine'] = self::normalizeCombine(is_array($config) ? ($config['combine'] ?? null) : null);
        $normalized['cases'] = self::normalizeCases(is_array($config) ? ($config['cases'] ?? []) : []);

        return $normalized;
    }

    /**
     * @return array<int, array>
     */
    public static function normalizeCases(mixed $cases): array
    {
        if (! is_array($cases)) {
            return [];
        }

        $out = [];
        foreach (array_values(array_filter($cases, 'is_array')) as $i => $case) {
            if ($i >= self::MAX_CASES) {
                break;
            }

            $template = self::normalizeTemplate($case, null);
            unset($template['version']);

            $key = isset($case['key']) && is_string($case['key']) && preg_match('/^[A-Za-z0-9_\-]{1,40}$/', $case['key'])
                ? $case['key']
                : 'case_' . ($i + 1);
            $label = trim(mb_substr((string) ($case['label'] ?? ''), 0, 120));

            $out[] = array_merge([
                'key' => $key,
                'label' => $label !== '' ? $label : 'Case ' . ($i + 1),
                'enabled' => array_key_exists('enabled', $case) ? filter_var($case['enabled'], FILTER_VALIDATE_BOOLEAN) : true,
                'conditions' => self::normalizeConditions($case['conditions'] ?? []),
            ], $template, [
                'combine' => self::normalizeCombine($case['combine'] ?? null),
            ]);
        }

        return $out;
    }

    public static function normalizeConditions(mixed $conditions): array
    {
        $defaults = self::defaultConditions();
        if (! is_array($conditions)) {
            return $defaults;
        }

        $dateKeys = array_keys(self::baseDateOptions());
        $pickDates = fn ($list) => array_values(array_unique(array_filter(
            is_array($list) ? $list : [],
            fn ($k) => is_string($k) && in_array($k, $dateKeys, true)
        )));

        $routes = [];
        foreach ((is_array($conditions['routes'] ?? null) ? $conditions['routes'] : []) as $route) {
            $normalized = self::normalizeRoute($route);
            if ($normalized && ! in_array($normalized, $routes, true)) {
                $routes[] = $normalized;
            }
        }

        $kind = $conditions['application_kind'] ?? self::KIND_ANY;
        if (! array_key_exists($kind, self::applicationKindOptions())) {
            $kind = self::KIND_ANY;
        }

        $rangeIn = is_array($conditions['date_range'] ?? null) ? $conditions['date_range'] : [];
        $field = $rangeIn['field'] ?? null;
        $field = is_string($field) && in_array($field, $dateKeys, true) ? $field : null;
        $from = $field ? self::strictDate($rangeIn['from'] ?? null) : null;
        $to = $field ? self::strictDate($rangeIn['to'] ?? null) : null;
        if ($field && ! $from && ! $to) {
            $field = null;
        }

        return [
            'routes' => $routes,
            'application_kind' => $kind,
            'dates_present' => $pickDates($conditions['dates_present'] ?? []),
            'dates_absent' => $pickDates($conditions['dates_absent'] ?? []),
            'date_range' => ['field' => $field, 'from' => $from, 'to' => $to],
        ];
    }

    /**
     * Y-m-d (optionally with time) or d/m/Y, d-m-Y, d.m.Y; anything ambiguous or invalid → null.
     */
    public static function strictDate(mixed $value): ?string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->toDateString();
        }
        if (! is_string($value)) {
            return null;
        }
        $value = trim($value);
        if ($value === '' || str_starts_with($value, '0000-00-00')) {
            return null;
        }

        foreach (['!Y-m-d', '!Y-m-d H:i:s', '!Y-m-d\TH:i:s', '!Y-m-d\TH:i', '!d/m/Y', '!d-m-Y', '!d.m.Y'] as $format) {
            $date = \DateTime::createFromFormat($format, $value);
            $errors = \DateTime::getLastErrors();
            if ($date && (! $errors || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                $year = (int) $date->format('Y');

                return $year >= 1900 && $year <= 2200 ? $date->format('Y-m-d') : null;
            }
        }

        return null;
    }

    public static function normalizeCombine(mixed $combine): array
    {
        $defaults = self::defaultCombine();
        if (! is_array($combine)) {
            return $defaults;
        }

        $mode = $combine['mode'] ?? self::COMBINE_NONE;
        if (! array_key_exists($mode, self::combineModeOptions())) {
            $mode = self::COMBINE_NONE;
        }

        $template = self::normalizeTemplate(array_merge($defaults, $combine, [
            'base_date_fallbacks' => $combine['base_date_fallbacks'] ?? [],
            'force_month' => null,
            'grace_period' => null,
        ]), null);

        return [
            'mode' => $mode,
            'base_date' => $template['base_date'],
            'base_date_fallbacks' => $template['base_date_fallbacks'],
            'years_formula' => $template['years_formula'],
            'years_offset' => $template['years_offset'],
            'months_offset' => $template['months_offset'],
            'days_offset' => $template['days_offset'],
            'day_rule' => $template['day_rule'],
            'fixed_day' => $template['fixed_day'],
        ];
    }

    /**
     * Normalize the single-calculation fields (default template or one case).
     */
    protected static function normalizeTemplate(?array $config, ?int $legacyDueMonth = null): array
    {
        $defaults = self::defaultConfig($legacyDueMonth);
        unset($defaults['combine'], $defaults['cases']);

        if (empty($config) || ! is_array($config)) {
            // Preserve historical behaviour: fixed calendar month from due_date_month
            if ($legacyDueMonth) {
                $defaults['force_month'] = max(1, min(12, (int) $legacyDueMonth));
            }

            return $defaults;
        }

        $base = $config['base_date'] ?? $defaults['base_date'];
        if (! array_key_exists($base, self::baseDateOptions())) {
            $base = self::BASE_FILING_DATE;
        }

        $fallbacks = $config['base_date_fallbacks'] ?? $defaults['base_date_fallbacks'];
        if (! is_array($fallbacks)) {
            $fallbacks = $defaults['base_date_fallbacks'];
        }
        $fallbacks = array_values(array_filter(
            $fallbacks,
            fn ($key) => is_string($key) && array_key_exists($key, self::baseDateOptions()) && $key !== $base
        ));

        $formula = $config['years_formula'] ?? $defaults['years_formula'];
        if (! array_key_exists($formula, self::formulaOptions())) {
            $formula = self::FORMULA_FEE_YEAR;
        }

        $dayRule = $config['day_rule'] ?? $defaults['day_rule'];
        if (! array_key_exists($dayRule, self::dayRuleOptions())) {
            $dayRule = self::DAY_SAME;
        }

        // $forceMonth = $config['force_month'] ?? $legacyDueMonth;
        $forceMonth = array_key_exists('force_month', $config) ? $config['force_month'] : $legacyDueMonth;

        if ($forceMonth !== null && $forceMonth !== '') {
            $forceMonth = max(1, min(12, (int) $forceMonth));
        } else {
            $forceMonth = null;
        }

        $fixedDay = $config['fixed_day'] ?? null;
        if ($fixedDay !== null && $fixedDay !== '') {
            $fixedDay = max(1, min(31, (int) $fixedDay));
        } else {
            $fixedDay = null;
        }

        $graceIn = is_array($config['grace_period'] ?? null) ? $config['grace_period'] : [];
        $graceUnit = in_array($graceIn['unit'] ?? null, ['days', 'months'], true)
            ? $graceIn['unit']
            : 'months';
        $graceEnd = in_array($graceIn['end_rule'] ?? null, [self::GRACE_SAME_DAY, self::GRACE_END_OF_MONTH], true)
            ? $graceIn['end_rule']
            : self::GRACE_SAME_DAY;

        return [
            'version' => self::VERSION,
            'base_date' => $base,
            'base_date_fallbacks' => $fallbacks,
            'years_formula' => $formula,
            'years_offset' => (int) ($config['years_offset'] ?? 0),
            'months_offset' => (int) ($config['months_offset'] ?? 0),
            'days_offset' => (int) ($config['days_offset'] ?? 0),
            'day_rule' => $dayRule,
            'fixed_day' => $fixedDay,
            'force_month' => $forceMonth,
            'grace_period' => [
                'enabled' => (bool) ($graceIn['enabled'] ?? false),
                'unit' => $graceUnit,
                'amount' => max(0, (int) ($graceIn['amount'] ?? 0)),
                'end_rule' => $graceEnd,
            ],
            'notes' => isset($config['notes']) ? (string) $config['notes'] : null,
        ];
    }

    /**
     * Build config from HTTP form input.
     *
     * @throws InvalidArgumentException
     */
    public static function validateAndBuildFromRequest(array $input, ?int $legacyDueMonth = null): array
    {
        $fallbacks = $input['due_base_fallbacks'] ?? $input['base_date_fallbacks'] ?? [];
        if (is_string($fallbacks)) {
            $fallbacks = array_filter(array_map('trim', explode(',', $fallbacks)));
        }

        $graceEnabled = filter_var(
            $input['due_grace_enabled'] ?? $input['grace_period']['enabled'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        $config = self::normalizeConfig([
            'base_date' => $input['due_base_date'] ?? $input['base_date'] ?? self::BASE_FILING_DATE,
            'base_date_fallbacks' => $fallbacks,
            'years_formula' => $input['due_years_formula'] ?? $input['years_formula'] ?? self::FORMULA_FEE_YEAR,
            'years_offset' => $input['due_years_offset'] ?? $input['years_offset'] ?? 0,
            'months_offset' => $input['due_months_offset'] ?? $input['months_offset'] ?? 0,
            'days_offset' => $input['due_days_offset'] ?? $input['days_offset'] ?? 0,
            'day_rule' => $input['due_day_rule'] ?? $input['day_rule'] ?? self::DAY_SAME,
            'fixed_day' => $input['due_fixed_day'] ?? $input['fixed_day'] ?? null,
            // 'force_month' => $input['due_force_month'] ?? $input['force_month'] ?? $legacyDueMonth,
            'force_month' => array_key_exists('due_force_month', $input) ? 
                $input['due_force_month'] : ($input['force_month'] ?? $legacyDueMonth),
            'grace_period' => [
                'enabled' => $graceEnabled,
                'unit' => $input['due_grace_unit'] ?? $input['grace_period']['unit'] ?? 'months',
                'amount' => $input['due_grace_amount'] ?? $input['grace_period']['amount'] ?? 0,
                'end_rule' => $input['due_grace_end_rule'] ?? $input['grace_period']['end_rule'] ?? self::GRACE_SAME_DAY,
            ],
            'notes' => $input['due_rule_notes'] ?? $input['notes'] ?? null,
            'cases' => self::casesFromInput($input),
        ], $legacyDueMonth);

        if ($config['day_rule'] === self::DAY_FIXED && empty($config['fixed_day'])) {
            throw new InvalidArgumentException('Fixed day of month is required when day rule is "Fixed day of month".');
        }

        foreach ($config['cases'] as $case) {
            if ($case['day_rule'] === self::DAY_FIXED && empty($case['fixed_day'])) {
                throw new InvalidArgumentException("Case \"{$case['label']}\": fixed day of month is required.");
            }
            if ($case['combine']['mode'] !== self::COMBINE_NONE
                && $case['combine']['day_rule'] === self::DAY_FIXED
                && empty($case['combine']['fixed_day'])) {
                throw new InvalidArgumentException("Case \"{$case['label']}\": fixed day of month is required for the second calculation.");
            }
        }

        $errors = array_filter(self::analyzeCases($config), fn ($issue) => $issue['level'] === 'error');
        if ($errors) {
            throw new InvalidArgumentException(implode(' ', array_column($errors, 'message')));
        }

        return $config;
    }

    /**
     * Cases from HTTP form rows (due_cases[i][...]) or an already-structured JSON "cases" array.
     */
    public static function casesFromInput(array $input): array
    {
        if (isset($input['cases']) && is_array($input['cases'])) {
            return $input['cases'];
        }

        $rows = $input['due_cases'] ?? [];
        if (is_string($rows)) {
            $rows = json_decode($rows, true) ?: [];
        }
        if (! is_array($rows)) {
            return [];
        }

        $cases = [];
        foreach (array_values(array_filter($rows, 'is_array')) as $row) {
            $cases[] = [
                'key' => $row['key'] ?? null,
                'label' => $row['label'] ?? null,
                'enabled' => $row['enabled'] ?? true,
                'conditions' => [
                    'routes' => (array) ($row['routes'] ?? []),
                    'application_kind' => $row['application_kind'] ?? self::KIND_ANY,
                    'dates_present' => (array) ($row['dates_present'] ?? []),
                    'dates_absent' => (array) ($row['dates_absent'] ?? []),
                    'date_range' => [
                        'field' => $row['range_field'] ?? null,
                        'from' => $row['range_from'] ?? null,
                        'to' => $row['range_to'] ?? null,
                    ],
                ],
                'base_date' => $row['base_date'] ?? self::BASE_FILING_DATE,
                'base_date_fallbacks' => (array) ($row['base_date_fallbacks'] ?? []),
                'years_formula' => $row['years_formula'] ?? self::FORMULA_FEE_YEAR,
                'years_offset' => $row['years_offset'] ?? 0,
                'months_offset' => $row['months_offset'] ?? 0,
                'days_offset' => $row['days_offset'] ?? 0,
                'day_rule' => $row['day_rule'] ?? self::DAY_SAME,
                'fixed_day' => $row['fixed_day'] ?? null,
                'force_month' => $row['force_month'] ?? null,
                'grace_period' => [
                    'enabled' => filter_var($row['grace_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'unit' => $row['grace_unit'] ?? 'months',
                    'amount' => $row['grace_amount'] ?? 0,
                    'end_rule' => $row['grace_end_rule'] ?? self::GRACE_SAME_DAY,
                ],
                'notes' => $row['notes'] ?? null,
                'combine' => [
                    'mode' => $row['combine_mode'] ?? self::COMBINE_NONE,
                    'base_date' => $row['combine_base_date'] ?? self::BASE_GRANT_DATE,
                    'base_date_fallbacks' => (array) ($row['combine_base_date_fallbacks'] ?? []),
                    'years_formula' => $row['combine_years_formula'] ?? self::FORMULA_FIXED_OFFSET,
                    'years_offset' => $row['combine_years_offset'] ?? 0,
                    'months_offset' => $row['combine_months_offset'] ?? 0,
                    'days_offset' => $row['combine_days_offset'] ?? 0,
                    'day_rule' => $row['combine_day_rule'] ?? self::DAY_SAME,
                    'fixed_day' => $row['combine_fixed_day'] ?? null,
                ],
            ];
        }

        return $cases;
    }

    /**
     * Static checks on cases: contradictions, empty ranges, and cases that can never match
     * because an earlier enabled case already catches every designation they would.
     *
     * @return array<int, array{level: string, case_index: int, message: string}>
     */
    public static function analyzeCases(array $config): array
    {
        $cases = $config['cases'] ?? [];
        $issues = [];

        foreach ($cases as $i => $case) {
            $c = $case['conditions'];
            $label = $case['label'];

            $both = array_intersect($c['dates_present'], $c['dates_absent']);
            if ($both) {
                $issues[] = [
                    'level' => 'error',
                    'case_index' => $i,
                    'message' => "Case \"{$label}\" requires " . implode(', ', $both) . ' to be both present and missing — it can never match.',
                ];
            }
            if ($c['date_range']['field'] && in_array($c['date_range']['field'], $c['dates_absent'], true)) {
                $issues[] = [
                    'level' => 'error',
                    'case_index' => $i,
                    'message' => "Case \"{$label}\" has a date range on {$c['date_range']['field']} but also requires it to be missing.",
                ];
            }
            if ($c['date_range']['from'] && $c['date_range']['to'] && $c['date_range']['from'] > $c['date_range']['to']) {
                $issues[] = [
                    'level' => 'error',
                    'case_index' => $i,
                    'message' => "Case \"{$label}\": date range \"from\" is after \"to\".",
                ];
            }
            if (empty($case['enabled'])) {
                continue;
            }
            if (self::conditionsAreEmpty($c)) {
                $issues[] = [
                    'level' => 'warning',
                    'case_index' => $i,
                    'message' => "Case \"{$label}\" has no conditions, so it matches every application; the default template and any case below it are never used.",
                ];
            }

            for ($j = 0; $j < $i; $j++) {
                if (empty($cases[$j]['enabled'])) {
                    continue;
                }
                if (self::conditionsCover($cases[$j]['conditions'], $c)) {
                    $issues[] = [
                        'level' => 'error',
                        'case_index' => $i,
                        'message' => "Case \"{$label}\" can never match: case \"{$cases[$j]['label']}\" above it already catches every application it would. Move the more specific case higher.",
                    ];
                    break;
                }
            }
        }

        return $issues;
    }

    protected static function conditionsAreEmpty(array $c): bool
    {
        return empty($c['routes'])
            && $c['application_kind'] === self::KIND_ANY
            && empty($c['dates_present'])
            && empty($c['dates_absent'])
            && empty($c['date_range']['field']);
    }

    /**
     * True when every context matching $b also matches $a.
     */
    protected static function conditionsCover(array $a, array $b): bool
    {
        if (! empty($a['routes']) && (empty($b['routes']) || array_diff($b['routes'], $a['routes']))) {
            return false;
        }
        if ($a['application_kind'] !== self::KIND_ANY && $a['application_kind'] !== $b['application_kind']) {
            return false;
        }
        $bPresent = array_unique(array_merge($b['dates_present'], $b['date_range']['field'] ? [$b['date_range']['field']] : []));
        if (array_diff($a['dates_present'], $bPresent)) {
            return false;
        }
        if (array_diff($a['dates_absent'], $b['dates_absent'])) {
            return false;
        }

        $ar = $a['date_range'];
        if ($ar['field']) {
            $br = $b['date_range'];
            if ($br['field'] !== $ar['field']) {
                return false;
            }
            if ($ar['from'] && (! $br['from'] || $br['from'] < $ar['from'])) {
                return false;
            }
            if ($ar['to'] && (! $br['to'] || $br['to'] > $ar['to'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * Pick the template that applies to a designation: first enabled matching case, else the default.
     *
     * @param  array<string, mixed>  $context  Date keys + optional route, is_divisional
     * @return array{index: ?int, key: ?string, label: string, template: array, reasons: string[]}
     */
    public static function matchCase(array $config, array $context): array
    {
        foreach ($config['cases'] ?? [] as $i => $case) {
            if (empty($case['enabled'])) {
                continue;
            }
            [$matches, $reasons] = self::evaluateConditions($case['conditions'], $context);
            if ($matches) {
                return [
                    'index' => $i,
                    'key' => $case['key'],
                    'label' => $case['label'],
                    'template' => $case,
                    'reasons' => $reasons,
                ];
            }
        }

        $default = $config;
        unset($default['cases']);

        return [
            'index' => null,
            'key' => null,
            'label' => 'Default',
            'template' => $default,
            'reasons' => empty($config['cases']) ? [] : ['No case matched'],
        ];
    }

    /**
     * @return array{0: bool, 1: string[]}
     */
    public static function evaluateConditions(array $conditions, array $context): array
    {
        $reasons = [];
        $has = fn (string $key) => isset($context[$key]) && $context[$key] !== '' && $context[$key] !== null;

        if (! empty($conditions['routes'])) {
            $route = self::normalizeRoute($context['route'] ?? null);
            if (! $route || ! in_array($route, $conditions['routes'], true)) {
                return [false, []];
            }
            $reasons[] = "route {$route}";
        }

        $kind = $conditions['application_kind'] ?? self::KIND_ANY;
        if ($kind !== self::KIND_ANY) {
            $isDivisional = filter_var($context['is_divisional'] ?? false, FILTER_VALIDATE_BOOLEAN);
            if (($kind === self::KIND_DIVISIONAL) !== $isDivisional) {
                return [false, []];
            }
            $reasons[] = $isDivisional ? 'divisional' : 'main application';
        }

        foreach ($conditions['dates_present'] ?? [] as $key) {
            if (! $has($key)) {
                return [false, []];
            }
            $reasons[] = "has {$key}";
        }

        foreach ($conditions['dates_absent'] ?? [] as $key) {
            if ($has($key)) {
                return [false, []];
            }
            $reasons[] = "no {$key}";
        }

        $range = $conditions['date_range'] ?? [];
        if (! empty($range['field'])) {
            if (! $has($range['field'])) {
                return [false, []];
            }
            try {
                $value = Carbon::parse($context[$range['field']])->toDateString();
            } catch (\Throwable $e) {
                return [false, []];
            }
            if ((! empty($range['from']) && $value < $range['from']) || (! empty($range['to']) && $value > $range['to'])) {
                return [false, []];
            }
            $reasons[] = "{$range['field']} {$value} in " . ($range['from'] ?? '…') . ' → ' . ($range['to'] ?? '…');
        }

        return [true, $reasons];
    }

    /**
     * Effective single-calculation config (matched case or default) for a designation.
     */
    public static function effectiveTemplate(mixed $dueDateRules, array $context = [], ?int $legacyDueMonth = null): array
    {
        if (is_string($dueDateRules)) {
            $dueDateRules = json_decode($dueDateRules, true) ?: [];
        }

        $config = self::normalizeConfig(is_array($dueDateRules) ? $dueDateRules : null, $legacyDueMonth);

        return self::matchCase($config, $context)['template'];
    }

    /**
     * Compute due date (+ grace) for one fee year.
     *
     * @param  array<string, mixed>  $dateContext  Keys: filing_date, pct_date, priority_date, grant_date, publication_date, national_phase_entry_date, custom_date
     * @return array{
     *   due_date: Carbon,
     *   grace_period_end: ?Carbon,
     *   base_date_used: string,
     *   base_date_value: string,
     *   years_added: int,
     *   months_added: int,
     *   days_added: int,
     *   day_rule: string,
     *   config: array,
     *   explanation: string,
     *   warnings: string[]
     * }
     */
    public static function calculate(
        int $feeYear,
        ?array $dueDateRules,
        array $dateContext,
        ?int $legacyDueMonth = null
    ): array {
        $feeYear = max(1, min(50, $feeYear));
        $config = self::normalizeConfig($dueDateRules, $legacyDueMonth);
        $warnings = [];

        $match = self::matchCase($config, $dateContext);
        $template = $match['template'];

        $primary = self::computeTemplateDate($feeYear, $template, $dateContext, $warnings);
        $dueDate = $primary['due_date'];
        $explanation = self::explain(
            $feeYear,
            $primary['base_key'],
            $primary['base_date'],
            $dueDate,
            null,
            $template,
            $primary['years_added']
        );

        $combineInfo = null;
        $combine = $template['combine'] ?? self::defaultCombine();
        if (($combine['mode'] ?? self::COMBINE_NONE) !== self::COMBINE_NONE) {
            $secondaryWarnings = [];
            try {
                $secondary = self::computeTemplateDate($feeYear, $combine, $dateContext, $secondaryWarnings);
                $useSecondary = $combine['mode'] === self::COMBINE_LATER
                    ? $secondary['due_date']->gt($dueDate)
                    : $secondary['due_date']->lt($dueDate);

                $combineInfo = [
                    'mode' => $combine['mode'],
                    'primary_due_date' => $dueDate->toDateString(),
                    'secondary_due_date' => $secondary['due_date']->toDateString(),
                    'secondary_base_used' => $secondary['base_key'],
                    'secondary_base_value' => $secondary['base_date']->toDateString(),
                    'used' => $useSecondary ? 'secondary' : 'primary',
                ];
                $warnings = array_merge($warnings, $secondaryWarnings);

                $explanation .= sprintf(
                    '; %s of that and %s (%s)%s → %s',
                    $combine['mode'] === self::COMBINE_LATER ? 'later' : 'earlier',
                    self::baseDateOptions()[$secondary['base_key']] ?? $secondary['base_key'],
                    $secondary['base_date']->toDateString(),
                    self::offsetText($secondary['years_added'], $combine),
                    $secondary['due_date']->toDateString()
                );

                if ($useSecondary) {
                    $dueDate = $secondary['due_date'];
                }
            } catch (InvalidArgumentException $e) {
                $combineInfo = ['mode' => $combine['mode'], 'skipped' => true, 'reason' => $e->getMessage()];
                $warnings[] = 'Second calculation skipped: ' . (self::baseDateOptions()[$combine['base_date']] ?? $combine['base_date']) . ' not available.';
            }
        }

        $graceEnd = null;
        if ($template['grace_period']['enabled'] && $template['grace_period']['amount'] > 0) {
            $graceEnd = self::applyGracePeriod($dueDate, $template['grace_period']);
        }

        if ($combineInfo && empty($combineInfo['skipped'])) {
            $explanation .= ' ⇒ due ' . $dueDate->toDateString();
        }
        if ($graceEnd) {
            $explanation .= '; grace ends ' . $graceEnd->toDateString();
        }
        if ($match['index'] !== null) {
            $explanation = "[{$match['label']}] " . $explanation;
        }

        return [
            'due_date' => $dueDate,
            'grace_period_end' => $graceEnd,
            'base_date_used' => $primary['base_key'],
            'base_date_value' => $primary['base_date']->toDateString(),
            'years_added' => $primary['years_added'],
            'months_added' => (int) $template['months_offset'],
            'days_added' => (int) $template['days_offset'],
            'day_rule' => $template['day_rule'],
            'config' => $config,
            'case' => [
                'index' => $match['index'],
                'key' => $match['key'],
                'label' => $match['label'],
                'reasons' => $match['reasons'],
            ],
            'combine' => $combineInfo,
            'explanation' => $explanation,
            'warnings' => $warnings,
        ];
    }

    /**
     * @return array{due_date: Carbon, base_key: string, base_date: Carbon, years_added: int}
     */
    protected static function computeTemplateDate(int $feeYear, array $template, array $dateContext, array &$warnings): array
    {
        [$baseKey, $baseDate] = self::resolveBaseDate($template, $dateContext, $warnings);

        $yearsAdded = self::yearsToAdd($feeYear, $template);

        // No-overflow: 29 Feb + 1y must be 28 Feb (not 1 Mar), 31 Jan + 1m must stay in February.
        $cursor = $baseDate->copy()->startOfDay()
            ->addYearsNoOverflow((int) $yearsAdded)
            ->addMonthsNoOverflow((int) $template['months_offset'])
            ->addDays((int) $template['days_offset']);

        if (($template['force_month'] ?? null) !== null) {
            $year = $cursor->year;
            $month = (int) $template['force_month'];
            $day = min($cursor->day, Carbon::create($year, $month, 1)->daysInMonth);
            $cursor = Carbon::create($year, $month, $day)->startOfDay();
        }

        return [
            'due_date' => self::applyDayRule($cursor, $baseDate, $template),
            'base_key' => $baseKey,
            'base_date' => $baseDate,
            'years_added' => $yearsAdded,
        ];
    }

    protected static function offsetText(int $yearsAdded, array $template): string
    {
        $parts = [];
        if ($yearsAdded) {
            $parts[] = sprintf('%+d year(s)', $yearsAdded);
        }
        if ($template['months_offset'] ?? 0) {
            $parts[] = sprintf('%+d month(s)', $template['months_offset']);
        }
        if ($template['days_offset'] ?? 0) {
            $parts[] = sprintf('%+d day(s)', $template['days_offset']);
        }

        return $parts ? ' ' . implode(' ', $parts) : '';
    }

    /**
     * Preview several fee years at once.
     *
     * @return array<int, array>
     */
    public static function previewRange(
        int $fromYear,
        int $toYear,
        ?array $dueDateRules,
        array $dateContext,
        ?int $legacyDueMonth = null
    ): array {
        $fromYear = max(1, $fromYear);
        $toYear = max($fromYear, min(50, $toYear));
        $rows = [];

        for ($year = $fromYear; $year <= $toYear; $year++) {
            try {
                $rows[$year] = self::calculate($year, $dueDateRules, $dateContext, $legacyDueMonth);
            } catch (\Throwable $e) {
                $rows[$year] = [
                    'error' => $e->getMessage(),
                    'due_date' => null,
                ];
            }
        }

        return $rows;
    }

    public static function describe(?array $config, ?int $legacyDueMonth = null): string
    {
        $config = self::normalizeConfig($config, $legacyDueMonth);
        $baseLabel = self::baseDateOptions()[$config['base_date']] ?? $config['base_date'];
        $formulaLabel = match ($config['years_formula']) {
            self::FORMULA_FEE_YEAR => 'add fee-year years',
            self::FORMULA_FEE_YEAR_MINUS_ONE => 'add fee-year−1 years',
            self::FORMULA_FEE_YEAR_PLUS_OFFSET => 'add fee-year+' . $config['years_offset'] . ' years',
            self::FORMULA_FIXED_OFFSET => 'add fixed ' . $config['years_offset'] . ' years',
            default => $config['years_formula'],
        };
        $dayLabel = self::dayRuleOptions()[$config['day_rule']] ?? $config['day_rule'];

        $parts = ["From {$baseLabel}", $formulaLabel, $dayLabel];

        if ($config['force_month']) {
            $parts[] = 'force month ' . Carbon::create(null, $config['force_month'], 1)->format('F');
        }
        if ($config['months_offset']) {
            $parts[] = ($config['months_offset'] > 0 ? '+' : '') . $config['months_offset'] . ' months';
        }
        if ($config['days_offset']) {
            $parts[] = ($config['days_offset'] > 0 ? '+' : '') . $config['days_offset'] . ' days';
        }
        if (! empty($config['base_date_fallbacks'])) {
            $fb = array_map(
                fn ($k) => self::baseDateOptions()[$k] ?? $k,
                $config['base_date_fallbacks']
            );
            $parts[] = 'fallback: ' . implode(' → ', $fb);
        }
        if ($config['grace_period']['enabled'] && $config['grace_period']['amount'] > 0) {
            $parts[] = 'grace ' . $config['grace_period']['amount'] . ' ' . $config['grace_period']['unit'];
        }

        $enabledCases = array_values(array_filter($config['cases'], fn ($c) => ! empty($c['enabled'])));
        if ($enabledCases) {
            return count($enabledCases) . ' case(s): ' . implode(' → ', array_column($enabledCases, 'label'))
                . '; otherwise default: ' . implode('; ', $parts);
        }

        return implode('; ', $parts);
    }

    /**
     * Human-readable conditions for one case.
     */
    public static function describeConditions(array $conditions): string
    {
        $c = self::normalizeConditions($conditions);
        $dateLabel = fn ($k) => self::baseDateOptions()[$k] ?? $k;
        $parts = [];

        if ($c['routes']) {
            $parts[] = 'route ' . implode(' or ', $c['routes']);
        }
        if ($c['application_kind'] !== self::KIND_ANY) {
            $parts[] = $c['application_kind'] === self::KIND_DIVISIONAL ? 'divisional' : 'main application';
        }
        foreach ($c['dates_present'] as $k) {
            $parts[] = 'has ' . $dateLabel($k);
        }
        foreach ($c['dates_absent'] as $k) {
            $parts[] = 'no ' . $dateLabel($k);
        }
        if ($c['date_range']['field']) {
            $parts[] = $dateLabel($c['date_range']['field']) . ' '
                . ($c['date_range']['from'] ? 'from ' . $c['date_range']['from'] : '')
                . ($c['date_range']['from'] && $c['date_range']['to'] ? ' ' : '')
                . ($c['date_range']['to'] ? 'until ' . $c['date_range']['to'] : '');
        }

        return $parts ? implode(' AND ', $parts) : 'always';
    }

    /**
     * Preset templates for common office patterns.
     */
    public static function presets(): array
    {
        return [
            'filing_anniversary' => [
                'label' => 'Filing anniversary (same day)',
                'description' => 'Due on the anniversary of the national filing date (fee year N = +N years).',
                'config' => self::normalizeConfig([
                    'base_date' => self::BASE_FILING_DATE,
                    'base_date_fallbacks' => [self::BASE_PCT_DATE, self::BASE_PRIORITY_DATE],
                    'years_formula' => self::FORMULA_FEE_YEAR,
                    'day_rule' => self::DAY_SAME,
                ]),
            ],
            'epo_style' => [
                'label' => 'EPO-style (end of anniversary month)',
                'description' => 'Year N fee due last day of month of (N−1)th filing anniversary (Rule 51 EPC).',
                'config' => self::normalizeConfig([
                    'base_date' => self::BASE_FILING_DATE,
                    'base_date_fallbacks' => [self::BASE_PCT_DATE],
                    'years_formula' => self::FORMULA_FEE_YEAR_MINUS_ONE,
                    'day_rule' => self::DAY_END_OF_MONTH,
                    'grace_period' => [
                        'enabled' => true,
                        'unit' => 'months',
                        'amount' => 6,
                        'end_rule' => self::GRACE_END_OF_MONTH,
                    ],
                    'notes' => 'EPO Rule 51 pattern',
                ]),
            ],
            'pct_anniversary' => [
                'label' => 'PCT international filing anniversary',
                'description' => 'Due from PCT international filing date (common for many national-phase annuities).',
                'config' => self::normalizeConfig([
                    'base_date' => self::BASE_PCT_DATE,
                    'base_date_fallbacks' => [self::BASE_FILING_DATE, self::BASE_PRIORITY_DATE],
                    'years_formula' => self::FORMULA_FEE_YEAR,
                    'day_rule' => self::DAY_SAME,
                ]),
            ],
            'pct_plus_two' => [
                'label' => 'PCT filing + 2 years (then annual)',
                'description' => 'Year 1 due at PCT+2, year 2 at PCT+3, etc. (fee year + 1 offset).',
                'config' => self::normalizeConfig([
                    'base_date' => self::BASE_PCT_DATE,
                    'base_date_fallbacks' => [self::BASE_FILING_DATE],
                    'years_formula' => self::FORMULA_FEE_YEAR_PLUS_OFFSET,
                    'years_offset' => 1,
                    'day_rule' => self::DAY_SAME,
                    'notes' => 'First annuity at PCT+2 years',
                ]),
            ],
            'grant_anniversary' => [
                'label' => 'Grant / registration anniversary',
                'description' => 'Due from grant date (used in some jurisdictions instead of filing).',
                'config' => self::normalizeConfig([
                    'base_date' => self::BASE_GRANT_DATE,
                    'base_date_fallbacks' => [self::BASE_FILING_DATE, self::BASE_PCT_DATE],
                    'years_formula' => self::FORMULA_FEE_YEAR,
                    'day_rule' => self::DAY_SAME,
                ]),
            ],
            'publication_anniversary' => [
                'label' => 'Publication anniversary',
                'description' => 'e.g. PH-style patterns keyed off international publication.',
                'config' => self::normalizeConfig([
                    'base_date' => self::BASE_PUBLICATION_DATE,
                    'base_date_fallbacks' => [self::BASE_PCT_DATE, self::BASE_FILING_DATE],
                    'years_formula' => self::FORMULA_FEE_YEAR_MINUS_ONE,
                    'day_rule' => self::DAY_SAME,
                ]),
            ],
            'priority_anniversary' => [
                'label' => 'Priority date anniversary',
                'description' => 'Due from earliest priority date.',
                'config' => self::normalizeConfig([
                    'base_date' => self::BASE_PRIORITY_DATE,
                    'base_date_fallbacks' => [self::BASE_PCT_DATE, self::BASE_FILING_DATE],
                    'years_formula' => self::FORMULA_FEE_YEAR,
                    'day_rule' => self::DAY_SAME,
                ]),
            ],
            'legacy_fixed_month' => [
                'label' => 'Legacy fixed calendar month',
                'description' => 'Keep anniversary year from filing, but force a specific calendar month (old behaviour).',
                'config' => self::normalizeConfig([
                    'base_date' => self::BASE_FILING_DATE,
                    'base_date_fallbacks' => [self::BASE_PCT_DATE],
                    'years_formula' => self::FORMULA_FEE_YEAR,
                    'day_rule' => self::DAY_SAME,
                    'force_month' => 4,
                ]),
            ],
        ];
    }

    protected static function resolveBaseDate(array $config, array $dateContext, array &$warnings): array
    {
        $keys = array_merge([$config['base_date']], $config['base_date_fallbacks']);
        $keys = array_values(array_unique($keys));

        foreach ($keys as $key) {
            $raw = $dateContext[$key] ?? null;
            if ($raw === null || $raw === '') {
                continue;
            }
            try {
                $parsed = Carbon::parse($raw)->startOfDay();

                if ($key !== $config['base_date']) {
                    $warnings[] = sprintf(
                        'Preferred base "%s" missing; used fallback "%s".',
                        $config['base_date'],
                        $key
                    );
                }

                return [$key, $parsed];
            } catch (\Throwable $e) {
                $warnings[] = "Could not parse date for {$key}.";
            }
        }

        $preferred = self::baseDateOptions()[$config['base_date']] ?? $config['base_date'];
        throw new InvalidArgumentException(
            "No usable base date found. Preferred: {$preferred}. Provide at least one of: " . implode(', ', $keys)
        );
    }

    protected static function yearsToAdd(int $feeYear, array $config): int
    {
        return match ($config['years_formula']) {
            self::FORMULA_FEE_YEAR_MINUS_ONE => max(0, $feeYear - 1),
            self::FORMULA_FEE_YEAR_PLUS_OFFSET => max(0, $feeYear + (int) $config['years_offset']),
            self::FORMULA_FIXED_OFFSET => max(0, (int) $config['years_offset']),
            default => max(0, $feeYear),
        };
    }

    protected static function applyDayRule(Carbon $cursor, Carbon $baseDate, array $config): Carbon
    {
        return match ($config['day_rule']) {
            self::DAY_END_OF_MONTH => $cursor->copy()->endOfMonth()->startOfDay(),
            self::DAY_START_OF_MONTH => $cursor->copy()->startOfMonth()->startOfDay(),
            self::DAY_END_OF_YEAR => Carbon::create($cursor->year, 12, 31)->startOfDay(),
            self::DAY_FIXED => self::fixedDayInMonth($cursor, (int) $config['fixed_day']),
            default => self::sameDayClamped($cursor, $baseDate),
        };
    }

    protected static function sameDayClamped(Carbon $cursor, Carbon $baseDate): Carbon
    {
        $day = min($baseDate->day, $cursor->daysInMonth);

        return Carbon::create($cursor->year, $cursor->month, $day)->startOfDay();
    }

    protected static function fixedDayInMonth(Carbon $cursor, int $day): Carbon
    {
        $day = max(1, min($day, $cursor->daysInMonth));

        return Carbon::create($cursor->year, $cursor->month, $day)->startOfDay();
    }

    protected static function applyGracePeriod(Carbon $dueDate, array $grace): Carbon
    {
        $amount = (int) $grace['amount'];
        $endRule = $grace['end_rule'] ?? self::GRACE_SAME_DAY;

        // EPO-style: last day of the Nth month following the due month
        if ($endRule === self::GRACE_END_OF_MONTH) {
            if (($grace['unit'] ?? 'months') === 'days') {
                return $dueDate->copy()->addDays((int) $amount)->endOfMonth()->startOfDay();
            }

            return $dueDate->copy()
                ->startOfMonth()
                ->addMonths((int) $amount)
                ->endOfMonth()
                ->startOfDay();
        }

        $end = $dueDate->copy();
        if (($grace['unit'] ?? 'months') === 'days') {
            $end->addDays((int) $amount);
        } else {
            $end->addMonthsNoOverflow((int) $amount);
        }

        return $end->startOfDay();
    }

    protected static function explain(
        int $feeYear,
        string $baseKey,
        Carbon $baseDate,
        Carbon $dueDate,
        ?Carbon $graceEnd,
        array $config,
        int $yearsAdded
    ): string {
        $baseLabel = self::baseDateOptions()[$baseKey] ?? $baseKey;
        $text = sprintf(
            'Fee year %d: %s (%s) + %d year(s)',
            $feeYear,
            $baseLabel,
            $baseDate->toDateString(),
            $yearsAdded
        );

        if ($config['months_offset']) {
            $text .= sprintf(' %+d month(s)', $config['months_offset']);
        }
        if ($config['days_offset']) {
            $text .= sprintf(' %+d day(s)', $config['days_offset']);
        }
        if ($config['force_month']) {
            $text .= '; forced month ' . Carbon::create(null, $config['force_month'], 1)->format('F');
        }

        $text .= '; ' . (self::dayRuleOptions()[$config['day_rule']] ?? $config['day_rule']);
        $text .= ' → due ' . $dueDate->toDateString();

        if ($graceEnd) {
            $text .= '; grace ends ' . $graceEnd->toDateString();
        }

        return $text;
    }

    /**
     * Grace end for an already-known due date (from Official Fee due_date_rules JSON).
     */
    public static function gracePeriodEndFromDueDate(Carbon $dueDate, mixed $dueDateRules, array $context = []): ?Carbon
    {
        $config = self::effectiveTemplate($dueDateRules, $context);

        $grace = $config['grace_period'] ?? [];
        if (empty($grace['enabled']) || (int) ($grace['amount'] ?? 0) <= 0) {
            return null;
        }

        return self::applyGracePeriod($dueDate->copy()->startOfDay(), $grace);
    }
}
