<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE sec_tickets MODIFY priority ENUM('low', 'medium', 'high', 'urgent') NULL");
        DB::statement("ALTER TABLE sec_tickets MODIFY category ENUM('general', 'technical', 'billing', 'support', 'complaint', 'suggestion') NULL");
    }

    public function down(): void
    {
        DB::statement("UPDATE sec_tickets SET priority = 'medium' WHERE priority IS NULL");
        DB::statement("UPDATE sec_tickets SET category = 'general' WHERE category IS NULL");
        DB::statement("ALTER TABLE sec_tickets MODIFY priority ENUM('low', 'medium', 'high', 'urgent') NOT NULL DEFAULT 'medium'");
        DB::statement("ALTER TABLE sec_tickets MODIFY category ENUM('general', 'technical', 'billing', 'support', 'complaint', 'suggestion') NOT NULL DEFAULT 'general'");
    }
};
