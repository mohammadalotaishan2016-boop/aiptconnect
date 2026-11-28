<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Support\OfficialFeeDueDateCalculator;
use Modules\Patent\Support\OfficialFeePenaltyCalculator;

/**
 * Saudi Arabia + GCC annual fees:
 * - Due Date forced to January (anniversary year kept)
 * - Jan–Mar: no penalty (calendar months 1–3)
 * - Apr–Jun: first penalty tier (months 4–6)
 */
return new class extends Migration
{
    /** @var int[] */
    private array $gccCountryIds = [18, 120, 167, 180, 195, 234]; // BH, KW, OM, QA, SA, UAE

    public function up(): void
    {
        if (! Schema::hasTable('pt_official_fee_rules')) {
            return;
        }

        $hasDueRules = Schema::hasColumn('pt_official_fee_rules', 'due_date_rules');
        $hasPenalty = Schema::hasColumn('pt_official_fee_rules', 'penalty_rules');

        $penalty = OfficialFeePenaltyCalculator::calendarMonthTierConfig();

        $rules = DB::table('pt_official_fee_rules')
            ->whereIn('country_id', $this->gccCountryIds)
            ->where('status', 'active')
            ->orderBy('id')
            ->get();

        foreach ($rules as $rule) {
            $update = [
                'due_date_month' => 1,
                'updated_at' => now(),
            ];

            if ($hasDueRules) {
                $existing = [];
                if (! empty($rule->due_date_rules)) {
                    $existing = is_string($rule->due_date_rules)
                        ? (json_decode($rule->due_date_rules, true) ?: [])
                        : (array) $rule->due_date_rules;
                }

                $due = OfficialFeeDueDateCalculator::normalizeConfig(array_merge($existing, [
                    'base_date' => $existing['base_date'] ?? OfficialFeeDueDateCalculator::BASE_FILING_DATE,
                    'base_date_fallbacks' => $existing['base_date_fallbacks'] ?? [
                        OfficialFeeDueDateCalculator::BASE_PCT_DATE,
                        OfficialFeeDueDateCalculator::BASE_PRIORITY_DATE,
                    ],
                    'years_formula' => $existing['years_formula'] ?? OfficialFeeDueDateCalculator::FORMULA_FEE_YEAR,
                    'day_rule' => $existing['day_rule'] ?? OfficialFeeDueDateCalculator::DAY_SAME,
                    'force_month' => 1,
                    'notes' => trim(($existing['notes'] ?? '') . ' | Due month forced to January; months 1–3 normal, 4–6 first penalty'),
                ]), 1);

                $update['due_date_rules'] = json_encode($due);
            }

            if ($hasPenalty) {
                $update['penalty_rules'] = json_encode($penalty);
            }

            DB::table('pt_official_fee_rules')->where('id', $rule->id)->update($update);
        }
    }

    public function down(): void
    {
        // Intentionally empty — do not restore prior force_month/penalty configs automatically
    }
};
