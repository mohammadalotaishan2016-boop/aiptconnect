<?php

namespace Modules\Patent\Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Support\OfficialFeePenaltyCalculator;

class OfficialFeeRulesSeeder extends Seeder
{
  /**
   * Seed pt_official_fee_rules with realistic multi-jurisdiction fee schedules.
   *
   * Approximate fees for development/demo — verify before production use.
   */
  public function run(): void
  {
    if (! Schema::hasTable('pt_official_fee_rules')) {
      $this->command?->warn('Table pt_official_fee_rules does not exist. Run migrations first.');

      return;
    }

    $countries = DB::table('pt_countries')->pluck('id', 'code')->toArray();
    $userId = DB::table('users')->value('id');
    $now = Carbon::now();
    $rules = [];

    $schedules = $this->countrySchedules();

    foreach ($schedules as $code => $schedule) {
      if (! isset($countries[$code])) {
        continue;
      }

      $countryId = $countries[$code];
      $currency = $schedule['currency'];
      $dueMonth = $schedule['due_month'];
      $penaltyTemplate = $schedule['penalty'] ?? 'saudi';
      $status = $schedule['status'] ?? 'active';
      $notesPrefix = $schedule['notes'] ?? "{$code} annual maintenance fee";

      foreach ($schedule['years'] as $year => $fees) {
        foreach (['corporate' => $fees['corporate'], 'individual' => $fees['individual']] as $type => $amount) {
          $rules[] = $this->buildRule(
            $countryId,
            $type,
            $year,
            $dueMonth,
            $amount,
            $currency,
            $status,
            "{$notesPrefix} — Year {$year} ({$type})",
            $this->penaltyConfig($penaltyTemplate, $year, $type),
            $userId,
            $now
          );
        }
      }
    }

    // Additional bulk rows: GCC + North Africa (years 2–15, corporate only)
    $gccBulk = [
      'AE' => ['currency' => 'AED', 'base' => 1000, 'step' => 150, 'due_month' => 3, 'penalty' => 'saudi'],
      'BH' => ['currency' => 'BHD', 'base' => 80, 'step' => 12, 'due_month' => 6, 'penalty' => 'percent'],
      'QA' => ['currency' => 'QAR', 'base' => 900, 'step' => 120, 'due_month' => 1, 'penalty' => 'fixed'],
      'KW' => ['currency' => 'KWD', 'base' => 70, 'step' => 10, 'due_month' => 9, 'penalty' => 'saudi'],
      'OM' => ['currency' => 'OMR', 'base' => 65, 'step' => 9, 'due_month' => 12, 'penalty' => 'none'],
    ];

    foreach ($gccBulk as $code => $cfg) {
      if (! isset($countries[$code])) {
        continue;
      }

      for ($year = 2; $year <= 15; $year++) {
        $fee = $cfg['base'] + ($year * $cfg['step']);
        $rules[] = $this->buildRule(
          $countries[$code],
          'corporate',
          $year,
          $cfg['due_month'],
          $fee,
          $cfg['currency'],
          $year % 5 === 0 ? 'inactive' : 'active',
          "GCC bulk seed — {$code} Year {$year}",
          $this->penaltyConfig($cfg['penalty'], $year, 'corporate'),
          $userId,
          $now
        );
      }
    }

    // European national validations (subset of years, both types)
    $europeBulk = [
      'AT' => ['currency' => 'EUR', 'base' => 120, 'step' => 35],
      'BE' => ['currency' => 'EUR', 'base' => 110, 'step' => 30],
      'CH' => ['currency' => 'CHF', 'base' => 200, 'step' => 55],
      'DK' => ['currency' => 'DKK', 'base' => 900, 'step' => 180],
      'FI' => ['currency' => 'EUR', 'base' => 95, 'step' => 28],
      'IE' => ['currency' => 'EUR', 'base' => 130, 'step' => 40],
      'NO' => ['currency' => 'NOK', 'base' => 1100, 'step' => 220],
      'PT' => ['currency' => 'EUR', 'base' => 85, 'step' => 22],
    ];

    foreach ($europeBulk as $code => $cfg) {
      if (! isset($countries[$code])) {
        continue;
      }

      for ($year = 3; $year <= 20; $year++) {
        $corporate = $cfg['base'] + ($year * $cfg['step']);
        $individual = round($corporate * 0.75, 2);

        foreach (['corporate' => $corporate, 'individual' => $individual] as $type => $amount) {
          $rules[] = $this->buildRule(
            $countries[$code],
            $type,
            $year,
            ($year % 12) + 1,
            $amount,
            $cfg['currency'],
            'active',
            "European validation — {$code} Year {$year}",
            $this->penaltyConfig('percent', $year, $type),
            $userId,
            $now
          );
        }
      }
    }

    if (count($rules) === 0) {
      $this->command?->warn('No official fee rules generated — check pt_countries data.');

      return;
    }

    foreach (array_chunk($rules, 100) as $chunk) {
      DB::table('pt_official_fee_rules')->upsert(
        $chunk,
        ['country_id', 'applicant_type', 'fee_year'],
        ['due_date_month', 'official_fee', 'currency', 'status', 'notes', 'penalty_rules', 'updated_by', 'updated_at']
      );
    }

    $this->command?->info('Seeded ' . count($rules) . ' official fee rules (upserted by country/type/year).');
  }

