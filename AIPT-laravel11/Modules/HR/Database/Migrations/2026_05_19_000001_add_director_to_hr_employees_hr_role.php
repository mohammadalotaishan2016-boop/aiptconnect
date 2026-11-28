<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE hr_employees MODIFY 
        hr_role ENUM('hr_team', 'manager', 'director', 'employee') 
        NOT NULL DEFAULT 'employee'");
    }

    public function down(): void
    {
        DB::table('hr_employees')->where('hr_role', 'director')->update(['hr_role' => 'manager']);

        DB::statement("ALTER TABLE hr_employees MODIFY hr_role ENUM('hr_team', 'manager', 'employee') NOT NULL DEFAULT 'employee'");
    }
};
