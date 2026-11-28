<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
         if (!Schema::hasTable('pt_country_deadlines')) {
    Schema::create('pt_country_deadlines', function (Blueprint $table) {
    $table->id();
    $table->foreignId('country_id')->constrained('pt_countries')->onDelete('cascade');
    $table->foreignId('methode_id')->constrained('pt_methodes')->onDelete('cascade');
    $table->string('deadline_value');
    $table->timestamps();
});
         }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pt_country_deadlines');
    }
};
