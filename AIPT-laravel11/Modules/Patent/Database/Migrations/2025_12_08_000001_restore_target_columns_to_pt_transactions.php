<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $needsTargetType = !Schema::hasColumn('pt_transactions', 'target_type');
        $needsTargetId = !Schema::hasColumn('pt_transactions', 'target_id');

        if ($needsTargetType || $needsTargetId) {
            Schema::table('pt_transactions', function (Blueprint $table) use ($needsTargetType, $needsTargetId) {
                if ($needsTargetType) {
                    $table->enum('target_type', ['clients', 'associates'])
                        ->default('clients')
                        ->after('transaction_type_id');
                }

                if ($needsTargetId) {
                    $table->foreignId('target_id')
                        ->nullable()
                        ->after('target_type');
                }

                if ($needsTargetType || $needsTargetId) {
                    $table->index(['target_type', 'target_id'], 'idx_transaction_target');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $columnsToDrop = [];

        if (Schema::hasColumn('pt_transactions', 'target_type')) {
            $columnsToDrop[] = 'target_type';
        }

        if (Schema::hasColumn('pt_transactions', 'target_id')) {
            $columnsToDrop[] = 'target_id';
        }

        if (!empty($columnsToDrop)) {
            Schema::table('pt_transactions', function (Blueprint $table) use ($columnsToDrop) {
                $table->dropColumn($columnsToDrop);
            });
        }
    }
};

