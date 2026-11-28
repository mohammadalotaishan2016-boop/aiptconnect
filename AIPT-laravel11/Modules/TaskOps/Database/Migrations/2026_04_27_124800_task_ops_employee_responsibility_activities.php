<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('task_ops_employee_responsibility_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->unsignedBigInteger('employee_user_id')->nullable();
            $table->string('action', 50); // responsibility.created/updated/deleted, eval.saved
            $table->string('subject_type', 50); // responsibility|weekly_evaluation
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->date('week_start_date')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('actor_user_id', 'taskops_resp_act_actor_fk')->references('id')->on('users')->onDelete('set null');
            $table->index(['employee_user_id', 'week_start_date'], 'taskops_resp_act_emp_week_idx');
            $table->index(['action', 'created_at'], 'taskops_resp_act_action_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_ops_employee_responsibility_activities');
    }
};

