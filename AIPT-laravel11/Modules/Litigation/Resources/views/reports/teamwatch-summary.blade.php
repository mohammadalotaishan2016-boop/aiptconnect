<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TeamWatch - Trademarks Summary</title>

  @include('litigation::layouts.headerscript')

  <style>
    .summary-dashboard {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      min-height: 100vh;
      padding: 30px;
    }

    .dashboard-header {
      text-align: center;
      margin-bottom: 40px;
      color: white;
    }

    .dashboard-header h1 {
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 10px;
      text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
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
      transition: all 0.3s ease;
    }

    .metric-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    }

    .metric-card .metric-icon {
      font-size: 3rem;
      margin-bottom: 15px;
      opacity: 0.8;
    }

    .metric-card .metric-value {
      font-size: 2.5rem;
      font-weight: 700;
      color: #667eea;
      margin-bottom: 10px;
    }

    .metric-card .metric-label {
      font-size: 1.1rem;
      color: #666;
      font-weight: 500;
    }

    .data-card {
      background: rgba(255, 255, 255, 0.95);
      border-radius: 20px;
      padding: 30px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
      margin-bottom: 30px;
    }

    .data-card h3 {
      color: #667eea;
      margin-bottom: 20px;
      font-weight: 700;
      border-bottom: 3px solid #667eea;
      padding-bottom: 10px;
    }

    .table-modern {
      width: 100%;
      border-collapse: separate;
      border-spacing: 0;
    }

    .table-modern thead {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }

    .table-modern thead th {
      padding: 15px;
      text-align: left;
      font-weight: 600;
      border: none;
    }

    .table-modern tbody tr {
      transition: all 0.3s ease;
    }

    .table-modern tbody tr:hover {
      background: #f8f9fa;
      transform: scale(1.01);
    }

    .table-modern tbody td {
      padding: 15px;
      border-bottom: 1px solid #e9ecef;
    }

    .badge-modern {
      padding: 8px 15px;
      border-radius: 20px;
      font-weight: 600;
      font-size: 0.9rem;
    }

    .breadcrumb-modern {
      background: rgba(255, 255, 255, 0.2);
      border-radius: 25px;
      padding: 10px 20px;
      backdrop-filter: blur(10px);
    }

    .breadcrumb-modern .breadcrumb-item a {
      color: rgba(255, 255, 255, 0.9) !important;
      text-decoration: none;
    }

    .breadcrumb-modern .breadcrumb-item.active {
      color: white !important;
      font-weight: 600;
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Navbar -->
  @include('litigation::layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <div class="summary-dashboard">
      <!-- Dashboard Header -->
      <div class="dashboard-header">
        <h1>
          <i class="fas fa-chart-line mr-3"></i>
          TeamWatch - Trademarks Summary
        </h1>
        <p class="mb-4">Overview of trademarks linked to litigation cases</p>
        <nav aria-label="breadcrumb">
          <ol class="breadcrumb breadcrumb-modern justify-content-center">
            <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Litigation</a></li>
            <li class="breadcrumb-item"><a href="{{ route('litigation.reports.statistics') }}">Reports</a></li>
            <li class="breadcrumb-item active">TeamWatch Summary</li>
          </ol>
        </nav>
      </div>

      @if(isset($error))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="fas fa-exclamation-circle mr-2"></i>
          {{ $error }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
      @endif

      <!-- Metrics Cards -->
      <div class="metrics-grid">
        <div class="metric-card">
          <div class="metric-icon">
            <i class="fas fa-trademark text-primary"></i>
          </div>
          <div class="metric-value">{{ number_format($totalTrademarks ?? 0) }}</div>
          <div class="metric-label">Total Linked Trademarks</div>
        </div>

        <div class="metric-card">
          <div class="metric-icon">
            <i class="fas fa-folder-open text-info"></i>
          </div>
          <div class="metric-value">{{ number_format($totalCases ?? 0) }}</div>
          <div class="metric-label">Cases with Trademarks</div>
        </div>

        <div class="metric-card">
          <div class="metric-icon">
            <i class="fas fa-globe text-success"></i>
          </div>
          <div class="metric-value">{{ $trademarksByCountry->count() ?? 0 }}</div>
          <div class="metric-label">Countries Represented</div>
        </div>

        <div class="metric-card">
          <div class="metric-icon">
            <i class="fas fa-clock text-warning"></i>
          </div>
          <div class="metric-value">{{ $recentTrademarks->count() ?? 0 }}</div>
          <div class="metric-label">Recent Additions</div>
        </div>
      </div>

      <!-- Trademarks by Country -->
      <div class="data-card">
        <h3>
          <i class="fas fa-globe-americas mr-2"></i>
          Trademarks by Country (Top 10)
        </h3>
        @if($trademarksByCountry && $trademarksByCountry->count() > 0)
          <div class="table-responsive">
            <table class="table-modern">
              <thead>
                <tr>
                  <th>Country</th>
                  <th>Number of Trademarks</th>
                  <th>Percentage</th>
                </tr>
              </thead>
              <tbody>
                @php
                  $totalForPercentage = $trademarksByCountry->sum('count');
                @endphp
                @foreach($trademarksByCountry as $country)
                  <tr>
                    <td>
                      <strong>{{ $country->country_name ?? 'Unknown' }}</strong>
                    </td>
                    <td>
                      <span class="badge badge-modern badge-primary">{{ $country->count }}</span>
                    </td>
                    <td>
                      <div class="progress" style="height: 25px;">
                        <div class="progress-bar bg-gradient-primary" 
                             role="progressbar" 
                             style="width: {{ ($country->count / $totalForPercentage) * 100 }}%"
                             aria-valuenow="{{ ($country->count / $totalForPercentage) * 100 }}" 
                             aria-valuemin="0" 
                             aria-valuemax="100">
                          {{ number_format(($country->count / $totalForPercentage) * 100, 1) }}%
                        </div>
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="text-center py-5">
            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
            <p class="text-muted">No country data available</p>
          </div>
        @endif
      </div>

      <!-- Recent Trademarks -->
      <div class="data-card">
        <h3>
          <i class="fas fa-clock mr-2"></i>
          Recent Linked Trademarks
        </h3>
        @if($recentTrademarks && $recentTrademarks->count() > 0)
          <div class="table-responsive">
            <table class="table-modern">
              <thead>
                <tr>
                  <th>AIPTREF</th>
                  <th>Trademark Name</th>
                  <th>Related Case</th>
                  <th>Linked Date</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @foreach($recentTrademarks as $trademark)
                  <tr>
                    <td>
                      <span class="badge badge-modern badge-primary">{{ $trademark->aiptref ?? 'N/A' }}</span>
                    </td>
                    <td>
                      <strong>{{ $trademark->trademark_name ?? 'N/A' }}</strong>
                    </td>
                    <td>
                      @if($trademark->case_title)
                        <span class="badge badge-modern badge-info">{{ $trademark->case_title }}</span>
                      @else
                        <span class="text-muted">N/A</span>
                      @endif
                    </td>
                    <td>
                      {{ $trademark->created_at ? \Carbon\Carbon::parse($trademark->created_at)->format('M d, Y') : 'N/A' }}
                    </td>
                    <td>
                      <a href="{{ route('trademarkstkts.show', $trademark->id) }}" 
                         class="btn btn-sm btn-info" 
                         target="_blank"
                         title="View Trademark">
                        <i class="fas fa-eye"></i> View
                      </a>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <div class="text-center py-5">
            <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
            <p class="text-muted">No recent trademarks found</p>
          </div>
        @endif
      </div>

      <!-- Quick Actions -->
      <div class="data-card">
        <h3>
          <i class="fas fa-bolt mr-2"></i>
          Quick Actions
        </h3>
        <div class="row">
          <div class="col-md-3 mb-3">
            <a href="{{ route('tmw.tm.index') }}" class="btn btn-primary btn-block btn-lg">
              <i class="fas fa-search mr-2"></i>Search Trademarks
            </a>
          </div>
          <div class="col-md-3 mb-3">
            <a href="{{ route('litigation.cases.index') }}" class="btn btn-info btn-block btn-lg">
              <i class="fas fa-folder-open mr-2"></i>View Cases
            </a>
          </div>
          <div class="col-md-3 mb-3">
            <a href="{{ route('litigation.reports.statistics') }}" class="btn btn-success btn-block btn-lg">
              <i class="fas fa-chart-bar mr-2"></i>Statistics Dashboard
            </a>
          </div>
          <div class="col-md-3 mb-3">
            <a href="{{ route('tmw.index') }}" class="btn btn-warning btn-block btn-lg">
              <i class="fas fa-home mr-2"></i>TeamWatch Home
            </a>
          </div>
        </div>
      </div>

    </div>
  </div>
  <!-- /.content-wrapper -->

  @include('litigation::layouts.footer')
</div>
<!-- ./wrapper -->

@include('litigation::layouts.footerscript')
</body>
</html>

