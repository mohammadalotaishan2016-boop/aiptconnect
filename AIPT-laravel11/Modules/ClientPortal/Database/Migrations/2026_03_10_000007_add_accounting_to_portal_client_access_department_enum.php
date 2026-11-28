<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Extend department ENUM to include 'accounting'
        // NOTE: This is MySQL-specific. If you use another DB, adjust accordingly.
        DB::statement("ALTER TABLE `portal_client_access` MODIFY `department` ENUM('trademark','patent','litigation','accounting') NOT NULL");

        // Fix any legacy rows that were inserted with invalid enum value and became '' (common when MySQL strict mode is off)
        DB::statement("UPDATE `portal_client_access` SET `department` = 'accounting' WHERE `department` = ''");
    }

    public function down(): void
    {
        // Best-effort rollback: move 'accounting' back to 'trademark' (or delete).
        // Safer is to delete, but we avoid destructive behavior.
        DB::statement("UPDATE `portal_client_access` SET `department` = 'trademark' WHERE `department` = 'accounting'");
        DB::statement("ALTER TABLE `portal_client_access` MODIFY `department` ENUM('trademark','patent','litigation') NOT NULL");
    }
};

