<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trademark_synced_emails', function (Blueprint $table) {
            if (!Schema::hasColumn('trademark_synced_emails', 'body_html')) {
                $table->longText('body_html')->nullable()->after('body_text');
            }
            if (!Schema::hasColumn('trademark_synced_emails', 'extracted_matches')) {
                $table->json('extracted_matches')->nullable()->after('matched_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('trademark_synced_emails', function (Blueprint $table) {
            if (Schema::hasColumn('trademark_synced_emails', 'extracted_matches')) {
                $table->dropColumn('extracted_matches');
            }
            if (Schema::hasColumn('trademark_synced_emails', 'body_html')) {
                $table->dropColumn('body_html');
            }
        });
    }
};
