<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrTrainingEnrollmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_training_enrollments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('training_id');
            $table->enum('status', ['enrolled', 'in_progress', 'completed', 'dropped', 'failed'])->default('enrolled');
            $table->date('enrollment_date');
            $table->date('completion_date')->nullable();
            $table->decimal('score', 5, 2)->nullable();
            $table->enum('grade', ['A', 'B', 'C', 'D', 'F', 'Pass', 'Fail'])->nullable();
            $table->text('feedback')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_certified')->default(false);
            $table->string('certificate_path')->nullable();
            $table->date('certificate_expiry')->nullable();
            $table->unsignedBigInteger('enrolled_by')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('training_id')->references('id')->on('hr_trainings')->onDelete('cascade');
            $table->foreign('enrolled_by')->references('id')->on('hr_employees')->onDelete('set null');
            
            $table->unique(['employee_id', 'training_id']);
            $table->index(['employee_id', 'status']);
            $table->index(['training_id', 'status']);
            $table->index(['status', 'completion_date']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_training_enrollments');
    }
}
