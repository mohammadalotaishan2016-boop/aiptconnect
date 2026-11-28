<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Litigation Statistics Dashboard</title>
    @include('litigation::layouts.headerscript')
    
    <!-- Chart.js Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    
    <style>
        .statistics-dashboard {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 30px;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .dashboard-header {
            text-align: center;
            margin-bottom: 40px;
            color: white;
        }

        .dashboard-header h1 {
            font-size: 3rem;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .dashboard-header p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .dashboard-header .btn {
            background: rgba(255, 255, 255, 0.2);
            border: 2px solid rgba(255, 255, 255, 0.3);
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
            backdrop-filter: blur(10px);
        }

        .dashboard-header .btn:hover {
            background: rgba(255, 255, 255, 0.3);
            border-color: rgba(255, 255, 255, 0.5);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            color: white;
        }

        .dashboard-header .breadcrumb {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 25px;
            padding: 10px 20px;
            backdrop-filter: blur(10px);
        }

        .dashboard-header .breadcrumb-item a {
            color: rgba(255, 255, 255, 0.9) !important;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .dashboard-header .breadcrumb-item a:hover {
            color: white !important;
            text-shadow: 0 0 5px rgba(255, 255, 255, 0.5);
        }

        .dashboard-header .breadcrumb-item.active {
            color: white !important;
            font-weight: 600;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .metric-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
            transition: all 0.3s ease;
        }

        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.3);
        }

        .metric-card h3 {
            color: #333;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .metric-card p {
            color: #666;
            font-size: 1.1rem;
            font-weight: 500;
            margin: 0;
        }

        .metric-card .icon {
            font-size: 3rem;
            margin-bottom: 20px;
            opacity: 0.8;
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 30px;
            margin-bottom: 40px;
        }

        .chart-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
        }

        .chart-title {
            font-size: 1.5rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }

        .chart-canvas {
            position: relative;
            height: 300px;
        }

        .summary-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255,255,255,0.3);
        }

        .summary-title {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 30px;
            text-align: center;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .summary-item {
            text-align: center;
            padding: 20px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 15px;
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }

        .summary-item:hover {
            border-color: #667eea;
            transform: scale(1.05);
        }

        .summary-item h4 {
            font-size: 2rem;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 10px;
        }

        .summary-item p {
            color: #666;
            font-weight: 500;
            margin: 0;
        }

        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin: 20px 0;
        }

        .loading {
            text-align: center;
            padding: 50px;
            color: white;
            font-size: 1.2rem;
        }


        @media (max-width: 768px) {
            .statistics-dashboard {
                padding: 15px;
            }
            
            .dashboard-header h1 {
                font-size: 2rem;
            }
            
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .metrics-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }
        }
    </style>
