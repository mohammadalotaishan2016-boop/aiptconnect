<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - leave_type: enum -> string, so new types come from hr_leave_types instead of a schema change.
 * - status: some databases still have the original enum without manager_approved / hr_approved,
 *   which silently stored '' for the two-step approval.
 * - leave balances: integer -> decimal, the annual allowance accrues 1.25 / 1.75 / 2.5 days a month.
 * - employees: social_insurance_date drives the annual-leave tier (1.25 until insured for a full year).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hr_leaves', function (Blueprint $table) {
            $table->string('leave_type', 50)->default('vacation')->change();
            $table->string('status', 30)->default('pending')->change();
        });

        Schema::table('hr_leave_balances', function (Blueprint $table) {
            $table->string('leave_type', 50)->default('vacation')->change();
            $table->decimal('total_days', 6, 2)->change();
            $table->decimal('used_days', 6, 2)->default(0)->change();
            $table->decimal('remaining_days', 6, 2)->change();
            $table->decimal('carried_over_days', 6, 2)->default(0)->change();
        });

        Schema::table('hr_employees', function (Blueprint $table) {
            if (! Schema::hasColumn('hr_employees', 'social_insurance_date')) {
                $table->date('social_insurance_date')->nullable()->after('hire_date');
            }
        });

        // Annual balances are now computed from the accrual. Days HR added on top of the old flat
        // 21 (bulk add, e.g. public holidays) are kept as an adjustment so nobody loses them.
        DB::table('hr_leave_balances')
            ->where('leave_type', 'vacation')
            ->where('total_days', '>', 21)
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->each(function ($row) {
                $custom = json_decode($row->custom_fields ?? '[]', true) ?: [];
                if (isset($custom['adjustment_days'])) {
                    return;
                }
                $custom['adjustment_days'] = round((float) $row->total_days - 21, 2);
                DB::table('hr_leave_balances')->where('id', $row->id)->update(['custom_fields' => json_encode($custom)]);
            });
    }

    public function down(): void
    {
        Schema::table('hr_employees', function (Blueprint $table) {
            if (Schema::hasColumn('hr_employees', 'social_insurance_date')) {
                $table->dropColumn('social_insurance_date');
            }
        });

        // Rows using the new types cannot fit the old enums.
        $legacy = ['vacation', 'sick_leave', 'personal_leave', 'maternity_leave', 'paternity_leave', 'bereavement_leave', 'jury_duty', 'military_leave', 'unpaid_leave'];
        DB::table('hr_leaves')->whereNotIn('leave_type', array_merge($legacy, ['other']))->update(['leave_type' => 'other']);
        DB::table('hr_leave_balances')->whereNotIn('leave_type', $legacy)->delete();

        Schema::table('hr_leave_balances', function (Blueprint $table) use ($legacy) {
            $table->enum('leave_type', $legacy)->default('vacation')->change();
            $table->integer('total_days')->change();
            $table->integer('used_days')->default(0)->change();
            $table->integer('remaining_days')->change();
            $table->integer('carried_over_days')->default(0)->change();
        });

        DB::table('hr_leaves')->where('status', 'manager_approved')->update(['status' => 'pending']);
        DB::table('hr_leaves')->where('status', 'hr_approved')->update(['status' => 'approved']);

        Schema::table('hr_leaves', function (Blueprint $table) use ($legacy) {
            $table->enum('leave_type', array_merge($legacy, ['other']))->default('vacation')->change();
            $table->enum('status', ['pending', 'manager_approved', 'hr_approved', 'approved', 'rejected', 'cancelled'])->default('pending')->change();
        });
    }
};
