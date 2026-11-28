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
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            // Add received_date column after created_at
            $table->date('received_date')->nullable()->after('related_TKT');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            $table->dropColumn('received_date');
        });
    }
};

