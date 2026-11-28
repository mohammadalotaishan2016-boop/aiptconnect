<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks_chat_thread_participants', function (Blueprint $table) {
            if (! Schema::hasColumn('tasks_chat_thread_participants', 'last_read_message_id')) {
                $table->unsignedBigInteger('last_read_message_id')->nullable()->after('last_read_at');
                $table->index(['thread_id', 'user_id', 'last_read_message_id'], 'tasks_chat_part_read_idx');
            }
        });

        Schema::table('tasks_chat_messages', function (Blueprint $table) {
            // Faster pagination by id within thread (used by JSON API).
            $table->index(['thread_id', 'id'], 'tasks_chat_thread_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('tasks_chat_messages', function (Blueprint $table) {
            $table->dropIndex('tasks_chat_thread_id_idx');
        });

        Schema::table('tasks_chat_thread_participants', function (Blueprint $table) {
            if (Schema::hasColumn('tasks_chat_thread_participants', 'last_read_message_id')) {
                $table->dropIndex('tasks_chat_part_read_idx');
                $table->dropColumn('last_read_message_id');
            }
        });
    }
};

