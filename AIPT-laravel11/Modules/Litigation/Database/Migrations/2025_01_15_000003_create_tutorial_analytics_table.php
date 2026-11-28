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
        Schema::create('tutorial_analytics', function (Blueprint $table) {
            $table->id();
            $table->integer('total_sessions')->default(0);
            $table->integer('total_completions')->default(0);
            $table->integer('average_completion_time')->default(0); // in minutes
            $table->string('most_popular_step')->nullable();
            $table->json('drop_off_points')->nullable();
            $table->json('user_engagement')->nullable();
            $table->json('completion_rates_by_step')->nullable();
            $table->json('time_spent_by_step')->nullable();
            $table->timestamp('last_updated')->nullable();
            $table->timestamps();

            $table->foreign('most_popular_step')->references('id')->on('tutorial_steps')->onDelete('set null');
            $table->index('last_updated');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tutorial_analytics');
    }
};
