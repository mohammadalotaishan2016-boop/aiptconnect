<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Only attorney fees are client-related; no split with official fees.
     */
    public function up(): void
    {
        Schema::table('acc_service_fees', function (Blueprint $table) {
            $table->dropColumn('official_fee');
        });
    }

    public function down(): void
    {
        Schema::table('acc_service_fees', function (Blueprint $table) {
            $table->decimal('official_fee', 14, 2)->default(0)->after('client_type');
        });
    }
};
