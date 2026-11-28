<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The Close/Reopen case columns existed on some databases without a migration; add whichever are missing.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pt_annual_fee_deadlines')) {
            return;
        }

        $columns = [
            'is_closed' => fn (Blueprint $t) => $t->boolean('is_closed')->default(false)->after('status'),
            'closed_at' => fn (Blueprint $t) => $t->timestamp('closed_at')->nullable()->after('is_closed'),
            'closed_by' => fn (Blueprint $t) => $t->unsignedBigInteger('closed_by')->nullable()->after('closed_at'),
            'closed_reason' => fn (Blueprint $t) => $t->string('closed_reason', 500)->nullable()->after('closed_by'),
        ];

        foreach ($columns as $name => $define) {
            if (! Schema::hasColumn('pt_annual_fee_deadlines', $name)) {
                Schema::table('pt_annual_fee_deadlines', fn (Blueprint $table) => $define($table));
            }
        }
    }

    public function down(): void
    {
        // Not reversible: on databases where these columns pre-date this migration, dropping them would lose data.
    }
};
