<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_ops_task_template_checklist_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_template_id')->constrained('task_ops_task_templates')->cascadeOnDelete();
            $table->string('label');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();

            $table->index(['task_template_id', 'position'], 'to_tpl_chk_tpl_pos_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_ops_task_template_checklist_lines');
    }
};
