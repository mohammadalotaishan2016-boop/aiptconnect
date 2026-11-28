<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Step 1: Find all clients with similar names (like ahl, ahl sara, ahl alsara)
        $duplicateClients = DB::table('clients')
            ->select('client_name', DB::raw('COUNT(*) as count'))
            ->where('client_name', 'like', 'ahl%')
            ->groupBy('client_name')
            ->having('count', '>', 0)
            ->get();

        if ($duplicateClients->count() > 0) {
            // Step 2: Find the client with the most complete name (longest) to keep as master
            $masterClient = DB::table('clients')
                ->where('client_name', 'like', 'ahl%')
                ->orderByRaw('LENGTH(client_name) DESC')
                ->first();

            if ($masterClient) {
                // Step 3: Get all client IDs that need to be updated
                $duplicateClientIds = DB::table('clients')
                    ->where('client_name', 'like', 'ahl%')
                    ->where('id', '!=', $masterClient->id)
                    ->pluck('id');

                // Step 4: Update all trade_mark_tickets to reference the master client
                if ($duplicateClientIds->count() > 0) {
                    DB::table('trade_mark_tickets')
                        ->whereIn('client_id', $duplicateClientIds)
                        ->update(['client_id' => $masterClient->id]);

                    // Step 5: Also update patent_tickets if they exist
                    if (Schema::hasTable('patent_tickets')) {
                        DB::table('patent_tickets')
                            ->whereIn('client_id', $duplicateClientIds)
                            ->update(['client_id' => $masterClient->id]);
                    }

                    // Step 6: Delete duplicate client records
                    DB::table('clients')
                        ->whereIn('id', $duplicateClientIds)
                        ->delete();
                }
            }
        }

        // Step 7: Add a unique constraint to prevent future duplicates
        Schema::table('clients', function (Blueprint $table) {
            $table->unique('client_name', 'clients_client_name_unique');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Remove the unique constraint
        Schema::table('clients', function (Blueprint $table) {
            $table->dropUnique('clients_client_name_unique');
        });
    }
};



