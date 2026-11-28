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
        Schema::table('acc_statement_lines', function (Blueprint $table) {
            if (!Schema::hasColumn('acc_statement_lines', 'filing_no')) {
                $table->string('filing_no')->nullable()->after('line_no')->comment('Filing number / reference');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('acc_statement_lines', function (Blueprint $table) {
            if (Schema::hasColumn('acc_statement_lines', 'filing_no')) {
                $table->dropColumn('filing_no');
            }
        });
    }
};
