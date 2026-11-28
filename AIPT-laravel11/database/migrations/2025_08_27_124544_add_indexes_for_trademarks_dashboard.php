<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            // Add indexes for frequently queried columns
            $table->index('deleted_at', 'idx_tmt_deleted_at');
            $table->index('created_at', 'idx_tmt_created_at');
            $table->index('updated_at', 'idx_tmt_updated_at');
            $table->index('country_id', 'idx_tmt_country_id');
            $table->index('procedure_id', 'idx_tmt_procedure_id');
            $table->index('added_by', 'idx_tmt_added_by');
            $table->index(['deleted_at', 'created_at'], 'idx_tmt_deleted_created');
            $table->index(['deleted_at', 'country_id'], 'idx_tmt_deleted_country');
            $table->index(['deleted_at', 'procedure_id'], 'idx_tmt_deleted_procedure');
        });

        Schema::table('trademark_ticket_histories', function (Blueprint $table) {
            // Add indexes for history queries
            $table->index('added_by', 'idx_tth_added_by');
            $table->index('related_TKT', 'idx_tth_related_tkt');
            $table->index('created_at', 'idx_tth_created_at');
        });

        Schema::table('users', function (Blueprint $table) {
            // Add index for user queries
            $table->index('department_id', 'idx_users_department_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            $table->dropIndex('idx_tmt_deleted_at');
            $table->dropIndex('idx_tmt_created_at');
            $table->dropIndex('idx_tmt_updated_at');
            $table->dropIndex('idx_tmt_country_id');
            $table->dropIndex('idx_tmt_procedure_id');
            $table->dropIndex('idx_tmt_added_by');
            $table->dropIndex('idx_tmt_deleted_created');
            $table->dropIndex('idx_tmt_deleted_country');
            $table->dropIndex('idx_tmt_deleted_procedure');
        });

        Schema::table('trademark_ticket_histories', function (Blueprint $table) {
            $table->dropIndex('idx_tth_added_by');
            $table->dropIndex('idx_tth_related_tkt');
            $table->dropIndex('idx_tth_created_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('idx_users_department_id');
        });
    }
};
