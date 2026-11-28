<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Some databases already have this column (it was added by hand), so only add it when missing.
     */
    public function up(): void
    {
        if (Schema::hasColumn('pt_transactions', 'pto_invoice_no')) {
            return;
        }

        Schema::table('pt_transactions', function (Blueprint $table) {
            $table->string('pto_invoice_no')->nullable()->after('invoice_no');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('pt_transactions', 'pto_invoice_no')) {
            Schema::table('pt_transactions', function (Blueprint $table) {
                $table->dropColumn('pto_invoice_no');
            });
        }
    }
};
