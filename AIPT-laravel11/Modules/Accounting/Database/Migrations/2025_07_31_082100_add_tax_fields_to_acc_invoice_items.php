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
        Schema::table('acc_invoice_items', function (Blueprint $table) {
            // Add tax fields if they don't exist
            if (!Schema::hasColumn('acc_invoice_items', 'tax_percentage')) {
                $table->decimal('tax_percentage', 14, 2)->default(0)->after('line_net');
            }
            if (!Schema::hasColumn('acc_invoice_items', 'tax_amount')) {
                $table->decimal('tax_amount', 14, 2)->default(0)->after('tax_percentage');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('acc_invoice_items', function (Blueprint $table) {
            $table->dropColumn(['tax_percentage', 'tax_amount']);
        });
    }
}; 