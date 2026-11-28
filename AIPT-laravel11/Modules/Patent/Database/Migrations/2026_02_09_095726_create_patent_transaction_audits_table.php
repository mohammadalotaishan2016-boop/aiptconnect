<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
  public function up(): void
{
    Schema::create('pt_transaction_audits', function (Blueprint $table) {
        $table->id();

        // العمود اللي هيكون FK
        $table->unsignedBigInteger('transaction_id')->index();

        // عمود لتسجيل مين عدّل
        $table->unsignedBigInteger('changed_by')->nullable()->index();

        $table->json('old_values')->nullable();
        $table->json('new_values')->nullable();
        $table->string('action')->comment('update, create, delete');
        $table->timestamps();

        // Foreign Keys
        $table->foreign('transaction_id')
              ->references('id')
              ->on('pt_transactions')
              ->onDelete('cascade');

        $table->foreign('changed_by')
              ->references('id')
              ->on('users')
              ->onDelete('set null');
    });
}


    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pt_transaction_audits');
    }
};
