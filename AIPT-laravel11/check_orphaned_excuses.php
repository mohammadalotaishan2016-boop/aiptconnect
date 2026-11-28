<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Modules\HR\Entities\Excuse;
use Modules\HR\Entities\Employee;
use Illuminate\Support\Facades\DB;

echo "=== Orphaned Excuses Diagnostic ===\n\n";

// Check total excuses
$totalExcuses = Excuse::count();
echo "1. Total excuses in database: {$totalExcuses}\n\n";

// Check excuses with null employees (orphaned records)
echo "2. Checking for orphaned excuse records...\n";

$orphanedExcuses = DB::table('hr_excuses')
    ->leftJoin('hr_employees', 'hr_excuses.employee_id', '=', 'hr_employees.id')
    ->whereNull('hr_employees.id')
    ->whereNull('hr_excuses.deleted_at')
    ->select('hr_excuses.*')
    ->get();

echo "   Found: {$orphanedExcuses->count()} orphaned excuses\n";

if ($orphanedExcuses->count() > 0) {
    echo "\n   Orphaned Excuse Details:\n";
    foreach ($orphanedExcuses as $excuse) {
        echo "   - ID: {$excuse->id} | Employee ID: {$excuse->employee_id} | Date: {$excuse->date} | Status: {$excuse->status}\n";
    }
}

// Check excuses with soft-deleted employees
echo "\n3. Checking for excuses with soft-deleted employees...\n";

$excusesWithDeletedEmployees = DB::table('hr_excuses')
    ->join('hr_employees', 'hr_excuses.employee_id', '=', 'hr_employees.id')
    ->whereNotNull('hr_employees.deleted_at')
    ->whereNull('hr_excuses.deleted_at')
    ->select('hr_excuses.*', 'hr_employees.first_name', 'hr_employees.last_name', 'hr_employees.deleted_at as employee_deleted_at')
    ->get();

echo "   Found: {$excusesWithDeletedEmployees->count()} excuses with soft-deleted employees\n";

if ($excusesWithDeletedEmployees->count() > 0) {
    echo "\n   Excuses with Deleted Employees:\n";
    foreach ($excusesWithDeletedEmployees as $excuse) {
        echo "   - Excuse ID: {$excuse->id} | Employee: {$excuse->first_name} {$excuse->last_name} | ";
        echo "Deleted: {$excuse->employee_deleted_at} | Date: {$excuse->date}\n";
    }
}

// Check invalid employee_id references
echo "\n4. Checking for invalid employee_id references...\n";

$allExcuses = DB::table('hr_excuses')
    ->whereNull('deleted_at')
    ->get();

$invalidReferences = 0;
foreach ($allExcuses as $excuse) {
    $employeeExists = DB::table('hr_employees')
        ->where('id', $excuse->employee_id)
        ->exists();
    
    if (!$employeeExists) {
        $invalidReferences++;
        echo "   - Excuse ID: {$excuse->id} references non-existent Employee ID: {$excuse->employee_id}\n";
    }
}

echo "   Total invalid references: {$invalidReferences}\n";

// Summary
echo "\n=== Summary ===\n";
echo "Total Excuses: {$totalExcuses}\n";
echo "Orphaned (no employee match): {$orphanedExcuses->count()}\n";
echo "With soft-deleted employees: {$excusesWithDeletedEmployees->count()}\n";
echo "Total problematic records: " . ($orphanedExcuses->count() + $excusesWithDeletedEmployees->count()) . "\n";

// Recommendations
echo "\n=== Recommendations ===\n";

if ($orphanedExcuses->count() > 0) {
    echo "⚠️  ORPHANED EXCUSES FOUND:\n";
    echo "   These excuses reference employee_id that don't exist.\n";
    echo "   Options:\n";
    echo "   1. Delete orphaned excuses (recommended if old data):\n";
    echo "      DELETE FROM hr_excuses WHERE id IN (" . $orphanedExcuses->pluck('id')->implode(',') . ");\n";
    echo "   2. Assign to a default 'Unknown' employee\n";
    echo "   3. Mark as archived for historical record\n\n";
}

if ($excusesWithDeletedEmployees->count() > 0) {
    echo "ℹ️  EXCUSES WITH SOFT-DELETED EMPLOYEES:\n";
    echo "   These are valid - employees were soft-deleted (terminated/resigned).\n";
    echo "   The fix applied handles these correctly by loading with withTrashed().\n";
    echo "   No action needed.\n\n";
}

if ($orphanedExcuses->count() == 0 && $excusesWithDeletedEmployees->count() == 0) {
    echo "✅ No problematic excuse records found. All data is clean!\n";
}

echo "\n=== Diagnostic Complete ===\n";

