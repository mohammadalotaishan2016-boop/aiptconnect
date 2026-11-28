<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateNextProcedureDatesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
            Schema::table('li_cases', function (Blueprint $table) {
                $table->bigInteger('procedure_id')->unsigned()->index()->nullable()->after('description');
                $table->foreign('procedure_id')->references('id')->on('li_procedures')->onDelete('cascade')->onUpdate('cascade')->after('description');
                $table->dateTime('next_procedure_date')->after('description');
            });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('li_cases');
    }
}
