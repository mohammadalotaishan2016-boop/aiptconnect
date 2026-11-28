<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trademarks Dashboard</title>

  <!-- Google Font: Source Sans Pro -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
  <!-- Font Awesome -->
  <link rel="stylesheet" href="../../plugins/fontawesome-free/css/all.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="../../dist/css/adminlte.min.css">
 
</head>
<body class="hold-transition sidebar-mini">
<!-- Site wrapper -->
<div class="wrapper">
  <!-- Navbar -->
  @include('layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="../../index3.html" class="brand-link">
      <img src="../../dist/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
      <span class="brand-text font-weight-light">Trademarks Dashboard</span>
    </a>

    <!-- Sidebar -->
    @include('layouts.sidebar')
    <!-- /.sidebar -->
  </aside>


  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1><i class="fas fa-trademark"></i> Trademarks Dashboard</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('trademarkstkts.index') }}">Trademarks</a></li>
              <li class="breadcrumb-item active">Dashboard</li>
            </ol>
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>

    <!-- Loading Indicator -->
    <div id="dashboard-loading" class="text-center p-4" style="display: none;">
      <div class="spinner-border text-primary" role="status">
        <span class="sr-only">Loading...</span>
      </div>
      <p class="mt-2">Loading dashboard data...</p>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Navigation Menu -->
        <div class="row mb-4">
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title"><i class="fas fa-bars"></i> Quick Navigation</h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool btn-sm" onclick="refreshDashboard()" title="Refresh Dashboard">
                    <i class="fas fa-sync-alt"></i>
                  </button>
                  <button type="button" class="btn btn-tool btn-sm" onclick="exportDashboard()" title="Export Data">
                    <i class="fas fa-download"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="row">
                  <div class="col-md-2 mb-2">
                    <a href="{{ route('trademarkstkts.index') }}" class="btn btn-primary btn-block">
                      <i class="fas fa-list"></i> All Tickets
                    </a>
                  </div>
                  <div class="col-md-2 mb-2">
                    <a href="{{ route('trademarkstkts.create') }}" class="btn btn-success btn-block">
                      <i class="fas fa-plus"></i> New Ticket
                    </a>
                  </div>
                  <div class="col-md-2 mb-2">
                    <a href="{{ route('clients.index') }}" class="btn btn-info btn-block">
                      <i class="fas fa-users"></i> Clients
                    </a>
                  </div>
                  <div class="col-md-2 mb-2">
                    <a href="{{ route('procedures.index') }}" class="btn btn-warning btn-block">
                      <i class="fas fa-cogs"></i> Procedures
                    </a>
                  </div>
                  <div class="col-md-2 mb-2">
                    <a href="{{ route('trademarkstkts.index') }}" class="btn btn-secondary btn-block">
                      <i class="fas fa-globe"></i> View All
                    </a>
                  </div>
                  <div class="col-md-2 mb-2">
                    <a href="{{ route('trademarkstkts.report') }}" class="btn btn-dark btn-block">
                      <i class="fas fa-chart-bar"></i> Reports
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Debug Information -->
        @if(config('app.debug'))
        <div class="row mb-4">
          <div class="col-12">
            <div class="alert alert-info">
              <strong>Debug Info:</strong>
              Total: {{ $totalTickets ?? 'NULL' }}, 
              Active: {{ $activeTickets ?? 'NULL' }}, 
              Updated: {{ $updatedTickets ?? 'NULL' }}, 
              Deleted: {{ $deletedTickets ?? 'NULL' }}
              <br>
              Country Data: {{ $countryBreakdown ? count($countryBreakdown) : 'NULL' }} items,
              Procedure Data: {{ $procedureBreakdown ? count($procedureBreakdown) : 'NULL' }} items
              <br>
              Country Summary: {{ $countrySummary ? count($countrySummary) : 'NULL' }} items
              @if($countrySummary && count($countrySummary) > 0)
                <br>First Country: {{ get_class($countrySummary->first()) }} - {{ $countrySummary->first()->country_name ?? 'NO NAME' }}
              @endif
              <br>
              Recent Activities: {{ $recentTickets ? count($recentTickets) : 'NULL' }} items
              @if($recentTickets && count($recentTickets) > 0)
                <br>First Activity: {{ get_class($recentTickets->first()) }} - {{ $recentTickets->first()->activity_type ?? 'NO TYPE' }} on {{ $recentTickets->first()->trademark_name ?? 'NO NAME' }}
              @endif
            </div>
          </div>
        </div>
        @endif

        <!-- Raw Data Debug (Remove in production) -->
        @if(config('app.debug'))
        <div class="row mb-4">
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">Raw Data Debug</h3>
              </div>
              <div class="card-body">
                <h5>Recent Activities ({{ $recentTickets ? count($recentTickets) : 'NULL' }}):</h5>
                <pre>{{ print_r($recentTickets ? $recentTickets->toArray() : 'NULL', true) }}</pre>
                
                <h5>Country Summary ({{ $countrySummary ? count($countrySummary) : 'NULL' }}):</h5>
                <pre>{{ print_r($countrySummary ? $countrySummary->toArray() : 'NULL', true) }}</pre>
              </div>
            </div>
          </div>
        </div>
        @endif

        <!-- Statistics Cards Row -->
        <div class="row mb-4">
          <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
              <div class="inner">
                <h3>{{ $totalTickets ?? 0 }}</h3>
                <p>Total Trademark Tickets</p>
              </div>
              <div class="icon">
                <i class="fas fa-trademark"></i>
              </div>
              <a href="{{ route('trademarkstkts.index') }}" class="small-box-footer">
                View All Tickets <i class="fas fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3>{{ $activeTickets ?? 0 }}</h3>
                <p>Active Tickets</p>
              </div>
              <div class="icon">
                <i class="fas fa-check-circle"></i>
              </div>
              <a href="{{ route('trademarkstkts.index') }}?status=active" class="small-box-footer">
                View Active <i class="fas fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
              <div class="inner">
                <h3>{{ $updatedTickets ?? 0 }}</h3>
                <p>Updated Tickets</p>
              </div>
              <div class="icon">
                <i class="fas fa-edit"></i>
              </div>
              <a href="{{ route('trademarkstkts.index') }}?status=updated" class="small-box-footer">
                View Updated <i class="fas fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>
          
          <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
              <div class="inner">
                <h3>{{ $deletedTickets ?? 0 }}</h3>
                <p>Deleted Tickets</p>
              </div>
              <div class="icon">
                <i class="fas fa-trash"></i>
              </div>
              <a href="{{ route('trademarkstkts.index') }}?status=deleted" class="small-box-footer">
                View Deleted <i class="fas fa-arrow-circle-right"></i>
              </a>
            </div>
          </div>
        </div>

        <div class="row">
          <div class="col-md-6">
            <!-- COUNTRY BREAKDOWN PIE CHART -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Tickets by Country</h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="countryPieChart" style="min-height: 300px; height: 300px; max-height: 300px; max-width: 100%;"></canvas>
                </div>
              </div>
            </div>

            <!-- PROCEDURE BREAKDOWN PIE CHART -->
            <div class="card card-success">
              <div class="card-header">
                <h3 class="card-title">Tickets by Procedure</h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="procedurePieChart" style="min-height: 300px; height: 300px; max-height: 300px; max-width: 100%;"></canvas>
                </div>
              </div>
            </div>

          </div>
          <!-- /.col (LEFT) -->
          <div class="col-md-6">
            <!-- MONTHLY TRENDS LINE CHART -->
            <div class="card card-info">
              <div class="card-header">
                <h3 class="card-title">Monthly Ticket Trends</h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="monthlyTrendsChart" style="min-height: 300px; height: 300px; max-height: 300px; max-width: 100%;"></canvas>
                </div>
              </div>
            </div>

            <!-- USER ACTIVITY BAR CHART -->
            <div class="card card-warning">
              <div class="card-header">
                <h3 class="card-title">Top Users by Activity</h3>
                <div class="card-tools">
                  <button type="button" class="btn btn-tool" data-card-widget="collapse">
                    <i class="fas fa-minus"></i>
                  </button>
                  <button type="button" class="btn btn-tool" data-card-widget="remove">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </div>
              <div class="card-body">
                <div class="chart">
                  <canvas id="userActivityChart" style="min-height: 300px; height: 300px; max-height: 300px; max-width: 100%;"></canvas>
                </div>
              </div>
            </div>

          </div>
          <!-- /.col (RIGHT) -->
        </div>
        <!-- /.row -->

        <!-- Data Tables Row -->
        <div class="row">
          <div class="col-md-6">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-clock"></i> Recent Ticket Activity
                  <a href="{{ route('trademarkstkts.index') }}" class="btn btn-sm btn-primary float-right">
                    <i class="fas fa-external-link-alt"></i> View All
                  </a>
                </h3>
              </div>
              <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap">
                  <thead>
                    <tr>
                      <th>Ticket ID</th>
                      <th>Trademark Name</th>
                      <th>Country</th>
                      <th>Activity Type</th>
                      <th>Status</th>
                      <th>User</th>
                      <th>Date</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse($recentTickets ?? [] as $activity)
                    <tr>
                      <td>{{ $activity->ticket_id }}</td>
                      <td>{{ $activity->trademark_name ?? 'N/A' }}</td>
                      <td>{{ $activity->country_name ?? 'N/A' }}</td>
                      <td>
                        <span class="badge badge-info">{{ $activity->activity_type ?? 'Update' }}</span>
                      </td>
                      <td>
                        @if($activity->new_status)
                          <span class="badge badge-success">{{ $activity->new_status }}</span>
                        @else
                          <span class="badge badge-secondary">No Change</span>
                        @endif
                      </td>
                      <td>{{ $activity->user_name ?? 'N/A' }}</td>
                      <td>{{ $activity->activity_date ? \Carbon\Carbon::parse($activity->activity_date)->format('M d, Y H:i') : 'N/A' }}</td>
                      <td>
                        @if($activity->ticket_id)
                          <a href="{{ route('trademarkstkts.show', $activity->ticket_id) }}" class="btn btn-xs btn-info" title="View Ticket">
                            <i class="fas fa-eye"></i>
                          </a>
                        @else
                          <span class="text-muted" title="No ticket available">
                            <i class="fas fa-eye-slash"></i>
                          </span>
                        @endif
                        @if($activity->comment)
                          <button type="button" class="btn btn-xs btn-secondary" title="View Comment" onclick="showComment('{{ $activity->comment }}')">
                            <i class="fas fa-comment"></i>
                          </button>
                        @endif
                      </td>
                    </tr>
                    @empty
                    <tr>
                      <td colspan="8" class="text-center">No recent activities found</td>
                    </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <div class="col-md-6">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-globe"></i> Top Countries Summary
                  <a href="{{ route('trademarkstkts.index') }}" class="btn btn-sm btn-primary float-right">
                    <i class="fas fa-external-link-alt"></i> View All
                  </a>
                </h3>
              </div>
              <div class="card-body table-responsive p-0">
                <table class="table table-hover text-nowrap">
                  <thead>
                    <tr>
                      <th>Country</th>
                      <th>Tickets</th>
                      <th>Percentage</th>
                      <th>Action</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse($countrySummary ?? [] as $country)
                    <tr>
                      <td>{{ $country->country_name }}</td>
                      <td>{{ $country->ticket_count }}</td>
                      <td>{{ number_format($country->percentage, 1) }}%</td>
                      <td>
                        <a href="{{ route('trademarkstkts.index') }}?country={{ urlencode($country->country_name) }}" class="btn btn-xs btn-info">
                          <i class="fas fa-filter"></i>
                        </a>
                      </td>
                    </tr>
                    @empty
                    <tr>
                      <td colspan="4" class="text-center">No country data found</td>
                    </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>

      </div><!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>
  <!-- /.content-wrapper -->
  <footer class="main-footer">
    <div class="float-right d-none d-sm-block">
      <b>Version</b> 3.2.0
    </div>
    <strong>Copyright &copy; 2014-2021 <a href="https://adminlte.io">AdminLTE.io</a>.</strong> All rights reserved.
  </footer>

  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Add Content Here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

