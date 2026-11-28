<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Inserts that omit `id` are stored as 0 when the column is not AUTO_INCREMENT.
 * With a primary key already on that column, the second insert fails:
 * Duplicate entry '0' for key 'PRIMARY'.
 *
 * The checked-in schema has this hole on pt_application_changes and pt_requirments
 * (no AUTO_INCREMENT). This also repairs any other integer `id` in the same state,
 * including a primary key that was added without restoring AUTO_INCREMENT.
 */
return new class extends Migration
{
    private const SEQUENCE = '_aipt_id_repair_seq';

    public function up(): void
    {
        $columns = DB::select(
            "SELECT c.TABLE_NAME, c.COLUMN_TYPE, c.IS_NULLABLE
             FROM information_schema.COLUMNS c
             INNER JOIN information_schema.TABLES t
                ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME
             WHERE c.TABLE_SCHEMA = DATABASE()
               AND c.COLUMN_NAME = 'id'
               AND c.DATA_TYPE IN ('tinyint', 'smallint', 'mediumint', 'int', 'bigint')
               AND c.EXTRA NOT LIKE '%auto_increment%'
               AND t.TABLE_TYPE = 'BASE TABLE'"
        );

        foreach ($columns as $column) {
            $column = array_change_key_case((array) $column, CASE_LOWER);
            $this->repair((string) $column['table_name'], (string) $column['column_type'], (string) $column['is_nullable']);
        }
    }

    public function down(): void
    {
        // Leaving AUTO_INCREMENT in place. Removing it would bring the duplicate id 0 inserts back.
    }

    private function repair(string $table, string $columnType, string $nullable): void
    {
        if ($table === '') {
            return;
        }

        if (! preg_match('/^(tinyint|smallint|mediumint|int|bigint)(\(\d+\))?( unsigned)?$/i', $columnType)) {
            Log::warning('Skipped id AUTO_INCREMENT repair because the column type is unexpected.', [
                'table' => $table,
                'column_type' => $columnType,
            ]);

            return;
        }

        $quoted = $this->quote($table);
        $primaryColumns = $this->primaryColumns($quoted);

        if ($primaryColumns->isNotEmpty() && ! ($primaryColumns->count() === 1 && $primaryColumns->first() === 'id')) {
            return;
        }

        if ($primaryColumns->isEmpty()) {
            $this->renumberDuplicateIds($table, $quoted);
        }

        $nullSql = strtoupper($nullable) === 'YES' ? 'NULL' : 'NOT NULL';
        $primarySql = $primaryColumns->isEmpty() ? ', ADD PRIMARY KEY (`id`)' : '';
        DB::statement("ALTER TABLE {$quoted} MODIFY `id` {$columnType} {$nullSql} AUTO_INCREMENT{$primarySql}");

        Log::warning('Restored AUTO_INCREMENT on id so new rows no longer reuse 0.', ['table' => $table]);
    }

    private function renumberDuplicateIds(string $table, string $quoted): void
    {
        $duplicate = DB::selectOne("SELECT id FROM {$quoted} GROUP BY id HAVING COUNT(*) > 1 LIMIT 1");
        if ($duplicate === null) {
            return;
        }

        if (! Schema::hasColumn($table, self::SEQUENCE)) {
            DB::statement(
                "ALTER TABLE {$quoted} ADD COLUMN `".self::SEQUENCE.'` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, '
                .'ADD UNIQUE KEY `'.self::SEQUENCE.'_uq` (`'.self::SEQUENCE.'`)'
            );
        }

        $max = (int) DB::table($table)->max('id');
        $sequence = self::SEQUENCE;
        // The extra derived table is required: MySQL rejects an UPDATE that reads the same table directly.
        DB::statement(
            "UPDATE {$quoted} AS target
             INNER JOIN (
                SELECT id, keep_seq FROM (
                    SELECT id, MIN(`{$sequence}`) AS keep_seq
                    FROM {$quoted}
                    GROUP BY id
                    HAVING COUNT(*) > 1
                ) AS grouped
             ) AS duplicate_id ON duplicate_id.id = target.id AND target.`{$sequence}` <> duplicate_id.keep_seq
             SET target.id = target.`{$sequence}` + ?",
            [$max]
        );

        DB::statement(
            "ALTER TABLE {$quoted} DROP INDEX `".self::SEQUENCE.'_uq`, DROP COLUMN `'.self::SEQUENCE.'`'
        );
    }

    private function primaryColumns(string $quoted)
    {
        return collect(DB::select("SHOW INDEX FROM {$quoted} WHERE Key_name = 'PRIMARY'"))
            ->map(function ($row) {
                $row = (array) $row;

                return $row['Column_name'] ?? $row['column_name'] ?? null;
            })
            ->filter()
            ->unique()
            ->values();
    }

    private function quote(string $identifier): string
    {
        return '`'.str_replace('`', '``', $identifier).'`';
    }
};
