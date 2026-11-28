<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add missing indexes to hr_employees table
        Schema::table('hr_employees', function (Blueprint $table) {
            $table->index(['employment_status', 'branch_id']);
        });

        // Add indexes to hr_documents table
        Schema::table('hr_documents', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
            $table->index(['documentable_type', 'documentable_id']);
            $table->index(['uploaded_by', 'created_at']);
            $table->index(['branch_id', 'status']);
        });

        // Add indexes to hr_departments table
        Schema::table('hr_departments', function (Blueprint $table) {
            $table->index(['status', 'branch_id']);
            $table->index(['manager_id', 'status']);
        });

        // Add indexes to hr_recruitments table
        Schema::table('hr_recruitments', function (Blueprint $table) {
            $table->index(['status', 'created_at']);
            $table->index(['position_id', 'status']);
            $table->index(['branch_id', 'status']);
            $table->index(['hiring_manager_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Drop indexes from hr_employees table
        Schema::table('hr_employees', function (Blueprint $table) {
            $table->dropIndex(['employment_status', 'department_id']);
            $table->dropIndex(['employment_status', 'branch_id']);
            $table->dropIndex(['hr_role', 'employment_status']);
            $table->dropIndex(['manager_id', 'employment_status']);
        });

        // Drop indexes from hr_documents table
        Schema::table('hr_documents', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['documentable_type', 'documentable_id']);
            $table->dropIndex(['uploaded_by', 'created_at']);
            $table->dropIndex(['branch_id', 'status']);
        });

        // Drop indexes from hr_departments table
        Schema::table('hr_departments', function (Blueprint $table) {
            $table->dropIndex(['status', 'branch_id']);
            $table->dropIndex(['manager_id', 'status']);
        });

        // Drop indexes from hr_recruitments table
        Schema::table('hr_recruitments', function (Blueprint $table) {
            $table->dropIndex(['status', 'created_at']);
            $table->dropIndex(['position_id', 'status']);
            $table->dropIndex(['branch_id', 'status']);
            $table->dropIndex(['hiring_manager_id', 'status']);
        });
    }
};
