<?php
/**
 * TradeMarks Logo Path Checker
 * Run this script on production to find the correct image path
 * 
 * Usage: php check_trademark_paths.php
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "=================================================\n";
echo "TradeMarks Logo Path Checker\n";
echo "=================================================\n\n";

// Get a sample image from database
$sampleImage = DB::table('trade_mark_tickets')
    ->whereNotNull('img_paths')
    ->where('img_paths', '!=', '')
    ->select('img_paths', 'trademark_name', 'id')
    ->first();

if (!$sampleImage) {
    echo "❌ No trademark images found in database.\n";
    exit(1);
}

echo "Sample Trademark:\n";
echo "  ID: {$sampleImage->id}\n";
echo "  Name: {$sampleImage->trademark_name}\n";
echo "  Image Filename: {$sampleImage->img_paths}\n\n";

// Define all possible paths
$possiblePaths = [
    'public/public/TradeMarksLogo/' => public_path('public/TradeMarksLogo/' . $sampleImage->img_paths),
    'public/TradeMarksLogo/' => public_path('TradeMarksLogo/' . $sampleImage->img_paths),
    '/home/aipter5/public_html/public/TradeMarksLogo/' => '/home/aipter5/public_html/public/TradeMarksLogo/' . $sampleImage->img_paths,
    'base/public/public/TradeMarksLogo/' => base_path('public/public/TradeMarksLogo/' . $sampleImage->img_paths),
    'storage/app/public/TradeMarksLogo/' => storage_path('app/public/TradeMarksLogo/' . $sampleImage->img_paths),
];

echo "Checking paths...\n";
echo str_repeat("-", 50) . "\n\n";

$foundPath = null;
foreach ($possiblePaths as $label => $fullPath) {
    $exists = file_exists($fullPath);
    $status = $exists ? "✅ EXISTS" : "❌ NOT FOUND";
    
    echo "{$status} - {$label}\n";
    echo "  Full path: {$fullPath}\n";
    
    if ($exists) {
        $foundPath = $fullPath;
        $fileSize = filesize($fullPath);
        $filePerms = substr(sprintf('%o', fileperms($fullPath)), -4);
        echo "  File size: " . number_format($fileSize) . " bytes\n";
        echo "  Permissions: {$filePerms}\n";
        echo "  ⭐ THIS IS THE CORRECT PATH!\n";
    }
    echo "\n";
}

echo str_repeat("=", 50) . "\n";

if ($foundPath) {
    echo "✅ SUCCESS! Images found at:\n";
    echo "   {$foundPath}\n\n";
    echo "Update the code to use this path structure.\n";
} else {
    echo "❌ ERROR! Image files not found in any location.\n\n";
    echo "Please check:\n";
    echo "1. Are the images actually uploaded?\n";
    echo "2. Check file permissions\n";
    echo "3. Verify the directory exists\n";
    echo "4. Check Laravel storage links\n";
}

echo "\nEnvironment Info:\n";
echo "  Base Path: " . base_path() . "\n";
echo "  Public Path: " . public_path() . "\n";
echo "  Storage Path: " . storage_path() . "\n";
echo "  App Environment: " . app()->environment() . "\n";

echo "\n=================================================\n";

