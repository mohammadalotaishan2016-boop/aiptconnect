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
            $table->foreignId('acc_approved_by')->nullable()->constrained('users')->onDelete('set null')->after('approved_by');
            $table->timestamp('acc_approved_at')->nullable()->after('acc_approved_by');
            $table->enum('acc_status', ['pending', 'approved', 'rejected'])->default('pending')->after('acc_approved_at');

            // Optionally, add an index for performance
            $table->index(['acc_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pt_transactions', function (Blueprint $table) {
            $table->dropForeign(['acc_approved_by']);
            $table->dropColumn(['acc_approved_by', 'acc_approved_at', 'acc_status']);
        });
    }
};
