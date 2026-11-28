<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Inserts were failing with SQLSTATE 23000 / 1062 Duplicate entry '0' for key 'PRIMARY'.
 * An integer id with no AUTO_INCREMENT is stored as 0, and the next insert collides.
 * pt_application_changes and pt_requirments are in that state in the schema dump.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach ($this->targets() as $table) {
            $this->restoreAutoIncrement($table);
        }
    }

    public function down(): void
    {
        // Leaving the generated ids in place. Removing AUTO_INCREMENT would bring the duplicate-0 inserts back.
    }

    /**
     * @return list<string>
     */
    private function targets(): array
    {
        $tables = ['pt_application_changes', 'pt_requirments'];

        $brokenKeys = DB::select("
            SELECT c.TABLE_NAME AS table_name
            FROM information_schema.COLUMNS c
            INNER JOIN (
                SELECT TABLE_SCHEMA, TABLE_NAME
                FROM information_schema.STATISTICS
                WHERE TABLE_SCHEMA = DATABASE()
                  AND INDEX_NAME = 'PRIMARY'
                GROUP BY TABLE_SCHEMA, TABLE_NAME
                HAVING COUNT(*) = 1 AND MIN(COLUMN_NAME) = 'id'
            ) pk
                ON pk.TABLE_SCHEMA = c.TABLE_SCHEMA
               AND pk.TABLE_NAME = c.TABLE_NAME
            WHERE c.TABLE_SCHEMA = DATABASE()
              AND c.COLUMN_NAME = 'id'
              AND c.DATA_TYPE IN ('tinyint', 'smallint', 'mediumint', 'int', 'bigint')
              AND c.EXTRA NOT LIKE '%auto_increment%'
        ");

        foreach ($brokenKeys as $row) {
            $tables[] = $row->table_name;
        }

        return array_values(array_unique($tables));
    }

    private function restoreAutoIncrement(string $table): void
    {
        if (! preg_match('/^[A-Za-z0-9_]+$/', $table) || ! Schema::hasTable($table)) {
            return;
        }

        $column = DB::selectOne("
            SELECT COLUMN_TYPE AS column_type, IS_NULLABLE AS is_nullable, EXTRA AS extra
            FROM information_schema.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = 'id'
        ", [$table]);

        if (! $column || str_contains(strtolower((string) $column->extra), 'auto_increment')) {
            return;
        }

        if (! preg_match('/^[a-z0-9(), ]+$/i', (string) $column->column_type)) {
            return;
        }

        $primaryColumns = DB::select("
            SELECT COLUMN_NAME AS column_name
            FROM information_schema.STATISTICS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND INDEX_NAME = 'PRIMARY'
        ", [$table]);

        $primaryNames = array_map(fn ($row) => $row->column_name, $primaryColumns);
        if (count($primaryNames) > 1 || (count($primaryNames) === 1 && $primaryNames[0] !== 'id')) {
            return;
        }

        $hasPrimary = $primaryNames === ['id'];
        if ($hasPrimary) {
            // MySQL rewrites a stored 0 to 1 when AUTO_INCREMENT is added, which collides with an existing id 1.
            $this->moveZeroPrimaryKey($table);
        } else {
            $this->reassignDuplicateIds($table);
        }

        $nullSql = strtoupper((string) $column->is_nullable) === 'YES' ? 'NULL' : 'NOT NULL';
        $modify = "ALTER TABLE `{$table}` MODIFY `id` {$column->column_type} {$nullSql} AUTO_INCREMENT";
        if (! $hasPrimary) {
            $modify .= ', ADD PRIMARY KEY (`id`)';
        }

        DB::statement($modify);
    }

    /**
     * Move the row stored as id 0 to the next free id, and point foreign keys at the new value.
     */
    private function moveZeroPrimaryKey(string $table): void
    {
        if (! DB::table($table)->where('id', 0)->exists()) {
            return;
        }

        $newId = ((int) DB::table($table)->max('id')) + 1;

        $references = DB::select("
            SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND REFERENCED_TABLE_NAME = ?
              AND REFERENCED_COLUMN_NAME = 'id'
              AND REFERENCED_TABLE_SCHEMA = DATABASE()
        ", [$table]);

        $children = [];
        foreach ($references as $reference) {
            $children[$reference->table_name.'.'.$reference->column_name] = [$reference->table_name, $reference->column_name];
        }
        foreach ($this->knownChildren()[$table] ?? [] as [$child, $column]) {
            $children[$child.'.'.$column] = [$child, $column];
        }

        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        try {
            DB::table($table)->where('id', 0)->update(['id' => $newId]);
            foreach ($children as [$child, $column]) {
                if (! preg_match('/^[A-Za-z0-9_]+$/', $child) || ! preg_match('/^[A-Za-z0-9_]+$/', $column)) {
                    continue;
                }
                if (! Schema::hasTable($child) || ! Schema::hasColumn($child, $column)) {
                    continue;
                }
                DB::table($child)->where($column, 0)->update([$column => $newId]);
            }
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    /**
     * Child columns that store these ids even when the foreign key constraint is missing.
     *
     * @return array<string, list<array{0: string, 1: string}>>
     */
    private function knownChildren(): array
    {
        return [
            'poa_agents' => [
                ['poa_document_agents', 'agent_id'],
            ],
            'poa_actions' => [
                ['poa_action_subject_matter', 'action_id'],
                ['poa_document_actions', 'action_id'],
                ['poa_template_actions', 'action_id'],
            ],
            'poa_types' => [
                ['poa_batch_items', 'type_id'],
                ['poa_country_routes', 'type_id'],
                ['poa_clauses', 'type_id'],
            ],
        ];
    }

    /**
     * A primary key cannot be added while more than one row has the same id (including 0).
     */
    private function reassignDuplicateIds(string $table): void
    {
        $duplicates = DB::select("SELECT `id` FROM `{$table}` GROUP BY `id` HAVING COUNT(*) > 1 LIMIT 1");
        if ($duplicates === []) {
            return;
        }

        DB::statement("ALTER TABLE `{$table}` ADD COLUMN `_aipt_seq` INT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE");

        try {
            $max = (int) DB::table($table)->where('id', '>', 0)->max('id');
            DB::statement("UPDATE `{$table}` SET `id` = {$max} + `_aipt_seq` WHERE `id` = 0");

            $groups = DB::select("SELECT `id` AS id_value FROM `{$table}` GROUP BY `id` HAVING COUNT(*) > 1");
            foreach ($groups as $group) {
                $seqs = DB::table($table)
                    ->where('id', $group->id_value)
                    ->orderBy('_aipt_seq')
                    ->pluck('_aipt_seq');
                $seqs->shift();
                foreach ($seqs as $seq) {
                    $max++;
                    DB::table($table)->where('_aipt_seq', $seq)->update(['id' => $max]);
                }
            }
        } finally {
            DB::statement("ALTER TABLE `{$table}` DROP COLUMN `_aipt_seq`");
        }
    }
};