<!-- jQuery -->
<script src="../../plugins/jquery/jquery.min.js"></script>
<!-- Bootstrap 4 -->
<script src="../../plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<!-- ChartJS -->
<script src="../../plugins/chart.js/Chart.min.js"></script>
<!-- AdminLTE App -->
<script src="../../dist/js/adminlte.min.js"></script>
<!-- AdminLTE for demo purposes -->
<script src="../../dist/js/demo.js"></script>
<!-- Page specific script -->
<script>
  $(function () {
    // Initialize charts with empty data first
    let countryPieChart, procedurePieChart, monthlyTrendsChart, userActivityChart;

    // Function to create charts with data
    function createCharts(data) {
      // Country Pie Chart
      const countryData = {
        labels: data.country.labels,
        datasets: [{
          data: data.country.data,
          backgroundColor: ['#f56954', '#00a65a', '#f39c12', '#00c0ef', '#3c8dbc', '#d2d6de', '#6f42c1', '#fd7e14', '#20c997', '#e83e8c'],
          borderWidth: 2
        }]
      };

      // Procedure Pie Chart
      const procedureData = {
        labels: data.procedure.labels,
        datasets: [{
          data: data.procedure.data,
          backgroundColor: ['#f56954', '#00a65a', '#f39c12', '#00c0ef', '#3c8dbc', '#d2d6de', '#6f42c1', '#fd7e14', '#20c997', '#e83e8c'],
          borderWidth: 2
        }]
      };

      // Monthly Trends Line Chart
      const monthlyData = {
        labels: data.monthly.labels,
        datasets: [{
          label: 'Tickets Created',
          data: data.monthly.created,
          borderColor: '#3c8dbc',
          backgroundColor: 'rgba(60, 141, 188, 0.1)',
          fill: true
        }, {
          label: 'Tickets Updated',
          data: data.monthly.updated,
          borderColor: '#00a65a',
          backgroundColor: 'rgba(0, 166, 90, 0.1)',
          fill: true
        }]
      };

      // User Activity Bar Chart
      const userActivityData = {
        labels: data.users.labels,
        datasets: [{
          label: 'Tickets Created',
          data: data.users.created,
          backgroundColor: '#3c8dbc'
        }, {
          label: 'History Updates',
          data: data.users.updated,
          backgroundColor: '#00a65a'
        }]
      };

      // Create Country Pie Chart
      countryPieChart = new Chart(document.getElementById('countryPieChart'), {
        type: 'pie',
        data: countryData,
        options: {
          maintainAspectRatio: false,
          responsive: true,
          plugins: {
            legend: {
              position: 'bottom'
            },
            tooltip: {
              callbacks: {
                label: function(context) {
                  const label = context.label || '';
                  const value = context.parsed;
                  const percentage = data.country.percentages[context.dataIndex];
                  return `${label}: ${value} (${percentage}%)`;
                }
              }
            }
          }
        }
      });

      // Create Procedure Pie Chart
      procedurePieChart = new Chart(document.getElementById('procedurePieChart'), {
        type: 'pie',
        data: procedureData,
        options: {
          maintainAspectRatio: false,
          responsive: true,
          plugins: {
            legend: {
              position: 'bottom'
            },
            tooltip: {
              callbacks: {
                label: function(context) {
                  const label = context.label || '';
                  const value = context.parsed;
                  const percentage = data.procedure.percentages[context.dataIndex];
                  return `${label}: ${value} (${percentage}%)`;
                }
              }
            }
          }
        }
      });

      // Create Monthly Trends Line Chart
      monthlyTrendsChart = new Chart(document.getElementById('monthlyTrendsChart'), {
        type: 'line',
        data: monthlyData,
        options: {
          maintainAspectRatio: false,
          responsive: true,
          scales: {
            y: {
              beginAtZero: true
            }
          },
          plugins: {
            legend: {
              position: 'top'
            }
          }
        }
      });

      // Create User Activity Bar Chart
      userActivityChart = new Chart(document.getElementById('userActivityChart'), {
        type: 'bar',
        data: userActivityData,
        options: {
          maintainAspectRatio: false,
          responsive: true,
          scales: {
            y: {
              beginAtZero: true
            }
          },
          plugins: {
            legend: {
              position: 'top'
            }
          }
        }
      });
    }

    // Fetch data from the controller
    function fetchChartData() {
      $.ajax({
        url: '{{ route("trademarks.chartData") }}',
        method: 'GET',
        success: function(data) {
          createCharts(data);
          $('#dashboard-loading').hide();
        },
        error: function(xhr, status, error) {
          console.error('Error fetching chart data:', error);
          // Show error message to user
          alert('Error loading dashboard data. Please refresh the page.');
        }
      });
    }

    // Initialize dashboard with loading indicator
    $('#dashboard-loading').show();
    fetchChartData();

    // Refresh dashboard function
    window.refreshDashboard = function() {
      // Show loading indicator
      $('.card-tools .btn-sync-alt').addClass('fa-spin');
      
      // Refresh chart data
      fetchChartData();
      
      // Refresh page data after a short delay
      setTimeout(function() {
        location.reload();
      }, 1000);
    };

    // Export dashboard function
    window.exportDashboard = function() {
      // Create export data
      const exportData = {
        timestamp: new Date().toISOString(),
        totalTickets: {{ $totalTickets ?? 0 }},
        activeTickets: {{ $activeTickets ?? 0 }},
        updatedTickets: {{ $updatedTickets ?? 0 }},
        deletedTickets: {{ $deletedTickets ?? 0 }}
      };

      // Convert to JSON and download
      const dataStr = JSON.stringify(exportData, null, 2);
      const dataBlob = new Blob([dataStr], {type: 'application/json'});
      const url = URL.createObjectURL(dataBlob);
      const link = document.createElement('a');
      link.href = url;
      link.download = 'trademarks-dashboard-' + new Date().toISOString().split('T')[0] + '.json';
      link.click();
      URL.revokeObjectURL(url);
    };

    // Show comment function
    window.showComment = function(comment) {
      alert('Comment: ' + comment);
    };
  });
</script>
</body>
</html>

