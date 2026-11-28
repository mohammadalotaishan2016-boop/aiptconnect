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
        Schema::create('pt_step_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('country_detail_id');
            $table->unsignedBigInteger('old_methode_id')->nullable();
            $table->unsignedBigInteger('new_methode_id')->nullable();
            $table->unsignedBigInteger('old_procedure_id')->nullable();
            $table->unsignedBigInteger('new_procedure_id')->nullable();
            $table->unsignedBigInteger('changed_by');
            $table->timestamps();

            $table->foreign('country_detail_id')->references('id')->on('pt_country_details_tkts')->onDelete('cascade');
            $table->foreign('old_methode_id')->references('id')->on('pt_methodes')->onDelete('set null');
            $table->foreign('new_methode_id')->references('id')->on('pt_methodes')->onDelete('set null');
            $table->foreign('old_procedure_id')->references('id')->on('pt_procedures')->onDelete('set null');
            $table->foreign('new_procedure_id')->references('id')->on('pt_procedures')->onDelete('set null');
            $table->foreign('changed_by')->references('id')->on('users')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pt_step_logs');
    }
};
