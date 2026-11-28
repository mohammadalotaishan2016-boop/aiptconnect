<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Patent\Support\OfficialFeeDueDateCalculator;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pt_official_fee_rules', 'due_date_rules')) {
            Schema::table('pt_official_fee_rules', function (Blueprint $table) {
                $table->json('due_date_rules')->nullable()->after('due_date_month')
                    ->comment('Dynamic due-date calculation config (base date, formula, day rule, grace)');
            });
        }

        // Optional filing dates needed for grant/publication-based annuity rules
        if (Schema::hasTable('pt_country_details_tkts')) {
            if (! Schema::hasColumn('pt_country_details_tkts', 'grant_date')) {
                Schema::table('pt_country_details_tkts', function (Blueprint $table) {
                    $table->date('grant_date')->nullable()->after('filing_date');
                });
            }
            if (! Schema::hasColumn('pt_country_details_tkts', 'grant_no')) {
                Schema::table('pt_country_details_tkts', function (Blueprint $table) {
                    $table->string('grant_no', 100)->nullable()->after('grant_date');
                });
            }
            if (! Schema::hasColumn('pt_country_details_tkts', 'publication_date')) {
                Schema::table('pt_country_details_tkts', function (Blueprint $table) {
                    $table->date('publication_date')->nullable()->after('grant_no');
                });
            }
            if (! Schema::hasColumn('pt_country_details_tkts', 'national_phase_entry_date')) {
                Schema::table('pt_country_details_tkts', function (Blueprint $table) {
                    $table->date('national_phase_entry_date')->nullable()->after('publication_date');
                });
            }
        }

        // Backfill legacy rules: keep prior behaviour (filing + fee_year + forced month)
        if (Schema::hasColumn('pt_official_fee_rules', 'due_date_rules')) {
            DB::table('pt_official_fee_rules')
                ->whereNull('due_date_rules')
                ->orderBy('id')
                ->chunkById(200, function ($rows) {
                    foreach ($rows as $row) {
                        $config = OfficialFeeDueDateCalculator::normalizeConfig([
                            'base_date' => OfficialFeeDueDateCalculator::BASE_FILING_DATE,
                            'base_date_fallbacks' => [
                                OfficialFeeDueDateCalculator::BASE_PCT_DATE,
                                OfficialFeeDueDateCalculator::BASE_PRIORITY_DATE,
                            ],
                            'years_formula' => OfficialFeeDueDateCalculator::FORMULA_FEE_YEAR,
                            'day_rule' => OfficialFeeDueDateCalculator::DAY_SAME,
                            'force_month' => (int) ($row->due_date_month ?: 1),
                            'notes' => 'Migrated from legacy due_date_month',
                        ], (int) ($row->due_date_month ?: 1));

                        DB::table('pt_official_fee_rules')
                            ->where('id', $row->id)
                            ->update([
                                'due_date_rules' => json_encode($config),
                                'updated_at' => now(),
                            ]);
                    }
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pt_official_fee_rules', 'due_date_rules')) {
            Schema::table('pt_official_fee_rules', function (Blueprint $table) {
                $table->dropColumn('due_date_rules');
            });
        }

        // Keep country-detail date columns on rollback to avoid data loss
    }
};
