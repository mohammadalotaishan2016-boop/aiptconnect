<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('poa_documents')) {
            return;
        }

        if (! Schema::hasColumn('poa_documents', 'portal_client_id')) {
            Schema::table('poa_documents', function (Blueprint $table) {
                $table->unsignedBigInteger('portal_client_id')->nullable()->after('client_id');
                $table->index('portal_client_id');
            });
        }

        DB::statement('ALTER TABLE poa_documents MODIFY created_by BIGINT UNSIGNED NULL');
    }

    public function down(): void
    {
        if (! Schema::hasTable('poa_documents')) {
            return;
        }

        DB::statement('UPDATE poa_documents SET created_by = 1 WHERE created_by IS NULL');
        DB::statement('ALTER TABLE poa_documents MODIFY created_by BIGINT UNSIGNED NOT NULL');

        if (Schema::hasColumn('poa_documents', 'portal_client_id')) {
            Schema::table('poa_documents', function (Blueprint $table) {
                $table->dropIndex(['portal_client_id']);
                $table->dropColumn('portal_client_id');
            });
        }
    }
};
