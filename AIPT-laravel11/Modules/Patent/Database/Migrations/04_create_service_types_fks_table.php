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
        Schema::create('pt_service_types_fks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('table_id'); // ID of ticket
            $table->string('table_type');           // ex: pt_patent_tkts, ds_design_tkts
            $table->unsignedBigInteger('pt_service_type_id');

            $table->foreign('pt_service_type_id')
                ->references('id')
                ->on('pt_service_types')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pt_service_types_fks');
    }
};
