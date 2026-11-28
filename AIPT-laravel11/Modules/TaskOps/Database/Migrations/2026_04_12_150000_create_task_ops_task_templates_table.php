<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_ops_task_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('name');
            $table->string('default_title');
            $table->text('default_description')->nullable();
            $table->string('default_priority', 16)->default('medium');
            $table->string('default_work_domain', 48)->nullable()->index();
            /** Minutes from creation time when applying template (null = no default due date). */
            $table->unsignedInteger('due_relative_minutes')->nullable();
            $table->boolean('require_assignee')->default(true);
            $table->foreignId('checklist_template_id')->nullable()->constrained('task_ops_checklist_templates')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('task_ops_work_items', function (Blueprint $table) {
            $table->foreignId('task_template_id')->nullable()->after('checklist_template_id')->constrained('task_ops_task_templates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('task_ops_work_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('task_template_id');
        });

        Schema::dropIfExists('task_ops_task_templates');
    }
};
