<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DEPLOY ORDER: run this migration BEFORE deploying the code that uses these columns.
 * TrademarkStatusDeadlineService (record(), completeDeadline(), the ticket page query) and the
 * email sync (TrademarkEmailApplicator -> record()) read or write action_date / completed_at /
 * completed_by; without them the ticket page and email-applied status changes fail.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deadline_dates_messages', function (Blueprint $table) {
            if (!Schema::hasColumn('deadline_dates_messages', 'action_date')) {
                $table->date('action_date')->nullable()->after('date');
            }
            if (!Schema::hasColumn('deadline_dates_messages', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('action_date');
            }
            if (!Schema::hasColumn('deadline_dates_messages', 'completed_by')) {
                $table->unsignedBigInteger('completed_by')->nullable()->after('completed_at');
                $table->foreign('completed_by')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('deadline_dates_messages', function (Blueprint $table) {
            if (Schema::hasColumn('deadline_dates_messages', 'completed_by')) {
                $table->dropForeign(['completed_by']);
                $table->dropColumn('completed_by');
            }
            if (Schema::hasColumn('deadline_dates_messages', 'completed_at')) {
                $table->dropColumn('completed_at');
            }
            if (Schema::hasColumn('deadline_dates_messages', 'action_date')) {
                $table->dropColumn('action_date');
            }
        });
    }
};
