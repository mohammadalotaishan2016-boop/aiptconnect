<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

echo "=== HR Employees Branch Column Diagnostic ===\n\n";

// Check if hr_employees table exists
if (!Schema::hasTable('hr_employees')) {
    echo "❌ ERROR: hr_employees table does not exist!\n";
    exit(1);
}

echo "✅ hr_employees table exists\n\n";

// Check if branch_id column exists
echo "1. Checking for branch_id column...\n";
$hasBranchId = Schema::hasColumn('hr_employees', 'branch_id');

if ($hasBranchId) {
    echo "   ✅ branch_id column EXISTS\n";
    
    // Get column details
    $columns = DB::select("SHOW COLUMNS FROM hr_employees WHERE Field = 'branch_id'");
    if (!empty($columns)) {
        $col = $columns[0];
        echo "   - Type: {$col->Type}\n";
        echo "   - Null: {$col->Null}\n";
        echo "   - Default: " . ($col->Default ?? 'NULL') . "\n";
        echo "   - Key: {$col->Key}\n\n";
    }
} else {
    echo "   ❌ branch_id column DOES NOT EXIST\n";
    echo "   This is causing the error!\n\n";
}

// Check migration status
echo "2. Checking migration status...\n";
$migrations = DB::table('migrations')
    ->where('migration', 'like', '%branch_id%')
    ->orWhere('migration', 'like', '%employees%')
    ->orderBy('id')
    ->get(['id', 'migration', 'batch']);

foreach ($migrations as $migration) {
    $status = str_contains($migration->migration, 'branch_id') ? '📌' : '  ';
    echo "   {$status} [{$migration->batch}] {$migration->migration}\n";
}

// Check if branch table exists
echo "\n3. Checking hr_branches table...\n";
$hasBranchTable = Schema::hasTable('hr_branches');
if ($hasBranchTable) {
    $branchCount = DB::table('hr_branches')->count();
    echo "   ✅ hr_branches table exists with {$branchCount} records\n";
} else {
    echo "   ❌ hr_branches table does not exist\n";
}

// Check employees with branch_id values (if column exists)
if ($hasBranchId) {
    echo "\n4. Checking employee branch assignments...\n";
    $withBranch = DB::table('hr_employees')->whereNotNull('branch_id')->count();
    $withoutBranch = DB::table('hr_employees')->whereNull('branch_id')->count();
    $total = DB::table('hr_employees')->count();
    
    echo "   Total employees: {$total}\n";
    echo "   With branch assigned: {$withBranch}\n";
    echo "   Without branch: {$withoutBranch}\n";
}

// Recommendations
echo "\n=== Recommendations ===\n";

if (!$hasBranchId) {
    echo "🔴 CRITICAL: branch_id column is missing!\n\n";
    echo "Solution: Run the migration to add branch_id column\n";
    echo "Command: php artisan migrate --path=Modules/HR/Database/Migrations/2025_09_21_083347_add_branch_id_to_hr_employees_table.php\n\n";
    echo "Or run all pending migrations:\n";
    echo "Command: php artisan migrate --force\n\n";
} else {
    echo "✅ branch_id column exists - no migration needed\n";
}

echo "\n=== Diagnostic Complete ===\n";

