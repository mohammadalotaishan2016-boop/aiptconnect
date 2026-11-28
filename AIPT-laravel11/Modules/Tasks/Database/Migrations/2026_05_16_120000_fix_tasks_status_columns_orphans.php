<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tasks_status_columns')) {
            return;
        }

        DB::table('tasks_status_columns')->where('workspace_id', 0)->delete();

        if (Schema::hasTable('tasks_workspaces')) {
            DB::table('tasks_status_columns')
                ->whereNotIn('workspace_id', DB::table('tasks_workspaces')->select('id'))
                ->delete();
        }
    }

    public function down(): void
    {
        // Data cleanup is not reversible.
    }
};
