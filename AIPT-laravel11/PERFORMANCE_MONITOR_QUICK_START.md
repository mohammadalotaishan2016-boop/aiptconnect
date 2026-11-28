# ⚡ Performance Monitor - Quick Start Guide

## 🚀 Installation (5 Minutes)

### Option 1: Automatic Installation
```bash
cd /Applications/XAMPP/xamppfiles/htdocs/AIPT
./install_performance_monitor.sh
```

### Option 2: Manual Installation
```bash
# 1. Install dependency
composer require jenssegers/agent

# 2. Run migrations
php artisan migrate

# 3. Seed permissions
php artisan db:seed --class=Modules\\PerformanceMonitor\\Database\\Seeders\\PerformanceMonitorDatabaseSeeder

# 4. Clear caches
php artisan config:clear && php artisan cache:clear
```

## 📍 Access the System

**Dashboard URL**: `/performancemonitor`

Example: `http://localhost/performancemonitor`

## 👥 User Access Levels

### Regular Users
- ✅ View own performance dashboard
- ✅ See personal activity history
- ✅ Generate personal reports
- ✅ Export data

### Managers
- ✅ Everything users can do
- ✅ View all users' performance
- ✅ Compare team members
- ✅ Department statistics

### Admins
- ✅ Everything managers can do
- ✅ System-wide analytics
- ✅ Manage settings
- ✅ Recalculate metrics

## 🎯 What Gets Tracked Automatically

The system automatically tracks:
- ✓ Every page view
- ✓ Every create/update/delete action
- ✓ Search queries
- ✓ File exports and imports
- ✓ Report generation
- ✓ Login sessions
- ✓ Time spent on each action
- ✓ Device and browser info

**No code changes needed!** Just install and it works.

## 📊 Performance Scores Explained

### Overall Score (0-100)
Your comprehensive performance rating.

**Levels**:
- 90-100: 🌟 Excellent
- 75-89: 💚 Good
- 60-74: 💛 Average
- 40-59: 🟠 Below Average
- 0-39: 🔴 Poor

### Three Score Components

1. **Productivity**: How many productive tasks you complete
2. **Efficiency**: How well you use your time
3. **Engagement**: How actively you use the system

## 🎨 Dashboard Overview

### Today's Performance Card
- Current overall score with color coding
- Breakdown of all three scores
- Performance level (Excellent/Good/Average/etc.)

### Statistics Cards
- **Total Actions**: All activities performed
- **Total Time**: Hours spent in the system
- **Total Logins**: Number of login sessions
- **Avg Score**: Average performance score

### Charts
- **Performance Trend**: Line chart showing last 30 days
- **Activity Breakdown**: Pie chart of today's actions

### Current Session
- Login time
- Session duration
- Actions performed
- Device and browser

### Recent Activities
- Last 20 actions
- Module, action type, time
- Execution duration

## 📑 Generating Reports

### Quick Personal Report
1. Go to `/performancemonitor/reports`
2. Select date range
3. Click "Generate Report"
4. Export to Excel or PDF

### Manager Reports
1. Select "Department Report" or "User Comparison"
2. Choose department or users
3. Select date range
4. Generate and export

## ⚡ Pro Tips

### Improve Your Score
1. **Be Consistent**: Regular daily activity scores higher
2. **Use Multiple Modules**: Diversify your work
3. **Complete Tasks**: Finish what you start
4. **Stay Focused**: Longer, focused sessions beat many short ones

### For Managers
1. **Weekly Reviews**: Check team performance every Monday
2. **Recognize Top Performers**: Use the comparison page
3. **Help Low Performers**: Identify who needs support
4. **Department Goals**: Set performance targets

### For Admins
1. **Daily Calculation**: Set up scheduled task (see below)
2. **Monitor Alerts**: Review performance alerts daily
3. **Data Retention**: Archive old data after 90 days
4. **Custom Thresholds**: Adjust based on your organization

## 🔄 Set Up Automatic Metrics Calculation

