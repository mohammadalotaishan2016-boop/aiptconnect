<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * HR picks the employee's social insurance situation instead of typing a date:
 * - insured_ten_years: insured for more than 10 years → 2.5 days/month from day one.
 * - insured_full_year: insured for a full year before joining → 1.75 days/month from day one.
 * - insured_less_than_year / not_insured (or empty): 1.25 for the first year of work, then 1.75.
 * Existing dates are mapped to a status before the date column is dropped.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('hr_employees', 'social_insurance_status')) {
            Schema::table('hr_employees', function (Blueprint $table) {
                $table->string('social_insurance_status', 30)->nullable()->after('hire_date');
            });
        }

        if (Schema::hasColumn('hr_employees', 'social_insurance_date')) {
            DB::table('hr_employees')->whereNotNull('social_insurance_date')->whereNull('social_insurance_status')
                ->update(['social_insurance_status' => DB::raw(
                    "CASE WHEN social_insurance_date <= DATE_SUB(hire_date, INTERVAL 1 YEAR) THEN 'insured_full_year' ELSE 'insured_less_than_year' END"
                )]);

            Schema::table('hr_employees', function (Blueprint $table) {
                $table->dropColumn('social_insurance_date');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('hr_employees', 'social_insurance_date')) {
            Schema::table('hr_employees', function (Blueprint $table) {
                $table->date('social_insurance_date')->nullable()->after('hire_date');
            });
        }

        if (Schema::hasColumn('hr_employees', 'social_insurance_status')) {
            Schema::table('hr_employees', function (Blueprint $table) {
                $table->dropColumn('social_insurance_status');
            });
        }
    }
};
