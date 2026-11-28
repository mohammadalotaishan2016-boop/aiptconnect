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
            if (!Schema::hasColumn('trade_mark_tickets', 'renewal_status')) {
                $table->string('renewal_status')->default('pending')->nullable();
            }
            if (!Schema::hasColumn('trade_mark_tickets', 'renewal_marked_done_at')) {
                $table->timestamp('renewal_marked_done_at')->nullable();
            }
            if (!Schema::hasColumn('trade_mark_tickets', 'renewal_marked_done_by')) {
                $table->bigInteger('renewal_marked_done_by')->unsigned()->nullable();
                $table->foreign('renewal_marked_done_by')->references('id')->on('users')->onDelete('set null');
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
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            $table->dropForeign(['renewal_marked_done_by']);
            $table->dropColumn(['renewal_status', 'renewal_marked_done_at', 'renewal_marked_done_by']);
        });
    }
};
