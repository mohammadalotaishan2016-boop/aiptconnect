<?php

require_once 'vendor/autoload.php';

use App\Services\ProductSimilarityService;
use Maatwebsite\Excel\Facades\Excel;

// Bootstrap Laravel
$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "=== Testing Your Excel Data Format ===\n\n";

// Simulate your exact data
$yourData = [
    ['id', 'en', 'number', 'ar', 'class'], // Header
    ['', '', '', '', ''], // Empty row
    ['', 'Abrading instruments [hand instruments]', 'AB001', '', 8],
    ['', 'Hand tools and equipment', 'HT002', '', 8],
    ['', 'Electronic devices', 'ED003', '', 9],
];

echo "Your data format:\n";
foreach ($yourData as $i => $row) {
    echo "Row $i: " . json_encode($row) . "\n";
}

echo "\n=== Testing Service ===\n";

$service = new ProductSimilarityService();

// Test the parseExcelRow method directly
echo "\nParsing each row:\n";
for ($i = 1; $i < count($yourData); $i++) {
    $row = $yourData[$i];
    $reflection = new ReflectionClass($service);
    $method = $reflection->getMethod('parseExcelRow');
    $method->setAccessible(true);
    
    $result = $method->invoke($service, $row, null);
    
    echo "Row $i: " . json_encode($row) . "\n";
    echo "Parsed: " . json_encode($result) . "\n\n";
}

// Test full Excel processing
echo "\n=== Full Excel Processing Test ===\n";

$results = $service->processExcelFile(
    $yourData,
    34, // Saudi Arabia
    null, // No class filter
    ['exact', 'fuzzy']
);

echo "Results found: " . count($results) . "\n";
foreach ($results as $result) {
    echo "Row " . $result['row_number'] . ": '" . $result['search_term'] . "' - " . $result['result_count'] . " matches\n";
    if ($result['result_count'] > 0) {
        echo "  First match: " . $result['results'][0]['en_name'] . "\n";
    }
}

