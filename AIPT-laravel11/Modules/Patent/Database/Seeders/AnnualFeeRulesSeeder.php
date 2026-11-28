<?php

namespace Modules\Patent\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class AnnualFeeRulesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Annual fee rules based on real-world patent office fee schedules.
     * Note: Fees are approximate and should be verified for production use.
     */
    public function run(): void
    {
        // Get country IDs
        $countries = DB::table('pt_countries')->pluck('id', 'code')->toArray();

        $rules = [];
        $now = Carbon::now();

        // USPTO - United States Patent and Trademark Office
        if (isset($countries['US'])) {
            $usRates = [
                3 => 2000, 4 => 2000, 5 => 2000, 6 => 2000, 7 => 2000, 8 => 2000,
                9 => 3760, 10 => 3760, 11 => 3760, 12 => 3760, 
                13 => 7700, 14 => 7700, 15 => 7700, 16 => 7700, 17 => 7700, 18 => 7700, 19 => 7700, 20 => 7700
            ];
            foreach ($usRates as $year => $fee) {
                $rules[] = $this->buildRule($countries['US'], $year, $fee, 'USD', 'grant_date', 180, 50, 24, 50, 50, 75, 'USPTO maintenance fee - Year ' . $year, $now);
            }
        }

        // EPO - European Patent Office (Germany as representative)
        if (isset($countries['DE'])) {
            $epoRates = [
                3 => 490, 4 => 490, 5 => 590, 6 => 690, 7 => 815, 8 => 915,
                9 => 1040, 10 => 1175, 11 => 1305, 12 => 1430, 13 => 1560,
                14 => 1695, 15 => 1825, 16 => 1955, 17 => 2080, 18 => 2210, 19 => 2335, 20 => 2465
            ];
            foreach ($epoRates as $year => $fee) {
                $rules[] = $this->buildRule($countries['DE'], $year, $fee, 'EUR', 'filing_date', 180, 50, 6, 50, 0, 0, 'EPO/German national phase - Year ' . $year, $now);
            }
        }

        // Japan Patent Office
        if (isset($countries['JP'])) {
            $jpRates = [
                1 => 4300, 2 => 4300, 3 => 4300, 4 => 10300, 5 => 10300, 6 => 10300,
                7 => 20600, 8 => 20600, 9 => 20600, 10 => 40600, 11 => 40600, 12 => 40600,
                13 => 81200, 14 => 81200, 15 => 81200, 16 => 81200, 17 => 81200, 18 => 81200, 19 => 81200, 20 => 81200
            ];
            foreach ($jpRates as $year => $fee) {
                $rules[] = $this->buildRule($countries['JP'], $year, $fee, 'JPY', 'filing_date', 180, 100, 6, 100, 50, 0, 'JPO annual fee - Year ' . $year, $now);
            }
        }

        // China CNIPA
        if (isset($countries['CN'])) {
            $cnRates = [
                1 => 900, 2 => 900, 3 => 900, 4 => 1200, 5 => 1200, 6 => 1200,
                7 => 2000, 8 => 2000, 9 => 2000, 10 => 4000, 11 => 4000, 12 => 4000,
                13 => 6000, 14 => 6000, 15 => 6000, 16 => 8000, 17 => 8000, 18 => 8000, 19 => 8000, 20 => 8000
            ];
            foreach ($cnRates as $year => $fee) {
                $rules[] = $this->buildRule($countries['CN'], $year, $fee, 'CNY', 'filing_date', 180, 25, 6, 25, 70, 0, 'CNIPA annual fee - Year ' . $year, $now);
            }
        }

        // United Kingdom UKIPO
        if (isset($countries['GB'])) {
            $gbRates = [
                5 => 70, 6 => 90, 7 => 110, 8 => 130, 9 => 150,
                10 => 170, 11 => 190, 12 => 220, 13 => 260, 14 => 300,
                15 => 360, 16 => 420, 17 => 470, 18 => 520, 19 => 570, 20 => 610
            ];
            foreach ($gbRates as $year => $fee) {
                $rules[] = $this->buildRule($countries['GB'], $year, $fee, 'GBP', 'filing_date', 180, 50, 6, 50, 0, 0, 'UKIPO renewal fee - Year ' . $year, $now);
            }
        }

        // Saudi Arabia SAIP
        if (isset($countries['SA'])) {
            for ($year = 2; $year <= 20; $year++) {
                $fee = 500 + ($year * 100);
                $rules[] = $this->buildRule($countries['SA'], $year, $fee, 'SAR', 'filing_date', 90, 50, 6, 100, 0, 0, 'SAIP annual fee - Year ' . $year, $now);
            }
        }

        // UAE (United Arab Emirates)
        if (isset($countries['AE'])) {
            for ($year = 2; $year <= 20; $year++) {
                $fee = 1000 + ($year * 200);
                $rules[] = $this->buildRule($countries['AE'], $year, $fee, 'AED', 'filing_date', 90, 50, 6, 100, 0, 0, 'UAE annual fee - Year ' . $year, $now);
            }
        }

        // Egypt
        if (isset($countries['EG'])) {
            for ($year = 2; $year <= 20; $year++) {
                $fee = 300 + ($year * 50);
                $rules[] = $this->buildRule($countries['EG'], $year, $fee, 'EGP', 'filing_date', 90, 50, 6, 100, 0, 0, 'Egypt annual fee - Year ' . $year, $now);
            }
        }

        // Insert rules
        if (Schema::hasTable('pt_annual_fee_country_rules') && count($rules) > 0) {
            // Clear existing rules
            DB::table('pt_annual_fee_country_rules')->truncate();
            
            // Insert in chunks
            foreach (array_chunk($rules, 50) as $chunk) {
                DB::table('pt_annual_fee_country_rules')->insert($chunk);
            }
            
            $this->command->info('Inserted ' . count($rules) . ' annual fee rules.');
        } else {
            $this->command->warn('Table pt_annual_fee_country_rules does not exist or no rules to insert. Skipping seeder.');
        }
    }

    /**
     * Build a rule array with the correct structure
     */
    private function buildRule(
        int $countryId, 
        int $year, 
        float $fee, 
        string $currency, 
        string $dueDateBasis, 
        int $gracePeriodDays, 
        float $graceSurchargePercent, 
        int $latePaymentDays, 
        float $lateSurchargePercent, 
        float $smallEntityDiscount, 
        float $microEntityDiscount, 
        string $notes,
        Carbon $now
    ): array {
        return [
            'country_id' => $countryId,
            'patent_type' => 'patent',
            'year_number' => $year,
            'official_fee' => $fee,
            'fee_currency' => $currency,
            'due_date_basis' => $dueDateBasis,
            'due_month_offset' => $year * 12,
            'due_day' => null,
            'grace_period_days' => $gracePeriodDays,
            'grace_period_surcharge_percent' => $graceSurchargePercent,
            'grace_period_surcharge_fixed' => 0,
            'late_payment_days' => $latePaymentDays,
            'late_payment_surcharge_percent' => $lateSurchargePercent,
            'late_payment_surcharge_fixed' => 0,
            'small_entity_discount' => $smallEntityDiscount,
            'micro_entity_discount' => $microEntityDiscount,
            'is_active' => true,
            'effective_from' => $now->copy()->startOfYear(),
            'effective_until' => null,
            'notes' => $notes,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }
}
