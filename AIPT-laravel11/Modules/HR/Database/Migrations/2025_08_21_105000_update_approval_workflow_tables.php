<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class UpdateApprovalWorkflowTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Update hr_leaves table
        Schema::table('hr_leaves', function (Blueprint $table) {
            // Add new status values if they don't exist
            if (!Schema::hasColumn('hr_leaves', 'manager_id')) {
                $table->unsignedBigInteger('manager_id')->nullable()->after('destination');
                $table->foreign('manager_id')->references('id')->on('hr_employees')->onDelete('set null');
                $table->index(['manager_id', 'status']);
            }
            
            // Update status enum to include new workflow states
            // Note: MySQL doesn't support altering enum columns directly, so we'll need to recreate the table
            // For now, we'll add the new statuses through the application logic
        });

        // Update hr_excuses table
        Schema::table('hr_excuses', function (Blueprint $table) {
            // Add new fields if they don't exist
            if (!Schema::hasColumn('hr_excuses', 'manager_id')) {
                $table->unsignedBigInteger('manager_id')->nullable()->after('reason');
                $table->foreign('manager_id')->references('id')->on('hr_employees')->onDelete('set null');
                $table->index(['manager_id', 'status']);
            }
            
            if (!Schema::hasColumn('hr_excuses', 'hr_approver_id')) {
                $table->unsignedBigInteger('hr_approver_id')->nullable()->after('manager_id');
                $table->foreign('hr_approver_id')->references('id')->on('hr_employees')->onDelete('set null');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Remove added fields from hr_leaves table
        Schema::table('hr_leaves', function (Blueprint $table) {
            if (Schema::hasColumn('hr_leaves', 'manager_id')) {
                $table->dropForeign(['manager_id']);
                $table->dropIndex(['manager_id', 'status']);
                $table->dropColumn('manager_id');
            }
        });

        // Remove added fields from hr_excuses table
        Schema::table('hr_excuses', function (Blueprint $table) {
            if (Schema::hasColumn('hr_excuses', 'manager_id')) {
                $table->dropForeign(['manager_id']);
                $table->dropIndex(['manager_id', 'status']);
                $table->dropColumn('manager_id');
            }
            
            if (Schema::hasColumn('hr_excuses', 'hr_approver_id')) {
                $table->dropForeign(['hr_approver_id']);
                $table->dropColumn('hr_approver_id');
            }
        });
    }
}






























