<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            // Add indexes for foreign keys if they don't exist
            // These will significantly speed up JOIN operations
            
            // Check and add index for country_id
            if (!$this->indexExists('trade_mark_tickets', 'idx_country_id')) {
                $table->index('country_id', 'idx_country_id');
            }
            
            // Check and add index for associate_id
            if (!$this->indexExists('trade_mark_tickets', 'idx_associate_id')) {
                $table->index('associate_id', 'idx_associate_id');
            }
            
            // Check and add index for client_id
            if (!$this->indexExists('trade_mark_tickets', 'idx_client_id')) {
                $table->index('client_id', 'idx_client_id');
            }
            
            // Check and add index for assigned_to
            if (!$this->indexExists('trade_mark_tickets', 'idx_assigned_to')) {
                $table->index('assigned_to', 'idx_assigned_to');
            }
            
            // Check and add index for methode_id
            if (!$this->indexExists('trade_mark_tickets', 'idx_methode_id')) {
                $table->index('methode_id', 'idx_methode_id');
            }
            
            // Check and add index for procedure_id
            if (!$this->indexExists('trade_mark_tickets', 'idx_procedure_id')) {
                $table->index('procedure_id', 'idx_procedure_id');
            }
            
            // Check and add index for applicant_id
            if (!$this->indexExists('trade_mark_tickets', 'idx_applicant_id')) {
                $table->index('applicant_id', 'idx_applicant_id');
            }
            
            // Composite index for common queries (id with related tables)
            if (!$this->indexExists('trade_mark_tickets', 'idx_id_methode_client')) {
                $table->index(['id', 'methode_id', 'client_id'], 'idx_id_methode_client');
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
        Schema::table('trade_mark_tickets', function (Blueprint $table) {
            // Drop indexes in reverse order
            $table->dropIndex('idx_id_methode_client');
            $table->dropIndex('idx_applicant_id');
            $table->dropIndex('idx_procedure_id');
            $table->dropIndex('idx_methode_id');
            $table->dropIndex('idx_assigned_to');
            $table->dropIndex('idx_client_id');
            $table->dropIndex('idx_associate_id');
            $table->dropIndex('idx_country_id');
        });
    }
    
    /**
     * Check if an index exists on a table
     */
    private function indexExists($table, $index)
    {
        $connection = Schema::getConnection();
        $databaseName = $connection->getDatabaseName();
        
        $result = $connection->select(
            "SELECT COUNT(*) as count FROM information_schema.statistics 
             WHERE table_schema = ? AND table_name = ? AND index_name = ?",
            [$databaseName, $table, $index]
        );
        
        return $result[0]->count > 0;
    }
};
