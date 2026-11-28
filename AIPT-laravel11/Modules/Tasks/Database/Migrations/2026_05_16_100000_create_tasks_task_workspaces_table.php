<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tasks_task_workspaces', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('task_id');
            $table->unsignedBigInteger('workspace_id');
            $table->timestamps();

            $table->unique(['task_id', 'workspace_id']);
            $table->index(['workspace_id']);
        });

        if (\Schema::hasTable('tasks_tasks')) {
            $rows = \DB::table('tasks_tasks')->whereNull('deleted_at')->select('id', 'workspace_id')->get();
            foreach ($rows as $row) {
                \DB::table('tasks_task_workspaces')->insertOrIgnore([
                    'task_id' => $row->id,
                    'workspace_id' => $row->workspace_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tasks_task_workspaces');
    }
};
