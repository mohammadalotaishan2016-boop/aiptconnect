<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

/**
 * li_cases referenced users / clients / countries / statuses / procedures with ON DELETE CASCADE, so deleting a user
 * or force-deleting a client or status from the Trash screen deleted every related case, and by further cascade its
 * notes, documents, hearings and links. All six columns are nullable, so they now become NULL instead.
 *
 * Constraint names are looked up from information_schema, so this works whatever the production names are.
 */
class SetNullOnDeleteForLiCasesForeignKeys extends Migration
{
    /** column => referenced table */
    private array $foreignKeys = [
        'attorney_id'  => 'users',
        'added_by'     => 'users',
        'client_id'    => 'li_clients',
        'country_id'   => 'li_countries',
        'methode_id'   => 'li_methodes',
        'procedure_id' => 'li_procedures',
    ];

    public function up()
    {
        $this->rebuild('set null');
    }

    public function down()
    {
        $this->rebuild('cascade');
    }

    private function rebuild(string $onDelete): void
    {
        foreach ($this->foreignKeys as $column => $referencedTable) {
            $existing = $this->constraintsFor($column);

            Schema::table('li_cases', function (Blueprint $table) use ($column, $referencedTable, $existing, $onDelete) {
                foreach ($existing as $name) {
                    $table->dropForeign($name);
                }
                $table->foreign($column, 'li_cases_' . $column . '_foreign')
                    ->references('id')->on($referencedTable)
                    ->onDelete($onDelete)->onUpdate('cascade');
            });
        }
    }

    private function constraintsFor(string $column): array
    {
        return DB::table('information_schema.KEY_COLUMN_USAGE')
            ->where('TABLE_SCHEMA', DB::getDatabaseName())
            ->where('TABLE_NAME', 'li_cases')
            ->where('COLUMN_NAME', $column)
            ->whereNotNull('REFERENCED_TABLE_NAME')
            ->pluck('CONSTRAINT_NAME')
            ->all();
    }
}
