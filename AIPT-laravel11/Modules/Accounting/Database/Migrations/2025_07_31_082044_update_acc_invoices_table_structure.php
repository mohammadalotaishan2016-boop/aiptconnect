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
    public function up()
    {
        Schema::table('acc_invoices', function (Blueprint $table) {
            // Remove fields that are not in the specification
            $table->dropColumn([
                'tax_percentage',
                'tax_amount',
                'net_amount',
                'subtotal'
            ]);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('acc_invoices', function (Blueprint $table) {
            $table->decimal('tax_percentage', 14, 2)->default(0)->after('status');
            $table->decimal('tax_amount', 14, 2)->default(0)->after('tax_percentage');
            $table->decimal('net_amount', 14, 2)->default(0)->after('gross_amount');
            $table->decimal('subtotal', 14, 2)->default(0)->after('net_amount');
        });
    }
};
