<?php
/**
 * Test Script for Client Consolidation
 * Run this in your browser or via command line to test the consolidation
 */

// Include Laravel bootstrap
require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Client Consolidation Test ===\n\n";

try {
    // 1. Check current clients
    echo "1. Current clients:\n";
    $clients = DB::table('clients')->select('id', 'client_name')->get();
    foreach ($clients as $client) {
        echo "   ID: {$client->id}, Name: {$client->client_name}\n";
    }
    
    echo "\n2. Current trademark tickets:\n";
    $tickets = DB::table('trade_mark_tickets')
        ->select('id', 'client_id', 'trademark_name')
        ->whereNotNull('client_id')
        ->limit(10)
        ->get();
    
    foreach ($tickets as $ticket) {
        $clientName = DB::table('clients')->where('id', $ticket->client_id)->value('client_name') ?? 'Unknown';
        echo "   Ticket ID: {$ticket->id}, Client ID: {$ticket->client_id} ({$clientName}), Name: {$ticket->trademark_name}\n";
    }
    
    echo "\n3. Testing consolidation logic:\n";
    
    // Find clients with similar names (like 'ahl')
    $ahlClients = DB::table('clients')
        ->where('client_name', 'like', 'ahl%')
        ->get();
    
    if ($ahlClients->count() > 1) {
        echo "   Found {$ahlClients->count()} clients with 'ahl' in name:\n";
        foreach ($ahlClients as $client) {
            echo "     - ID: {$client->id}, Name: {$client->client_name}\n";
        }
        
        // Find the master client (longest name)
        $masterClient = $ahlClients->sortByDesc(function($client) {
            return strlen($client->client_name);
        })->first();
        
        echo "   Master client: ID {$masterClient->id}, Name: {$masterClient->client_name}\n";
        
        // Count affected tickets
        $duplicateIds = $ahlClients->where('id', '!=', $masterClient->id)->pluck('id');
        $affectedTickets = DB::table('trade_mark_tickets')
            ->whereIn('client_id', $duplicateIds)
            ->count();
            
        echo "   Affected trademark tickets: {$affectedTickets}\n";
        
    } else {
        echo "   No duplicate 'ahl' clients found.\n";
    }
    
    echo "\n=== Test completed successfully ===\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}



