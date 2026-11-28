<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('task_ops_employee_responsibilities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('employee_user_id'); // App\Models\User
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('weight')->nullable(); // optional 1-100 importance weight
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('employee_user_id', 'taskops_emp_resp_emp_fk')
                ->references('id')->on('users')->onDelete('cascade');
            $table->foreign('created_by_user_id', 'taskops_emp_resp_created_fk')
                ->references('id')->on('users')->onDelete('set null');

            $table->index(['employee_user_id', 'is_active'], 'taskops_emp_resp_employee_active_idx');
        });

        Schema::create('task_ops_employee_responsibility_weekly_evaluations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('responsibility_id');
            $table->unsignedBigInteger('employee_user_id');
            $table->unsignedBigInteger('reviewer_user_id'); // manager user id
            $table->date('week_start_date'); // startOfWeek(Monday)
            $table->unsignedTinyInteger('score')->nullable(); // 1..5
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->foreign('responsibility_id', 'taskops_resp_week_resp_fk')
                ->references('id')->on('task_ops_employee_responsibilities')->onDelete('cascade');
            $table->foreign('employee_user_id', 'taskops_resp_week_emp_fk')
                ->references('id')->on('users')->onDelete('cascade');
            $table->foreign('reviewer_user_id', 'taskops_resp_week_reviewer_fk')
                ->references('id')->on('users')->onDelete('cascade');

            $table->unique(['responsibility_id', 'week_start_date'], 'taskops_resp_week_unique');
            $table->index(['employee_user_id', 'week_start_date'], 'taskops_resp_week_employee_idx');
            $table->index(['reviewer_user_id', 'week_start_date'], 'taskops_resp_week_reviewer_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_ops_employee_responsibility_weekly_evaluations');
        Schema::dropIfExists('task_ops_employee_responsibilities');
    }
};

