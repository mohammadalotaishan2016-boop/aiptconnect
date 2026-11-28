@extends('trademarks::layouts.master')

@section('content')
<style>
    .manager-dashboard {
        background: linear-gradient(180deg, #1a1d29 0%, #2c3e50 50%, #34495e 100%);
        min-height: 100vh;
        padding: 2rem 0;
    }

    .executive-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
        color: white;
        padding: 4rem 3rem;
        border-radius: 30px;
        margin-bottom: 3rem;
        box-shadow: 0 20px 60px rgba(102, 126, 234, 0.4);
        position: relative;
        overflow: hidden;
    }

    .executive-hero::before {
        content: '';
        position: absolute;
        width: 500px;
        height: 500px;
        background: radial-gradient(circle, rgba(255,255,255,0.15), transparent);
        top: -250px;
        right: -100px;
        border-radius: 50%;
    }

    .hero-content {
        position: relative;
        z-index: 2;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .hero-text h1 {
        font-size: 3.5rem;
        font-weight: 900;
        margin-bottom: 0.5rem;
        text-shadow: 0 4px 20px rgba(0,0,0,0.3);
    }

    .hero-text p {
        font-size: 1.4rem;
        opacity: 0.95;
        margin-bottom: 1rem;
    }

    .hero-icon {
        font-size: 8rem;
        opacity: 0.8;
    }

    .metrics-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 2rem;
        margin-bottom: 3rem;
    }

    .metric-box {
        background: linear-gradient(145deg, #ffffff, #f8f9fa);
        padding: 2.5rem;
        border-radius: 25px;
        box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        position: relative;
        overflow: hidden;
        border: none;
    }

    .metric-box::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 6px;
        background: linear-gradient(90deg, var(--box-color-1), var(--box-color-2));
    }

    .metric-box:nth-child(1) { --box-color-1: #667eea; --box-color-2: #764ba2; }
    .metric-box:nth-child(2) { --box-color-1: #4facfe; --box-color-2: #00f2fe; }
    .metric-box:nth-child(3) { --box-color-1: #fa709a; --box-color-2: #fee140; }
    .metric-box:nth-child(4) { --box-color-1: #43e97b; --box-color-2: #38f9d7; }
    .metric-box:nth-child(5) { --box-color-1: #f093fb; --box-color-2: #f5576c; }
    .metric-box:nth-child(6) { --box-color-1: #ffc837; --box-color-2: #ff8008; }

    .metric-box:hover {
        transform: translateY(-12px) scale(1.03);
        box-shadow: 0 20px 60px rgba(0,0,0,0.25);
    }

    .metric-icon {
        width: 80px;
        height: 80px;
        border-radius: 20px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: white;
        margin-bottom: 1.5rem;
        background: linear-gradient(135deg, var(--box-color-1), var(--box-color-2));
        box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    }

    .metric-value {
        font-size: 3rem;
        font-weight: 900;
        background: linear-gradient(135deg, var(--box-color-1), var(--box-color-2));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-bottom: 0.5rem;
        line-height: 1;
    }

    .metric-label {
        color: #495057;
        font-weight: 700;
        font-size: 1.1rem;
        margin-bottom: 0.8rem;
    }

    .metric-change {
        font-size: 0.95rem;
        font-weight: 600;
        padding: 0.4rem 0.8rem;
        border-radius: 12px;
        display: inline-block;
    }

    .change-up {
        background: rgba(67, 233, 123, 0.15);
        color: #28a745;
    }

    .change-down {
        background: rgba(250, 112, 154, 0.15);
        color: #dc3545;
    }

    .change-neutral {
        background: rgba(79, 172, 254, 0.15);
        color: #007bff;
    }

    .premium-chart-card {
        background: linear-gradient(145deg, #ffffff, #f8f9fa);
        padding: 3rem;
        border-radius: 30px;
        box-shadow: 0 15px 50px rgba(0,0,0,0.15);
        margin-bottom: 2.5rem;
        position: relative;
        overflow: hidden;
    }

    .premium-chart-card::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 400px;
        height: 400px;
        background: radial-gradient(circle, rgba(102, 126, 234, 0.03), transparent);
        border-radius: 50%;
    }

    .chart-header-premium {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2.5rem;
        position: relative;
        z-index: 1;
    }

    .chart-title-premium {
        font-size: 2rem;
        font-weight: 900;
        background: linear-gradient(135deg, #667eea, #764ba2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .chart-icon-badge {
        width: 60px;
        height: 60px;
        border-radius: 18px;
        background: linear-gradient(135deg, #667eea, #764ba2);
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.8rem;
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
    }

    .chart-canvas-wrapper {
        position: relative;
        height: 400px;
        z-index: 1;
    }

    .performers-card {
        background: linear-gradient(145deg, #ffffff, #f8f9fa);
        padding: 2.5rem;
        border-radius: 30px;
        box-shadow: 0 15px 50px rgba(0,0,0,0.15);
        height: 100%;
    }

    .performer-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 1.5rem;
        background: white;
        border-radius: 20px;
        margin-bottom: 1rem;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }

    .performer-item::before {
        content: '';
        position: absolute;
        left: 0;
        top: 0;
        width: 6px;
        height: 100%;
        background: linear-gradient(180deg, var(--performer-color-1), var(--performer-color-2));
    }

    .performer-item:nth-child(1) { --performer-color-1: #FFD700; --performer-color-2: #FFA500; }
    .performer-item:nth-child(2) { --performer-color-1: #C0C0C0; --performer-color-2: #A8A8A8; }
    .performer-item:nth-child(3) { --performer-color-1: #CD7F32; --performer-color-2: #B8860B; }
    .performer-item:nth-child(4) { --performer-color-1: #667eea; --performer-color-2: #764ba2; }
    .performer-item:nth-child(5) { --performer-color-1: #4facfe; --performer-color-2: #00f2fe; }

    .performer-item:hover {
        transform: translateX(10px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.15);
    }

    .medal-badge {
        width: 55px;
        height: 55px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 900;
        font-size: 1.5rem;
        color: white;
        box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        background: linear-gradient(135deg, var(--performer-color-1), var(--performer-color-2));
    }

    .performer-info h4 {
        margin: 0;
        font-size: 1.2rem;
        font-weight: 800;
        color: #2c3e50;
    }

    .performer-stats {
        font-size: 0.9rem;
        color: #6c757d;
        margin-top: 0.3rem;
    }

    .performer-score {
        text-align: right;
    }

    .score-value {
        font-size: 2rem;
        font-weight: 900;
        background: linear-gradient(135deg, var(--performer-color-1), var(--performer-color-2));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        line-height: 1;
    }

    .score-label {
        font-size: 0.85rem;
        color: #6c757d;
        font-weight: 600;
        margin-top: 0.3rem;
    }

    .performance-table-card {
        background: linear-gradient(145deg, #ffffff, #f8f9fa);
        padding: 3rem;
        border-radius: 30px;
        box-shadow: 0 15px 50px rgba(0,0,0,0.15);
        margin-bottom: 2rem;
    }

    .table-premium {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0 0.8rem;
    }

    .table-premium thead tr {
        background: linear-gradient(135deg, #667eea, #764ba2);
        box-shadow: 0 5px 20px rgba(102, 126, 234, 0.3);
    }

    .table-premium th {
        padding: 1.5rem;
        color: white;
        font-weight: 800;
        font-size: 1rem;
        border: none;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .table-premium th:first-child {
        border-radius: 15px 0 0 15px;
    }

    .table-premium th:last-child {
        border-radius: 0 15px 15px 0;
    }

    .table-premium tbody tr {
        background: white;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        transition: all 0.3s ease;
    }

    .table-premium tbody tr:hover {
        transform: scale(1.02);
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.2);
    }

    .table-premium td {
        padding: 1.5rem;
        border: none;
    }

    .table-premium td:first-child {
        border-radius: 15px 0 0 15px;
        font-weight: 800;
        background: linear-gradient(135deg, #667eea, #764ba2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .table-premium td:last-child {
        border-radius: 0 15px 15px 0;
    }

    .employee-name {
        font-weight: 800;
        font-size: 1.1rem;
        color: #2c3e50;
        margin-bottom: 0.2rem;
    }

    .employee-email {
        color: #6c757d;
        font-size: 0.85rem;
    }

    .badge-premium {
        padding: 0.6rem 1.2rem;
        border-radius: 20px;
        font-weight: 800;
        font-size: 0.95rem;
        display: inline-block;
        box-shadow: 0 4px 15px rgba(0,0,0,0.15);
    }

    .badge-excellent {
        background: linear-gradient(135deg, #43e97b, #38f9d7);
        color: white;
    }

    .badge-good {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        color: white;
    }

    .badge-average {
        background: linear-gradient(135deg, #ffc837, #ff8008);
        color: white;
    }

    .badge-needs-work {
        background: linear-gradient(135deg, #fa709a, #fee140);
        color: white;
    }

    .hours-display {
        font-weight: 800;
        font-size: 1.1rem;
        color: #2c3e50;
    }

    .export-btn {
        background: linear-gradient(135deg, #43e97b, #38f9d7);
        color: white;
        border: none;
        padding: 0.8rem 2rem;
        border-radius: 25px;
        font-weight: 800;
        box-shadow: 0 5px 20px rgba(67, 233, 123, 0.3);
        transition: all 0.3s ease;
    }

    .export-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 8px 30px rgba(67, 233, 123, 0.4);
        color: white;
    }

    @media (max-width: 768px) {
        .hero-text h1 { font-size: 2rem; }
        .metrics-grid { grid-template-columns: 1fr; }
    }
</style>

<div class="manager-dashboard">
    <div class="container-fluid">
        <!-- Executive Hero -->
        <div class="executive-hero">
            <div class="hero-content">
                <div class="hero-text">
                    <h1>👨‍💼 Executive Dashboard</h1>
                    <p>Real-Time Team Analytics & Performance Insights</p>
                    <div style="opacity: 0.9; font-size: 1.1rem;">
                        <i class="fas fa-user-shield"></i> {{ auth()->user()->name }} • 
                        <i class="fas fa-calendar"></i> {{ now()->format('l, F d, Y') }} • 
                        <i class="fas fa-clock"></i> {{ now()->format('h:i A') }}
                    </div>
                </div>
                <div class="hero-icon">📊</div>
            </div>
        </div>

        <!-- Metrics Grid -->
        <div class="metrics-grid">
            <div class="metric-box">
                <div class="metric-icon"><i class="fas fa-users"></i></div>
                <div class="metric-value">{{ $totalEmployees }}</div>
                <div class="metric-label">Total Team Members</div>
                <div class="metric-change change-up">
                    <i class="fas fa-user-check"></i> {{ $activeEmployees }} Active Today
                </div>
            </div>

            <div class="metric-box">
                <div class="metric-icon"><i class="fas fa-trademark"></i></div>
                <div class="metric-value">{{ number_format($totalTrademarks) }}</div>
                <div class="metric-label">Total Trademarks</div>
                <div class="metric-change change-up">
                    <i class="fas fa-arrow-up"></i> +{{ $newThisMonth }} This Month
                </div>
            </div>

            <div class="metric-box">
                <div class="metric-icon"><i class="fas fa-clock"></i></div>
                <div class="metric-value">{{ $totalHoursToday }}h</div>
                <div class="metric-label">Team Hours Today</div>
                <div class="metric-change change-neutral">
                    <i class="fas fa-briefcase"></i> {{ $employeesWorking }} Currently Working
                </div>
            </div>

            <div class="metric-box">
                <div class="metric-icon"><i class="fas fa-calendar-week"></i></div>
                <div class="metric-value">{{ $totalHoursWeek }}h</div>
                <div class="metric-label">Team Hours This Week</div>
                <div class="metric-change change-neutral">
                    <i class="fas fa-chart-line"></i> Avg {{ round($totalHoursWeek / max($activeEmployees, 1), 1) }}h/employee
                </div>
            </div>

            <div class="metric-box">
                <div class="metric-icon"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="metric-value">{{ $overdueDeadlines }}</div>
                <div class="metric-label">Overdue Deadlines</div>
                <div class="metric-change {{ $overdueDeadlines > 0 ? 'change-down' : 'change-up' }}">
                    <i class="fas fa-{{ $overdueDeadlines > 0 ? 'bell' : 'check-circle' }}"></i> 
                    {{ $overdueDeadlines > 0 ? 'Action Required' : 'All Clear!' }}
                </div>
            </div>

            <div class="metric-box">
                <div class="metric-icon"><i class="fas fa-check-circle"></i></div>
                <div class="metric-value">{{ $completedThisWeek }}</div>
                <div class="metric-label">Completed This Week</div>
                <div class="metric-change change-up">
                    <i class="fas fa-percentage"></i> {{ $completionRate }}% Success Rate
                </div>
            </div>
        </div>

        <!-- Charts Row 1 -->
        <div class="row">
            <div class="col-lg-8">
                <div class="premium-chart-card">
                    <div class="chart-header-premium">
                        <div class="chart-title-premium">
                            <div class="chart-icon-badge"><i class="fas fa-chart-bar"></i></div>
                            Top 10 Employee Time Performance
                        </div>
                        <small class="text-muted" style="font-size: 0.9rem;">Hours worked this week</small>
                    </div>
                    <div class="chart-canvas-wrapper">
                        <canvas id="employeeTimeChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="performers-card">
                    <div class="chart-header-premium">
                        <div class="chart-title-premium" style="font-size: 1.6rem;">
                            <div class="chart-icon-badge" style="width: 50px; height: 50px; font-size: 1.5rem;">
                                <i class="fas fa-trophy"></i>
                            </div>
                            Top Performers
                        </div>
                    </div>

                    @if($topPerformers->count() > 0)
                        @foreach($topPerformers as $index => $performer)
                            <div class="performer-item">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="medal-badge">
                                        @if($index == 0) 🥇
                                        @elseif($index == 1) 🥈
                                        @elseif($index == 2) 🥉
                                        @else {{ $index + 1 }}
                                        @endif
                                    </div>
                                    <div class="performer-info">
                                        <h4>{{ $performer->name }}</h4>
                                        <div class="performer-stats">
                                            <i class="fas fa-tasks"></i> {{ $performer->activities_count }} activities •
                                            <i class="fas fa-star"></i> {{ $performer->performance_score }}% score
                                        </div>
                                    </div>
                                </div>
                                <div class="performer-score">
                                    <div class="score-value">{{ $performer->total_hours }}h</div>
                                    <div class="score-label">This Month</div>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="text-center text-muted py-5">
                            <i class="fas fa-users" style="font-size: 3rem; opacity: 0.3;"></i>
                            <p class="mt-3">No employee data yet</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Charts Row 2 -->
        <div class="row">
            <div class="col-lg-6">
                <div class="premium-chart-card">
                    <div class="chart-header-premium">
                        <div class="chart-title-premium">
                            <div class="chart-icon-badge"><i class="fas fa-chart-pie"></i></div>
                            Status Distribution
                        </div>
                    </div>
                    <div class="chart-canvas-wrapper">
                        <canvas id="statusChart"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="premium-chart-card">
                    <div class="chart-header-premium">
                        <div class="chart-title-premium">
                            <div class="chart-icon-badge"><i class="fas fa-chart-line"></i></div>
                            30-Day Activity Trend
                        </div>
                    </div>
                    <div class="chart-canvas-wrapper">
                        <canvas id="activityTrendChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Employee Performance Table -->
        <div class="performance-table-card">
            <div class="chart-header-premium">
                <div class="chart-title-premium">
                    <div class="chart-icon-badge"><i class="fas fa-users-cog"></i></div>
                    Complete Team Performance Matrix
                </div>
                <form action="{{ route('trademarkstkts.excel') }}" method="POST" style="display: inline;">
                    @csrf
                    <input type="hidden" name="export_type" value="employee_performance">
                    <input type="hidden" name="countries" value="0">
                    <button type="submit" class="export-btn">
                        <i class="fas fa-file-excel"></i> Export to Excel
                    </button>
                </form>
            </div>

            <div class="table-responsive">
                <table class="table-premium">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Employee</th>
                            <th>Assigned TMs</th>
                            <th>Today</th>
                            <th>This Week</th>
                            <th>This Month</th>
                            <th>Activities</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if($employeeStats->count() > 0)
                            @foreach($employeeStats as $index => $employee)
                                <tr>
                                    <td>{{ $index + 1 }}</td>
                                    <td>
                                        <div class="employee-name">{{ $employee->name }}</div>
                                        <div class="employee-email">{{ $employee->email }}</div>
                                    </td>
                                    <td>
                                        <span class="badge-premium" style="background: linear-gradient(135deg, #667eea, #764ba2);">
                                            {{ $employee->assigned_trademarks }} TMs
                                        </span>
                                    </td>
                                    <td><span class="hours-display">{{ number_format($employee->today_hours, 1) }}h</span></td>
                                    <td><span class="hours-display">{{ number_format($employee->week_hours, 1) }}h</span></td>
                                    <td><span class="hours-display">{{ number_format($employee->month_hours, 1) }}h</span></td>
                                    <td><strong>{{ $employee->total_activities }}</strong></td>
                                    <td>
                                        @if($employee->performance_score >= 90)
                                            <span class="badge-premium badge-excellent">
                                                <i class="fas fa-star"></i> Excellent
                                            </span>
                                        @elseif($employee->performance_score >= 75)
                                            <span class="badge-premium badge-good">
                                                <i class="fas fa-thumbs-up"></i> Good
                                            </span>
                                        @elseif($employee->performance_score >= 60)
                                            <span class="badge-premium badge-average">
                                                <i class="fas fa-chart-line"></i> Average
                                            </span>
                                        @else
                                            <span class="badge-premium badge-needs-work">
                                                <i class="fas fa-chart-bar"></i> Developing
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @else
                            <tr>
                                <td colspan="8" class="text-center text-muted py-5">
                                    <i class="fas fa-users" style="font-size: 3rem; opacity: 0.3;"></i>
                                    <p class="mt-3">No employee data available</p>
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script>
// Chart.js Global Configuration
Chart.defaults.font.family = "'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif";
Chart.defaults.font.size = 13;

// Gradient Helper
function createGradient(ctx, color1, color2) {
    const gradient = ctx.createLinearGradient(0, 0, 0, 400);
    gradient.addColorStop(0, color1);
    gradient.addColorStop(1, color2);
    return gradient;
}

// 1. Employee Time Tracking Chart (Enhanced - Top 10 Only)
const employeeTimeCtx = document.getElementById('employeeTimeChart').getContext('2d');
const employeeGradient = employeeTimeCtx.createLinearGradient(0, 0, 0, 400);
employeeGradient.addColorStop(0, 'rgba(102, 126, 234, 1)');
employeeGradient.addColorStop(1, 'rgba(118, 75, 162, 1)');

// Get top 10 employees by week hours
const allEmployees = {!! json_encode($employeeStats) !!};
const topEmployees = allEmployees.sort((a, b) => b.week_hours - a.week_hours).slice(0, 10);

new Chart(employeeTimeCtx, {
    type: 'bar',
    data: {
        labels: topEmployees.map(e => e.name),
        datasets: [{
            label: 'Hours This Week',
            data: topEmployees.map(e => e.week_hours),
            backgroundColor: employeeGradient,
            borderRadius: 15,
            borderSkipped: false,
            barThickness: 40,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 15,
                cornerRadius: 10,
                titleFont: { size: 16, weight: 'bold' },
                bodyFont: { size: 14 },
                callbacks: {
                    label: function(context) {
                        return ' ' + context.parsed.y + ' hours worked';
                    }
                }
            }
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { font: { weight: '600' }, color: '#495057' }
            },
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(0,0,0,0.05)' },
                ticks: {
                    font: { weight: '600' },
                    color: '#495057',
                    callback: function(value) { return value + 'h'; }
                }
            }
        }
    }
});

// 2. Status Distribution Chart (Enhanced Doughnut)
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: {!! json_encode($statusDistribution->pluck('_methode_name')) !!},
        datasets: [{
            data: {!! json_encode($statusDistribution->pluck('count')) !!},
            backgroundColor: [
                'rgba(102, 126, 234, 0.9)',
                'rgba(240, 147, 251, 0.9)',
                'rgba(79, 172, 254, 0.9)',
                'rgba(250, 112, 154, 0.9)',
                'rgba(67, 233, 123, 0.9)',
                'rgba(255, 200, 55, 0.9)'
            ],
            borderWidth: 4,
            borderColor: '#fff',
            hoverOffset: 20
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom',
                labels: {
                    padding: 20,
                    font: { size: 13, weight: '600' },
                    usePointStyle: true,
                    pointStyle: 'circle'
                }
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 15,
                cornerRadius: 10,
                titleFont: { size: 16, weight: 'bold' },
                bodyFont: { size: 14 },
                callbacks: {
                    label: function(context) {
                        let total = context.dataset.data.reduce((a, b) => a + b, 0);
                        let percentage = ((context.parsed / total) * 100).toFixed(1);
                        return ' ' + context.label + ': ' + context.parsed + ' (' + percentage + '%)';
                    }
                }
            }
        },
        cutout: '65%'
    }
});

// 3. Daily Activity Trend Chart (Enhanced Line)
const trendCtx = document.getElementById('activityTrendChart').getContext('2d');
const trendGradient = trendCtx.createLinearGradient(0, 0, 0, 400);
trendGradient.addColorStop(0, 'rgba(102, 126, 234, 0.4)');
trendGradient.addColorStop(1, 'rgba(102, 126, 234, 0.0)');

new Chart(trendCtx, {
    type: 'line',
    data: {
        labels: {!! json_encode($dailyTrend->pluck('date')) !!},
        datasets: [{
            label: 'Daily Activities',
            data: {!! json_encode($dailyTrend->pluck('count')) !!},
            backgroundColor: trendGradient,
            borderColor: 'rgba(102, 126, 234, 1)',
            borderWidth: 4,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#fff',
            pointBorderColor: 'rgba(102, 126, 234, 1)',
            pointBorderWidth: 3,
            pointRadius: 6,
            pointHoverRadius: 9,
            pointHoverBorderWidth: 4
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 15,
                cornerRadius: 10,
                titleFont: { size: 16, weight: 'bold' },
                bodyFont: { size: 14 },
                callbacks: {
                    title: function(context) {
                        return 'Date: ' + context[0].label;
                    },
                    label: function(context) {
                        return ' ' + context.parsed.y + ' activities';
                    }
                }
            }
        },
        scales: {
            x: {
                grid: { display: false },
                ticks: { 
                    font: { weight: '600' }, 
                    color: '#495057',
                    maxRotation: 45,
                    minRotation: 45
                }
            },
            y: {
                beginAtZero: true,
                grid: { color: 'rgba(0,0,0,0.05)' },
                ticks: {
                    font: { weight: '600' },
                    color: '#495057',
                    stepSize: 5
                }
            }
        },
        interaction: {
            intersect: false,
            mode: 'index'
        }
    }
});

// Export function (no longer needed - using direct form)
// Kept for potential future use
</script>
@endsection
