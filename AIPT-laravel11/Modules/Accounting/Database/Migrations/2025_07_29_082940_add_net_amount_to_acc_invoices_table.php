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
            // Add net_amount field after gross_amount
            $table->decimal('net_amount', 14, 2)->default(0)->after('gross_amount')
                  ->comment('Net amount before tax and discounts');
            
            // Add subtotal field for clarity (sum of line items before tax)
            $table->decimal('subtotal', 14, 2)->default(0)->after('net_amount')
                  ->comment('Subtotal of all line items before tax');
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
            $table->dropColumn(['net_amount', 'subtotal']);
        });
    }
};
