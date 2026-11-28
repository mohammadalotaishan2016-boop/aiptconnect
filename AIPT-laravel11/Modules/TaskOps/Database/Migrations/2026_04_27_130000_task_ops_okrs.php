<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('task_ops_okr_cycles', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 20)->default('draft'); // draft|active|closed
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();

            $table->foreign('created_by_user_id', 'taskops_okr_cycle_created_fk')
                ->references('id')->on('users')->onDelete('set null');
            $table->index(['status', 'start_date'], 'taskops_okr_cycle_status_idx');
        });

        Schema::create('task_ops_objectives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cycle_id');
            $table->unsignedBigInteger('owner_user_id')->nullable(); // company objective = null
            $table->unsignedBigInteger('parent_objective_id')->nullable(); // alignment/cascading
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('visibility', 20)->default('public'); // public|manager_only|private
            $table->string('status', 20)->default('on_track'); // on_track|at_risk|off_track|done|cancelled
            $table->unsignedSmallInteger('weight')->nullable(); // 1-100
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('cycle_id', 'taskops_obj_cycle_fk')
                ->references('id')->on('task_ops_okr_cycles')->onDelete('cascade');
            $table->foreign('owner_user_id', 'taskops_obj_owner_fk')
                ->references('id')->on('users')->onDelete('set null');
            $table->foreign('parent_objective_id', 'taskops_obj_parent_fk')
                ->references('id')->on('task_ops_objectives')->onDelete('set null');
            $table->foreign('created_by_user_id', 'taskops_obj_created_fk')
                ->references('id')->on('users')->onDelete('set null');

            $table->index(['cycle_id', 'owner_user_id'], 'taskops_obj_cycle_owner_idx');
            $table->index(['status', 'visibility'], 'taskops_obj_status_vis_idx');
        });

        Schema::create('task_ops_key_results', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('objective_id');
            $table->string('title', 255);
            $table->string('type', 20)->default('number'); // number|percent|boolean
            $table->decimal('start_value', 12, 3)->nullable();
            $table->decimal('target_value', 12, 3)->nullable();
            $table->decimal('current_value', 12, 3)->nullable();
            $table->string('unit', 30)->nullable();
            $table->string('status', 20)->default('on_track');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('objective_id', 'taskops_kr_obj_fk')
                ->references('id')->on('task_ops_objectives')->onDelete('cascade');
            $table->index(['objective_id', 'status'], 'taskops_kr_obj_status_idx');
        });

        Schema::create('task_ops_okr_checkins', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cycle_id');
            $table->unsignedBigInteger('objective_id')->nullable();
            $table->unsignedBigInteger('key_result_id')->nullable();
            $table->unsignedBigInteger('user_id'); // who checked in
            $table->date('week_start_date')->nullable(); // normalized Monday
            $table->unsignedTinyInteger('confidence')->nullable(); // 1..5
            $table->text('note')->nullable();
            $table->text('blockers')->nullable();
            $table->text('next_steps')->nullable();
            $table->timestamps();

            $table->foreign('cycle_id', 'taskops_checkin_cycle_fk')
                ->references('id')->on('task_ops_okr_cycles')->onDelete('cascade');
            $table->foreign('objective_id', 'taskops_checkin_obj_fk')
                ->references('id')->on('task_ops_objectives')->onDelete('cascade');
            $table->foreign('key_result_id', 'taskops_checkin_kr_fk')
                ->references('id')->on('task_ops_key_results')->onDelete('cascade');
            $table->foreign('user_id', 'taskops_checkin_user_fk')
                ->references('id')->on('users')->onDelete('cascade');

            $table->index(['cycle_id', 'week_start_date'], 'taskops_checkin_cycle_week_idx');
            $table->index(['objective_id', 'created_at'], 'taskops_checkin_obj_idx');
            $table->index(['key_result_id', 'created_at'], 'taskops_checkin_kr_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_ops_okr_checkins');
        Schema::dropIfExists('task_ops_key_results');
        Schema::dropIfExists('task_ops_objectives');
        Schema::dropIfExists('task_ops_okr_cycles');
    }
};

