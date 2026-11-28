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
Schema::create('pt_assigneds_fks', function (Blueprint $table) {
    $table->id();
    $table->unsignedBigInteger('table_id');     // ID of the ticket
    $table->string('table_type');               // ex: pt_patent_tkts
    $table->unsignedBigInteger('user_id');      // Assigned user
    $table->unsignedBigInteger('added_by')->nullable(); // الشخص اللي عيّن المستخدم
    $table->timestamps();

    $table->foreign('user_id')
          ->references('id')
          ->on('users')
          ->onDelete('cascade');

    $table->foreign('added_by')
          ->references('id')
          ->on('users')
          ->onDelete('set null');
});

    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('pt_assigneds_fks');
    }
};
