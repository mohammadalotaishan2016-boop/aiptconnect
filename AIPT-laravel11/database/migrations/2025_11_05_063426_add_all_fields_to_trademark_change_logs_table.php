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
        Schema::table('trademark_change_logs', function (Blueprint $table) {
            // Add comprehensive field tracking
            $table->string('field_name')->nullable()->after('trademark_id');
            $table->text('old_value')->nullable()->after('field_name');
            $table->text('new_value')->nullable()->after('old_value');
            $table->json('old_values_json')->nullable()->after('new_value')->comment('Complete old record as JSON');
            $table->json('new_values_json')->nullable()->after('old_values_json')->comment('Complete new record as JSON');
            $table->json('changed_fields')->nullable()->after('new_values_json')->comment('Array of changed field names');
            $table->string('action')->default('updated')->after('changed_fields')->comment('created, updated, deleted, restored');
            $table->string('ip_address', 45)->nullable()->after('changed_by');
            $table->text('user_agent')->nullable()->after('ip_address');
            $table->text('notes')->nullable()->after('user_agent');
            
            // Add indexes for better query performance
            $table->index('field_name');
            $table->index('action');
            $table->index('ip_address');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('trademark_change_logs', function (Blueprint $table) {
            $table->dropIndex(['field_name']);
            $table->dropIndex(['action']);
            $table->dropIndex(['ip_address']);
            
            $table->dropColumn([
                'field_name',
                'old_value',
                'new_value',
                'old_values_json',
                'new_values_json',
                'changed_fields',
                'action',
                'ip_address',
                'user_agent',
                'notes'
            ]);
        });
    }
};
