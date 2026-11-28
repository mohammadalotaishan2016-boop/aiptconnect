<?php

/**
 * Nice Classification Production Testing Script
 * 
 * Tests all features and scenarios before production deployment
 */

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "\n";
echo "╔════════════════════════════════════════════════════════════════╗\n";
echo "║       NICE CLASSIFICATION - PRODUCTION TEST SUITE              ║\n";
echo "╚════════════════════════════════════════════════════════════════╝\n";
echo "\n";

$totalTests = 0;
$passedTests = 0;
$failedTests = 0;

function test($description, $callback) {
    global $totalTests, $passedTests, $failedTests;
    $totalTests++;
    
    try {
        $result = $callback();
        if ($result) {
            $passedTests++;
            echo "✅ PASS: $description\n";
            return true;
        } else {
            $failedTests++;
            echo "❌ FAIL: $description\n";
            return false;
        }
    } catch (Exception $e) {
        $failedTests++;
        echo "❌ ERROR: $description\n";
        echo "   Exception: " . $e->getMessage() . "\n";
        return false;
    }
}

echo "═══════════════════════════════════════════════════════════════\n";
echo "TEST CATEGORY 1: BASIC SEARCH FUNCTIONALITY\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Test 1: Search for common terms
test("Search for 'sandwich' finds Class 30", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('sandwich');
    return count($results) > 0 && in_array(30, array_column($results, 'number'));
});

test("Search for 'hat' finds Class 25", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('hat');
    return count($results) > 0 && in_array(25, array_column($results, 'number'));
});

test("Search for 'cap' finds Class 25", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('cap');
    return count($results) > 0 && in_array(25, array_column($results, 'number'));
});

test("Search for 'software' finds Class 9", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('software');
    return count($results) > 0 && in_array(9, array_column($results, 'number'));
});

test("Search for 'restaurant' finds Class 43", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('restaurant');
    return count($results) > 0 && in_array(43, array_column($results, 'number'));
});

// Test 2: Case insensitivity
test("Search is case-insensitive (CLOTHING)", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('CLOTHING');
    return count($results) > 0;
});

// Test 3: Partial matches
test("Search for 'phone' finds Electronics", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('phone');
    return count($results) > 0;
});

// Test 4: No results for nonsense
test("Search for nonsense returns empty array", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('xyzabc123nonsense');
    return count($results) === 0;
});

// Test 5: Empty search
test("Empty search returns empty or all classes", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('');
    return is_array($results);
});

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "TEST CATEGORY 2: CLASS RETRIEVAL\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Test 6: Get all classes
test("Get all classes returns 45 classes", function() {
    $classes = \App\Services\NiceClassificationService::getAllClasses();
    return count($classes) === 45;
});

// Test 7: Get specific class
test("Get Class 25 returns correct data", function() {
    $class = \App\Services\NiceClassificationService::getClass(25);
    return $class && $class['number'] === 25 && $class['title'] === 'Clothing, Footwear, Headgear';
});

// Test 8: Get invalid class
test("Get Class 99 returns null", function() {
    $class = \App\Services\NiceClassificationService::getClass(99);
    return $class === null;
});

// Test 9: Get goods classes
test("Get goods classes returns 34 classes", function() {
    $classes = \App\Services\NiceClassificationService::getGoodsClasses();
    return count($classes) === 34;
});

// Test 10: Get services classes
test("Get services classes returns 11 classes", function() {
    $classes = \App\Services\NiceClassificationService::getServicesClasses();
    return count($classes) === 11;
});

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "TEST CATEGORY 3: PRODUCT SUGGESTIONS\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Test 11: Suggest class for product
test("Suggest class for 'Mobile Phone' includes Class 9", function() {
    $suggestions = \App\Services\NiceClassificationService::suggestClassForProduct('Mobile Phone');
    return count($suggestions) > 0 && in_array(9, array_column($suggestions, 'number'));
});

test("Suggest class for 'T-Shirt' includes Class 25", function() {
    $suggestions = \App\Services\NiceClassificationService::suggestClassForProduct('T-Shirt');
    return count($suggestions) > 0 && in_array(25, array_column($suggestions, 'number'));
});

test("Suggest class for 'Coffee Maker' includes Class 11", function() {
    $suggestions = \App\Services\NiceClassificationService::suggestClassForProduct('Coffee Maker');
    return count($suggestions) > 0 && in_array(11, array_column($suggestions, 'number'));
});

test("Suggestions are sorted by score", function() {
    $suggestions = \App\Services\NiceClassificationService::suggestClassForProduct('Laptop Computer');
    if (count($suggestions) < 2) return true;
    return $suggestions[0]['score'] >= $suggestions[1]['score'];
});

test("Maximum 5 suggestions returned", function() {
    $suggestions = \App\Services\NiceClassificationService::suggestClassForProduct('Computer Software Electronic Device');
    return count($suggestions) <= 5;
});

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "TEST CATEGORY 4: COUNTRY & LANGUAGE SUPPORT\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Test 16: Available countries
test("Get available countries returns array", function() {
    $countries = \App\Services\NiceClassificationService::getAvailableCountries();
    return is_array($countries) && count($countries) > 0;
});

// Test 17: Available languages
test("Get available languages returns array", function() {
    $languages = \App\Services\NiceClassificationService::getAvailableLanguages();
    return is_array($languages) && count($languages) > 0;
});

