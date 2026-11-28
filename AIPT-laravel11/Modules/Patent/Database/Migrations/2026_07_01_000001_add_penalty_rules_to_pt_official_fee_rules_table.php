<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pt_official_fee_rules', function (Blueprint $table) {
            if (! Schema::hasColumn('pt_official_fee_rules', 'penalty_rules')) {
                $table->json('penalty_rules')->nullable()->after('notes')
                    ->comment('Tiered late-payment penalty config (periods, multipliers, surcharges)');
            }
        });
    }

    public function down(): void
    {
        Schema::table('pt_official_fee_rules', function (Blueprint $table) {
            if (Schema::hasColumn('pt_official_fee_rules', 'penalty_rules')) {
                $table->dropColumn('penalty_rules');
            }
        });
    }
};
