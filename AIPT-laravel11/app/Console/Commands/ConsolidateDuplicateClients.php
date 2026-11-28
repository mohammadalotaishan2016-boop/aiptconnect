<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ConsolidateDuplicateClients extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'clients:consolidate {--dry-run : Show what would be changed without making changes}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Consolidate duplicate client entries and update foreign key references';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $isDryRun = $this->option('dry-run');
        
        if ($isDryRun) {
            $this->info('DRY RUN MODE - No changes will be made');
        }

        $this->info('Starting client consolidation process...');

        // Find all clients with similar names
        $duplicateGroups = $this->findDuplicateClientGroups();
        
        if (empty($duplicateGroups)) {
            $this->info('No duplicate client groups found.');
            return 0;
        }

        foreach ($duplicateGroups as $group) {
            $this->info("\nProcessing group: " . implode(', ', $group['names']));
            
            if ($isDryRun) {
                $this->showDryRunInfo($group);
            } else {
                $this->consolidateGroup($group);
            }
        }

        if (!$isDryRun) {
            $this->info("\nAdding unique constraint to prevent future duplicates...");
            $this->addUniqueConstraint();
        }

        $this->info("\nClient consolidation completed!");
        return 0;
    }

    private function findDuplicateClientGroups()
    {
        $groups = [];
        
        // Get all client names
        $clients = DB::table('clients')->select('id', 'client_name')->get();
        
        foreach ($clients as $client) {
            $baseName = $this->getBaseName($client->client_name);
            
            if (!isset($groups[$baseName])) {
                $groups[$baseName] = [
                    'names' => [],
                    'clients' => []
                ];
            }
            
            $groups[$baseName]['names'][] = $client->client_name;
            $groups[$baseName]['clients'][] = $client;
        }
        
        // Filter only groups with duplicates
        return array_filter($groups, function($group) {
            return count($group['clients']) > 1;
        });
    }

    private function getBaseName($clientName)
    {
        // Extract base name (e.g., "ahl" from "ahl alsara", "ahl sara")
        $words = explode(' ', strtolower(trim($clientName)));
        return $words[0];
    }

    private function showDryRunInfo($group)
    {
        $this->info("  Would consolidate " . count($group['clients']) . " clients:");
        
        // Find the master client (longest name)
        $masterClient = collect($group['clients'])
            ->sortByDesc(function($client) {
                return strlen($client->client_name);
            })
            ->first();
            
        $this->info("  Master client: {$masterClient->client_name} (ID: {$masterClient->id})");
        
        $duplicateIds = collect($group['clients'])
            ->where('id', '!=', $masterClient->id)
            ->pluck('id');
            
        $this->info("  Duplicate IDs: " . $duplicateIds->implode(', '));
        
        // Count affected records
        $affectedTickets = DB::table('trade_mark_tickets')
            ->whereIn('client_id', $duplicateIds)
            ->count();
            
        $this->info("  Affected trademark tickets: {$affectedTickets}");
        
        if (Schema::hasTable('patent_tickets')) {
            $affectedPatents = DB::table('patent_tickets')
                ->whereIn('client_id', $duplicateIds)
                ->count();
            $this->info("  Affected patent tickets: {$affectedPatents}");
        }
    }

    private function consolidateGroup($group)
    {
        // Find the master client (longest name)
        $masterClient = collect($group['clients'])
            ->sortByDesc(function($client) {
                return strlen($client->client_name);
            })
            ->first();
            
        $this->info("  Consolidating to master client: {$masterClient->client_name} (ID: {$masterClient->id})");
        
        $duplicateIds = collect($group['clients'])
            ->where('id', '!=', $masterClient->id)
            ->pluck('id');
            
        // Update foreign key references
        $affectedTickets = DB::table('trade_mark_tickets')
            ->whereIn('client_id', $duplicateIds)
            ->update(['client_id' => $masterClient->id]);
            
        $this->info("  Updated {$affectedTickets} trademark tickets");
        
        if (Schema::hasTable('patent_tickets')) {
            $affectedPatents = DB::table('patent_tickets')
                ->whereIn('client_id', $duplicateIds)
                ->update(['client_id' => $masterClient->id]);
            $this->info("  Updated {$affectedPatents} patent tickets");
        }
        
        // Delete duplicate client records
        $deletedClients = DB::table('clients')
            ->whereIn('id', $duplicateIds)
            ->delete();
            
        $this->info("  Deleted {$deletedClients} duplicate client records");
    }

    private function addUniqueConstraint()
    {
        try {
            Schema::table('clients', function ($table) {
                $table->unique('client_name', 'clients_client_name_unique');
            });
            $this->info("  Unique constraint added successfully");
        } catch (\Exception $e) {
            $this->warn("  Warning: Could not add unique constraint: " . $e->getMessage());
        }
    }
}



