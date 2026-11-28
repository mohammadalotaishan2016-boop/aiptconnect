<?php

namespace Modules\Patent\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Entities\OfficialFeeRule;
use Modules\Patent\Support\OfficialFeeDueDateCalculator;
use Modules\Patent\Support\OfficialFeePenaltyCalculator;
use Modules\Patent\Support\OfficialFeeRuleContext;

/**
 * Official fee rules: CRUD, due-date propagation, and the due-date / penalty previews used by the UI.
 *
 * Methods that take $input expect the raw request input ($request->all()): the due-date and penalty
 * builders read many optional (and nested) keys.
 */
class OfficialFeeService
{
    private const DATE_KEYS = [
        'filing_date',
        'pct_date',
        'priority_date',
        'grant_date',
        'publication_date',
        'national_phase_entry_date',
        'custom_date',
    ];

    /**
     * @param array $filters only filled values: country_id, applicant_type, fee_year, status, search
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $query = OfficialFeeRule::with(['country', 'creator', 'updater']);

        if (isset($filters['country_id'])) {
            $query->where('country_id', $filters['country_id']);
        }

        if (isset($filters['applicant_type'])) {
            $query->where('applicant_type', $filters['applicant_type']);
        }

        if (isset($filters['fee_year'])) {
            $query->where('fee_year', $filters['fee_year']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->whereHas('country', function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%");
                })->orWhere('notes', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('country_id')
            ->orderBy('applicant_type')
            ->orderBy('fee_year')
            ->paginate(20);
    }

    public function countries(): Collection
    {
        return DB::table('pt_countries')->orderBy('name')->get();
    }

    public function find(int $id): OfficialFeeRule
    {
        return OfficialFeeRule::findOrFail($id);
    }

    public function findWithAuthors(int $id): OfficialFeeRule
    {
        return OfficialFeeRule::with(['country', 'creator', 'updater'])->findOrFail($id);
    }

    public function duplicateExists(array $input, ?int $excludeId = null): bool
    {
        $query = OfficialFeeRule::where('country_id', $input['country_id'] ?? null)
            ->where('applicant_type', $input['applicant_type'] ?? null)
            ->where('fee_year', $input['fee_year'] ?? null);

        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }

        return $query->exists();
    }

    /**
     * 'applied' = how many other years also received the due-date rules. An invalid due-date or penalty config
     * comes back with reason 'invalid'.
     *
     * @return array{success: bool, applied?: int, reason?: string, error?: string}
     */
    public function create(array $input, User $user): array
    {
        try {
            $penaltyRules = $this->resolvePenaltyRules($input);
            $dueDateRules = $this->resolveDueDateRules($input);
            $attributes = array_merge($this->baseAttributes($input, $dueDateRules), [
                'created_by' => $user->id,
            ]);
            $attributes = $this->withOptionalRuleColumns($attributes, $dueDateRules, $penaltyRules);

            $rule = OfficialFeeRule::create($attributes);

            $applied = $this->maybePropagateDueDateRules($input, $rule, $user);

            return ['success' => true, 'applied' => $applied];
        } catch (\InvalidArgumentException $e) {
            return ['success' => false, 'reason' => 'invalid', 'error' => $e->getMessage()];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Same result shape as create().
     *
     * @return array{success: bool, applied?: int, reason?: string, error?: string}
     */
    public function update(OfficialFeeRule $rule, array $input, User $user): array
    {
        try {
            $penaltyRules = $this->resolvePenaltyRules($input);
            $dueDateRules = $this->resolveDueDateRules($input);

            $attributes = array_merge($this->baseAttributes($input, $dueDateRules), [
                'updated_by' => $user->id,
            ]);
            $attributes = $this->withOptionalRuleColumns($attributes, $dueDateRules, $penaltyRules);

            $rule->update($attributes);

            $applied = $this->maybePropagateDueDateRules($input, $rule, $user);

            return ['success' => true, 'applied' => $applied];
        } catch (\InvalidArgumentException $e) {
            return ['success' => false, 'reason' => 'invalid', 'error' => $e->getMessage()];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * @return array{success: bool, error?: string}
     */
    public function delete($id): array
    {
        try {
            $rule = OfficialFeeRule::findOrFail($id);
            $rule->delete();

            return ['success' => true];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Active rules for a country + applicant type, with due date and penalty computed from the application
     * dates. With start_year + count: one entry per year, including years that have no rule.
     */
    public function rulesForApplication(array $input): array
    {
        $dateContext = $this->dateContext($input);
        $filingDate = ! empty($dateContext['filing_date'])
            ? Carbon::parse($dateContext['filing_date'])->startOfDay()
            : null;

        if ($this->isFilled($input, 'start_year') && $this->isFilled($input, 'count')) {
            return $this->bulkRules(
                (int) $input['country_id'],
                $input['applicant_type'],
                (int) $input['start_year'],
                (int) $input['count'],
                $dateContext,
                $filingDate
            );
        }

        $query = OfficialFeeRule::where('country_id', $input['country_id'] ?? null)
            ->where('applicant_type', $input['applicant_type'] ?? null)
            ->where('status', 'active');

        if ($this->isFilled($input, 'fee_year')) {
            $query->where('fee_year', $input['fee_year']);
        }

        $rules = $query->orderBy('fee_year')->get();

        return [
            'success' => true,
            'designation' => $this->designationSummary($dateContext, $input['applicant_type'] ?? null),
            'rules' => $rules->map(fn ($rule) => $this->formatRule($rule, $dateContext)),
        ];
    }

    /**
     * previewDueDates() for the controller: on success the JSON body; an invalid config / missing sample date comes
     * back with reason 'invalid', any other error with its message.
     *
     * @return array{success: bool, reason?: string, error?: string}
     */
    public function tryPreviewDueDates(array $input): array
    {
        try {
            return $this->previewDueDates($input);
        } catch (\InvalidArgumentException $e) {
            // Also covers "Provide at least one sample date …"
            return ['success' => false, 'reason' => 'invalid', 'error' => $e->getMessage()];
        } catch (\Exception $e) {
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * previewPenalty() for the controller: on success the JSON body; invalid tiers come back with reason 'invalid'.
     * Other errors are not caught (as before).
     *
     * @return array{success: bool, reason?: string, error?: string}
     */
    public function tryPreviewPenalty(array $input): array
    {
        try {
            return $this->previewPenalty($input);
        } catch (\InvalidArgumentException $e) {
            return ['success' => false, 'reason' => 'invalid', 'error' => $e->getMessage()];
        }
    }

    /**
     * Due dates for years from..to, from a saved rule (rule_id) or the form config + sample dates.
     *
     * @throws \InvalidArgumentException invalid config, or no sample date
     */
    public function previewDueDates(array $input): array
    {
        $legacyMonth = $this->isFilled($input, 'due_force_month')
            ? (int) $input['due_force_month']
            : ($this->isFilled($input, 'due_date_month') ? (int) $input['due_date_month'] : null);

        if ($this->isFilled($input, 'rule_id')) {
            $rule = OfficialFeeRule::findOrFail($input['rule_id']);
            $config = $rule->due_date_config;
            $legacyMonth = (int) $rule->due_date_month;
        } else {
            $config = OfficialFeeDueDateCalculator::validateAndBuildFromRequest(
                $input,
                $legacyMonth
            );
        }

        $dateContext = $this->dateContext($input);
        if (empty($this->datesOnly($dateContext))) {
            throw new \InvalidArgumentException('Provide at least one sample date (filing, PCT, priority, grant, publication, etc.).');
        }

        $from = (int) (($input['from_year'] ?? null) ?: ($input['fee_year'] ?? null) ?: 1);
        $to = (int) (($input['to_year'] ?? null) ?: min(20, $from + 4));
        if ($this->isFilled($input, 'fee_year') && ! $this->isFilled($input, 'from_year')) {
            $from = (int) $input['fee_year'];
            $to = $from;
        }

        $rows = OfficialFeeDueDateCalculator::previewRange(
            $from,
            $to,
            $config,
            $dateContext,
            $legacyMonth
        );

        $formatted = [];
        foreach ($rows as $year => $row) {
            if (! empty($row['error'])) {
                $formatted[] = [
                    'fee_year' => (int) $year,
                    'error' => $row['error'],
                ];
                continue;
            }

            $formatted[] = [
                'fee_year' => (int) $year,
                'due_date' => $row['due_date']->toDateString(),
                'grace_period_end' => $row['grace_period_end']?->toDateString(),
                'base_date_used' => $row['base_date_used'],
                'base_date_value' => $row['base_date_value'],
                'years_added' => $row['years_added'],
                'case_label' => $row['case']['label'] ?? 'Default',
                'case_index' => $row['case']['index'] ?? null,
                'case_reasons' => $row['case']['reasons'] ?? [],
                'combine' => $row['combine'] ?? null,
                'explanation' => $row['explanation'],
                'warnings' => $row['warnings'],
            ];
        }

        return [
            'success' => true,
            'summary' => OfficialFeeDueDateCalculator::describe($config, $legacyMonth),
            'config' => $config,
            'issues' => OfficialFeeDueDateCalculator::analyzeCases(
                OfficialFeeDueDateCalculator::normalizeConfig($config, $legacyMonth)
            ),
            'years' => $formatted,
        ];
    }

    /**
     * Penalty for a base fee + due date, from a saved rule (rule_id) or the form tiers.
     *
     * @throws \InvalidArgumentException invalid tiers
     */
    public function previewPenalty(array $input): array
    {
        $penaltyConfig = null;
        if ($this->isFilled($input, 'rule_id')) {
            $rule = OfficialFeeRule::find($input['rule_id']);
            $penaltyConfig = $rule?->penalty_rules;
        } else {
            $penaltyConfig = OfficialFeePenaltyCalculator::validateAndBuildFromRequest($input);
        }

        $result = OfficialFeePenaltyCalculator::calculate(
            (float) $input['official_fee'],
            Carbon::parse($input['due_date'])->startOfDay(),
            $penaltyConfig,
            $this->isFilled($input, 'as_of_date') ? Carbon::parse($input['as_of_date'])->startOfDay() : Carbon::today(),
            $this->isFilled($input, 'grace_period_end') ? Carbon::parse($input['grace_period_end'])->startOfDay() : null
        );

        return [
            'success' => true,
            'data' => $result,
            'summary' => OfficialFeePenaltyCalculator::describeTiers($penaltyConfig),
        ];
    }

    /**
     * What the due-date engine knows about the application, so the UI can confirm the calculation path.
     */
    private function designationSummary(array $dateContext, ?string $requestedApplicantType): array
    {
        $baseOptions = OfficialFeeDueDateCalculator::baseDateOptions();
        $dates = [];
        foreach ($this->datesOnly($dateContext) as $key => $value) {
            $dates[] = ['key' => $key, 'label' => $baseOptions[$key] ?? $key, 'value' => $value];
        }

        $designationType = OfficialFeeRuleContext::normalizeApplicantType($dateContext['applicant_type'] ?? null);
        $requested = OfficialFeeRuleContext::normalizeApplicantType($requestedApplicantType);

        return [
            'route' => $dateContext['route'] ?? null,
            'is_divisional' => (bool) ($dateContext['is_divisional'] ?? false),
            'applicant_type' => $designationType,
            'requested_applicant_type' => $requested,
            'applicant_type_mismatch' => $designationType !== null && $requested !== null && $designationType !== $requested,
            'dates' => $dates,
            'has_dates' => ! empty($dates),
        ];
    }

    private function bulkRules(
        int $countryId,
        string $applicantType,
        int $startYear,
        int $count,
        array $dateContext,
        ?Carbon $filingDate
    ): array {
        $endYear = min($startYear + $count - 1, 20);
        $feeYears = range($startYear, $endYear);

        $rulesByYear = OfficialFeeRule::where('country_id', $countryId)
            ->where('applicant_type', $applicantType)
            ->where('status', 'active')
            ->whereIn('fee_year', $feeYears)
            ->orderBy('fee_year')
            ->get()
            ->keyBy('fee_year');

        $years = [];
        $totalOfficial = 0.0;
        $totalPenalty = 0.0;
        $currency = null;
        $withRules = 0;

        foreach ($feeYears as $feeYear) {
            $rule = $rulesByYear->get($feeYear);
            if ($rule) {
                $formatted = $this->formatRule($rule, $dateContext);
                $withRules++;
                $totalOfficial += (float) $rule->official_fee;
                $totalPenalty += (float) ($formatted['penalty_amount'] ?? 0);
                $currency = $currency ?? $rule->currency;
            } else {
                $dueDate = null;
                try {
                    if (! empty($this->datesOnly($dateContext))) {
                        $calc = OfficialFeeDueDateCalculator::calculate(
                            $feeYear,
                            null,
                            $dateContext,
                            1
                        );
                        $dueDate = $calc['due_date']->toDateString();
                    } elseif ($filingDate) {
                        $dueDate = OfficialFeeRule::computeAnnuityDueDate($filingDate, $feeYear, 1)->toDateString();
                    }
                } catch (\Throwable $e) {
                    $dueDate = null;
                }

                $formatted = [
                    'fee_year' => $feeYear,
                    'found' => false,
                    'official_fee' => null,
                    'penalty_amount' => 0,
                    'due_date' => $dueDate,
                    'due_date_source' => 'no_rule',
                ];
            }

            $years[] = $formatted;
        }

        return [
            'success' => true,
            'start_year' => $startYear,
            'count' => count($feeYears),
            'currency' => $currency,
            'filing_date' => $filingDate?->toDateString(),
            'date_context' => $dateContext,
            'designation' => $this->designationSummary($dateContext, $applicantType),
            'years' => $years,
            'rules' => $years,
            'totals' => [
                'official_fee' => round($totalOfficial, 2),
                'penalty_amount' => round($totalPenalty, 2),
                'grand_total' => round($totalOfficial + $totalPenalty, 2),
                'years_with_rules' => $withRules,
                'years_missing' => count($feeYears) - $withRules,
            ],
        ];
    }

    private function formatRule(OfficialFeeRule $rule, array $dateContext = []): array
    {
        $dueCalc = null;
        $dueDate = null;
        $graceEnd = null;
        $dueExplanation = null;
        $dueWarnings = [];
        $dueSource = 'no_dates';

        if (! empty($this->datesOnly($dateContext))) {
            try {
                $dueCalc = $rule->computeDueDate((int) $rule->fee_year, $dateContext);
                $dueDate = $dueCalc['due_date'];
                $graceEnd = $dueCalc['grace_period_end'];
                $dueExplanation = $dueCalc['explanation'];
                $dueWarnings = $dueCalc['warnings'];
                $dueSource = 'application_dates';
            } catch (\Throwable $e) {
                $dueSource = 'error';
                $dueWarnings[] = $e->getMessage();
            }
        }

        $baseOptions = OfficialFeeDueDateCalculator::baseDateOptions();
        $caseIndex = $dueCalc['case']['index'] ?? null;
        $preferredBase = $caseIndex !== null
            ? ($dueCalc['config']['cases'][$caseIndex]['base_date'] ?? null)
            : ($dueCalc['config']['base_date'] ?? ($rule->due_date_config['base_date'] ?? null));
        $baseUsed = $dueCalc['base_date_used'] ?? null;

        $penaltyAmount = 0.0;
        $totalWithPenalty = (float) $rule->official_fee;
        $penaltyTierLabel = null;
        $penaltySummary = null;
        $isOverdue = $dueDate && $dueDate->lt(Carbon::today());

        if ($rule->hasPenaltyRules() && $dueDate) {
            $penaltyCalc = $rule->calculatePenalty(Carbon::today(), $dueDate, $graceEnd);
            $penaltyAmount = (float) ($penaltyCalc['penalty_amount'] ?? 0);
            $totalWithPenalty = (float) ($penaltyCalc['total_official_fee'] ?? $rule->official_fee);
            $penaltyTierLabel = $penaltyCalc['tier_label'] ?? null;
            $penaltySummary = $penaltyCalc['effect_description'] ?? $rule->penalty_summary;
        }

        return [
            'id' => $rule->id,
            'fee_year' => $rule->fee_year,
            'found' => true,
            'due_date_month' => $rule->due_date_month,
            'month_name' => $rule->month_name,
            'due_date_rules' => $rule->due_date_config,
            'due_date_summary' => $rule->due_date_summary,
            'due_date_explanation' => $dueExplanation,
            'due_date_case' => $dueCalc['case']['label'] ?? null,
            'due_date_case_index' => $dueCalc['case']['index'] ?? null,
            'due_date_case_reasons' => $dueCalc['case']['reasons'] ?? [],
            'due_date_has_cases' => ! empty($rule->due_date_config['cases'] ?? []),
            'due_date_source' => $dueSource,
            'due_date_base_preferred' => $preferredBase,
            'due_date_base_preferred_label' => $preferredBase ? ($baseOptions[$preferredBase] ?? $preferredBase) : null,
            'due_date_base_used' => $baseUsed,
            'due_date_base_used_label' => $baseUsed ? ($baseOptions[$baseUsed] ?? $baseUsed) : null,
            'due_date_base_value' => $dueCalc['base_date_value'] ?? null,
            'due_date_base_fallback' => $baseUsed !== null && $preferredBase !== null && $baseUsed !== $preferredBase,
            'due_date_combine' => $dueCalc['combine'] ?? null,
            'due_date_warnings' => $dueWarnings,
            'grace_period_end' => $graceEnd?->toDateString(),
            'official_fee' => (float) $rule->official_fee,
            'due_date' => $dueDate?->toDateString(),
            'currency' => $rule->currency,
            'penalty_enabled' => $rule->hasPenaltyRules(),
            'penalty_summary' => $rule->penalty_summary,
            'penalty_rules' => $rule->penalty_config,
            'penalty_amount' => round($penaltyAmount, 2),
            'total_official_with_penalty' => round($totalWithPenalty, 2),
            'penalty_tier_label' => $penaltyTierLabel,
            'penalty_detail' => $penaltySummary,
            'is_overdue' => $isOverdue,
        ];
    }

    private function baseAttributes(array $input, array $dueDateRules): array
    {
        $forceMonth = $dueDateRules['force_month']
            ?? ($this->isFilled($input, 'due_date_month') ? (int) $input['due_date_month'] : null)
            ?? 1;

        return [
            'country_id' => $input['country_id'] ?? null,
            'applicant_type' => $input['applicant_type'] ?? null,
            'fee_year' => $input['fee_year'] ?? null,
            'due_date_month' => max(1, min(12, (int) $forceMonth)),
            'official_fee' => $input['official_fee'] ?? null,
            'currency' => strtoupper($input['currency'] ?? ''),
            'status' => $input['status'] ?? null,
            'notes' => $input['notes'] ?? null,
        ];
    }

    private function resolvePenaltyRules(array $input): ?array
    {
        if (! filter_var($input['penalty_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return null;
        }

        return OfficialFeePenaltyCalculator::validateAndBuildFromRequest($input);
    }

    private function resolveDueDateRules(array $input): array
    {
        $legacyMonth = $this->isFilled($input, 'due_force_month')
            ? (int) $input['due_force_month']
            : ($this->isFilled($input, 'due_date_month') ? (int) $input['due_date_month'] : null);

        return OfficialFeeDueDateCalculator::validateAndBuildFromRequest(
            $input,
            $legacyMonth
        );
    }

    /**
     * Optionally copy due-date rules to all other years for same country + applicant type.
     */
    private function maybePropagateDueDateRules(array $input, OfficialFeeRule $rule, User $user): int
    {
        if (! filter_var($input['apply_due_rules_to_all_years'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            return 0;
        }

        $forceMonth = (int) ($rule->due_date_rules['force_month'] ?? $rule->due_date_month ?? 1);

        $payload = [
            'due_date_month' => $forceMonth,
            'updated_by' => $user->id,
            'updated_at' => now(),
        ];
        if (Schema::hasColumn('pt_official_fee_rules', 'due_date_rules')) {
            $payload['due_date_rules'] = json_encode($rule->due_date_rules);
        }

        return OfficialFeeRule::where('country_id', $rule->country_id)
            ->where('applicant_type', $rule->applicant_type)
            ->where('id', '!=', $rule->id)
            ->update($payload);
    }

    /**
     * Attach JSON rule columns only when present (production may lag migrations).
     */
    private function withOptionalRuleColumns(array $attributes, ?array $dueDateRules, ?array $penaltyRules): array
    {
        if (Schema::hasColumn('pt_official_fee_rules', 'due_date_rules')) {
            $attributes['due_date_rules'] = $dueDateRules;
        }
        if (Schema::hasColumn('pt_official_fee_rules', 'penalty_rules')) {
            $attributes['penalty_rules'] = $penaltyRules;
        }

        return $attributes;
    }

    /**
     * Application dates (+ route, divisional flag): from the country detail when given, else from the input.
     */
    private function dateContext(array $input): array
    {
        if ($this->isFilled($input, 'country_detail_id')) {
            $fromDetail = OfficialFeeRuleContext::forCountryDetail((int) $input['country_detail_id']);
            if ($fromDetail) {
                return $fromDetail;
            }
        }

        $context = [];
        foreach (self::DATE_KEYS as $key) {
            if ($this->isFilled($input, $key)) {
                $context[$key] = Carbon::parse($input[$key])->toDateString();
            }
        }

        if ($this->isFilled($input, 'route')) {
            $context['route'] = OfficialFeeDueDateCalculator::normalizeRoute($input['route']);
        }
        if (array_key_exists('is_divisional', $input)) {
            $context['is_divisional'] = filter_var($input['is_divisional'], FILTER_VALIDATE_BOOLEAN);
        }

        return $context;
    }

    /**
     * Only the date keys — used to decide whether a context has anything to calculate from.
     */
    private function datesOnly(array $context): array
    {
        return array_filter(array_intersect_key($context, array_flip(OfficialFeeRuleContext::DATE_KEYS)));
    }

    /**
     * Same rule as Request::filled(): present and not an empty string.
     */
    private function isFilled(array $input, string $key): bool
    {
        $value = $input[$key] ?? null;

        return is_bool($value) || is_array($value) || trim((string) $value) !== '';
    }
}
