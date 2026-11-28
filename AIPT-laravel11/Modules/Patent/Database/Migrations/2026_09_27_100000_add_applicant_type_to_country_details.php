<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Applicant type per country designation — selects the corporate / individual Official Fee Rule schedule.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pt_country_details_tkts') || Schema::hasColumn('pt_country_details_tkts', 'applicant_type')) {
            return;
        }

        Schema::table('pt_country_details_tkts', function (Blueprint $table) {
            $table->string('applicant_type', 20)->nullable()->after('route')
                ->comment('corporate | individual — Official Fee Rules schedule; NULL = corporate');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('pt_country_details_tkts', 'applicant_type')) {
            Schema::table('pt_country_details_tkts', function (Blueprint $table) {
                $table->dropColumn('applicant_type');
            });
        }
    }
};