</head>
<body>
    <div class="statistics-dashboard">
        <div class="dashboard-header">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <a href="{{ route('litigation') }}" class="btn btn-light btn-lg">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <button class="btn btn-light btn-lg" onclick="location.reload()">
                    <i class="fas fa-sync-alt"></i> Refresh Data
                </button>
            </div>
            <nav aria-label="breadcrumb" class="mb-3">
                <ol class="breadcrumb justify-content-center">
                    <li class="breadcrumb-item">
                        <a href="{{ route('litigation') }}" class="text-white">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('litigation.reports.statistics') }}" class="text-white">
                            <i class="fas fa-chart-line"></i> Reports
                        </a>
                    </li>
                    <li class="breadcrumb-item active text-white" aria-current="page">
                        <i class="fas fa-chart-pie"></i> Statistics
                    </li>
                </ol>
            </nav>
            <h1><i class="fas fa-chart-line"></i> Litigation Statistics Dashboard</h1>
            <p>Comprehensive analytics and insights for your litigation cases</p>
        </div>

        @if(isset($error))
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i> {{ $error }}
            </div>
        @else
            <!-- Key Metrics -->
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="icon">📊</div>
                    <h3>{{ number_format($summary['totalCases'] ?? 0) }}</h3>
                    <p>Total Cases</p>
                </div>
                <div class="metric-card">
                    <div class="icon">👥</div>
                    <h3>{{ number_format($summary['totalClients'] ?? 0) }}</h3>
                    <p>Total Clients</p>
                </div>
                <div class="metric-card">
                    <div class="icon">📄</div>
                    <h3>{{ number_format($summary['totalDocuments'] ?? 0) }}</h3>
                    <p>Total Documents</p>
                </div>
                <div class="metric-card">
                    <div class="icon">⚖️</div>
                    <h3>{{ number_format($summary['totalHearings'] ?? 0) }}</h3>
                    <p>Court Hearings</p>
                </div>
                <div class="metric-card">
                    <div class="icon">📝</div>
                    <h3>{{ number_format($summary['totalRequests'] ?? 0) }}</h3>
                    <p>Total Requests</p>
                </div>
                <div class="metric-card">
                    <div class="icon">⚡</div>
                    <h3>{{ number_format($summary['recentCases'] ?? 0) }}</h3>
                    <p>Recent Cases (30 days)</p>
                </div>
            </div>

            <!-- Case Status Overview -->
            <div class="summary-section">
                <h2 class="summary-title">Case Status Overview</h2>
                <div class="summary-grid">
                    <div class="summary-item">
                        <h4>{{ number_format($summary['openCases'] ?? 0) }}</h4>
                        <p>Open Cases</p>
                    </div>
                    <div class="summary-item">
                        <h4>{{ number_format($summary['closedCases'] ?? 0) }}</h4>
                        <p>Closed Cases</p>
                    </div>
                    <div class="summary-item">
                        <h4>{{ number_format($summary['upcomingProcedures'] ?? 0) }}</h4>
                        <p>Upcoming Procedures</p>
                    </div>
                    <div class="summary-item">
                        <h4>{{ number_format($summary['overdueCases'] ?? 0) }}</h4>
                        <p>Overdue Cases</p>
                    </div>
                </div>
            </div>

            <!-- Charts Section -->
            <div class="charts-grid">
                <!-- Case Status Chart -->
                <div class="chart-container">
                    <h3 class="chart-title">Cases by Status</h3>
                    <div class="chart-canvas">
                        <canvas id="caseStatusChart"></canvas>
                    </div>
                </div>

                <!-- Cases by Country Chart -->
                <div class="chart-container">
                    <h3 class="chart-title">Top Countries</h3>
                    <div class="chart-canvas">
                        <canvas id="casesByCountryChart"></canvas>
                    </div>
                </div>

                <!-- Cases by Attorney Chart -->
                <div class="chart-container">
                    <h3 class="chart-title">Cases by Attorney</h3>
                    <div class="chart-canvas">
                        <canvas id="casesByAttorneyChart"></canvas>
                    </div>
                </div>

                <!-- Monthly Trends Chart -->
                <div class="chart-container">
                    <h3 class="chart-title">Monthly Case Trends</h3>
                    <div class="chart-canvas">
                        <canvas id="monthlyTrendsChart"></canvas>
                    </div>
                </div>

                <!-- Cases by Method Chart -->
                <div class="chart-container">
                    <h3 class="chart-title">Cases by Method</h3>
                    <div class="chart-canvas">
                        <canvas id="casesByMethodChart"></canvas>
                    </div>
                </div>

                <!-- Document Types Chart -->
                <div class="chart-container">
                    <h3 class="chart-title">Document Types</h3>
                    <div class="chart-canvas">
                        <canvas id="documentTypesChart"></canvas>
                    </div>
                </div>

                <!-- Client Types Chart -->
                <div class="chart-container">
                    <h3 class="chart-title">Client Types</h3>
                    <div class="chart-canvas">
                        <canvas id="clientTypesChart"></canvas>
                    </div>
                </div>

                <!-- Yearly Trends Chart -->
                <div class="chart-container">
                    <h3 class="chart-title">Yearly Case Trends</h3>
                    <div class="chart-canvas">
                        <canvas id="yearlyTrendsChart"></canvas>
                    </div>
                </div>
            </div>

            <!-- Duration Analysis -->
            <div class="summary-section">
                <h2 class="summary-title">Case Duration Analysis</h2>
                <div class="summary-grid">
                    <div class="summary-item">
                        <h4>{{ number_format($summary['avgDuration'] ?? 0) }}</h4>
                        <p>Average Duration (Days)</p>
                    </div>
                    <div class="summary-item">
                        <h4>{{ number_format($summary['minDuration'] ?? 0) }}</h4>
                        <p>Shortest Duration (Days)</p>
                    </div>
                    <div class="summary-item">
                        <h4>{{ number_format($summary['maxDuration'] ?? 0) }}</h4>
                        <p>Longest Duration (Days)</p>
                    </div>
                    <div class="summary-item">
                        <h4>{{ number_format($summary['recentDocuments'] ?? 0) }}</h4>
                        <p>Recent Documents (30 days)</p>
                    </div>
                </div>
            </div>
        @endif

    </div>

    <script>
        // Chart.js configuration
        Chart.defaults.font.family = "'Segoe UI', Tahoma, Geneva, Verdana, sans-serif";
        Chart.defaults.font.size = 12;
        Chart.defaults.color = '#333';

        // Chart instances storage
        const chartInstances = {};

        // Initialize all charts
        document.addEventListener('DOMContentLoaded', function() {
            @if(!isset($error))
                initializeCharts();
            @endif
        });

        function initializeCharts() {
            // Case Status Chart
            createPieChart('caseStatusChart', {
                labels: @json($chartData['caseStatus']['labels'] ?? []),
                data: @json($chartData['caseStatus']['data'] ?? []),
                colors: @json($chartData['caseStatus']['colors'] ?? [])
            });

            // Cases by Country Chart
            createBarChart('casesByCountryChart', {
                labels: @json($chartData['casesByCountry']['labels'] ?? []),
                data: @json($chartData['casesByCountry']['data'] ?? [])
            });

            // Cases by Attorney Chart
            createBarChart('casesByAttorneyChart', {
                labels: @json($chartData['casesByAttorney']['labels'] ?? []),
                data: @json($chartData['casesByAttorney']['data'] ?? [])
            });

            // Monthly Trends Chart
            createLineChart('monthlyTrendsChart', {
                labels: @json($chartData['monthlyTrends']['labels'] ?? []),
                data: @json($chartData['monthlyTrends']['data'] ?? [])
            });

            // Cases by Method Chart
            createDoughnutChart('casesByMethodChart', {
                labels: @json($chartData['casesByMethod']['labels'] ?? []),
                data: @json($chartData['casesByMethod']['data'] ?? []),
                colors: @json($chartData['casesByMethod']['colors'] ?? [])
            });

            // Document Types Chart
            createBarChart('documentTypesChart', {
                labels: @json($chartData['documentTypes']['labels'] ?? []),
                data: @json($chartData['documentTypes']['data'] ?? [])
            });

            // Client Types Chart
            createPieChart('clientTypesChart', {
                labels: @json($chartData['clientTypes']['labels'] ?? []),
                data: @json($chartData['clientTypes']['data'] ?? [])
            });

            // Yearly Trends Chart
            createLineChart('yearlyTrendsChart', {
                labels: @json($chartData['yearlyTrends']['labels'] ?? []),
                data: @json($chartData['yearlyTrends']['data'] ?? [])
            });
        }

        function createPieChart(canvasId, data) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;

            const ctx = canvas.getContext('2d');
            
            chartInstances[canvasId] = new Chart(ctx, {
                type: 'pie',
                data: {
                    labels: data.labels,
                    datasets: [{
                        data: data.data,
                        backgroundColor: data.colors || [
                            '#667eea', '#764ba2', '#f093fb', '#f5576c',
                            '#4facfe', '#00f2fe', '#43e97b', '#38f9d7'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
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
                                usePointStyle: true
                            }
                        }
                    }
                }
            });
        }

        function createDoughnutChart(canvasId, data) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;

            const ctx = canvas.getContext('2d');
            
            chartInstances[canvasId] = new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: data.labels,
                    datasets: [{
                        data: data.data,
                        backgroundColor: data.colors || [
                            '#667eea', '#764ba2', '#f093fb', '#f5576c',
                            '#4facfe', '#00f2fe', '#43e97b', '#38f9d7'
                        ],
                        borderWidth: 2,
                        borderColor: '#fff'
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
                                usePointStyle: true
                            }
                        }
                    }
                }
            });
        }

        function createBarChart(canvasId, data) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;

            const ctx = canvas.getContext('2d');
            
            chartInstances[canvasId] = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Count',
                        data: data.data,
                        backgroundColor: 'rgba(102, 126, 234, 0.8)',
                        borderColor: 'rgba(102, 126, 234, 1)',
                        borderWidth: 2,
                        borderRadius: 8,
                        borderSkipped: false,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.1)'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
        }

        function createLineChart(canvasId, data) {
            const canvas = document.getElementById(canvasId);
            if (!canvas) return;

            const ctx = canvas.getContext('2d');
            
            chartInstances[canvasId] = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: data.labels,
                    datasets: [{
                        label: 'Cases',
                        data: data.data,
                        borderColor: 'rgba(102, 126, 234, 1)',
                        backgroundColor: 'rgba(102, 126, 234, 0.1)',
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointBackgroundColor: 'rgba(102, 126, 234, 1)',
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                color: 'rgba(0,0,0,0.1)'
                            }
                        },
                        x: {
                            grid: {
                                color: 'rgba(0,0,0,0.1)'
                            }
                        }
                    }
                }
            });
        }

        // Clean up chart instances on page unload
        window.addEventListener('beforeunload', function() {
            Object.values(chartInstances).forEach(chart => {
                if (chart) chart.destroy();
            });
        });
    </script>
</body>
</html>
