<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Migration to add optimized indexes for TeamWatch trademark search
 * 
 * This migration adds full-text indexes and composite indexes
 * to significantly improve search performance.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Add indexes for trade_mark_tickets table
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            // Full-text index for trademark_name search (MySQL 5.6+)
            if (!$this->indexExists('trade_mark_tickets', 'idx_trademark_name_fulltext')) {
                try {
                    DB::statement('ALTER TABLE trade_mark_tickets ADD FULLTEXT INDEX idx_trademark_name_fulltext (trademark_name)');
                } catch (\Exception $e) {
                    // Full-text index may not be supported, continue silently
                }
            }
            
            // Index for SOUNDEX searches (computed column approach alternative: just index the column)
            if (!$this->indexExists('trade_mark_tickets', 'idx_trademark_name_search')) {
                $table->index('trademark_name', 'idx_trademark_name_search');
            }
            
            // Composite index for common filter combinations
            if (!$this->indexExists('trade_mark_tickets', 'idx_tmw_search_composite')) {
                $table->index(['country_id', 'class', 'client_id'], 'idx_tmw_search_composite');
            }
            
            // Index for reference searches
            if (!$this->indexExists('trade_mark_tickets', 'idx_aiptref_search')) {
                $table->index('aiptref', 'idx_aiptref_search');
            }
            
            if (!$this->indexExists('trade_mark_tickets', 'idx_clientref_search')) {
                $table->index('clientref', 'idx_clientref_search');
            }
            
            if (!$this->indexExists('trade_mark_tickets', 'idx_register_no_search')) {
                $table->index('register_no', 'idx_register_no_search');
            }
            
            if (!$this->indexExists('trade_mark_tickets', 'idx_filing_no_search')) {
                $table->index('filing_no', 'idx_filing_no_search');
            }
            
            // Index for filing date range queries
            if (!$this->indexExists('trade_mark_tickets', 'idx_filing_date_search')) {
                $table->index('filing_date', 'idx_filing_date_search');
            }
            
            // Index for soft delete queries (most searches filter by deleted_at)
            if (!$this->indexExists('trade_mark_tickets', 'idx_deleted_at_search')) {
                $table->index('deleted_at', 'idx_deleted_at_search');
            }
            
            // Composite index for sorting by created_at with filters
            if (!$this->indexExists('trade_mark_tickets', 'idx_created_deleted')) {
                $table->index(['deleted_at', 'created_at'], 'idx_created_deleted');
            }
        });

        // Add indexes for clients table (for search joins)
        Schema::table('clients', function (Blueprint $table) {
            if (!$this->indexExists('clients', 'idx_client_name_search')) {
                $table->index('client_name', 'idx_client_name_search');
            }
        });

        // Add indexes for applicants table (for search joins)
        Schema::table('applicants', function (Blueprint $table) {
            if (!$this->indexExists('applicants', 'idx_applicant_name_search')) {
                $table->index('name', 'idx_applicant_name_search');
            }
        });

        // Add indexes for countries table (for search joins)
        Schema::table('countries', function (Blueprint $table) {
            if (!$this->indexExists('countries', 'idx_country_name_search')) {
                $table->index('country_name', 'idx_country_name_search');
            }
        });

        // Add indexes for li_cases_ids table (for case linking queries)
        if (Schema::hasTable('li_cases_ids')) {
            Schema::table('li_cases_ids', function (Blueprint $table) {
                if (!$this->indexExists('li_cases_ids', 'idx_lci_type_tkt')) {
                    $table->index(['type', 'id_tkt'], 'idx_lci_type_tkt');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            $this->dropIndexIfExists($table, 'idx_trademark_name_fulltext');
            $this->dropIndexIfExists($table, 'idx_trademark_name_search');
            $this->dropIndexIfExists($table, 'idx_tmw_search_composite');
            $this->dropIndexIfExists($table, 'idx_aiptref_search');
            $this->dropIndexIfExists($table, 'idx_clientref_search');
            $this->dropIndexIfExists($table, 'idx_register_no_search');
            $this->dropIndexIfExists($table, 'idx_filing_no_search');
            $this->dropIndexIfExists($table, 'idx_filing_date_search');
            $this->dropIndexIfExists($table, 'idx_deleted_at_search');
            $this->dropIndexIfExists($table, 'idx_created_deleted');
        });

        Schema::table('clients', function (Blueprint $table) {
            $this->dropIndexIfExists($table, 'idx_client_name_search');
        });

        Schema::table('applicants', function (Blueprint $table) {
            $this->dropIndexIfExists($table, 'idx_applicant_name_search');
        });

        Schema::table('countries', function (Blueprint $table) {
            $this->dropIndexIfExists($table, 'idx_country_name_search');
        });

        if (Schema::hasTable('li_cases_ids')) {
            Schema::table('li_cases_ids', function (Blueprint $table) {
                $this->dropIndexIfExists($table, 'idx_lci_type_tkt');
            });
        }
    }

    /**
     * Check if an index exists on a table
     *
     * @param string $table
     * @param string $index
     * @return bool
     */
    private function indexExists(string $table, string $index): bool
    {
        try {
            $connection = Schema::getConnection();
            $databaseName = $connection->getDatabaseName();
            
            $result = $connection->select(
                "SELECT COUNT(*) as count FROM information_schema.statistics 
                 WHERE table_schema = ? AND table_name = ? AND index_name = ?",
                [$databaseName, $table, $index]
            );
            
            return $result[0]->count > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Safely drop an index if it exists
     *
     * @param Blueprint $table
     * @param string $indexName
     * @return void
     */
    private function dropIndexIfExists(Blueprint $table, string $indexName): void
    {
        try {
            $table->dropIndex($indexName);
        } catch (\Exception $e) {
            // Index doesn't exist, continue silently
        }
    }
};
