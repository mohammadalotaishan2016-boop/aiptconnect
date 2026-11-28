<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Modules\PerformanceMonitor\Entities\UserActivity;
use Modules\PerformanceMonitor\Entities\UserSession;
use Modules\PerformanceMonitor\Services\PerformanceCalculatorService;
use Carbon\Carbon;

echo "🎯 Generating Sample Performance Data...\n\n";

// Get all users
$users = \App\Models\User::where('status', 1)->get();

if ($users->isEmpty()) {
    echo "❌ No active users found!\n";
    exit(1);
}

echo "Found {$users->count()} active users\n\n";

$modules = ['HR', 'Accounting', 'Patent', 'Litigation', 'FeeManagement', 'Secretary'];
$actions = ['create', 'update', 'view', 'delete', 'export', 'search', 'report'];

foreach ($users as $user) {
    echo "📊 Generating data for: {$user->name} (ID: {$user->id})\n";
    
    // Create a session for today
    $session = UserSession::create([
        'user_id' => $user->id,
        'session_id' => 'sample_' . $user->id . '_' . now()->format('Ymd'),
        'ip_address' => '127.0.0.1',
        'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)',
        'device_type' => 'desktop',
        'browser' => 'Chrome',
        'login_at' => now()->startOfDay()->addHours(8),
        'logout_at' => now()->startOfDay()->addHours(16),
        'duration_seconds' => 8 * 3600, // 8 hours
        'total_actions' => 0,
        'is_active' => false,
    ]);
    
    // Generate activities for the past 7 days
    for ($day = 0; $day < 7; $day++) {
        $date = now()->subDays($day);
        $activityCount = rand(20, 80);
        
        for ($i = 0; $i < $activityCount; $i++) {
            $module = $modules[array_rand($modules)];
            $action = $actions[array_rand($actions)];
            
            UserActivity::create([
                'user_id' => $user->id,
                'session_id' => $session->id,
                'module' => $module,
                'action' => $action,
                'entity_type' => 'Test',
                'entity_id' => rand(1, 100),
                'url' => "/{$module}/test",
                'method' => 'GET',
                'description' => ucfirst($action) . " in {$module}",
                'metadata' => [
                    'route' => $module . '.test',
                    'sample' => true,
                ],
                'execution_time_ms' => rand(50, 500),
                'ip_address' => '127.0.0.1',
                'created_at' => $date->copy()->addHours(rand(8, 16))->addMinutes(rand(0, 59)),
            ]);
        }
        
        echo "  ✓ Day -{$day}: {$activityCount} activities\n";
    }
    
    // Calculate metrics for each day
    echo "  📊 Calculating performance metrics...\n";
    $calculator = app(PerformanceCalculatorService::class);
    
    for ($day = 0; $day < 7; $day++) {
        $date = now()->subDays($day);
        $calculator->calculateDailyMetrics($user->id, $date);
    }
    
    echo "  ✅ Completed for {$user->name}\n\n";
}

echo "✨ Sample data generation complete!\n";
echo "\n📍 Now visit: http://127.0.0.1:8000/performancemonitor\n";






