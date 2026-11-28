<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateLiCourtHearingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('li_court_hearings', function (Blueprint $table) {
            $table->id();
            $table->bigInteger('case_id')->unsigned()->index()->nullable();
            $table->foreign('case_id')->references('id')->on('li_cases')->onDelete('cascade')->onUpdate('cascade');
            $table->dateTime('hearing_date');
            $table->string('court_name')->nullable();
            $table->string('judge_name')->nullable();
            $table->enum('status', ['Scheduled', 'Completed', 'Rescheduled', 'Cancelled'])->default('Scheduled');
            $table->text('notes')->nullable();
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
        Schema::dropIfExists('li_court_hearings');
    }
}
