<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Annual fees belong to the main patent AND a specific country designation
 * (pt_country_details_tkts), including nested sub-applications.
 * Without country_detail_id, sibling/sub filings for the same country share one fee row.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')) {
            Schema::table('pt_annual_fee_deadlines', function (Blueprint $table) {
                $table->unsignedBigInteger('country_detail_id')->nullable()->after('country_id');
                $table->index(['country_detail_id', 'fee_year'], 'idx_afd_country_detail_year');
            });

            try {
                Schema::table('pt_annual_fee_deadlines', function (Blueprint $table) {
                    $table->foreign('country_detail_id')
                        ->references('id')
                        ->on('pt_country_details_tkts')
                        ->nullOnDelete();
                });
            } catch (\Throwable $e) {
                // FK may fail on some engines; column + index are enough
            }
        }

        // Best-effort backfill: attach deadline to matching country detail under same patent+country
        if (Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')) {
            DB::statement("
                UPDATE pt_annual_fee_deadlines afd
                INNER JOIN pt_country_details_tkts cdt
                    ON cdt.table_id = afd.patent_id
                   AND cdt.table_type = 'pt_patent_tkts'
                   AND cdt.country_id = afd.country_id
                SET afd.country_detail_id = cdt.id
                WHERE afd.country_detail_id IS NULL
                  AND (
                      SELECT COUNT(*) FROM pt_country_details_tkts cdt2
                      WHERE cdt2.table_id = afd.patent_id
                        AND cdt2.table_type = 'pt_patent_tkts'
                        AND cdt2.country_id = afd.country_id
                  ) = 1
            ");
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('pt_annual_fee_deadlines', 'country_detail_id')) {
            Schema::table('pt_annual_fee_deadlines', function (Blueprint $table) {
                try {
                    $table->dropForeign(['country_detail_id']);
                } catch (\Throwable $e) {
                }
                try {
                    $table->dropIndex('idx_afd_country_detail_year');
                } catch (\Throwable $e) {
                }
                $table->dropColumn('country_detail_id');
            });
        }
    }
};
