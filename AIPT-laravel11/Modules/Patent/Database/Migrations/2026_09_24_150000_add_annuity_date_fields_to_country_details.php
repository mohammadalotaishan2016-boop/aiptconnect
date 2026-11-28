<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Production-safe: annuity / official-fee date fields on country designations.
 * Idempotent — safe if an earlier migration already added some of these columns.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pt_country_details_tkts')) {
            return;
        }

        // Avoid ->after() so this works even when filing_date position differs per environment
        if (! Schema::hasColumn('pt_country_details_tkts', 'grant_date')) {
            Schema::table('pt_country_details_tkts', function (Blueprint $table) {
                $table->date('grant_date')->nullable();
            });
        }

        if (! Schema::hasColumn('pt_country_details_tkts', 'grant_no')) {
            Schema::table('pt_country_details_tkts', function (Blueprint $table) {
                $table->string('grant_no', 100)->nullable();
            });
        }

        if (! Schema::hasColumn('pt_country_details_tkts', 'publication_date')) {
            Schema::table('pt_country_details_tkts', function (Blueprint $table) {
                $table->date('publication_date')->nullable();
            });
        }

        if (! Schema::hasColumn('pt_country_details_tkts', 'national_phase_entry_date')) {
            Schema::table('pt_country_details_tkts', function (Blueprint $table) {
                $table->date('national_phase_entry_date')->nullable();
            });
        }
    }

    public function down(): void
    {
        // Do not drop — may contain production data
    }
};
