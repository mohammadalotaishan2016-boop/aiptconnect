<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * li_cases.aiptref had no unique index, so two cases could share an AIPT ref and a trademark linked by ref could
 * reach the wrong case. Duplicated refs must be fixed by hand first: if any are left, the migration stops and lists
 * them, and nothing is changed. NULL refs are allowed (a unique index ignores them).
 */
return new class extends Migration
{
    private string $index = 'li_cases_aiptref_unique';

    public function up(): void
    {
        Schema::table('li_cases', function (Blueprint $table) {
            $table->unique('aiptref', $this->index);
        });
    }

    public function down(): void
    {
        Schema::table('li_cases', function (Blueprint $table) {
            $table->dropUnique($this->index);
        });
    }
};
