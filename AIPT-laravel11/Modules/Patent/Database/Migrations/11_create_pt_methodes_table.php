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
     Schema::create('pt_methodes', function (Blueprint $table) {
    $table->id();
    $table->string('methode_name');
    $table->string('color')->nullable();
    $table->boolean('has_deadline')->default(false)->comment('1 = has deadline');
    $table->string('table_type');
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
        Schema::dropIfExists('pt_methodes');
    }
};
