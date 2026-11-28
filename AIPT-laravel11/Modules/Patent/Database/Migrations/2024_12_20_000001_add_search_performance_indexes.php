<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Indexes for foreign key relationship tables
        Schema::table('pt_clients_fks', function (Blueprint $table) {
            if (!$this->indexExists('pt_clients_fks', 'idx_clients_fks_lookup')) {
                $table->index(['table_id', 'table_type', 'pt_client_id'], 'idx_clients_fks_lookup');
            }
        });

        Schema::table('pt_applicants_fks', function (Blueprint $table) {
            if (!$this->indexExists('pt_applicants_fks', 'idx_applicants_fks_lookup')) {
                $table->index(['table_id', 'table_type', 'pt_applicant_id'], 'idx_applicants_fks_lookup');
            }
        });

        Schema::table('pt_associates_fks', function (Blueprint $table) {
            if (!$this->indexExists('pt_associates_fks', 'idx_associates_fks_lookup')) {
                $table->index(['table_id', 'table_type', 'associate_id'], 'idx_associates_fks_lookup');
            }
        });

        Schema::table('pt_country_fks', function (Blueprint $table) {
            if (!$this->indexExists('pt_country_fks', 'idx_country_fks_lookup')) {
                $table->index(['table_id', 'table_type', 'country_id'], 'idx_country_fks_lookup');
            }
        });

        Schema::table('pt_country_details_tkts', function (Blueprint $table) {
            if (!$this->indexExists('pt_country_details_tkts', 'idx_country_details_lookup')) {
                $table->index(['table_id', 'table_type', 'country_id', 'methode_id'], 'idx_country_details_lookup');
            }
            if (!$this->indexExists('pt_country_details_tkts', 'idx_country_details_dates')) {
                $table->index(['filing_date', 'priority_date'], 'idx_country_details_dates');
            }
            if (!$this->indexExists('pt_country_details_tkts', 'idx_country_details_filing')) {
                $table->index('filing_no', 'idx_country_details_filing');
            }
            if (!$this->indexExists('pt_country_details_tkts', 'idx_country_details_priority')) {
                $table->index('priority_no', 'idx_country_details_priority');
            }
        });

        // Indexes for main patent table
        Schema::table('pt_patent_tkts', function (Blueprint $table) {
            if (!$this->indexExists('pt_patent_tkts', 'idx_patent_created_at')) {
                $table->index('created_at', 'idx_patent_created_at');
            }
            if (!$this->indexExists('pt_patent_tkts', 'idx_patent_added_by')) {
                $table->index('added_by', 'idx_patent_added_by');
            }
            if (!$this->indexExists('pt_patent_tkts', 'idx_patent_procedure')) {
                $table->index('procedure_id', 'idx_patent_procedure');
            }
            if (!$this->indexExists('pt_patent_tkts', 'idx_patent_pct_no')) {
                $table->index('pct_no', 'idx_patent_pct_no');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('pt_clients_fks', function (Blueprint $table) {
            $table->dropIndex('idx_clients_fks_lookup');
        });

        Schema::table('pt_applicants_fks', function (Blueprint $table) {
            $table->dropIndex('idx_applicants_fks_lookup');
        });

        Schema::table('pt_associates_fks', function (Blueprint $table) {
            $table->dropIndex('idx_associates_fks_lookup');
        });

        Schema::table('pt_country_fks', function (Blueprint $table) {
            $table->dropIndex('idx_country_fks_lookup');
        });

        Schema::table('pt_country_details_tkts', function (Blueprint $table) {
            $table->dropIndex('idx_country_details_lookup');
            $table->dropIndex('idx_country_details_dates');
            $table->dropIndex('idx_country_details_filing');
            $table->dropIndex('idx_country_details_priority');
        });

        Schema::table('pt_patent_tkts', function (Blueprint $table) {
            $table->dropIndex('idx_patent_created_at');
            $table->dropIndex('idx_patent_added_by');
            $table->dropIndex('idx_patent_procedure');
            $table->dropIndex('idx_patent_pct_no');
        });
    }

    /**
     * Check if index exists
     */
    private function indexExists($table, $indexName)
    {
        $connection = Schema::getConnection();
        $databaseName = $connection->getDatabaseName();
        
        $result = $connection->select(
            "SELECT COUNT(*) as count 
             FROM information_schema.statistics 
             WHERE table_schema = ? 
             AND table_name = ? 
             AND index_name = ?",
            [$databaseName, $table, $indexName]
        );
        
        return $result[0]->count > 0;
    }
};


