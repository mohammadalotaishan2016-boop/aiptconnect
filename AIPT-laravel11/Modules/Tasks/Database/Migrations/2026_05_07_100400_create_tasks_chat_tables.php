<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks_chat_threads', function (Blueprint $table) {
            $table->bigIncrements('id');
            // scope=workspace|task|dm  scope_id refers to workspace.id, task.id, or 0 for dm
            $table->enum('scope', ['workspace', 'task', 'dm'])->default('task');
            $table->unsignedBigInteger('scope_id')->default(0);
            $table->string('title', 200)->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->index(['scope', 'scope_id'], 'tasks_chat_scope_idx');
            $table->index(['last_message_at']);
        });

        Schema::create('tasks_chat_thread_participants', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('thread_id');
            $table->unsignedBigInteger('user_id');
            $table->enum('role', ['admin', 'member'])->default('member');
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->unique(['thread_id', 'user_id']);
            $table->index(['user_id']);
        });

        Schema::create('tasks_chat_messages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('thread_id');
            $table->unsignedBigInteger('user_id');
            $table->text('body')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['thread_id', 'created_at']);
            $table->index(['user_id']);
        });

        Schema::create('tasks_chat_message_attachments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('message_id');
            $table->string('disk', 32)->default('public');
            $table->string('path', 512);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 128)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->boolean('is_voice')->default(false);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['message_id']);
        });

        Schema::create('tasks_notification_prefs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('user_id');
            $table->string('event_type', 96);
            $table->boolean('database_enabled')->default(true);
            $table->boolean('beams_enabled')->default(true);
            $table->boolean('email_enabled')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'event_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks_notification_prefs');
        Schema::dropIfExists('tasks_chat_message_attachments');
        Schema::dropIfExists('tasks_chat_messages');
        Schema::dropIfExists('tasks_chat_thread_participants');
        Schema::dropIfExists('tasks_chat_threads');
    }
};
