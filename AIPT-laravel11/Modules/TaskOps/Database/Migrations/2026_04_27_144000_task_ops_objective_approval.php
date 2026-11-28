<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('task_ops_objectives', function (Blueprint $table) {
            $table->string('approval_status', 20)->default('draft')->after('status'); // draft|submitted|approved|rejected
            $table->unsignedBigInteger('approved_by_user_id')->nullable()->after('approval_status');
            $table->timestamp('approved_at')->nullable()->after('approved_by_user_id');
            $table->text('rejection_reason')->nullable()->after('approved_at');

            $table->foreign('approved_by_user_id', 'taskops_obj_approved_fk')
                ->references('id')->on('users')->onDelete('set null');
            $table->index(['cycle_id', 'approval_status'], 'taskops_obj_cycle_approval_idx');
        });
    }

    public function down(): void
    {
        Schema::table('task_ops_objectives', function (Blueprint $table) {
            $table->dropForeign('taskops_obj_approved_fk');
            $table->dropIndex('taskops_obj_cycle_approval_idx');
            $table->dropColumn(['approval_status', 'approved_by_user_id', 'approved_at', 'rejection_reason']);
        });
    }
};

