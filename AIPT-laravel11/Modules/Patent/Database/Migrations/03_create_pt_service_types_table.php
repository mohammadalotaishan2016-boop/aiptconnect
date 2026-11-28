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
 Schema::create('pt_service_types', function (Blueprint $table) {
    $table->id();
    $table->string('service_name');
    $table->text('description')->nullable();
        $table->string('table_type'); // pt_patent_tkts, ds_design_tkts, etc

    $table->unsignedBigInteger('added_by')->nullable();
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
        Schema::dropIfExists('pt_service_types');
    }
};