  private function buildRule(
    int $countryId,
    string $applicantType,
    int $feeYear,
    int $dueMonth,
    float $officialFee,
    string $currency,
    string $status,
    string $notes,
    ?array $penaltyRules,
    ?int $userId,
    Carbon $now
  ): array {
    return [
      'country_id' => $countryId,
      'applicant_type' => $applicantType,
      'fee_year' => $feeYear,
      'due_date_month' => $dueMonth,
      'official_fee' => $officialFee,
      'currency' => $currency,
      'status' => $status,
      'notes' => $notes,
      'penalty_rules' => $penaltyRules ? json_encode($penaltyRules) : null,
      'created_by' => $userId,
      'updated_by' => $userId,
      'created_at' => $now,
      'updated_at' => $now,
    ];
  }

  /**
   * @return array<string, array<string, mixed>>
   */
  private function countrySchedules(): array
  {
    return [
      'US' => [
        'currency' => 'USD',
        'due_month' => 3,
        'penalty' => 'fixed',
        'notes' => 'USPTO maintenance fee',
        'years' => $this->yearFees([
          3 => [2000, 1000], 4 => [2000, 1000], 5 => [2000, 1000], 6 => [2000, 1000],
          7 => [2000, 1000], 8 => [2000, 1000], 9 => [3760, 1880], 10 => [3760, 1880],
          11 => [3760, 1880], 12 => [3760, 1880], 13 => [7700, 3850], 14 => [7700, 3850],
          15 => [7700, 3850], 16 => [7700, 3850], 17 => [7700, 3850], 18 => [7700, 3850],
          19 => [7700, 3850], 20 => [7700, 3850],
        ]),
      ],
      'DE' => [
        'currency' => 'EUR',
        'due_month' => 6,
        'penalty' => 'percent',
        'notes' => 'German national phase / EPO renewal',
        'years' => $this->yearFees([
          3 => [490, 245], 4 => [490, 245], 5 => [590, 295], 6 => [690, 345], 7 => [815, 408],
          8 => [915, 458], 9 => [1040, 520], 10 => [1175, 588], 11 => [1305, 653],
          12 => [1430, 715], 13 => [1560, 780], 14 => [1695, 848], 15 => [1825, 913],
          16 => [1955, 978], 17 => [2080, 1040], 18 => [2210, 1105], 19 => [2335, 1168], 20 => [2465, 1233],
        ]),
      ],
      'JP' => [
        'currency' => 'JPY',
        'due_month' => 4,
        'penalty' => 'saudi',
        'notes' => 'JPO annual registration fee',
        'years' => $this->yearFees([
          1 => [4300, 2150], 2 => [4300, 2150], 3 => [4300, 2150], 4 => [10300, 5150],
          5 => [10300, 5150], 6 => [10300, 5150], 7 => [20600, 10300], 8 => [20600, 10300],
          9 => [20600, 10300], 10 => [40600, 20300], 11 => [40600, 20300], 12 => [40600, 20300],
          13 => [81200, 40600], 14 => [81200, 40600], 15 => [81200, 40600], 16 => [81200, 40600],
          17 => [81200, 40600], 18 => [81200, 40600], 19 => [81200, 40600], 20 => [81200, 40600],
        ]),
      ],
      'CN' => [
        'currency' => 'CNY',
        'due_month' => 2,
        'penalty' => 'percent',
        'notes' => 'CNIPA annual fee',
        'years' => $this->yearFees([
          1 => [900, 450], 2 => [900, 450], 3 => [900, 450], 4 => [1200, 600], 5 => [1200, 600],
          6 => [1200, 600], 7 => [2000, 1000], 8 => [2000, 1000], 9 => [2000, 1000],
          10 => [4000, 2000], 11 => [4000, 2000], 12 => [4000, 2000], 13 => [6000, 3000],
          14 => [6000, 3000], 15 => [6000, 3000], 16 => [8000, 4000], 17 => [8000, 4000],
          18 => [8000, 4000], 19 => [8000, 4000], 20 => [8000, 4000],
        ]),
      ],
      'GB' => [
        'currency' => 'GBP',
        'due_month' => 7,
        'penalty' => 'none',
        'notes' => 'UKIPO renewal fee',
        'years' => $this->yearFees([
          5 => [70, 35], 6 => [90, 45], 7 => [110, 55], 8 => [130, 65], 9 => [150, 75],
          10 => [170, 85], 11 => [190, 95], 12 => [220, 110], 13 => [260, 130], 14 => [300, 150],
          15 => [360, 180], 16 => [420, 210], 17 => [470, 235], 18 => [520, 260], 19 => [570, 285], 20 => [610, 305],
        ]),
      ],
      'SA' => [
        'currency' => 'SAR',
        'due_month' => 7,
        'penalty' => 'saudi',
        'notes' => 'SAIP annual fee',
        'years' => $this->yearFees($this->linearYears(2, 20, 500, 100)),
      ],
      'AE' => [
        'currency' => 'AED',
        'due_month' => 3,
        'penalty' => 'saudi',
        'notes' => 'UAE Ministry of Economy patent annuity',
        'years' => $this->yearFees($this->linearYears(2, 20, 1000, 200)),
      ],
      'EG' => [
        'currency' => 'EGP',
        'due_month' => 5,
        'penalty' => 'fixed',
        'notes' => 'Egyptian Patent Office annual fee',
        'years' => $this->yearFees($this->linearYears(2, 20, 300, 50)),
      ],
      'IN' => [
        'currency' => 'INR',
        'due_month' => 8,
        'penalty' => 'percent',
        'notes' => 'Indian Patent Office renewal',
        'years' => $this->yearFees([
          3 => [800, 400], 4 => [800, 400], 5 => [1200, 600], 6 => [1200, 600], 7 => [2400, 1200],
          8 => [2400, 1200], 9 => [2400, 1200], 10 => [4800, 2400], 11 => [4800, 2400],
          12 => [4800, 2400], 13 => [7200, 3600], 14 => [7200, 3600], 15 => [7200, 3600],
          16 => [9600, 4800], 17 => [9600, 4800], 18 => [9600, 4800], 19 => [9600, 4800], 20 => [9600, 4800],
        ]),
      ],
      'KR' => [
        'currency' => 'KRW',
        'due_month' => 1,
        'penalty' => 'saudi',
        'notes' => 'KIPO annual fee',
        'years' => $this->yearFees($this->linearYears(4, 20, 120000, 45000)),
      ],
      'CA' => [
        'currency' => 'CAD',
        'due_month' => 10,
        'penalty' => 'fixed',
        'notes' => 'CIPO maintenance fee',
        'years' => $this->yearFees([
          2 => [100, 50], 3 => [100, 50], 4 => [200, 100], 5 => [200, 100], 6 => [200, 100],
          7 => [300, 150], 8 => [300, 150], 9 => [300, 150], 10 => [400, 200], 11 => [400, 200],
          12 => [400, 200], 13 => [500, 250], 14 => [500, 250], 15 => [500, 250],
          16 => [600, 300], 17 => [600, 300], 18 => [600, 300], 19 => [600, 300], 20 => [600, 300],
        ]),
      ],
      'AU' => [
        'currency' => 'AUD',
        'due_month' => 11,
        'penalty' => 'percent',
        'notes' => 'IP Australia renewal fee',
        'years' => $this->yearFees($this->linearYears(4, 20, 300, 80)),
      ],
      'BR' => [
        'currency' => 'BRL',
        'due_month' => 12,
        'penalty' => 'fixed',
        'notes' => 'INPI Brazil annual fee',
        'years' => $this->yearFees($this->linearYears(3, 20, 400, 90)),
      ],
      'MX' => [
        'currency' => 'MXN',
        'due_month' => 2,
        'penalty' => 'percent',
        'notes' => 'IMPI Mexico annuity',
        'years' => $this->yearFees($this->linearYears(3, 20, 2500, 600)),
      ],
      'FR' => [
        'currency' => 'EUR',
        'due_month' => 6,
        'penalty' => 'percent',
        'notes' => 'INPI France renewal',
        'years' => $this->yearFees($this->linearYears(3, 20, 90, 25)),
      ],
      'IT' => [
        'currency' => 'EUR',
        'due_month' => 9,
        'penalty' => 'none',
        'notes' => 'UIBM Italy annual fee',
        'years' => $this->yearFees($this->linearYears(5, 20, 60, 18)),
      ],
      'ES' => [
        'currency' => 'EUR',
        'due_month' => 4,
        'penalty' => 'percent',
        'notes' => 'OEPM Spain renewal',
        'years' => $this->yearFees($this->linearYears(3, 20, 75, 20)),
      ],
      'NL' => [
        'currency' => 'EUR',
        'due_month' => 3,
        'penalty' => 'fixed',
        'notes' => 'RVO Netherlands renewal',
        'years' => $this->yearFees($this->linearYears(4, 20, 100, 30)),
      ],
      'CH' => [
        'currency' => 'CHF',
        'due_month' => 5,
        'penalty' => 'saudi',
        'notes' => 'IPI Switzerland annual fee',
        'years' => $this->yearFees($this->linearYears(4, 20, 180, 50)),
      ],
      'SE' => [
        'currency' => 'SEK',
        'due_month' => 8,
        'penalty' => 'percent',
        'notes' => 'PRV Sweden renewal',
        'years' => $this->yearFees($this->linearYears(3, 20, 1200, 350)),
      ],
      'PL' => [
        'currency' => 'PLN',
        'due_month' => 6,
        'penalty' => 'fixed',
        'notes' => 'UPRP Poland annual fee',
        'years' => $this->yearFees($this->linearYears(3, 20, 400, 120)),
      ],
      'TR' => [
        'currency' => 'TRY',
        'due_month' => 7,
        'penalty' => 'saudi',
        'notes' => 'Türk Patent annual fee',
        'years' => $this->yearFees($this->linearYears(2, 20, 1500, 400)),
      ],
      'RU' => [
        'currency' => 'RUB',
        'due_month' => 1,
        'penalty' => 'percent',
        'notes' => 'Rospatent maintenance fee',
        'years' => $this->yearFees($this->linearYears(3, 20, 2500, 800)),
      ],
      'SG' => [
        'currency' => 'SGD',
        'due_month' => 10,
        'penalty' => 'fixed',
        'notes' => 'IPOS Singapore renewal',
        'years' => $this->yearFees($this->linearYears(4, 20, 200, 60)),
      ],
      'MY' => [
        'currency' => 'MYR',
        'due_month' => 2,
        'penalty' => 'percent',
        'notes' => 'MyIPO Malaysia annuity',
        'years' => $this->yearFees($this->linearYears(2, 20, 300, 90)),
      ],
      'TH' => [
        'currency' => 'THB',
        'due_month' => 11,
        'penalty' => 'saudi',
        'notes' => 'DIP Thailand annual fee',
        'years' => $this->yearFees($this->linearYears(4, 20, 2000, 500)),
      ],
      'ID' => [
        'currency' => 'IDR',
        'due_month' => 3,
        'penalty' => 'fixed',
        'notes' => 'DGIP Indonesia annuity',
        'years' => $this->yearFees($this->linearYears(3, 20, 1500000, 400000)),
      ],
      'PH' => [
        'currency' => 'PHP',
        'due_month' => 6,
        'penalty' => 'percent',
        'notes' => 'IPOPHL Philippines renewal',
        'years' => $this->yearFees($this->linearYears(4, 20, 4000, 1200)),
      ],
      'VN' => [
        'currency' => 'VND',
        'due_month' => 5,
        'penalty' => 'saudi',
        'notes' => 'NOIP Vietnam annual fee',
        'years' => $this->yearFees($this->linearYears(2, 20, 800000, 200000)),
      ],
      'ZA' => [
        'currency' => 'ZAR',
        'due_month' => 9,
        'penalty' => 'none',
        'notes' => 'CIPC South Africa renewal',
        'years' => $this->yearFees($this->linearYears(4, 20, 400, 100)),
      ],
      'NG' => [
        'currency' => 'NGN',
        'due_month' => 12,
        'penalty' => 'fixed',
        'notes' => 'Patent Registry Nigeria annuity',
        'years' => $this->yearFees($this->linearYears(2, 20, 25000, 8000)),
      ],
      'KE' => [
        'currency' => 'KES',
        'due_month' => 4,
        'penalty' => 'percent',
        'notes' => 'KIPI Kenya annual fee',
        'years' => $this->yearFees($this->linearYears(3, 20, 15000, 4000)),
      ],
      'JO' => [
        'currency' => 'JOD',
        'due_month' => 8,
        'penalty' => 'saudi',
        'notes' => 'Jordan IP Protection Directorate',
        'years' => $this->yearFees($this->linearYears(2, 15, 50, 15)),
      ],
      'LB' => [
        'currency' => 'USD',
        'due_month' => 6,
        'penalty' => 'fixed',
        'notes' => 'Lebanon MOET patent annuity',
        'years' => $this->yearFees($this->linearYears(2, 12, 120, 35)),
      ],
      'MA' => [
        'currency' => 'MAD',
        'due_month' => 10,
        'penalty' => 'percent',
        'notes' => 'OMPIC Morocco renewal',
        'years' => $this->yearFees($this->linearYears(2, 18, 800, 200)),
      ],
      'TN' => [
        'currency' => 'TND',
        'due_month' => 1,
        'penalty' => 'saudi',
        'notes' => 'INNORPI Tunisia annual fee',
        'years' => $this->yearFees($this->linearYears(2, 15, 60, 18)),
      ],
      'PK' => [
        'currency' => 'PKR',
        'due_month' => 7,
        'penalty' => 'fixed',
        'notes' => 'IPO Pakistan renewal',
        'years' => $this->yearFees($this->linearYears(3, 20, 12000, 4000)),
      ],
    ];
  }

