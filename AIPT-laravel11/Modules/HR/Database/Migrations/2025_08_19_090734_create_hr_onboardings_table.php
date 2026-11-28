<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrOnboardingsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_onboardings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('recruitment_id')->nullable();
            $table->enum('status', ['planned', 'in_progress', 'completed', 'cancelled'])->default('planned');
            $table->date('start_date');
            $table->date('completion_date')->nullable();
            $table->date('target_completion_date');
            $table->unsignedBigInteger('onboarding_manager_id');
            $table->unsignedBigInteger('buddy_id')->nullable();
            $table->text('welcome_message')->nullable();
            $table->json('checklist_items')->nullable();
            $table->json('completed_items')->nullable();
            $table->text('notes')->nullable();
            $table->text('feedback')->nullable();
            $table->decimal('satisfaction_score', 3, 1)->nullable();
            $table->boolean('is_remote_onboarding')->default(false);
            $table->string('equipment_provided')->nullable();
            $table->string('access_granted')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('recruitment_id')->references('id')->on('hr_recruitments')->onDelete('set null');
            $table->foreign('onboarding_manager_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('buddy_id')->references('id')->on('hr_employees')->onDelete('set null');
            
            $table->index(['employee_id', 'status']);
            $table->index(['status', 'start_date']);
            $table->index('onboarding_manager_id');
            $table->index('target_completion_date');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_onboardings');
    }
}
