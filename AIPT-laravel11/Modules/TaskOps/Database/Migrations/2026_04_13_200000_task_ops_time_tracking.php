<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_ops_work_items', function (Blueprint $table) {
            $table->unsignedInteger('expected_duration_minutes')->nullable()->after('due_at');
        });

        Schema::table('task_ops_task_templates', function (Blueprint $table) {
            $table->unsignedInteger('expected_duration_minutes')->nullable()->after('due_relative_minutes');
        });

        Schema::create('task_ops_work_item_time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_item_id')->constrained('task_ops_work_items')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->timestamps();

            $table->index(['work_item_id', 'ended_at'], 'to_wi_time_wi_end_idx');
            $table->index(['user_id', 'ended_at'], 'to_wi_time_usr_end_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_ops_work_item_time_entries');

        Schema::table('task_ops_task_templates', function (Blueprint $table) {
            $table->dropColumn('expected_duration_minutes');
        });

        Schema::table('task_ops_work_items', function (Blueprint $table) {
            $table->dropColumn('expected_duration_minutes');
        });
    }
};
