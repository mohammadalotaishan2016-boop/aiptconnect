<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trademark_synced_emails', function (Blueprint $table) {
            if (!Schema::hasColumn('trademark_synced_emails', 'filing_no')) {
                $table->string('filing_no')->nullable()->after('aiptref')->index();
            }
            if (!Schema::hasColumn('trademark_synced_emails', 'matched_by')) {
                $table->string('matched_by', 20)->nullable()->after('filing_no');
            }
        });
    }

    public function down(): void
    {
        Schema::table('trademark_synced_emails', function (Blueprint $table) {
            if (Schema::hasColumn('trademark_synced_emails', 'matched_by')) {
                $table->dropColumn('matched_by');
            }
            if (Schema::hasColumn('trademark_synced_emails', 'filing_no')) {
                $table->dropColumn('filing_no');
            }
        });
    }
};
