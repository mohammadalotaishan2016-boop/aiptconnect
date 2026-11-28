<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Statistics Dashboard - AIP&T</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #64748b;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --info-color: #06b6d4;
            --light-bg: #f8fafc;
            --border-color: #e2e8f0;
            --text-primary: #1e293b;
            --text-secondary: #64748b;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            line-height: 1.6;
            color: var(--text-primary);
            background-color: var(--light-bg);
        }

        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
        }

        .dashboard-header {
            text-align: center;
            margin-bottom: 3rem;
            padding: 2rem;
            background: linear-gradient(135deg, var(--primary-color), #3b82f6);
            color: white;
            border-radius: 16px;
            box-shadow: 0 8px 32px rgba(37, 99, 235, 0.3);
        }

        .dashboard-title {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .dashboard-subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 3rem;
        }
        
        @media (min-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        .stat-card {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            border-left: 5px solid var(--primary-color);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background: linear-gradient(45deg, rgba(37, 99, 235, 0.1), transparent);
            border-radius: 50%;
            transform: translate(30px, -30px);
        }

        .stat-card.primary { border-left-color: var(--primary-color); }
        .stat-card.success { border-left-color: var(--success-color); }
        .stat-card.warning { border-left-color: var(--warning-color); }
        .stat-card.danger { border-left-color: var(--danger-color); }
        .stat-card.info { border-left-color: var(--info-color); }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1rem;
            font-size: 1.8rem;
            color: white;
        }

        .stat-icon.primary { background: var(--primary-color); }
        .stat-icon.success { background: var(--success-color); }
        .stat-icon.warning { background: var(--warning-color); }
        .stat-icon.danger { background: var(--danger-color); }
        .stat-icon.info { background: var(--info-color); }

        .stat-title {
            font-size: 0.875rem;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 600;
        }

        .stat-value {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-primary);
            margin-bottom: 0.5rem;
        }

        .stat-change {
            font-size: 0.875rem;
            display: flex;
            align-items: center;
            gap: 0.25rem;
        }

        .stat-change.positive { color: var(--success-color); }
        .stat-change.negative { color: var(--danger-color); }

        .charts-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .chart-card {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .chart-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        .tables-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .table-card {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .all-clients-section .table-card {
            width: 100%;
            max-width: none;
        }
        
        .all-clients-section .table-responsive {
            width: 100%;
            overflow-x: auto;
        }
        
        .all-clients-section table {
            width: 100%;
            min-width: 1000px;
        }
        
        .pagination-info {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .pagination-links .pagination {
            margin: 0;
        }
        
        .pagination-links .page-link {
            color: var(--primary-color);
            border-color: #dee2e6;
        }
        
        .pagination-links .page-link:hover {
            color: var(--primary-color);
            background-color: #e9ecef;
            border-color: #dee2e6;
        }
        
        .pagination-links .page-item.active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .search-container {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 8px;
            border: 1px solid #e9ecef;
        }
        
        .search-container .input-group-text {
            background: white;
            border-right: none;
        }
        
        .search-container .form-control {
            border-left: none;
        }
        
        .search-container .form-control:focus {
            box-shadow: none;
            border-color: var(--primary-color);
        }
        
        .search-container .form-select:focus {
            box-shadow: none;
            border-color: var(--primary-color);
        }

        .table-title {
            font-size: 1.25rem;
            font-weight: 600;
            margin-bottom: 1.5rem;
            color: var(--text-primary);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table {
            margin-bottom: 0;
        }

        .table thead th {
            background: var(--light-bg);
            border: none;
            padding: 1rem;
            font-weight: 600;
            color: var(--text-primary);
            text-transform: uppercase;
            font-size: 0.875rem;
            letter-spacing: 0.5px;
        }

        .table tbody td {
            padding: 1rem;
            border: none;
            border-bottom: 1px solid var(--border-color);
            vertical-align: middle;
        }

        .table tbody tr:hover {
            background: var(--light-bg);
        }

        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
            text-align: center;
            display: inline-block;
        }

        .footer {
            text-align: center;
            padding: 2rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .footer-logo {
            width: 120px;
            height: auto;
            margin-bottom: 1rem;
        }

        /* Responsive Design */
        @media (max-width: 1200px) {
            .charts-section,
            .tables-section {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 1rem;
            }
            
            .dashboard-title {
                font-size: 2rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <h1 class="dashboard-title">
                <i class="fas fa-chart-bar"></i>
                Client Statistics Dashboard
            </h1>
            <p class="dashboard-subtitle">Comprehensive Analytics & Insights</p>
        </div>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-icon primary">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-title">Total Clients</div>
                <div class="stat-value">{{ $total_clients ?? 0 }}</div>
                <div class="stat-change positive">
                    <i class="fas fa-arrow-up"></i>
                    <span>+{{ $new_clients_this_month ?? 0 }} this month</span>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-icon success">
                    <i class="fas fa-trademark"></i>
                </div>
                <div class="stat-title">Total Trademarks</div>
                <div class="stat-value">{{ $total_trademarks ?? 0 }}</div>
                <div class="stat-change positive">
                    <i class="fas fa-arrow-up"></i>
                    <span>+{{ $new_trademarks_this_month ?? 0 }} this month</span>
                </div>
            </div>


        </div>

        <!-- Charts Section -->
        <div class="charts-section">
            <div class="chart-card">
                <h3 class="chart-title">
                    <i class="fas fa-chart-pie"></i>
                    Trademark Status Distribution
                </h3>
                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <h3 class="chart-title">
                    <i class="fas fa-chart-line"></i>
                    Monthly Trademark Registrations
                </h3>
                <div class="chart-container">
                    <canvas id="monthlyChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Additional Charts Section -->
        <div class="charts-section">
            <div class="chart-card">
                <h3 class="chart-title">
                    <i class="fas fa-chart-pie"></i>
                    Clients vs Trademarks Distribution
                </h3>
                <div class="chart-container">
                    <canvas id="clientsTrademarksChart"></canvas>
                </div>
            </div>

            <div class="chart-card">
                <h3 class="chart-title">
                    <i class="fas fa-chart-pie"></i>
                    Top 10 Clients by Trademark Count
                </h3>
                <div class="chart-container">
                    <canvas id="topClientsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Tables Section -->
        <div class="tables-section">
            <div class="table-card">
                <h3 class="table-title">
                    <i class="fas fa-globe"></i>
                    Top Countries by Trademarks
                </h3>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Country</th>
                                <th>Trademarks</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($top_countries))
                                @foreach($top_countries as $country)
                                <tr>
                                    <td>{{ $country->country_name }}</td>
                                    <td>{{ $country->trademark_count }}</td>
                                    <td>{{ round($country->trademark_count / max($total_trademarks ?? 1, 1) * 100, 1) }}%</td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="3" class="text-center text-muted">No data available</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="table-card">
                <h3 class="table-title">
                    <i class="fas fa-building"></i>
                    Top Clients by Trademarks
                </h3>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Trademarks</th>
                                <th>Country</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($top_clients))
                                @foreach($top_clients as $client)
                                <tr>
                                    <td>{{ $client->client_name }}</td>
                                    <td>{{ $client->trademark_count }}</td>
                                    <td>{{ $client->country_name ?? 'N/A' }}</td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="3" class="text-center text-muted">No data available</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- All Clients Section -->
        <div class="all-clients-section">
            <div class="table-card" style="grid-column: 1 / -1; width: 100%;">
                <h3 class="table-title">
                    <i class="fas fa-users"></i>
                    All Clients by Trademarks
                    <span class="badge bg-primary ms-2">{{ $all_clients->total() }} Total Clients</span>
                </h3>
                
                <!-- Search Bar -->
                <div class="search-container mb-3">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" 
                                       class="form-control" 
                                       id="clientSearch" 
                                       placeholder="Search clients by name, country, or type..."
                                       value="{{ request('search') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="countryFilter">
                                <option value="">All Countries</option>
                                @foreach($countries ?? [] as $country)
                                    <option value="{{ $country->country_name }}" 
                                            {{ request('country') == $country->country_name ? 'selected' : '' }}>
                                        {{ $country->country_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select class="form-select" id="typeFilter">
                                <option value="">All Types</option>
                                @foreach($client_types ?? [] as $type)
                                    <option value="{{ $type->type_client_name }}" 
                                            {{ request('type') == $type->type_client_name ? 'selected' : '' }}>
                                        {{ $type->type_client_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="table-responsive" style="width: 100%;">
                    <table class="table table-hover" id="allClientsTable">
                        <thead class="sticky-top" style="background: var(--light-bg);">
                            <tr>
                                <th>#</th>
                                <th>Client Name</th>
                                <th>Client ID</th>
                                <th>Country</th>
                                <th>Client Type</th>
                                <th>Total Trademarks</th>
                                <th>Percentage</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @if(!empty($all_clients))
                                @foreach($all_clients as $client)
                                <tr>
                                    <td>{{ $client->id ?? '' }}</td>
                                    <td>
                                        <strong>{{ $client->client_name }}</strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary">#{{ $client->client_id ?? $client->id }}</span>
                                    </td>
                                    <td>{{ $client->country_name ?? 'N/A' }}</td>
                                    <td>{{ $client->type_client_name ?? 'N/A' }}</td>
                                    <td>
                                        <span class="badge bg-primary">{{ $client->total_trademarks }}</span>
                                    </td>
                                    <td>
                                        <div class="progress" style="height: 20px; width: 100px;">
                                            <div class="progress-bar" role="progressbar" 
                                                 style="width: {{ round($client->total_trademarks / max($total_trademarks ?? 1, 1) * 100, 1) }}%"
                                                 aria-valuenow="{{ $client->total_trademarks }}" 
                                                 aria-valuemin="0" 
                                                 aria-valuemax="{{ $total_trademarks ?? 1 }}">
                                                {{ round($client->total_trademarks / max($total_trademarks ?? 1, 1) * 100, 1) }}%
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="{{ route('clients.professional-report', $client->client_id ?? $client->id) }}" 
                                           class="btn btn-sm btn-outline-primary" 
                                           target="_blank" 
                                           title="View Professional Report">
                                            <i class="fas fa-chart-line"></i>
                                        </a>
                                        <a href="{{ route('clients.show', $client->client_id ?? $client->id) }}" 
                                           class="btn btn-sm btn-outline-info" 
                                           title="View Client Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            @else
                                <tr>
                                    <td colspan="8" class="text-center text-muted py-4">
                                        <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                        No clients found
                                    </td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <div class="d-flex justify-content-between align-items-center mt-3">
                    <div class="pagination-info">
                        Showing {{ $all_clients->firstItem() ?? 0 }} to {{ $all_clients->lastItem() ?? 0 }} of {{ $all_clients->total() }} clients
                    </div>
                    <div class="pagination-links">
                        {{ $all_clients->links() }}
                    </div>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <img src="https://aipterp.com/public/images/logo.png" alt="AIP&T Logo" class="footer-logo" onerror="this.style.display='none';">
            <p><strong>AIP&T - Intellectual Property Management System</strong></p>
            <p>Statistics Dashboard - Generated on {{ now()->format('F d, Y \a\t H:i') }}</p>
            <p class="text-muted">© {{ date('Y') }} AIP&T. All rights reserved.</p>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Search functionality
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('clientSearch');
            const countryFilter = document.getElementById('countryFilter');
            const typeFilter = document.getElementById('typeFilter');
            
            let searchTimeout;
            
            function performSearch() {
                const searchTerm = searchInput.value;
                const country = countryFilter.value;
                const type = typeFilter.value;
                
                // Build URL with search parameters
                const url = new URL(window.location);
                url.searchParams.set('search', searchTerm);
                url.searchParams.set('country', country);
                url.searchParams.set('type', type);
                url.searchParams.delete('page'); // Reset to first page when searching
                
                // Navigate to new URL
                window.location.href = url.toString();
            }
            
            // Search input with debounce
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(performSearch, 500);
            });
            
            // Filter dropdowns
            countryFilter.addEventListener('change', performSearch);
            typeFilter.addEventListener('change', performSearch);
            
            // Clear search
            searchInput.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    searchInput.value = '';
                    performSearch();
                }
            });
        });
    </script>
    
    <script>
        // Status Distribution Chart
        const statusCtx = document.getElementById('statusChart').getContext('2d');
        
        // Prepare data from actual methodes table
        const statusLabels = {!! json_encode($status_distribution->pluck('_methode_name')->toArray()) !!};
        const statusData = {!! json_encode($status_distribution->pluck('count')->toArray()) !!};
        const statusColors = {!! json_encode($status_distribution->pluck('color')->toArray()) !!};
        
        new Chart(statusCtx, {
            type: 'doughnut',
            data: {
                labels: statusLabels,
                datasets: [{
                    data: statusData,
                    backgroundColor: statusColors.map(color => color || '#6c757d'),
                    borderWidth: 0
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
                            usePointStyle: true,
                            maxWidth: 200,
                            boxWidth: 12
                        }
                    }
                }
            }
        });

        // Monthly Registrations Chart
        const monthlyCtx = document.getElementById('monthlyChart').getContext('2d');
        new Chart(monthlyCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode($monthly_labels ?? []) !!},
                datasets: [{
                    label: 'Trademark Registrations',
                    data: {!! json_encode($monthly_data ?? []) !!},
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4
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
                            color: 'rgba(0, 0, 0, 0.1)'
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

        // Clients vs Trademarks Distribution Chart
        const clientsTrademarksCtx = document.getElementById('clientsTrademarksChart').getContext('2d');
        new Chart(clientsTrademarksCtx, {
            type: 'doughnut',
            data: {
                labels: ['Total Clients', 'Total Trademarks'],
                datasets: [{
                    data: [{{ $total_clients ?? 0 }}, {{ $total_trademarks ?? 0 }}],
                    backgroundColor: [
                        '#10b981',
                        '#3b82f6'
                    ],
                    borderWidth: 0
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

        // Top 10 Clients Chart
        const topClientsCtx = document.getElementById('topClientsChart').getContext('2d');
        
        // Prepare data for top clients chart
        const topClientsLabels = {!! json_encode($top_clients->pluck('client_name')->take(10)->toArray()) !!};
        const topClientsData = {!! json_encode($top_clients->pluck('trademark_count')->take(10)->toArray()) !!};
        
        // Generate colors for the chart
        const generateColors = (count) => {
            const colors = [];
            for (let i = 0; i < count; i++) {
                const hue = (i * 137.5) % 360; // Golden angle approximation
                colors.push(`hsl(${hue}, 70%, 60%)`);
            }
            return colors;
        };
        
        new Chart(topClientsCtx, {
            type: 'pie',
            data: {
                labels: topClientsLabels,
                datasets: [{
                    data: topClientsData,
                    backgroundColor: generateColors(topClientsLabels.length),
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true,
                            maxWidth: 200,
                            boxWidth: 12
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>