### Add to Scheduled Tasks

Edit `app/Console/Kernel.php`:

```php
protected function schedule(Schedule $schedule)
{
    // Calculate yesterday's metrics at 1 AM
    $schedule->call(function () {
        $calculator = app(\Modules\PerformanceMonitor\Services\PerformanceCalculatorService::class);
        $calculator->calculateAllUsersMetrics(now()->subDay());
    })->dailyAt('01:00');
}
```

### Run Scheduler (Development)
```bash
php artisan schedule:work
```

### Production Cron
```bash
* * * * * cd /path/to/aipt && php artisan schedule:run >> /dev/null 2>&1
```

## 🔗 Add to Navigation

Add this to your main sidebar:

```blade
@can('view-own-performance')
<li class="nav-item">
    <a href="{{ route('performancemonitor.index') }}" class="nav-link">
        <i class="fas fa-chart-line"></i>
        <span>Performance</span>
    </a>
</li>
@endcan
```

## 🧪 Test with Sample Data

```bash
php artisan tinker
```

```php
// Generate 50 sample activities
for ($i = 0; $i < 50; $i++) {
    \Modules\PerformanceMonitor\Entities\UserActivity::create([
        'user_id' => 1, // Change to your user ID
        'module' => ['HR', 'Accounting', 'Patent'][rand(0,2)],
        'action' => ['create', 'update', 'view'][rand(0,2)],
        'entity_type' => 'Test',
        'url' => '/test',
        'method' => 'GET',
        'description' => 'Test activity',
        'created_at' => now()->subHours(rand(1, 8)),
    ]);
}

// Calculate metrics
$calc = app(\Modules\PerformanceMonitor\Services\PerformanceCalculatorService::class);
$calc->calculateDailyMetrics(1, now()); // Change 1 to your user ID
```

## 📱 Mobile Access

The dashboard is fully responsive and works great on:
- 📱 Mobile phones
- 📱 Tablets
- 💻 Desktops

## ❓ Common Questions

### Q: When will I see my performance score?
**A**: After you perform some activities and metrics are calculated (run calculation manually or wait for scheduled task).

### Q: Can I see other users' performance?
**A**: Only if you have the "view-all-performance" permission (managers and admins).

### Q: How often are metrics updated?
**A**: Metrics are calculated daily (scheduled task) or on-demand.

### Q: Can I export my data?
**A**: Yes! Go to Reports and export to Excel or PDF.

### Q: Will tracking slow down the system?
**A**: No, the middleware is very lightweight (5-10ms overhead).

### Q: Can I disable tracking?
**A**: Yes, set `PERFORMANCE_MONITOR_ENABLED=false` in `.env`

## 🐛 Troubleshooting

### No activities showing?
```bash
php artisan config:clear
php artisan cache:clear
```

### No metrics calculated?
```bash
php artisan tinker
>>> $calc = app(\Modules\PerformanceMonitor\Services\PerformanceCalculatorService::class);
>>> $calc->calculateAllUsersMetrics(now());
```

### Permission denied?
Re-seed permissions:
```bash
php artisan db:seed --class=Modules\\PerformanceMonitor\\Database\\Seeders\\PerformanceMonitorDatabaseSeeder
```

## 📚 Full Documentation

For detailed information, see:
- **Installation Guide**: `Modules/PerformanceMonitor/INSTALLATION_GUIDE.md`
- **README**: `Modules/PerformanceMonitor/README.md`
- **Complete Docs**: `PERFORMANCE_MONITOR_SYSTEM.md`

## 🎉 You're Ready!

Start using your Performance Monitor:
1. ✅ Navigate to `/performancemonitor`
2. ✅ Perform some actions in the system
3. ✅ Calculate metrics (or wait for scheduled task)
4. ✅ View your performance dashboard
5. ✅ Generate reports

**Happy Tracking!** 📊✨

---

**Need Help?** Check the full documentation or contact your system administrator.






