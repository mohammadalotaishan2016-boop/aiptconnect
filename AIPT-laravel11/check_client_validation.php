<?php

/**
 * Check Client Validation Issues
 * This helps debug what's preventing client creation
 */

require __DIR__ . '/vendor/autoload.php';

use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\DB;

$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=======================================================\n";
echo "Client Creation Validation Checker\n";
echo "=======================================================\n\n";

// Check if client name already exists
echo "Checking client names in database:\n";
echo "-----------------------------------------------------\n";

$clientNames = DB::table('clients')
    ->whereNull('deleted_at')
    ->pluck('client_name')
    ->toArray();

echo "Total active clients: " . count($clientNames) . "\n\n";

// Check for test clients
$testClients = array_filter($clientNames, function($name) {
    return stripos($name, 'test') !== false;
});

if (!empty($testClients)) {
    echo "Existing clients with 'test' in name:\n";
    foreach ($testClients as $name) {
        echo "  • {$name}\n";
    }
    echo "\n";
}

// Check specific names
$checkNames = ['test 123', 'Test 123', 'TEST 123', 'test123', 'Test123'];
echo "Checking if these names already exist:\n";
foreach ($checkNames as $checkName) {
    $exists = DB::table('clients')
        ->where('client_name', $checkName)
        ->whereNull('deleted_at')
        ->exists();
    $status = $exists ? '✗ EXISTS' : '✓ Available';
    echo "  {$status} - '{$checkName}'\n";
}
echo "\n";

// Check countries
echo "Available Countries:\n";
echo "-----------------------------------------------------\n";
$countries = DB::table('countries')->get(['id', 'country_name'])->take(5);
foreach ($countries as $country) {
    echo "  • ID: {$country->id} - {$country->country_name}\n";
}
echo "  ... and more\n\n";

// Check client types
echo "Available Client Types:\n";
echo "-----------------------------------------------------\n";
$types = DB::table('type_clients')->get(['id', 'type_client_name']);
foreach ($types as $type) {
    echo "  • ID: {$type->id} - {$type->type_client_name}\n";
}
echo "\n";

// Suggest a unique name
echo "=======================================================\n";
echo "SUGGESTIONS:\n";
echo "=======================================================\n";

$suggestedName = "Test Client " . date('YmdHis');
echo "✓ Use this unique name: '{$suggestedName}'\n\n";

echo "To test, use these values:\n";
echo "  Name: {$suggestedName}\n";
echo "  Country: Select any (e.g., ID: {$countries[0]->id})\n";
echo "  Type: Select any (e.g., ID: {$types[0]->id})\n";
echo "  Image: Upload any JPG/PNG file (< 2MB)\n";
echo "\n";

