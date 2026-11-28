<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>TeamWatch Dashboard</title>

  @include('teamwatch::layouts.headerscript')  
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('teamwatch::layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('teamwatch::layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">TeamWatch Dashboard</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Dashboard</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Statistics Cards -->
        <div class="row">
          <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
              <div class="inner">
                <h3 id="totalDrafts">0</h3>
                <p>Total Drafts</p>
              </div>
              <div class="icon">
                <i class="fas fa-file-alt"></i>
              </div>
              <a href="{{ route('tmw.drafts.index') }}" class="small-box-footer">
                More info <i class="fas fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3 id="completedDrafts">0</h3>
                <p>Completed</p>
              </div>
              <div class="icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <a href="{{ route('tmw.drafts.index') }}?type=completed" class="small-box-footer">
                More info <i class="fas fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
              <div class="inner">
                <h3 id="pendingDrafts">0</h3>
                <p>Pending</p>
              </div>
              <div class="icon">
                <i class="fas fa-clock"></i>
              </div>
              <a href="{{ route('tmw.drafts.index') }}?type=created" class="small-box-footer">
                More info <i class="fas fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
              <div class="inner">
                <h3 id="rejectedDrafts">0</h3>
                <p>Rejected</p>
              </div>
              <div class="icon">
                <i class="fas fa-times-circle"></i>
              </div>
              <a href="{{ route('tmw.drafts.index') }}?type=rejected" class="small-box-footer">
                More info <i class="fas fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>
        </div>

        <!-- Charts Row -->
        <div class="row">
          <div class="col-md-6">
            <!-- Draft Status Chart -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-chart-pie mr-1"></i>
                  Draft Status Distribution
                </h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <canvas id="statusChart" style="min-height: 300px; height: 300px; max-height: 300px; max-width: 100%;"></canvas>
              </div>
            </div>
          </div>

          <div class="col-md-6">
            <!-- Monthly Trends Chart -->
            <div class="card card-success">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-chart-line mr-1"></i>
                  Monthly Draft Trends
                </h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <canvas id="trendsChart" style="min-height: 300px; height: 300px; max-height: 300px; max-width: 100%;"></canvas>
              </div>
            </div>
          </div>
        </div>

        <!-- Recent Activity -->
        <div class="row">
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-history mr-1"></i>
                  Recent Activity
                </h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="table-responsive">
                  <table class="table table-striped">
                    <thead>
                      <tr>
                        <th>Draft ID</th>
                        <th>Status</th>
                        <th>Client</th>
                        <th>Assigned To</th>
                        <th>Last Updated</th>
                        <th>Actions</th>
                      </tr>
                    </thead>
                    <tbody id="recentActivity">
                      <!-- Data will be loaded via AJAX -->
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="row">
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-bolt mr-1"></i>
                  Quick Actions
                </h3>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-md-3">
                    <a href="{{ route('tmw.drafts.create') }}" class="btn btn-primary btn-block">
                      <i class="fas fa-plus mr-2"></i>
                      Create New Draft
                    </a>
                  </div>
                  <div class="col-md-3">
                    <a href="{{ route('tmw.drafts.index') }}" class="btn btn-info btn-block">
                      <i class="fas fa-list mr-2"></i>
                      View All Drafts
                    </a>
                  </div>
                  <div class="col-md-3">
                    <a href="{{ route('tmw.trademark.search') }}" class="btn btn-success btn-block">
                      <i class="fas fa-search mr-2"></i>
                      Search Trademarks
                    </a>
                  </div>
                  <div class="col-md-3">
                    <a href="{{ route('tmw.drafts.exportOftFile') }}" class="btn btn-warning btn-block">
                      <i class="fas fa-download mr-2"></i>
                      Export Reports
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

  @include('teamwatch::layouts.footer')
</div>

@include('teamwatch::layouts.footerscript')

<script>
$(document).ready(function() {
    // Load dashboard statistics
    loadDashboardStats();
    
    // Initialize charts
    initializeCharts();
    
    // Load recent activity
    loadRecentActivity();
});

function loadDashboardStats() {
    // This would typically make an AJAX call to get real data
    // For now, we'll use placeholder data
    $('#totalDrafts').text('{{ $totalDrafts ?? 0 }}');
    $('#completedDrafts').text('{{ $completedDrafts ?? 0 }}');
    $('#pendingDrafts').text('{{ $pendingDrafts ?? 0 }}');
    $('#rejectedDrafts').text('{{ $rejectedDrafts ?? 0 }}');
}

function initializeCharts() {
    // Status Distribution Chart
    var statusCtx = document.getElementById('statusChart').getContext('2d');
    var statusChart = new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: ['Created', 'Assigned', 'Rejected', 'Sent to Client', 'Client Responded', 'Sent to Litigation'],
            datasets: [{
                data: [{{ isset($statusData) ? implode(',', array_values($statusData)) : '12,8,3,5,2,1' }}],
                backgroundColor: [
                    '#007bff',
                    '#28a745',
                    '#dc3545',
                    '#ffc107',
                    '#17a2b8',
                    '#6f42c1'
                ],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            legend: {
                position: 'bottom'
            }
        }
    });

    // Monthly Trends Chart
    var trendsCtx = document.getElementById('trendsChart').getContext('2d');
    var trendsChart = new Chart(trendsCtx, {
        type: 'line',
        data: {
            labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
            datasets: [{
                label: 'Drafts Created',
                data: [{{ isset($monthlyData) ? implode(',', array_values($monthlyData)) : '12,19,3,5,2,3' }}],
                borderColor: '#28a745',
                backgroundColor: 'rgba(40, 167, 69, 0.1)',
                tension: 0.4,
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
}

function loadRecentActivity() {
    // This would typically make an AJAX call to get real data
    // For now, we'll use placeholder data
    var recentActivity = `
        <tr>
            <td>#TMW001</td>
            <td><span class="badge badge-primary">Created</span></td>
            <td>ABC Company</td>
            <td>John Doe</td>
            <td>2 hours ago</td>
            <td>
                <a href="#" class="btn btn-sm btn-info">
                    <i class="fas fa-eye"></i>
                </a>
            </td>
        </tr>
        <tr>
            <td>#TMW002</td>
            <td><span class="badge badge-success">Completed</span></td>
            <td>XYZ Corp</td>
            <td>Jane Smith</td>
            <td>1 day ago</td>
            <td>
                <a href="#" class="btn btn-sm btn-info">
                    <i class="fas fa-eye"></i>
                </a>
            </td>
        </tr>
    `;
    $('#recentActivity').html(recentActivity);
}
</script>

</body>
</html>