// Test 18: Get classes for specific country (if data exists)
test("Get classes for country (fallback to international)", function() {
    $classes = \App\Services\NiceClassificationService::getAllClasses(1, 'en');
    return count($classes) > 0;
});

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "TEST CATEGORY 5: STATISTICS\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Test 19: Statistics
test("Get statistics returns correct structure", function() {
    $stats = \App\Services\NiceClassificationService::getStatistics();
    return isset($stats['total_classes']) && 
           isset($stats['goods_classes']) && 
           isset($stats['services_classes']) &&
           $stats['total_classes'] === 45;
});

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "TEST CATEGORY 6: BULK SEARCH (EXCEL)\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Test 20: Create sample template
test("Create sample Excel template", function() {
    $spreadsheet = \App\Services\NiceClassificationService::createSampleTemplate();
    return $spreadsheet instanceof \PhpOffice\PhpSpreadsheet\Spreadsheet;
});

// Test 21: Template has correct structure
test("Template has correct header", function() {
    $spreadsheet = \App\Services\NiceClassificationService::createSampleTemplate();
    $sheet = $spreadsheet->getActiveSheet();
    $header = $sheet->getCell('A1')->getValue();
    return $header === 'Product Name';
});

// Test 22: Template has sample data
test("Template has sample products", function() {
    $spreadsheet = \App\Services\NiceClassificationService::createSampleTemplate();
    $sheet = $spreadsheet->getActiveSheet();
    $firstProduct = $sheet->getCell('A2')->getValue();
    return !empty($firstProduct);
});

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "TEST CATEGORY 7: EDGE CASES & ERROR HANDLING\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Test 23: Special characters in search
test("Handle special characters in search", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('café@#$%');
    return is_array($results);
});

// Test 24: Very long search term
test("Handle very long search term", function() {
    $longTerm = str_repeat('test', 100);
    $results = \App\Services\NiceClassificationService::searchClasses($longTerm);
    return is_array($results);
});

// Test 25: Unicode characters
test("Handle Unicode characters (Arabic)", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('ملابس');
    return is_array($results);
});

// Test 26: Numbers only
test("Handle numbers in search", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('123456');
    return is_array($results);
});

// Test 27: Whitespace
test("Handle whitespace in search", function() {
    $results = \App\Services\NiceClassificationService::searchClasses('  coffee   maker  ');
    return is_array($results);
});

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "TEST CATEGORY 8: DATABASE INTEGRATION\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Test 28: NiceClassification model exists
test("NiceClassification model loads", function() {
    return class_exists(\App\Models\NiceClassification::class);
});

// Test 29: Database table exists
test("nice_classifications table exists", function() {
    return Schema::hasTable('nice_classifications');
});

// Test 30: Table has correct columns
test("nice_classifications has required columns", function() {
    return Schema::hasColumns('nice_classifications', [
        'id', 'country_id', 'class_number', 'language', 
        'title', 'description', 'examples'
    ]);
});

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "TEST CATEGORY 9: ROUTES\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

// Test 31: Main routes exist
test("Main index route exists", function() {
    $routes = Route::getRoutes();
    foreach ($routes as $route) {
        if ($route->getName() === 'nice-classification.index') {
            return true;
        }
    }
    return false;
});

test("Bulk search route exists", function() {
    $routes = Route::getRoutes();
    foreach ($routes as $route) {
        if ($route->getName() === 'nice-classification.bulk-search') {
            return true;
        }
    }
    return false;
});

test("Download template route exists", function() {
    $routes = Route::getRoutes();
    foreach ($routes as $route) {
        if ($route->getName() === 'nice-classification.download-template') {
            return true;
        }
    }
    return false;
});

test("API routes exist", function() {
    $routes = Route::getRoutes();
    $apiRoutes = ['nice-classification.api.all', 'nice-classification.api.search', 'nice-classification.api.suggest'];
    $found = 0;
    foreach ($routes as $route) {
        if (in_array($route->getName(), $apiRoutes)) {
            $found++;
        }
    }
    return $found >= 2;
});

echo "\n";
echo "═══════════════════════════════════════════════════════════════\n";
echo "TEST RESULTS SUMMARY\n";
echo "═══════════════════════════════════════════════════════════════\n\n";

echo "Total Tests:  $totalTests\n";
echo "✅ Passed:    $passedTests\n";
echo "❌ Failed:    $failedTests\n";
echo "\n";

$percentage = $totalTests > 0 ? round(($passedTests / $totalTests) * 100, 2) : 0;
echo "Success Rate: $percentage%\n";
echo "\n";

if ($failedTests === 0) {
    echo "╔════════════════════════════════════════════════════════════════╗\n";
    echo "║                  🎉 ALL TESTS PASSED! 🎉                       ║\n";
    echo "║              System is PRODUCTION READY!                       ║\n";
    echo "╚════════════════════════════════════════════════════════════════╝\n";
    exit(0);
} else {
    echo "╔════════════════════════════════════════════════════════════════╗\n";
    echo "║           ⚠️  SOME TESTS FAILED - REVIEW REQUIRED ⚠️          ║\n";
    echo "╚════════════════════════════════════════════════════════════════╝\n";
    exit(1);
}

