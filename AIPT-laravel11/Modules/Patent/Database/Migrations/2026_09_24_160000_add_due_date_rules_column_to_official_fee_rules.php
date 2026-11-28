<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Production-safe: due_date_rules (+ penalty_rules if missing) on official fee rules.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pt_official_fee_rules')) {
            return;
        }

        if (! Schema::hasColumn('pt_official_fee_rules', 'due_date_rules')) {
            Schema::table('pt_official_fee_rules', function (Blueprint $table) {
                $table->json('due_date_rules')->nullable()
                    ->comment('Dynamic due-date calculation config (base date, formula, day rule, grace)');
            });
        }

        if (! Schema::hasColumn('pt_official_fee_rules', 'penalty_rules')) {
            Schema::table('pt_official_fee_rules', function (Blueprint $table) {
                $table->json('penalty_rules')->nullable()
                    ->comment('Tiered late-payment penalty config');
            });
        }
    }

    public function down(): void
    {
        // Keep columns — may contain production config
    }
};
