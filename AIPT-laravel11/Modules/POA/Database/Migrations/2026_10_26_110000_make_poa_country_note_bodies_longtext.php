<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE poa_country_notes MODIFY body_en LONGTEXT NOT NULL');
        DB::statement('ALTER TABLE poa_country_notes MODIFY body_ar LONGTEXT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE poa_country_notes MODIFY body_en TEXT NOT NULL');
        DB::statement('ALTER TABLE poa_country_notes MODIFY body_ar TEXT NULL');
    }
};
