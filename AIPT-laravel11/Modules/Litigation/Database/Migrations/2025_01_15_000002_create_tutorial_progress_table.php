<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('tutorial_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('step_id');
            $table->boolean('completed')->default(false);
            $table->integer('time_spent')->default(0); // in minutes
            $table->text('notes')->nullable();
            $table->timestamp('last_accessed')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->foreign('step_id')->references('id')->on('tutorial_steps')->onDelete('cascade');
            $table->unique(['user_id', 'step_id']);
            $table->index(['user_id', 'completed']);
            $table->index(['step_id', 'completed']);
            $table->index('last_accessed');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tutorial_progress');
    }
};
