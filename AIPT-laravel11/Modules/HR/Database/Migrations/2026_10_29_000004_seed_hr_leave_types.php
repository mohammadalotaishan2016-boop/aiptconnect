<?php

use Illuminate\Database\Migrations\Migration;
use Modules\HR\Database\Seeders\LeaveTypeSeeder;

/**
 * Leave types are required for leave requests to work, so they ship with the schema
 * instead of depending on someone running the seeder on each environment.
 */
return new class extends Migration
{
    public function up(): void
    {
        (new LeaveTypeSeeder())->run();
    }

    public function down(): void
    {
        // Rows are removed with the table in create_hr_leave_types_table.
    }
};
