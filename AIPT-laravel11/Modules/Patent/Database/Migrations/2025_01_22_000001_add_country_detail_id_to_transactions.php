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
        // Check if column doesn't exist before adding
        if (!Schema::hasColumn('pt_transactions', 'country_detail_id')) {
            Schema::table('pt_transactions', function (Blueprint $table) {
                // Add foreign key to country details (sub-application)
                $table->foreignId('country_detail_id')
                    ->nullable()
                    ->after('patent_id')
                    ->constrained('pt_country_details_tkts')
                    ->onDelete('set null');
                
                // Add index for country_detail_id
                $table->index('country_detail_id', 'idx_transaction_country_detail');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pt_transactions', function (Blueprint $table) {
            $table->dropForeign(['country_detail_id']);
            $table->dropIndex('idx_transaction_country_detail');
            $table->dropColumn('country_detail_id');
        });
    }
};

