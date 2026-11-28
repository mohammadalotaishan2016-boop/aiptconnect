<?php
/**
 * Check Laravel Logs Script
 * Run this to see the latest Laravel errors
 */

echo "=== Laravel Log Checker ===\n\n";

$logFile = 'storage/logs/laravel.log';

if (file_exists($logFile)) {
    echo "📁 Log file exists: $logFile\n";
    echo "📏 File size: " . number_format(filesize($logFile)) . " bytes\n\n";
    
    // Get last 50 lines of the log
    $lines = file($logFile);
    $lastLines = array_slice($lines, -50);
    
    echo "📋 Last 50 lines of Laravel log:\n";
    echo str_repeat("-", 80) . "\n";
    
    foreach ($lastLines as $line) {
        echo $line;
    }
    
    echo str_repeat("-", 80) . "\n";
    
    // Look for recent errors
    $recentErrors = array_filter($lastLines, function($line) {
        return stripos($line, 'error') !== false || 
               stripos($line, 'exception') !== false || 
               stripos($line, 'fatal') !== false;
    });
    
    if (!empty($recentErrors)) {
        echo "\n🚨 Recent errors found:\n";
        foreach ($recentErrors as $error) {
            echo "❌ $error";
        }
    } else {
        echo "\n✅ No recent errors found in the last 50 lines\n";
    }
    
} else {
    echo "❌ Log file not found: $logFile\n";
    echo "📁 Checking if storage/logs directory exists...\n";
    
    if (is_dir('storage/logs')) {
        echo "✅ storage/logs directory exists\n";
        echo "📋 Files in storage/logs:\n";
        $files = scandir('storage/logs');
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                echo "  - $file\n";
            }
        }
    } else {
        echo "❌ storage/logs directory does not exist\n";
    }
}

echo "\n=== End of Log Check ===\n";
