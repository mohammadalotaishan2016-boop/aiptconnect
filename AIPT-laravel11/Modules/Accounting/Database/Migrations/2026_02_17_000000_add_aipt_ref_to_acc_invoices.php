<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('acc_invoices', function (Blueprint $table) {
            $table->string('aipt_ref', 255)->nullable()->after('client_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('acc_invoices', function (Blueprint $table) {
            $table->dropColumn('aipt_ref');
        });
    }
};
