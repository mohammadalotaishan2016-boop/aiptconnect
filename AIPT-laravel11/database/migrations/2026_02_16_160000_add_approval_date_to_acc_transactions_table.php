<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Approval date = date when the Approval Workflow Sequence is fully done (all roles approved).
     *
     * @return void
     */
    public function up()
    {
        Schema::table('acc_transactions', function (Blueprint $table) {
            $table->date('approval_date')->nullable()->after('updated_by');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('acc_transactions', function (Blueprint $table) {
            $table->dropColumn('approval_date');
        });
    }
};
