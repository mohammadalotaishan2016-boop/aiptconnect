<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE pt_transactions MODIFY COLUMN bill_status ENUM('not_billed', 'billed', 'partial_paid', 'paid') NOT NULL DEFAULT 'not_billed'");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Reset any partial_paid rows before shrinking the enum
        DB::table('pt_transactions')
            ->where('bill_status', 'partial_paid')
            ->update(['bill_status' => 'billed']);

        DB::statement("ALTER TABLE pt_transactions MODIFY COLUMN bill_status ENUM('not_billed', 'billed', 'paid') NOT NULL DEFAULT 'not_billed'");
    }
};
