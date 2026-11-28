<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes from 2025_09_18_121205, 2025_09_18_124231 and 2025_09_18_131905 that some databases
 * never got. Each one is created only when no index on exactly those columns exists yet.
 */
return new class extends Migration
{
    private const INDEXES = [
        'hr_employees' => [['branch_id'], ['employment_status', 'branch_id']],
        'hr_departments' => [['branch_id'], ['status', 'branch_id'], ['manager_id', 'status']],
        'hr_documents' => [['status', 'created_at'], ['documentable_type', 'documentable_id'], ['uploaded_by', 'created_at'], ['branch_id', 'status']],
        'hr_recruitments' => [['status', 'created_at'], ['position_id', 'status'], ['branch_id', 'status'], ['hiring_manager_id', 'status']],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            foreach ($indexes as $columns) {
                if (! $this->hasIndexOn($table, $columns) && Schema::hasColumns($table, $columns)) {
                    Schema::table($table, fn (Blueprint $t) => $t->index($columns));
                }
            }
        }
    }

    /**
     * Older databases may already have had these indexes from the original migrations.
     */
    public function down(): void
    {
        //
    }

    private function hasIndexOn(string $table, array $columns): bool
    {
        return collect(DB::select("show index from `{$table}`"))
            ->groupBy('Key_name')
            ->contains(fn ($rows) => $rows->sortBy('Seq_in_index')->pluck('Column_name')->all() === $columns);
    }
};
