<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_action_type_transaction', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('actions_type_transaction_id');
            $table->timestamps();

            $table->unique(['user_id', 'actions_type_transaction_id'], 'user_action_type_unique');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('actions_type_transaction_id', 'user_action_type_fk')
                ->references('id')
                ->on('actions_type_transactions')
                ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_action_type_transaction');
    }
};
