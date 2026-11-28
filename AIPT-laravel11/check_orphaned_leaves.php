<?php

/**
 * Script to check for orphaned leave records (leaves without associated employees)
 * 
 * Usage:
 * php check_orphaned_leaves.php          - List orphaned leaves
 * php check_orphaned_leaves.php --delete - Delete orphaned leaves (use with caution!)
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "\n=== Checking for Orphaned Leave Records ===\n\n";

try {
    // Find leaves where employee_id is NULL or references non-existent employee
    $orphanedLeaves = DB::table('leaves')
        ->leftJoin('employees', 'leaves.employee_id', '=', 'employees.id')
        ->whereNull('employees.id')
        ->select('leaves.*')
        ->get();

    if ($orphanedLeaves->isEmpty()) {
        echo "✓ No orphaned leave records found. All leaves have valid employee associations.\n\n";
        exit(0);
    }

    echo "⚠ Found {$orphanedLeaves->count()} orphaned leave record(s):\n\n";

    foreach ($orphanedLeaves as $leave) {
        echo "Leave ID: {$leave->id}\n";
        echo "  Employee ID: " . ($leave->employee_id ?? 'NULL') . "\n";
        echo "  Leave Type: {$leave->leave_type}\n";
        echo "  Start Date: {$leave->start_date}\n";
        echo "  End Date: {$leave->end_date}\n";
        echo "  Status: {$leave->status}\n";
        echo "  Created: {$leave->created_at}\n";
        echo "  ---\n";
    }

    // Check if delete flag is set
    if (isset($argv[1]) && $argv[1] === '--delete') {
        echo "\n⚠ WARNING: You are about to DELETE these orphaned leave records!\n";
        echo "This action cannot be undone.\n";
        echo "Type 'YES' to confirm deletion: ";
        
        $handle = fopen("php://stdin", "r");
        $confirmation = trim(fgets($handle));
        fclose($handle);

        if ($confirmation === 'YES') {
            $leaveIds = $orphanedLeaves->pluck('id')->toArray();
            $deletedCount = DB::table('leaves')
                ->whereIn('id', $leaveIds)
                ->delete();

            echo "\n✓ Successfully deleted {$deletedCount} orphaned leave record(s).\n\n";
        } else {
            echo "\n✗ Deletion cancelled.\n\n";
        }
    } else {
        echo "\nTo delete these orphaned records, run:\n";
        echo "php check_orphaned_leaves.php --delete\n\n";
    }

    // Additional statistics
    echo "\n=== Statistics ===\n";
    $totalLeaves = DB::table('leaves')->count();
    echo "Total leaves in database: {$totalLeaves}\n";
    echo "Orphaned leaves: {$orphanedLeaves->count()}\n";
    echo "Percentage orphaned: " . round(($orphanedLeaves->count() / $totalLeaves) * 100, 2) . "%\n\n";

} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n\n";
    exit(1);
}

