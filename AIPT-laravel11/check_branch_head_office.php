<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Modules\HR\Entities\Branch;
use Illuminate\Support\Facades\DB;

echo "=== Branch Head Office Diagnostic ===\n\n";

// Check table structure
echo "1. Checking table structure...\n";
$columns = DB::select("SHOW COLUMNS FROM hr_branches WHERE Field = 'is_head_office'");
if (empty($columns)) {
    echo "   ❌ ERROR: Column 'is_head_office' does NOT exist in hr_branches table!\n";
    echo "   Run migration: php artisan migrate\n\n";
    exit(1);
} else {
    $col = $columns[0];
    echo "   ✅ Column exists\n";
    echo "   - Type: {$col->Type}\n";
    echo "   - Null: {$col->Null}\n";
    echo "   - Default: {$col->Default}\n\n";
}

// Check current head offices
echo "2. Current head offices in database:\n";
$headOffices = DB::table('hr_branches')
    ->select('id', 'name', 'code', 'is_head_office', 'deleted_at')
    ->whereNull('deleted_at')
    ->get();

foreach ($headOffices as $branch) {
    $isHead = $branch->is_head_office ? '✅ HEAD OFFICE' : '   Branch';
    echo "   ID: {$branch->id} | {$branch->name} ({$branch->code}) | {$isHead}\n";
}

$headCount = DB::table('hr_branches')
    ->where('is_head_office', true)
    ->whereNull('deleted_at')
    ->count();
    
echo "\n   Total head offices: {$headCount}\n\n";

// Check using Eloquent
echo "3. Checking via Eloquent model:\n";
$branches = Branch::all();
foreach ($branches as $branch) {
    $isHead = $branch->is_head_office ? '✅ HEAD OFFICE' : '   Branch';
    echo "   ID: {$branch->id} | {$branch->name} ({$branch->code}) | {$isHead}\n";
}

$eloquentHeadCount = Branch::where('is_head_office', true)->count();
echo "\n   Total head offices (Eloquent): {$eloquentHeadCount}\n\n";

// Test update
echo "4. Testing update functionality...\n";
$testBranch = Branch::first();
if ($testBranch) {
    echo "   Testing with branch: {$testBranch->name} (ID: {$testBranch->id})\n";
    
    $originalValue = $testBranch->is_head_office;
    echo "   Original value: " . ($originalValue ? 'true' : 'false') . "\n";
    
    // Try to update
    $testBranch->is_head_office = !$originalValue;
    $saved = $testBranch->save();
    echo "   Save result: " . ($saved ? 'true' : 'false') . "\n";
    
    // Refresh from database
    $testBranch->refresh();
    $newValue = $testBranch->is_head_office;
    echo "   New value after refresh: " . ($newValue ? 'true' : 'false') . "\n";
    
    // Check directly from database
    $dbValue = DB::table('hr_branches')->where('id', $testBranch->id)->value('is_head_office');
    echo "   Database raw value: {$dbValue}\n";
    
    // Restore original value
    $testBranch->is_head_office = $originalValue;
    $testBranch->save();
    echo "   ✅ Restored original value\n\n";
} else {
    echo "   ❌ No branches found to test\n\n";
}

// Check fillable array
echo "5. Checking model configuration...\n";
$fillable = (new Branch())->getFillable();
$hasHeadOffice = in_array('is_head_office', $fillable);
echo "   is_head_office in fillable: " . ($hasHeadOffice ? '✅ YES' : '❌ NO') . "\n";

$casts = (new Branch())->getCasts();
$headOfficeCast = $casts['is_head_office'] ?? 'not set';
echo "   is_head_office cast type: {$headOfficeCast}\n\n";

echo "=== Diagnostic Complete ===\n";

