<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Allow client-specific fees: unique must include client_id so (service, country, type, null)
     * and (service, country, type, client_id) can coexist.
     */
    public function up(): void
    {
        $this->dropForeignIfExists('acc_service_fees', 'acc_services_id');

        Schema::table('acc_service_fees', function (Blueprint $table) {
            $table->dropUnique('acc_service_fees_service_country_type_unique');
            $table->unique(
                ['acc_services_id', 'country_id', 'client_type', 'client_id'],
                'acc_service_fees_service_country_type_client_unique'
            );
            $table->foreign('acc_services_id')->references('id')->on('acc_services')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        $this->dropForeignIfExists('acc_service_fees', 'acc_services_id');

        Schema::table('acc_service_fees', function (Blueprint $table) {
            $table->dropUnique('acc_service_fees_service_country_type_client_unique');
            $table->unique(
                ['acc_services_id', 'country_id', 'client_type'],
                'acc_service_fees_service_country_type_unique'
            );
            $table->foreign('acc_services_id')->references('id')->on('acc_services')->onDelete('cascade');
        });
    }

    private function dropForeignIfExists(string $tableName, string $columnName): void
    {
        $constraint = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?
               AND REFERENCED_TABLE_NAME IS NOT NULL
             LIMIT 1",
            [$tableName, $columnName]
        );
        if ($constraint && $constraint->CONSTRAINT_NAME) {
            Schema::table($tableName, function (Blueprint $table) use ($constraint) {
                $table->dropForeign($constraint->CONSTRAINT_NAME);
            });
        }
    }
};
