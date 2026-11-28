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
    Schema::create('pt_requirments', function (Blueprint $table) {
    $table->id();
    $table->text('requirements');
    $table->foreignId('country_id')->constrained('pt_countries')->onDelete('cascade');
    $table->foreignId('procedure_id')->constrained('pt_procedures')->onDelete('cascade');
        $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();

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
        Schema::dropIfExists('pt_requirments');
    }
};
