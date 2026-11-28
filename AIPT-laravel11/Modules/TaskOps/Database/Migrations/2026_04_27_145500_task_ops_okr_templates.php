<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('task_ops_okr_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->string('owner_type', 20)->default('company'); // company|department|user
            $table->unsignedBigInteger('owner_department_id')->nullable();
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();

            $table->foreign('owner_user_id', 'taskops_okr_tpl_owner_fk')->references('id')->on('users')->onDelete('set null');
            $table->foreign('created_by_user_id', 'taskops_okr_tpl_created_fk')->references('id')->on('users')->onDelete('set null');
            $table->index(['is_active', 'owner_type'], 'taskops_okr_tpl_active_idx');
        });

        Schema::create('task_ops_okr_template_objectives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('template_id');
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('visibility', 20)->default('public');
            $table->unsignedSmallInteger('weight')->nullable();
            $table->timestamps();

            $table->foreign('template_id', 'taskops_okr_tpl_obj_tpl_fk')
                ->references('id')->on('task_ops_okr_templates')->onDelete('cascade');
            $table->index(['template_id'], 'taskops_okr_tpl_obj_tpl_idx');
        });

        Schema::create('task_ops_okr_template_key_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('template_objective_id');
            $table->string('title', 255);
            $table->string('type', 20)->default('number');
            $table->decimal('start_value', 12, 3)->nullable();
            $table->decimal('target_value', 12, 3)->nullable();
            $table->string('unit', 30)->nullable();
            $table->timestamps();

            $table->foreign('template_objective_id', 'taskops_okr_tpl_kr_obj_fk')
                ->references('id')->on('task_ops_okr_template_objectives')->onDelete('cascade');
            $table->index(['template_objective_id'], 'taskops_okr_tpl_kr_obj_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_ops_okr_template_key_results');
        Schema::dropIfExists('task_ops_okr_template_objectives');
        Schema::dropIfExists('task_ops_okr_templates');
    }
};

