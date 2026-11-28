<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE sec_tickets MODIFY description LONGTEXT NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE sec_tickets MODIFY description TEXT NOT NULL');
    }
};
