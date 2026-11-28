<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_ops_recurring_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_template_id')->unique()->constrained('task_ops_task_templates')->cascadeOnDelete();
            $table->boolean('is_active')->default(true)->index();
            /** daily | weekly | monthly */
            $table->string('frequency', 16);
            /** HH:MM:SS — local app timezone */
            $table->time('run_at_time');
            /** 0–6 (Sun–Sat), used when frequency = weekly */
            $table->unsignedTinyInteger('day_of_week')->nullable();
            /** 1–28, used when frequency = monthly */
            $table->unsignedTinyInteger('day_of_month')->nullable();
            $table->foreignId('default_assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('configured_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('next_run_at')->nullable()->index();
            $table->timestamp('last_run_at')->nullable();
            $table->timestamps();
        });

        Schema::table('task_ops_work_items', function (Blueprint $table) {
            $table->foreignId('recurring_series_id')->nullable()->after('task_template_id')->constrained('task_ops_recurring_series')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('task_ops_work_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('recurring_series_id');
        });

        Schema::dropIfExists('task_ops_recurring_series');
    }
};
