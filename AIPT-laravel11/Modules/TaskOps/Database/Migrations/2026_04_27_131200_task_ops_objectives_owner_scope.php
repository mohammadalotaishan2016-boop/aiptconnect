<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('task_ops_objectives', function (Blueprint $table) {
            $table->string('owner_type', 20)->default('user')->after('cycle_id'); // company|department|user
            $table->unsignedBigInteger('owner_department_id')->nullable()->after('owner_type');
            $table->index(['cycle_id', 'owner_type'], 'taskops_obj_cycle_owner_type_idx');
            $table->index(['cycle_id', 'owner_department_id'], 'taskops_obj_cycle_dept_idx');
        });
    }

    public function down(): void
    {
        Schema::table('task_ops_objectives', function (Blueprint $table) {
            $table->dropIndex('taskops_obj_cycle_owner_type_idx');
            $table->dropIndex('taskops_obj_cycle_dept_idx');
            $table->dropColumn(['owner_type', 'owner_department_id']);
        });
    }
};

