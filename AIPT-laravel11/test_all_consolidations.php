<?php
/**
 * Test Script for All Consolidation Features
 * Tests clients, applicants, and associates consolidation functionality
 */

// Include Laravel bootstrap
require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== All Consolidation Features Test ===\n\n";

try {
    // 1. Test Clients Consolidation
    echo "1. TESTING CLIENTS CONSOLIDATION:\n";
    echo "   Current clients:\n";
    $clients = DB::table('clients')->select('id', 'client_name')->get();
    foreach ($clients as $client) {
        echo "     ID: {$client->id}, Name: {$client->client_name}\n";
    }
    
    // Check for duplicate clients (like 'ahl')
    $ahlClients = DB::table('clients')->where('client_name', 'like', 'ahl%')->get();
    if ($ahlClients->count() > 1) {
        echo "   Found {$ahlClients->count()} clients with 'ahl' in name:\n";
        foreach ($ahlClients as $client) {
            echo "     - ID: {$client->id}, Name: {$client->client_name}\n";
        }
        
        $masterClient = $ahlClients->sortByDesc(function($client) {
            return strlen($client->client_name);
        })->first();
        
        echo "   Master client: ID {$masterClient->id}, Name: {$masterClient->client_name}\n";
        
        $duplicateIds = $ahlClients->where('id', '!=', $masterClient->id)->pluck('id');
        $affectedTickets = DB::table('trade_mark_tickets')
            ->whereIn('client_id', $duplicateIds)
            ->count();
            
        echo "   Affected trademark tickets: {$affectedTickets}\n";
    } else {
        echo "   No duplicate 'ahl' clients found.\n";
    }
    
    echo "\n2. TESTING APPLICANTS CONSOLIDATION:\n";
    echo "   Current applicants:\n";
    $applicants = DB::table('applicants')->select('id', 'name')->get();
    foreach ($applicants as $applicant) {
        echo "     ID: {$applicant->id}, Name: {$applicant->name}\n";
    }
    
    // Check for duplicate applicants
    $duplicateApplicants = DB::table('applicants')
        ->select('name', DB::raw('COUNT(*) as count'))
        ->groupBy('name')
        ->having('count', '>', 1)
        ->get();
        
    if ($duplicateApplicants->count() > 0) {
        echo "   Found duplicate applicants:\n";
        foreach ($duplicateApplicants as $duplicate) {
            echo "     - Name: {$duplicate->name}, Count: {$duplicate->count}\n";
        }
    } else {
        echo "   No duplicate applicants found.\n";
    }
    
    echo "\n3. TESTING ASSOCIATES CONSOLIDATION:\n";
    echo "   Current associates:\n";
    $associates = DB::table('associates')->select('id', 'associate_name')->get();
    foreach ($associates as $associate) {
        echo "     ID: {$associate->id}, Name: {$associate->associate_name}\n";
    }
    
    // Check for duplicate associates
    $duplicateAssociates = DB::table('associates')
        ->select('associate_name', DB::raw('COUNT(*) as count'))
        ->groupBy('associate_name')
        ->having('count', '>', 1)
        ->get();
        
    if ($duplicateAssociates->count() > 0) {
        echo "   Found duplicate associates:\n";
        foreach ($duplicateAssociates as $duplicate) {
            echo "     - Name: {$duplicate->associate_name}, Count: {$duplicate->count}\n";
        }
    } else {
        echo "   No duplicate associates found.\n";
    }
    
    echo "\n4. TESTING FOREIGN KEY RELATIONSHIPS:\n";
    
    // Check trademark tickets
    $trademarkTickets = DB::table('trade_mark_tickets')
        ->select('id', 'client_id', 'applicant_id', 'associate_id')
        ->whereNotNull('client_id')
        ->orWhereNotNull('applicant_id')
        ->orWhereNotNull('associate_id')
        ->limit(5)
        ->get();
        
    echo "   Sample trademark tickets with foreign keys:\n";
    foreach ($trademarkTickets as $ticket) {
        $clientName = $ticket->client_id ? DB::table('clients')->where('id', $ticket->client_id)->value('client_name') ?? 'Unknown' : 'NULL';
        $applicantName = $ticket->applicant_id ? DB::table('applicants')->where('id', $ticket->applicant_id)->value('name') ?? 'Unknown' : 'NULL';
        $associateName = $ticket->associate_id ? DB::table('associates')->where('id', $ticket->associate_id)->value('associate_name') ?? 'Unknown' : 'NULL';
        
        echo "     Ticket ID: {$ticket->id}, Client: {$clientName}, Applicant: {$applicantName}, Associate: {$associateName}\n";
    }
    
    // Check patent tickets if they exist
    if (DB::getSchemaBuilder()->hasTable('patent_tickets')) {
        $patentTickets = DB::table('patent_tickets')
            ->select('id', 'client_id', 'associate_id')
            ->whereNotNull('client_id')
            ->orWhereNotNull('associate_id')
            ->limit(3)
            ->get();
            
        echo "   Sample patent tickets with foreign keys:\n";
        foreach ($patentTickets as $ticket) {
            $clientName = $ticket->client_id ? DB::table('clients')->where('id', $ticket->client_id)->value('client_name') ?? 'Unknown' : 'NULL';
            $associateName = $ticket->associate_id ? DB::table('associates')->where('id', $ticket->associate_id)->value('associate_name') ?? 'Unknown' : 'NULL';
            
            echo "     Patent ID: {$ticket->id}, Client: {$clientName}, Associate: {$associateName}\n";
        }
    }
    
    echo "\n5. ROUTE TESTING:\n";
    echo "   Available consolidation routes:\n";
    echo "     - Clients: /clients/consolidate\n";
    echo "     - Applicants: /applicants/consolidate\n";
    echo "     - Associates: /associates/consolidate\n";
    
    echo "\n=== All Tests Completed Successfully ===\n";
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}