  /**
   * @param  array<int, array{0: float, 1: float}>  $map  year => [corporate, individual]
   * @return array<int, array{corporate: float, individual: float}>
   */
  private function yearFees(array $map): array
  {
    $out = [];
    foreach ($map as $year => [$corporate, $individual]) {
      $out[$year] = ['corporate' => $corporate, 'individual' => $individual];
    }

    return $out;
  }

  /**
   * @return array<int, array{0: float, 1: float}>
   */
  private function linearYears(int $from, int $to, float $base, float $step): array
  {
    $map = [];
    for ($y = $from; $y <= $to; $y++) {
      $corp = $base + ($y * $step);
      $map[$y] = [$corp, round($corp * 0.5, 2)];
    }

    return $map;
  }

  private function penaltyConfig(string $template, int $year, string $applicantType): ?array
  {
    return match ($template) {
      'none' => OfficialFeePenaltyCalculator::normalizeConfig(['enabled' => false, 'tiers' => []]),
      'saudi' => OfficialFeePenaltyCalculator::normalizeConfig([
        'enabled' => true,
        'period_unit' => OfficialFeePenaltyCalculator::PERIOD_UNIT_MONTHS,
        'count_from' => OfficialFeePenaltyCalculator::COUNT_FROM_DUE_DATE,
        'period_calculation' => OfficialFeePenaltyCalculator::CALC_CALENDAR_MONTHS,
        'tiers' => [
          ['from' => 1, 'to' => 3, 'type' => OfficialFeePenaltyCalculator::TYPE_MULTIPLIER, 'value' => 1.0, 'label' => 'Standard payment window'],
          ['from' => 4, 'to' => 6, 'type' => OfficialFeePenaltyCalculator::TYPE_MULTIPLIER, 'value' => 2.0, 'label' => 'First penalty tier (doubled)'],
          ['from' => 7, 'to' => 9, 'type' => OfficialFeePenaltyCalculator::TYPE_SURCHARGE_PERCENT, 'value' => 10.0, 'label' => 'Second penalty tier (+10%)'],
          ['from' => 10, 'to' => null, 'type' => OfficialFeePenaltyCalculator::TYPE_MULTIPLIER, 'value' => 3.0, 'label' => 'Final penalty tier (triple)'],
        ],
      ]),
      'percent' => OfficialFeePenaltyCalculator::normalizeConfig([
        'enabled' => true,
        'period_unit' => OfficialFeePenaltyCalculator::PERIOD_UNIT_MONTHS,
        'count_from' => $year % 2 === 0
          ? OfficialFeePenaltyCalculator::COUNT_FROM_DUE_DATE
          : OfficialFeePenaltyCalculator::COUNT_FROM_GRACE_END,
        'period_calculation' => OfficialFeePenaltyCalculator::CALC_THIRTY_DAY_BUCKETS,
        'tiers' => [
          ['from' => 1, 'to' => 2, 'type' => OfficialFeePenaltyCalculator::TYPE_MULTIPLIER, 'value' => 1.0, 'label' => 'Grace period'],
          ['from' => 3, 'to' => 6, 'type' => OfficialFeePenaltyCalculator::TYPE_SURCHARGE_PERCENT, 'value' => 25.0, 'label' => 'Late surcharge 25%'],
          ['from' => 7, 'to' => null, 'type' => OfficialFeePenaltyCalculator::TYPE_SURCHARGE_PERCENT, 'value' => 50.0, 'label' => 'Extended late surcharge 50%'],
        ],
      ]),
      'fixed' => OfficialFeePenaltyCalculator::normalizeConfig([
        'enabled' => true,
        'period_unit' => OfficialFeePenaltyCalculator::PERIOD_UNIT_DAYS,
        'count_from' => OfficialFeePenaltyCalculator::COUNT_FROM_DUE_DATE,
        'period_calculation' => OfficialFeePenaltyCalculator::CALC_THIRTY_DAY_BUCKETS,
        'tiers' => [
          ['from' => 1, 'to' => 30, 'type' => OfficialFeePenaltyCalculator::TYPE_MULTIPLIER, 'value' => 1.0, 'label' => 'On time'],
          ['from' => 31, 'to' => 90, 'type' => OfficialFeePenaltyCalculator::TYPE_FIXED_SURCHARGE, 'value' => $applicantType === 'corporate' ? 250.0 : 125.0, 'label' => 'Fixed late fee'],
          ['from' => 91, 'to' => 180, 'type' => OfficialFeePenaltyCalculator::TYPE_FIXED_SURCHARGE, 'value' => $applicantType === 'corporate' ? 500.0 : 250.0, 'label' => 'Extended fixed late fee'],
          ['from' => 181, 'to' => null, 'type' => OfficialFeePenaltyCalculator::TYPE_TOTAL_FEE, 'value' => $applicantType === 'corporate' ? 5000.0 : 2500.0, 'label' => 'Maximum penalty total'],
        ],
      ]),
      default => null,
    };
  }
}
