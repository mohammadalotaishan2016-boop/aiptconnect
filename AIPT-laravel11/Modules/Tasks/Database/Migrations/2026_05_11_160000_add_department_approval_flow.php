<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks_workspace_department_flow_steps', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('department_id');
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['workspace_id', 'department_id'], 'tasks_ws_dept_flow_unique');
            $table->index(['workspace_id', 'position'], 'tasks_ws_dept_flow_pos_idx');
        });

        Schema::create('tasks_workspace_department_flow_step_approvers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('step_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['step_id', 'user_id'], 'tasks_ws_dept_flow_appr_unique');
            $table->index(['user_id']);
        });

        Schema::table('tasks_tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('department_flow_step_id')->nullable()->after('primary_assignee_id');
            $table->index(['workspace_id', 'department_flow_step_id'], 'tasks_ws_dept_step_idx');
        });

        Schema::create('tasks_task_department_flow_approvals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('from_step_id')->nullable();
            $table->unsignedBigInteger('to_step_id')->nullable();
            $table->unsignedBigInteger('approved_by');
            $table->timestamp('approved_at')->useCurrent();
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['task_id', 'id'], 'tasks_task_flow_appr_task_idx');
            $table->index(['approved_by', 'id'], 'tasks_task_flow_appr_by_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks_task_department_flow_approvals');

        Schema::table('tasks_tasks', function (Blueprint $table) {
            if (Schema::hasColumn('tasks_tasks', 'department_flow_step_id')) {
                $table->dropIndex('tasks_ws_dept_step_idx');
                $table->dropColumn('department_flow_step_id');
            }
        });

        Schema::dropIfExists('tasks_workspace_department_flow_step_approvers');
        Schema::dropIfExists('tasks_workspace_department_flow_steps');
    }
};

