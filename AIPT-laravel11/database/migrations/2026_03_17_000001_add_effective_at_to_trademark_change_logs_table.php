<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trademark_change_logs', function (Blueprint $table) {
            if (!Schema::hasColumn('trademark_change_logs', 'effective_at')) {
                $table->dateTime('effective_at')->nullable()->after('action');
                $table->index('effective_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('trademark_change_logs', function (Blueprint $table) {
            if (Schema::hasColumn('trademark_change_logs', 'effective_at')) {
                $table->dropIndex(['effective_at']);
                $table->dropColumn('effective_at');
            }
        });
    }
};

