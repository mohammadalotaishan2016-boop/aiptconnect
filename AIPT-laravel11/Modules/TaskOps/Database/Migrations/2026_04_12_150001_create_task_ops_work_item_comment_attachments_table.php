<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Avoid doctrine/dbal: raw SQL for MySQL/MariaDB
        DB::statement('ALTER TABLE task_ops_work_item_comments MODIFY body TEXT NULL');

        Schema::create('task_ops_work_item_comment_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comment_id')->constrained('task_ops_work_item_comments')->cascadeOnDelete();
            $table->string('disk', 32)->default('taskops');
            $table->string('path', 1024);
            $table->string('original_name', 500);
            $table->string('mime_type', 127)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->boolean('is_voice')->default(false);
            $table->timestamps();

            $table->index(['comment_id', 'created_at'], 'to_cmt_att_cid_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_ops_work_item_comment_attachments');

        DB::statement('UPDATE task_ops_work_item_comments SET body = "" WHERE body IS NULL');
        DB::statement('ALTER TABLE task_ops_work_item_comments MODIFY body TEXT NOT NULL');
    }
};
