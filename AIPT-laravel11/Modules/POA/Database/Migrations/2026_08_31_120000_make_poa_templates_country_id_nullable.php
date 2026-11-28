<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('poa_templates') && Schema::hasColumn('poa_templates', 'country_id')) {
            DB::statement('ALTER TABLE poa_templates MODIFY country_id BIGINT UNSIGNED NULL');
        }
    }

    public function down(): void
    {
        // Intentionally left — reverting nullability could break existing rows.
    }
};
