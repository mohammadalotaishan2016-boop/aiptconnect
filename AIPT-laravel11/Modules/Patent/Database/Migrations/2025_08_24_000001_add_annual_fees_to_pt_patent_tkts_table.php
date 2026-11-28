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
        Schema::table('pt_patent_tkts', function (Blueprint $table) {
            // Annual fee fields
            $table->decimal('annual_fees', 10, 2)->default(0.00)->after('pct_date');
            $table->date('next_annual_fee_date')->nullable()->after('annual_fees');
            $table->integer('annual_fee_year')->nullable()->after('next_annual_fee_date');
            $table->enum('annual_fee_status', ['pending', 'paid', 'overdue', 'waived'])->default('pending')->after('annual_fee_year');
            $table->decimal('total_annual_fees_paid', 10, 2)->default(0.00)->after('annual_fee_status');
            $table->date('last_annual_fee_paid_date')->nullable()->after('total_annual_fees_paid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pt_patent_tkts', function (Blueprint $table) {
            $table->dropColumn([
                'annual_fees',
                'next_annual_fee_date',
                'annual_fee_year',
                'annual_fee_status',
                'total_annual_fees_paid',
                'last_annual_fee_paid_date'
            ]);
        });
    }
};
