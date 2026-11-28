<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePtTeamFiltersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
       Schema::create('pt_team_filters', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('team_id');
    $table->unsignedBigInteger('method_id');
    $table->unsignedBigInteger('country_id');
    $table->timestamps();

    $table->foreign('team_id')->references('id')->on('pt_teams')->onDelete('cascade');
    $table->foreign('method_id')->references('id')->on('pt_methodes')->onDelete('cascade');
    $table->foreign('country_id')->references('id')->on('pt_countries')->onDelete('cascade');
});
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pt_team_filters');
    }
}
