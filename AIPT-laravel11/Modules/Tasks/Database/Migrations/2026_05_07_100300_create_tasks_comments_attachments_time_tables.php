<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks_task_comments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('user_id');
            $table->text('body')->nullable();
            $table->json('mentioned_user_ids')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['task_id', 'created_at']);
            $table->index(['user_id']);
        });

        Schema::create('tasks_task_comment_attachments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('comment_id');
            $table->string('disk', 32)->default('public');
            $table->string('path', 512);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 128)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->boolean('is_voice')->default(false);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['comment_id']);
        });

        Schema::create('tasks_task_attachments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->string('disk', 32)->default('public');
            $table->string('path', 512);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 128)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();

            $table->index(['task_id', 'created_at']);
        });

        Schema::create('tasks_task_time_entries', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('user_id');
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['task_id', 'user_id']);
            $table->index(['user_id', 'ended_at']);
        });

        Schema::create('tasks_task_checklists', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->string('title', 200);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['task_id', 'position']);
        });

        Schema::create('tasks_task_checklist_items', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('checklist_id');
            $table->string('label', 500);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamp('done_at')->nullable();
            $table->unsignedBigInteger('done_by')->nullable();
            $table->timestamps();

            $table->index(['checklist_id', 'position']);
        });

        Schema::create('tasks_saved_views', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('workspace_id');
            $table->unsignedBigInteger('user_id');
            $table->string('name', 120);
            $table->enum('view_type', ['board', 'list', 'calendar', 'gantt', 'timeline'])->default('board');
            $table->json('filters')->nullable();
            $table->json('sort')->nullable();
            $table->string('group_by', 64)->nullable();
            $table->boolean('is_shared')->default(false);
            $table->boolean('is_default')->default(false);
            $table->timestamps();

            $table->index(['workspace_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks_saved_views');
        Schema::dropIfExists('tasks_task_checklist_items');
        Schema::dropIfExists('tasks_task_checklists');
        Schema::dropIfExists('tasks_task_time_entries');
        Schema::dropIfExists('tasks_task_attachments');
        Schema::dropIfExists('tasks_task_comment_attachments');
        Schema::dropIfExists('tasks_task_comments');
    }
};
