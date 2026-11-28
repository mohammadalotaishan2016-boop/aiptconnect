<?php
/**
 * Secretary Module Installation Script
 * 
 * This script helps with the installation and setup of the Secretary module
 */

echo "Secretary Module Installation Script\n";
echo "====================================\n\n";

// Check if we're in a Laravel environment
if (!file_exists('artisan')) {
    echo "ERROR: This script must be run from the Laravel root directory.\n";
    exit(1);
}

echo "1. Running database migrations...\n";
$output = shell_exec('php artisan migrate 2>&1');
if (strpos($output, 'Migrated') !== false) {
    echo "   ✓ Migrations completed successfully\n";
} else {
    echo "   ⚠ Migration output: $output\n";
}

echo "\n2. Clearing caches...\n";
shell_exec('php artisan config:clear');
shell_exec('php artisan route:clear');
shell_exec('php artisan view:clear');
echo "   ✓ Caches cleared\n";

echo "\n3. Creating storage directories...\n";
$storagePath = 'storage/app/public/secretary';
if (!is_dir($storagePath)) {
    mkdir($storagePath, 0755, true);
    echo "   ✓ Created storage directory: $storagePath\n";
} else {
    echo "   ✓ Storage directory already exists\n";
}

echo "\n4. Setting permissions...\n";
shell_exec('chmod -R 755 storage/app/public/secretary');
echo "   ✓ Permissions set\n";

echo "\n5. Checking module registration...\n";
$configPath = 'config/app.php';
if (file_exists($configPath)) {
    $config = file_get_contents($configPath);
    if (strpos($config, 'Modules\\Secretary\\Providers\\SecretaryServiceProvider') !== false) {
        echo "   ✓ Service provider already registered\n";
    } else {
        echo "   ⚠ Service provider not found in config/app.php\n";
        echo "   Please add 'Modules\\Secretary\\Providers\\SecretaryServiceProvider' to the providers array\n";
    }
} else {
    echo "   ⚠ Config file not found\n";
}

echo "\n6. Verifying database tables...\n";
$tables = ['sec_tickets', 'sec_ticket_comments', 'sec_ticket_activities'];
foreach ($tables as $table) {
    $output = shell_exec("php artisan tinker --execute=\"echo 'Checking table: $table'; try { DB::table('$table')->count(); echo ' - OK'; } catch (Exception \$e) { echo ' - ERROR: ' . \$e->getMessage(); }\" 2>&1");
    if (strpos($output, 'OK') !== false) {
        echo "   ✓ Table $table exists\n";
    } else {
        echo "   ✗ Table $table not found or has errors\n";
    }
}

echo "\nInstallation completed!\n";
echo "\nNext steps:\n";
echo "1. Access the module at: /secretary/dashboard\n";
echo "2. Create your first ticket\n";
echo "3. Configure user permissions as needed\n";
echo "4. Customize the module settings\n\n";

echo "For support, check the README.md file in the module directory.\n";
?>














