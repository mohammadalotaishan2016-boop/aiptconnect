<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Trademarks Dashboard - {{ config('app.name') }}</title>

  @include('layouts.headerscript')
  
  <style>
    .dashboard-card {
      border-radius: 10px;
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .dashboard-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 16px rgba(0,0,0,0.2);
    }
    
    .stat-card {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      border-radius: 15px;
      padding: 20px;
      margin-bottom: 20px;
    }
    
    .stat-number {
      font-size: 2.5rem;
      font-weight: bold;
      margin: 10px 0;
    }
    
    .stat-label {
      font-size: 0.9rem;
      opacity: 0.9;
    }
    
    .chart-container {
      background: white;
      border-radius: 10px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('layouts.navbar')

  <!-- TradeMarks Module Sidebar -->
  @include('trademarks::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Content Header -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1><i class="fas fa-tachometer-alt"></i> Trademarks Dashboard</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
              <li class="breadcrumb-item active">Trademarks Dashboard</li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Statistics Cards Row -->
        <div class="row">
          <!-- Total Trademarks -->
          <div class="col-lg-3 col-md-6">
            <div class="stat-card">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <div class="stat-label">Total Trademarks</div>
                  <div class="stat-number">{{ $totalTickets ?? 0 }}</div>
                </div>
                <div>
                  <i class="fas fa-trademark fa-3x" style="opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>

          <!-- Active Trademarks -->
          <div class="col-lg-3 col-md-6">
            <div class="stat-card" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <div class="stat-label">Active Trademarks</div>
                  <div class="stat-number">{{ $activeTickets ?? 0 }}</div>
                </div>
                <div>
                  <i class="fas fa-check-circle fa-3x" style="opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>

          <!-- Pending Renewals -->
          <div class="col-lg-3 col-md-6">
            <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <div class="stat-label">Pending Renewals</div>
                  <div class="stat-number">{{ $pendingRenewals ?? 0 }}</div>
                </div>
                <div>
                  <i class="fas fa-sync-alt fa-3x" style="opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>

          <!-- This Month -->
          <div class="col-lg-3 col-md-6">
            <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <div class="stat-label">This Month</div>
                  <div class="stat-number">{{ $thisMonthTickets ?? 0 }}</div>
                </div>
                <div>
                  <i class="fas fa-calendar-alt fa-3x" style="opacity: 0.3;"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Charts Row -->
        <div class="row">
          <!-- Trademarks by Country -->
          <div class="col-lg-6">
            <div class="chart-container">
              <h4 class="mb-3"><i class="fas fa-globe"></i> Trademarks by Country</h4>
              <canvas id="countryChart" height="250"></canvas>
            </div>
          </div>

          <!-- Trademarks by Status -->
          <div class="col-lg-6">
            <div class="chart-container">
              <h4 class="mb-3"><i class="fas fa-flag"></i> Trademarks by Status</h4>
              <canvas id="statusChart" height="250"></canvas>
            </div>
          </div>
        </div>

        <br>

        <!-- Recent Activity & Quick Actions -->
        <div class="row">
          <!-- Recent Trademarks -->
          <div class="col-lg-8">
            <div class="card dashboard-card">
              <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                <h3 class="card-title"><i class="fas fa-history"></i> Recent Trademarks</h3>
              </div>
              <div class="card-body p-0">
                <table class="table table-hover mb-0">
                  <thead>
                    <tr>
                      <th>Reference</th>
                      <th>Trademark Name</th>
                      <th>Country</th>
                      <th>Status</th>
                      <th>Date</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse($recentTickets ?? [] as $ticket)
                    <tr>
                      <td><strong>{{ $ticket->aiptref ?? 'N/A' }}</strong></td>
                      <td>{{ $ticket->trademark_name ?? 'N/A' }}</td>
                      <td>{{ $ticket->country_name ?? 'N/A' }}</td>
                      <td>
                        <span class="badge" style="background-color: {{ $ticket->color ?? '#6c757d' }};">
                          {{ $ticket->_methode_name ?? 'N/A' }}
                        </span>
                      </td>
                      <td>
                        @if(isset($ticket->created_at))
                          {{ \Carbon\Carbon::parse($ticket->created_at)->format('M d, Y') }}
                        @else
                          N/A
                        @endif
                      </td>
                    </tr>
                    @empty
                    <tr>
                      <td colspan="5" class="text-center text-muted py-4">No recent trademarks</td>
                    </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
              <div class="card-footer text-center">
                <a href="{{ route('trademarkstkts.index') }}" class="btn btn-primary">
                  <i class="fas fa-list"></i> View Trademarks
                </a>
              </div>
            </div>
          </div>

          <!-- Quick Actions -->
          <div class="col-lg-4">
            <div class="card dashboard-card">
              <div class="card-header bg-info">
                <h3 class="card-title"><i class="fas fa-bolt"></i> Quick Actions</h3>
              </div>
              <div class="card-body">
                <a href="{{ route('trademarkstkts.create') }}" class="btn btn-success btn-block mb-3">
                  <i class="fas fa-plus"></i> Add New Trademark
                </a>
                <a href="{{ route('trademarkstkts.renewals') }}" class="btn btn-warning btn-block mb-3">
                  <i class="fas fa-sync-alt"></i> Manage Renewals
                </a>
                <a href="{{ route('trademarkstkts.report') }}" class="btn btn-info btn-block mb-3">
                  <i class="fas fa-search"></i> Advanced Search
                </a>
                <a href="{{ route('trademarks.applicants.create') }}" class="btn btn-primary btn-block mb-3">
                  <i class="fas fa-user-plus"></i> Add Applicant
                </a>
                <a href="{{ route('associates.create') }}" class="btn btn-secondary btn-block mb-3">
                  <i class="fas fa-user-friends"></i> Add Associate
                </a>
                <a href="{{ route('nice-classification.search') }}" class="btn btn-dark btn-block">
                  <i class="fas fa-search"></i> Nice Classification
                </a>
              </div>
            </div>

            <!-- Upcoming Renewals Alert -->
            @if(($pendingRenewals ?? 0) > 0)
            <div class="alert alert-warning">
              <h5><i class="fas fa-exclamation-triangle"></i> Alert!</h5>
              <p>You have <strong>{{ $pendingRenewals }}</strong> trademarks pending renewal.</p>
              <a href="{{ route('trademarkstkts.renewals') }}" class="btn btn-sm btn-warning">
                View Renewals
              </a>
            </div>
            @endif
          </div>
        </div>

      </div>
    </section>
  </div>

  <!-- Footer -->
  @include('layouts.footer')

  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('layouts.footerscript')

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
$(document).ready(function() {
  // Hide preloader
  $('.preloader').fadeOut();

  // Trademarks by Country Chart
  @if(isset($countryData) && !empty($countryData))
  const countryCtx = document.getElementById('countryChart').getContext('2d');
  new Chart(countryCtx, {
    type: 'bar',
    data: {
      labels: {!! json_encode(array_keys($countryData)) !!},
      datasets: [{
        label: 'Trademarks',
        data: {!! json_encode(array_values($countryData)) !!},
        backgroundColor: 'rgba(102, 126, 234, 0.8)',
        borderColor: 'rgba(102, 126, 234, 1)',
        borderWidth: 1
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        y: {
          beginAtZero: true,
          ticks: {
            stepSize: 1
          }
        }
      }
    }
  });
  @endif

  // Trademarks by Status Chart
  @if(isset($statusData) && !empty($statusData))
  const statusCtx = document.getElementById('statusChart').getContext('2d');
  new Chart(statusCtx, {
    type: 'doughnut',
    data: {
      labels: {!! json_encode(array_keys($statusData)) !!},
      datasets: [{
        data: {!! json_encode(array_values($statusData)) !!},
        backgroundColor: [
          'rgba(102, 126, 234, 0.8)',
          'rgba(17, 153, 142, 0.8)',
          'rgba(240, 147, 251, 0.8)',
          'rgba(79, 172, 254, 0.8)',
          'rgba(255, 159, 64, 0.8)',
          'rgba(75, 192, 192, 0.8)'
        ],
        borderWidth: 2
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false
    }
  });
  @endif
});
</script>

</body>
</html>

