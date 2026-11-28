<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreatePtTeamUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('pt_team_users', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('team_id');
    $table->unsignedBigInteger('user_id');
    $table->timestamps();

    $table->foreign('team_id')->references('id')->on('pt_teams')->onDelete('cascade');
    $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
});
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pt_team_users');
    }
}
