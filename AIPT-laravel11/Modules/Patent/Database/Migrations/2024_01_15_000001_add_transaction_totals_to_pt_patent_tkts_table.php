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
            $table->decimal('total_annual_fees_paid', 15, 2)->default(0)->after('application_title');
            $table->date('last_annual_fee_paid_date')->nullable()->after('total_annual_fees_paid');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('pt_patent_tkts', function (Blueprint $table) {
            $table->dropColumn(['total_annual_fees_paid', 'last_annual_fee_paid_date']);
        });
    }
};
