<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiCasesIdsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_cases_ids', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('case_id')->unsigned()->index()->nullable();
            $table->foreign('case_id')->references('id')->on('li_cases')->onDelete('cascade')->onUpdate('cascade'); 

            $table->bigInteger('id_tkt')->nullable();
            
            $table->bigInteger('type')->nullable();
            
            $table->bigInteger('added_by')->unsigned()->index()->nullable();
            $table->foreign('added_by')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('cases_ids');
    }
}
