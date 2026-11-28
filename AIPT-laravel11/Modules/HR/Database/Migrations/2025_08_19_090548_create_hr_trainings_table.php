<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrTrainingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_trainings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('type', ['internal', 'external', 'online', 'workshop', 'seminar', 'conference', 'certification', 'degree_program', 'other'])->default('internal');
            $table->enum('category', ['technical', 'soft_skills', 'leadership', 'compliance', 'safety', 'product_knowledge', 'other'])->default('technical');
            $table->enum('level', ['beginner', 'intermediate', 'advanced', 'expert'])->default('intermediate');
            $table->enum('status', ['planned', 'in_progress', 'completed', 'cancelled', 'postponed'])->default('planned');
            $table->date('start_date');
            $table->date('end_date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->integer('duration_hours');
            $table->string('location')->nullable();
            $table->string('instructor')->nullable();
            $table->string('provider')->nullable();
            $table->decimal('cost', 10, 2)->nullable();
            $table->string('currency')->default('USD');
            $table->integer('max_participants')->nullable();
            $table->integer('current_participants')->default(0);
            $table->text('prerequisites')->nullable();
            $table->text('objectives')->nullable();
            $table->text('materials')->nullable();
            $table->string('certificate_template')->nullable();
            $table->boolean('provides_certificate')->default(false);
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'status']);
            $table->index(['category', 'level']);
            $table->index(['start_date', 'end_date']);
            $table->index(['status', 'current_participants']);
            $table->index('duration_hours');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_trainings');
    }
}
