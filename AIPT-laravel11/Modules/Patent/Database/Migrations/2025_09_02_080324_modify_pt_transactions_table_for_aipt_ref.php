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
        Schema::table('pt_transactions', function (Blueprint $table) {
            // Add aipt_ref field
            $table->string('aipt_ref')->nullable()->after('transaction_type_id');
            
            // Remove target_type and target_id fields
            $table->dropColumn(['target_type', 'target_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pt_transactions', function (Blueprint $table) {
            // Add back target_type and target_id fields
            $table->enum('target_type', ['clients', 'associates'])->default('clients')->after('transaction_type_id');
            $table->foreignId('target_id')->nullable()->after('target_type');
            
            // Remove aipt_ref field
            $table->dropColumn('aipt_ref');
        });
    }
};