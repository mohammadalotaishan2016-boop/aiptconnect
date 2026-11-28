<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add soft deletes to all client-related entities so deleting a client
     * can cascade soft-delete to invoices, statements, items, payments, etc.
     */
    public function up(): void
    {
        $tables = [
            'acc_statements',
            'acc_statement_lines',
            'acc_invoice_items',
            'acc_invoice_payments',
            'acc_invoice_adders',
            'acc_attachments',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tables = [
            'acc_statements',
            'acc_statement_lines',
            'acc_invoice_items',
            'acc_invoice_payments',
            'acc_invoice_adders',
            'acc_attachments',
        ];

        foreach ($tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'deleted_at')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropSoftDeletes();
                });
            }
        }
    }
};
