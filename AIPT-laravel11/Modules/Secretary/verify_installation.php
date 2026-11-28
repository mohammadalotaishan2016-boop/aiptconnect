<?php
/**
 * Secretary Module Installation Verification
 */

echo "Secretary Module - Installation Verification\n";
echo "============================================\n\n";

// Check if we're in a Laravel environment
if (!file_exists('artisan')) {
    echo "❌ ERROR: This script must be run from the Laravel root directory.\n";
    exit(1);
}

echo "1. Checking database tables...\n";
$tables = ['sec_tickets', 'sec_ticket_comments', 'sec_ticket_activities'];
$allTablesExist = true;

foreach ($tables as $table) {
    try {
        $result = shell_exec("php artisan tinker --execute=\"echo 'Checking table: $table'; try { DB::table('$table')->count(); echo ' - EXISTS'; } catch (Exception \$e) { echo ' - MISSING: ' . \$e->getMessage(); }\" 2>&1");
        if (strpos($result, 'EXISTS') !== false) {
            echo "   ✅ Table $table exists\n";
        } else {
            echo "   ❌ Table $table missing\n";
            $allTablesExist = false;
        }
    } catch (Exception $e) {
        echo "   ❌ Error checking table $table: " . $e->getMessage() . "\n";
        $allTablesExist = false;
    }
}

echo "\n2. Checking routes...\n";
$routes = [
    'secretary.dashboard',
    'secretary.tickets.index',
    'secretary.tickets.create',
    'secretary.tickets.store'
];

$allRoutesExist = true;
foreach ($routes as $route) {
    $result = shell_exec("php artisan route:list --name=$route 2>&1");
    if (strpos($result, $route) !== false) {
        echo "   ✅ Route $route exists\n";
    } else {
        echo "   ❌ Route $route missing\n";
        $allRoutesExist = false;
    }
}

echo "\n3. Checking service provider...\n";
$configPath = 'config/app.php';
if (file_exists($configPath)) {
    $config = file_get_contents($configPath);
    if (strpos($config, 'Modules\\Secretary\\Providers\\SecretaryServiceProvider') !== false) {
        echo "   ✅ Service provider registered\n";
    } else {
        echo "   ❌ Service provider not registered\n";
    }
} else {
    echo "   ❌ Config file not found\n";
}

echo "\n4. Checking views...\n";
$views = [
    'Modules/Secretary/Resources/views/dashboard.blade.php',
    'Modules/Secretary/Resources/views/tickets/index.blade.php',
    'Modules/Secretary/Resources/views/tickets/create.blade.php',
    'Modules/Secretary/Resources/views/layouts/master.blade.php'
];

$allViewsExist = true;
foreach ($views as $view) {
    if (file_exists($view)) {
        echo "   ✅ View $view exists\n";
    } else {
        echo "   ❌ View $view missing\n";
        $allViewsExist = false;
    }
}

echo "\n5. Testing controller...\n";
try {
    $result = shell_exec("php artisan tinker --execute=\"echo 'Testing controller...'; try { \$controller = new \\Modules\\Secretary\\Http\\Controllers\\SecretaryTicketController(new \\Modules\\Secretary\\Services\\SecretaryTicketService()); echo ' - SUCCESS'; } catch (Exception \$e) { echo ' - ERROR: ' . \$e->getMessage(); }\" 2>&1");
    if (strpos($result, 'SUCCESS') !== false) {
        echo "   ✅ Controller loads successfully\n";
    } else {
        echo "   ❌ Controller error: $result\n";
    }
} catch (Exception $e) {
    echo "   ❌ Controller test failed: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";

if ($allTablesExist && $allRoutesExist && $allViewsExist) {
    echo "🎉 INSTALLATION SUCCESSFUL!\n";
    echo "\nYou can now access the Secretary module at:\n";
    echo "• Dashboard: /secretary/dashboard\n";
    echo "• Tickets: /secretary/tickets\n";
    echo "• Create Ticket: /secretary/tickets/create\n";
    echo "\nThe module is also accessible from the main sidebar.\n";
} else {
    echo "❌ INSTALLATION INCOMPLETE!\n";
    echo "Please check the errors above and fix them.\n";
}

echo "\n";
?>














