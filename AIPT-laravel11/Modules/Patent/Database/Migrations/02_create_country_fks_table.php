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
        if (!Schema::hasTable('pt_country_fks')) {
       Schema::create('pt_country_fks', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('table_id');
    $table->string('table_type'); // pt_patent_tkts, ds_design_tkts, etc
    $table->unsignedBigInteger('country_id');

    $table->foreign('country_id')->references('id')->on('pt_countries')->onDelete('cascade');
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
        Schema::dropIfExists('pt_country_fks');
    }
};
