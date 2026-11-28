<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks_task_history', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 48);
            $table->string('field', 64)->nullable();
            $table->text('old_value')->nullable();
            $table->text('new_value')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['task_id', 'created_at'], 'tasks_history_task_time_idx');
            $table->index(['actor_id', 'created_at']);
            $table->index(['action']);
        });

        Schema::create('tasks_task_links', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->string('target_module', 32);
            $table->string('target_type', 191);
            $table->unsignedBigInteger('target_id');
            $table->string('target_label', 255)->nullable();
            $table->boolean('was_spawned')->default(false);
            $table->json('spawn_meta')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->unique(['task_id', 'target_type', 'target_id'], 'tasks_links_target_unique');
            $table->index(['target_module']);
            $table->index(['target_type', 'target_id']);
        });

        Schema::create('tasks_sync_logs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->string('target_module', 32);
            $table->enum('action', ['spawn', 'update', 'unspawn', 'link', 'unlink'])->default('spawn');
            $table->enum('status', ['success', 'failed'])->default('success');
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->text('error')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->unsignedBigInteger('attempted_by')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['task_id', 'created_at']);
            $table->index(['target_module', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks_sync_logs');
        Schema::dropIfExists('tasks_task_links');
        Schema::dropIfExists('tasks_task_history');
    }
};
