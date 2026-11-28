<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * li_cases in production allows NULL in these columns; the create migrations declared them NOT NULL,
 * so cases.store (NULL for an empty Case Number / Title / Case Type / Filing Date) failed on a fresh install.
 * next_procedure_date stays NOT NULL, as in production.
 */
return new class extends Migration
{
    private const COLUMNS = [
        'aiptref' => 'string',
        'department' => 'integer',
        'case_number' => 'string',
        'title' => 'string',
        'case_type' => 'string',
        'filing_date' => 'date',
        'img_path' => 'string',
    ];

    public function up(): void
    {
        Schema::table('li_cases', function (Blueprint $table) {
            foreach (self::COLUMNS as $column => $type) {
                $table->{$type}($column)->nullable()->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('li_cases', function (Blueprint $table) {
            foreach (self::COLUMNS as $column => $type) {
                $table->{$type}($column)->nullable(false)->change();
            }
        });
    }
};
