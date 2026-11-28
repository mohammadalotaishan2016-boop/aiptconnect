<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_ops_checklist_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('task_ops_checklist_template_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('template_id')->constrained('task_ops_checklist_templates')->cascadeOnDelete();
            $table->string('label');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('task_ops_work_items', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 32)->index();
            $table->string('priority', 16)->default('medium')->index();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamp('due_at')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->nullableMorphs('subject');
            $table->foreignId('checklist_template_id')->nullable()->constrained('task_ops_checklist_templates')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();

            $table->index(['assignee_id', 'status']);
            $table->index(['status', 'priority']);
        });

        Schema::create('task_ops_work_item_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_item_id')->constrained('task_ops_work_items')->cascadeOnDelete();
            $table->string('action', 64)->index();
            $table->text('description')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['work_item_id', 'created_at']);
        });

        Schema::create('task_ops_work_item_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_item_id')->constrained('task_ops_work_items')->cascadeOnDelete();
            $table->string('label');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamp('done_at')->nullable();
            $table->foreignId('done_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['work_item_id', 'position']);
        });

        Schema::create('task_ops_work_item_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_item_id')->constrained('task_ops_work_items')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('score')->nullable();
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->index(['work_item_id', 'created_at']);
        });

        Schema::create('task_ops_work_item_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_item_id')->constrained('task_ops_work_items')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->timestamps();

            $table->index(['work_item_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_ops_work_item_comments');
        Schema::dropIfExists('task_ops_work_item_reviews');
        Schema::dropIfExists('task_ops_work_item_checklist_items');
        Schema::dropIfExists('task_ops_work_item_activities');
        Schema::dropIfExists('task_ops_work_items');
        Schema::dropIfExists('task_ops_checklist_template_lines');
        Schema::dropIfExists('task_ops_checklist_templates');
    }
};
