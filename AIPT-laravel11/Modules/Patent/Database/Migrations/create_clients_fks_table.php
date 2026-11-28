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
        if (!Schema::hasTable('pt_clients_fks')) {
            Schema::create('pt_clients_fks', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('table_id'); // No FK constraint here
                $table->string('table_type');           // E.g. pt_patent_tkts, ds_design_tkts
                $table->unsignedBigInteger('pt_client_id');

                // only this FK is valid
                $table->foreign('pt_client_id')
                    ->references('id')
                    ->on('pt_clients')
                    ->onDelete('cascade');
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
        Schema::dropIfExists('pt_clients_fks');
    }
};
