<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks_tasks', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('parent_task_id')->nullable();
            $table->string('reference', 32)->unique();
            $table->string('title', 255);
            $table->longText('description')->nullable();
            $table->string('status_key', 64)->default('backlog');
            $table->enum('priority', ['low', 'normal', 'high', 'urgent', 'critical'])->default('normal');
            $table->unsignedBigInteger('primary_assignee_id')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->unsignedSmallInteger('story_points')->nullable();
            $table->unsignedInteger('estimate_minutes')->nullable();
            $table->unsignedInteger('spent_minutes')->default(0);
            $table->date('start_date')->nullable();
            $table->dateTime('due_at')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->string('color', 12)->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['workspace_id', 'status_key', 'position'], 'tasks_ws_status_pos_idx');
            $table->index(['workspace_id', 'primary_assignee_id', 'status_key'], 'tasks_ws_assignee_status_idx');
            $table->index(['workspace_id', 'due_at']);
            $table->index(['parent_task_id']);
            $table->index(['priority']);
        });

        Schema::create('tasks_task_assignees', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('assigned_by')->nullable();
            $table->timestamp('assigned_at')->useCurrent();

            $table->unique(['task_id', 'user_id']);
            $table->index(['user_id']);
        });

        Schema::create('tasks_task_watchers', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamp('watching_since')->useCurrent();

            $table->unique(['task_id', 'user_id']);
            $table->index(['user_id']);
        });

        Schema::create('tasks_task_departments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('department_id');

            $table->unique(['task_id', 'department_id']);
            $table->index(['department_id']);
        });

        Schema::create('tasks_tags', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('workspace_id');
            $table->string('name', 64);
            $table->string('slug', 80);
            $table->string('color', 12)->default('#6c757d');
            $table->timestamps();

            $table->unique(['workspace_id', 'slug']);
        });

        Schema::create('tasks_task_tag', function (Blueprint $table) {
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('tag_id');
            $table->primary(['task_id', 'tag_id']);
            $table->index(['tag_id']);
        });

        Schema::create('tasks_task_dependencies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('depends_on_task_id');
            $table->enum('type', ['blocks', 'blocked_by', 'relates_to', 'duplicates'])->default('blocks');
            $table->timestamps();

            $table->unique(['task_id', 'depends_on_task_id', 'type'], 'tasks_dep_unique');
            $table->index(['depends_on_task_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks_task_dependencies');
        Schema::dropIfExists('tasks_task_tag');
        Schema::dropIfExists('tasks_tags');
        Schema::dropIfExists('tasks_task_departments');
        Schema::dropIfExists('tasks_task_watchers');
        Schema::dropIfExists('tasks_task_assignees');
        Schema::dropIfExists('tasks_tasks');
    }
};
