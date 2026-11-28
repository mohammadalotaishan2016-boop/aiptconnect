<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Add annual fee status: paid_by_third_party
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pt_annual_fee_deadlines')) {
            return;
        }

        // Expand ENUM safely (MySQL)
        DB::statement("ALTER TABLE `pt_annual_fee_deadlines`
            MODIFY COLUMN `status` ENUM(
                'pending',
                'paid',
                'overdue',
                'waived',
                'cancelled',
                'partially_paid',
                'paid_by_third_party'
            ) NOT NULL DEFAULT 'pending'");
    }

    public function down(): void
    {
        if (! Schema::hasTable('pt_annual_fee_deadlines')) {
            return;
        }

        // Revert any rows using the new status before shrinking ENUM
        DB::table('pt_annual_fee_deadlines')
            ->where('status', 'paid_by_third_party')
            ->update(['status' => 'paid']);

        DB::statement("ALTER TABLE `pt_annual_fee_deadlines`
            MODIFY COLUMN `status` ENUM(
                'pending',
                'paid',
                'overdue',
                'waived',
                'cancelled',
                'partially_paid'
            ) NOT NULL DEFAULT 'pending'");
    }
};
