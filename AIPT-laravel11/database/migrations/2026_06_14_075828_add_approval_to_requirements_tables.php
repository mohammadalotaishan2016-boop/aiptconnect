<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stays in database/migrations (not in a module): it alters the requirements tables of three modules,
 * requirments (TradeMarks), li_requirments (Litigation) and pt_requirments (Patent).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tables = ['requirments', 'li_requirments', 'pt_requirments'];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    $table->enum('approval_status', ['pending', 'approved', 'disapproved'])->default('pending')->after('requirements');
                    $table->unsignedBigInteger('approved_by')->nullable()->after('approval_status');
                    $table->text('disapproval_reason')->nullable()->after('approved_by');
                    $table->timestamp('approved_at')->nullable()->after('disapproval_reason');

                    $table->foreign('approved_by')->references('id')->on('users')->onDelete('set null');
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = ['requirments', 'li_requirments', 'pt_requirments'];

        foreach ($tables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    $table->dropForeign(['approved_by']);
                    $table->dropColumn(['approval_status', 'approved_by', 'disapproval_reason', 'approved_at']);
                });
            }
        }
    }
};
