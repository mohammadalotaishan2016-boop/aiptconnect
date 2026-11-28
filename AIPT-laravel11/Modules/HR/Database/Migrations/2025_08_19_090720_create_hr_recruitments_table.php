<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateHrRecruitmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('hr_recruitments', function (Blueprint $table) {
            $table->id();
            $table->string('position_title');
            $table->unsignedBigInteger('department_id');
            $table->unsignedBigInteger('position_id');
            $table->text('job_description');
            $table->text('requirements')->nullable();
            $table->text('responsibilities')->nullable();
            $table->enum('status', ['draft', 'open', 'in_progress', 'closed', 'cancelled'])->default('draft');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent'])->default('normal');
            $table->integer('headcount');
            $table->integer('filled_count')->default(0);
            $table->date('open_date');
            $table->date('close_date')->nullable();
            $table->date('target_start_date')->nullable();
            $table->decimal('min_salary', 10, 2)->nullable();
            $table->decimal('max_salary', 10, 2)->nullable();
            $table->string('currency')->default('USD');
            $table->enum('employment_type', ['full_time', 'part_time', 'contract', 'internship', 'freelance'])->default('full_time');
            $table->string('location')->nullable();
            $table->boolean('is_remote')->default(false);
            $table->text('benefits')->nullable();
            $table->unsignedBigInteger('hiring_manager_id');
            $table->unsignedBigInteger('recruiter_id')->nullable();
            $table->text('notes')->nullable();
            $table->json('custom_fields')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('department_id')->references('id')->on('hr_departments')->onDelete('cascade');
            $table->foreign('position_id')->references('id')->on('hr_positions')->onDelete('cascade');
            $table->foreign('hiring_manager_id')->references('id')->on('hr_employees')->onDelete('cascade');
            $table->foreign('recruiter_id')->references('id')->on('hr_employees')->onDelete('set null');
            
            $table->index(['status', 'department_id']);
            $table->index(['priority', 'status']);
            $table->index(['open_date', 'close_date']);
            $table->index('hiring_manager_id');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('hr_recruitments');
    }
}
