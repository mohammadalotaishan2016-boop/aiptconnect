<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('acc_invoice_payments', function (Blueprint $table) {
            $table->unsignedBigInteger('bank_id')->nullable()->after('id');

            $table->foreign('bank_id')
                  ->references('id')
                  ->on('acc_banks')
                  ->nullOnDelete(); // أو cascade حسب احتياجك
        });
    }

    public function down(): void
    {
        Schema::table('acc_invoice_payments', function (Blueprint $table) {
            $table->dropForeign(['bank_id']);
            $table->dropColumn('bank_id');
        });
    }
};