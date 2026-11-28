<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('task_ops_chat_threads', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->default('dm'); // dm|group
            $table->string('title', 255)->nullable(); // group title
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();

            $table->foreign('created_by_user_id', 'taskops_chat_thr_created_fk')
                ->references('id')->on('users')->onDelete('set null');
            $table->index(['type', 'last_message_at'], 'taskops_chat_thr_last_idx');
        });

        Schema::create('task_ops_chat_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('thread_id');
            $table->unsignedBigInteger('user_id');
            $table->string('role', 20)->default('member'); // member|admin
            $table->unsignedBigInteger('last_read_message_id')->nullable();
            $table->timestamp('last_read_at')->nullable();
            $table->timestamps();

            $table->foreign('thread_id', 'taskops_chat_part_thr_fk')
                ->references('id')->on('task_ops_chat_threads')->onDelete('cascade');
            $table->foreign('user_id', 'taskops_chat_part_user_fk')
                ->references('id')->on('users')->onDelete('cascade');

            $table->unique(['thread_id', 'user_id'], 'taskops_chat_part_unique');
            $table->index(['user_id', 'thread_id'], 'taskops_chat_part_user_idx');
        });

        Schema::create('task_ops_chat_messages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('thread_id');
            $table->unsignedBigInteger('user_id');
            $table->text('body')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('thread_id', 'taskops_chat_msg_thr_fk')
                ->references('id')->on('task_ops_chat_threads')->onDelete('cascade');
            $table->foreign('user_id', 'taskops_chat_msg_user_fk')
                ->references('id')->on('users')->onDelete('cascade');

            $table->index(['thread_id', 'created_at'], 'taskops_chat_msg_thr_idx');
        });

        Schema::create('task_ops_chat_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('message_id');
            $table->string('disk', 50)->default('taskops');
            $table->string('path', 1024);
            $table->string('original_name', 255);
            $table->string('mime_type', 255)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->boolean('is_voice')->default(false);
            $table->timestamps();

            $table->foreign('message_id', 'taskops_chat_att_msg_fk')
                ->references('id')->on('task_ops_chat_messages')->onDelete('cascade');

            $table->index(['message_id'], 'taskops_chat_att_msg_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_ops_chat_attachments');
        Schema::dropIfExists('task_ops_chat_messages');
        Schema::dropIfExists('task_ops_chat_participants');
        Schema::dropIfExists('task_ops_chat_threads');
    }
};

