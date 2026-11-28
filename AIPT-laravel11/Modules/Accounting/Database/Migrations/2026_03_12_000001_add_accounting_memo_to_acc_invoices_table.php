<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acc_invoices', function (Blueprint $table) {
            $table->text('accounting_memo')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('acc_invoices', function (Blueprint $table) {
            $table->dropColumn('accounting_memo');
        });
    }
};

