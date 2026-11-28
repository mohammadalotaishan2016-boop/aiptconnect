<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiCasesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_cases', function (Blueprint $table) {
            $table->id();
            $table->string('aiptref');
            $table->Integer('department');
            $table->string('case_number');
            $table->string('title');

            $table->bigInteger('client_id')->unsigned()->index()->nullable();
            $table->foreign('client_id')->references('id')->on('li_clients')->onDelete('cascade')->onUpdate('cascade');

            $table->bigInteger('attorney_id')->unsigned()->index()->nullable();
            $table->foreign('attorney_id')->references('id')->on('users')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('country_id')->unsigned()->index()->nullable();
            $table->foreign('country_id')->references('id')->on('li_countries')->onDelete('cascade')->onUpdate('cascade');
            $table->bigInteger('methode_id')->unsigned()->index()->nullable();
            $table->foreign('methode_id')->references('id')->on('li_methodes')->onDelete('cascade')->onUpdate('cascade');

            $table->string('case_type');
            $table->enum('status', ['Open', 'Closed', 'Pending', 'Appeal'])->default('Open');
            $table->date('filing_date');
            $table->date('closing_date')->nullable();
            $table->text('description')->nullable();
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
        Schema::dropIfExists('li_cases');
    }
}
