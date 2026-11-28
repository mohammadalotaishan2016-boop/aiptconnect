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
        // Check if columns don't exist before adding
        if (!Schema::hasColumn('pt_transactions', 'target_type')) {
            Schema::table('pt_transactions', function (Blueprint $table) {
                // Add target_type and target_id columns after transaction_type_id
                $table->enum('target_type', ['clients', 'associates'])
                    ->default('clients')
                    ->after('transaction_type_id');
                
                $table->foreignId('target_id')
                    ->nullable()
                    ->after('target_type');
                
                // Add index for better performance
                $table->index(['target_type', 'target_id'], 'idx_transaction_target');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('pt_transactions', 'target_type')) {
            Schema::table('pt_transactions', function (Blueprint $table) {
                $table->dropIndex('idx_transaction_target');
                $table->dropColumn(['target_type', 'target_id']);
            });
        }
    }
};

