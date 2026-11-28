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
        Schema::create('tutorial_steps', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('title');
            $table->text('description');
            $table->string('type')->default('info'); // info, page, completion
            $table->string('icon')->nullable();
            $table->string('image')->nullable();
            $table->string('next')->nullable();
            $table->string('previous')->nullable();
            $table->integer('estimated_time')->default(5); // in minutes
            $table->enum('difficulty', ['beginner', 'intermediate', 'advanced'])->default('beginner');
            $table->integer('order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->json('features')->nullable();
            $table->json('workflow')->nullable();
            $table->json('step_by_step')->nullable();
            $table->json('tips')->nullable();
            $table->json('next_steps')->nullable();
            $table->json('actions')->nullable();
            $table->timestamps();

            $table->index(['is_active', 'order']);
            $table->index('type');
            $table->index('difficulty');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('tutorial_steps');
    }
};
