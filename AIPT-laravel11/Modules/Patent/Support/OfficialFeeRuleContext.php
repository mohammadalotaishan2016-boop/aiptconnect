<?php

namespace Modules\Patent\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single source of truth for:
 * - the context a country designation feeds into OfficialFeeDueDateCalculator
 *   (dates, route, main vs divisional, applicant type), and
 * - which pt_official_fee_rules row applies to it.
 *
 * Main designations fall back to the parent patent's PCT / priority dates and route.
 * Divisionals (nested pt_country_details_tkts) use their own dates only; route and
 * applicant type are inherited from the parent designation when not set.
 */
class OfficialFeeRuleContext
{
    public const APPLICANT_TYPES = ['corporate', 'individual'];

    public const DATE_KEYS = [
        'filing_date',
        'pct_date',
        'priority_date',
        'grant_date',
        'publication_date',
        'national_phase_entry_date',
    ];

    /**
     * @param  object|int|null  $detail  pt_country_details_tkts row or id
     * @return array<string, mixed>  date keys (Y-m-d) + route, is_divisional, applicant_type
     */
    public static function forCountryDetail(object|int|null $detail, ?object $patent = null): array
    {
        if (is_int($detail)) {
            $detail = DB::table('pt_country_details_tkts')->where('id', $detail)->first();
        }
        if (! $detail) {
            return [];
        }

        $isDivisional = ($detail->table_type ?? null) === 'pt_country_details_tkts';
        $parentDetail = null;

        if ($isDivisional) {
            $parentDetail = DB::table('pt_country_details_tkts')->where('id', $detail->table_id)->first();
            if (! $patent && $parentDetail && ($parentDetail->table_type ?? null) === 'pt_patent_tkts') {
                $patent = DB::table('pt_patent_tkts')->where('id', $parentDetail->table_id)->first();
            }
        } elseif (! $patent && ($detail->table_type ?? null) === 'pt_patent_tkts') {
            $patent = DB::table('pt_patent_tkts')->where('id', $detail->table_id)->first();
        }

        $context = [];
        foreach (self::DATE_KEYS as $key) {
            $value = $detail->{$key} ?? null;
            if (! $isDivisional && empty($value) && in_array($key, ['pct_date', 'priority_date'], true)) {
                $value = $patent->{$key} ?? null;
            }
            $parsed = self::parseDate($value);
            if ($parsed) {
                $context[$key] = $parsed;
            }
        }

        $route = OfficialFeeDueDateCalculator::normalizeRoute($detail->route ?? null)
            ?? OfficialFeeDueDateCalculator::normalizeRoute($parentDetail->route ?? null)
            ?? OfficialFeeDueDateCalculator::normalizeRoute($patent->route ?? null);

        $context['route'] = $route;
        $context['is_divisional'] = $isDivisional;
        $context['applicant_type'] = self::normalizeApplicantType($detail->applicant_type ?? null)
            ?? self::normalizeApplicantType($parentDetail->applicant_type ?? null);

        return $context;
    }

    /**
     * Best active rule for a country/year. Exact applicant type first; if the designation has no
     * type (or no rule exists for it), corporate then individual. The chosen row's applicant_type
     * tells the caller which schedule was used.
     */
    public static function resolveRule(int $countryId, int $feeYear, ?string $applicantType = null): ?object
    {
        return self::rulesByYear($countryId, $applicantType)->get($feeYear);
    }

    /**
     * @return Collection<int, object>  keyed by fee_year
     */
    public static function rulesByYear(int $countryId, ?string $applicantType = null): Collection
    {
        $order = self::applicantTypePreference($applicantType);

        return self::activeRulesQuery($countryId)
            ->get()
            ->groupBy(fn ($row) => (int) $row->fee_year)
            ->map(function (Collection $rows) use ($order) {
                return $rows->sortBy(function ($row) use ($order) {
                    $pos = array_search($row->applicant_type, $order, true);

                    return [$pos === false ? 99 : $pos, (int) $row->id];
                })->first();
            });
    }

    public static function normalizeApplicantType(mixed $value): ?string
    {
        $value = is_string($value) ? strtolower(trim($value)) : null;

        return in_array($value, self::APPLICANT_TYPES, true) ? $value : null;
    }

    /**
     * @return string[]
     */
    protected static function applicantTypePreference(?string $applicantType): array
    {
        $type = self::normalizeApplicantType($applicantType);

        return $type === 'individual' ? ['individual', 'corporate'] : ['corporate', 'individual'];
    }

    protected static function activeRulesQuery(int $countryId)
    {
        $query = DB::table('pt_official_fee_rules')->where('country_id', $countryId);

        if (Schema::hasColumn('pt_official_fee_rules', 'status')) {
            $query->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 'active');
            });
        }

        return $query;
    }

    /**
     * Free-text columns (e.g. patent priority_date) must not be guessed: "2023" or "05/06/2023" are ambiguous.
     */
    protected static function parseDate(mixed $value): ?string
    {
        return OfficialFeeDueDateCalculator::strictDate($value);
    }
}
