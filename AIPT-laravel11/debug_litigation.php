<?php
/**
 * Debug Script for Litigation Module
 * Run this to check what's missing in your local database
 */

require_once 'vendor/autoload.php';

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== Litigation Module Database Debug ===\n\n";

// Check required tables
$requiredTables = [
    'li_cases',
    'li_countries', 
    'li_clients',
    'li_methodes',
    'li_associates',
    'li_procedures',
    'li_cases_ids',
    'li_case_audit_logs',
    'users'
];

echo "1. Checking Required Tables:\n";
foreach ($requiredTables as $table) {
    if (Schema::hasTable($table)) {
        echo "✓ $table exists\n";
    } else {
        echo "❌ $table MISSING\n";
    }
}

echo "\n2. Checking li_cases table columns:\n";
$requiredColumns = [
    'id', 'aiptref', 'department', 'case_number', 'title', 'client_id', 
    'attorney_id', 'country_id', 'methode_id', 'case_type', 'status', 
    'filing_date', 'closing_date', 'description', 'associate_id', 
    'procedure_id', 'next_procedure_date', 'img_path', 'added_by'
];

if (Schema::hasTable('li_cases')) {
    foreach ($requiredColumns as $column) {
        if (Schema::hasColumn('li_cases', $column)) {
            echo "✓ li_cases.$column exists\n";
        } else {
            echo "❌ li_cases.$column MISSING\n";
        }
    }
} else {
    echo "❌ li_cases table doesn't exist\n";
}

echo "\n3. Checking table name case sensitivity:\n";
$caseSensitiveTables = [
    'li_procedures' => 'Li_procedures',
    'li_cases' => 'Li_cases'
];

foreach ($caseSensitiveTables as $correct => $alternative) {
    if (Schema::hasTable($correct)) {
        echo "✓ $correct (correct case)\n";
    } elseif (Schema::hasTable($alternative)) {
        echo "⚠️  $alternative exists but should be $correct (case sensitivity issue)\n";
    } else {
        echo "❌ Neither $correct nor $alternative exists\n";
    }
}

echo "\n4. Testing database connections:\n";
try {
    $count = DB::table('li_cases')->count();
    echo "✓ Database connection working (li_cases has $count records)\n";
} catch (Exception $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "\n";
}

echo "\n5. Testing specific queries that might fail:\n";

// Test audit logs query
try {
    $auditCount = DB::table('li_case_audit_logs')->count();
    echo "✓ li_case_audit_logs query works ($auditCount records)\n";
} catch (Exception $e) {
    echo "❌ li_case_audit_logs query failed: " . $e->getMessage() . "\n";
}

// Test procedures query
try {
    $procCount = DB::table('li_procedures')->count();
    echo "✓ li_procedures query works ($procCount records)\n";
} catch (Exception $e) {
    echo "❌ li_procedures query failed: " . $e->getMessage() . "\n";
    // Try alternative case
    try {
        $procCount = DB::table('Li_procedures')->count();
        echo "⚠️  Li_procedures query works ($procCount records) - case sensitivity issue\n";
    } catch (Exception $e2) {
        echo "❌ Both li_procedures and Li_procedures failed\n";
    }
}

echo "\n=== Debug Complete ===\n";
echo "If you see any ❌ or ⚠️  items above, those need to be fixed.\n";
echo "Run 'php fix_litigation_database.php' to fix most issues automatically.\n";
