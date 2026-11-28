<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== Storage Link Diagnostic ===\n\n";

// 1. Check public/storage symlink
echo "1. Checking public/storage symlink...\n";
$publicStoragePath = public_path('storage');
$targetPath = storage_path('app/public');

if (file_exists($publicStoragePath)) {
    if (is_link($publicStoragePath)) {
        $linkTarget = readlink($publicStoragePath);
        echo "   ✅ Symlink EXISTS\n";
        echo "   - Link: {$publicStoragePath}\n";
        echo "   - Target: {$linkTarget}\n";
        echo "   - Expected: {$targetPath}\n";
        
        if ($linkTarget === $targetPath || realpath($linkTarget) === realpath($targetPath)) {
            echo "   ✅ Symlink is CORRECT\n\n";
        } else {
            echo "   ❌ Symlink points to WRONG location!\n";
            echo "   Fix: rm public/storage && php artisan storage:link\n\n";
        }
    } else {
        echo "   ⚠️ public/storage exists but is NOT a symlink (it's a directory/file)\n";
        echo "   Fix: rm -rf public/storage && php artisan storage:link\n\n";
    }
} else {
    echo "   ❌ Symlink DOES NOT EXIST\n";
    echo "   Fix: php artisan storage:link\n\n";
}

// 2. Check storage/app/public directory
echo "2. Checking storage/app/public directory...\n";
if (is_dir($targetPath)) {
    echo "   ✅ Directory EXISTS: {$targetPath}\n";
    
    // Check subdirectories
    $subdirs = array_filter(glob($targetPath . '/*'), 'is_dir');
    echo "   Subdirectories found: " . count($subdirs) . "\n";
    foreach ($subdirs as $dir) {
        $basename = basename($dir);
        $fileCount = count(glob($dir . '/*'));
        echo "   - {$basename}/ ({$fileCount} files)\n";
    }
    echo "\n";
} else {
    echo "   ❌ Directory DOES NOT EXIST: {$targetPath}\n";
    echo "   Creating...\n";
    mkdir($targetPath, 0755, true);
    echo "   ✅ Created\n\n";
}

// 3. Check employee_images directory
echo "3. Checking employee_images directory...\n";
$employeeImagesPath = $targetPath . '/employee_images';
if (is_dir($employeeImagesPath)) {
    $imageCount = count(glob($employeeImagesPath . '/*'));
    echo "   ✅ Directory EXISTS with {$imageCount} files\n";
    
    // List first 5 files
    $images = array_slice(glob($employeeImagesPath . '/*'), 0, 5);
    echo "   Sample files:\n";
    foreach ($images as $img) {
        $size = filesize($img);
        $sizeKB = round($size / 1024, 2);
        echo "   - " . basename($img) . " ({$sizeKB} KB)\n";
    }
    echo "\n";
} else {
    echo "   ⚠️ employee_images directory DOES NOT EXIST\n";
    echo "   Creating...\n";
    mkdir($employeeImagesPath, 0755, true);
    echo "   ✅ Created\n\n";
}

// 4. Check specific image
echo "4. Checking specific image file...\n";
$specificImage = $employeeImagesPath . '/jzd3Er1ifsv2lkvzPlG8vYHRme0oDTH53SbqxYS2.png';
if (file_exists($specificImage)) {
    $size = filesize($specificImage);
    $sizeKB = round($size / 1024, 2);
    echo "   ✅ Image file EXISTS ({$sizeKB} KB)\n";
    echo "   - Path: {$specificImage}\n";
    
    // Check if accessible via symlink
    $publicPath = $publicStoragePath . '/employee_images/jzd3Er1ifsv2lkvzPlG8vYHRme0oDTH53SbqxYS2.png';
    if (file_exists($publicPath)) {
        echo "   ✅ Accessible via public symlink\n";
        echo "   - Public URL: /storage/employee_images/jzd3Er1ifsv2lkvzPlG8vYHRme0oDTH53SbqxYS2.png\n\n";
    } else {
        echo "   ❌ NOT accessible via public symlink\n";
        echo "   Fix: php artisan storage:link\n\n";
    }
} else {
    echo "   ❌ Image file DOES NOT EXIST\n";
    echo "   - Expected at: {$specificImage}\n\n";
}

// 5. Check permissions
echo "5. Checking permissions...\n";
$publicStoragePerms = file_exists($publicStoragePath) ? substr(sprintf('%o', fileperms($publicStoragePath)), -4) : 'N/A';
$storageAppPublicPerms = is_dir($targetPath) ? substr(sprintf('%o', fileperms($targetPath)), -4) : 'N/A';
$employeeImagesPerms = is_dir($employeeImagesPath) ? substr(sprintf('%o', fileperms($employeeImagesPath)), -4) : 'N/A';

echo "   public/storage: {$publicStoragePerms}\n";
echo "   storage/app/public: {$storageAppPublicPerms}\n";
echo "   storage/app/public/employee_images: {$employeeImagesPerms}\n";

if ($storageAppPublicPerms !== '0755' && $storageAppPublicPerms !== 'N/A') {
    echo "   ⚠️ Consider setting permissions to 0755:\n";
    echo "   chmod 0755 {$targetPath}\n";
}

// 6. Test URL generation
echo "\n6. Testing URL generation...\n";
$testUrl = asset('storage/employee_images/jzd3Er1ifsv2lkvzPlG8vYHRme0oDTH53SbqxYS2.png');
echo "   Generated URL: {$testUrl}\n";

$testUrl2 = url('storage/employee_images/jzd3Er1ifsv2lkvzPlG8vYHRme0oDTH53SbqxYS2.png');
echo "   Alternative URL: {$testUrl2}\n";

// 7. Check .htaccess
echo "\n7. Checking .htaccess for storage access...\n";
$htaccessPath = public_path('.htaccess');
if (file_exists($htaccessPath)) {
    echo "   ✅ .htaccess exists\n";
} else {
    echo "   ⚠️ .htaccess not found\n";
}

echo "\n=== Recommendations ===\n\n";

if (!file_exists($publicStoragePath)) {
    echo "🔴 CRITICAL: Run this command:\n";
    echo "   php artisan storage:link\n\n";
} elseif (!is_link($publicStoragePath)) {
    echo "⚠️ WARNING: public/storage exists but is not a symlink\n";
    echo "   Fix: rm -rf public/storage && php artisan storage:link\n\n";
} else {
    echo "✅ Storage link is configured correctly\n\n";
}

if (!file_exists($specificImage)) {
    echo "⚠️ The specific image file is missing\n";
    echo "   - Either the file was deleted\n";
    echo "   - Or it was never uploaded\n";
    echo "   - Re-upload employee image to fix\n\n";
}

echo "=== Diagnostic Complete ===\n";

