@if(auth()->user()->role_id == 14)
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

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
  @include('litigation::layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  <aside class="main-sidebar sidebar-dark-primary elevation-4">
    <!-- Brand Logo -->
    <a href="../../index3.html" class="brand-link">
      <img src="../../dist/img/AdminLTELogo.png" alt="AdminLTE Logo" class="brand-image img-circle elevation-3" style="opacity: .8">
      <span class="brand-text font-weight-light">AdminLTE 3</span>
    </a>

    <!-- Sidebar -->
    @include('litigation::layouts.sidebar')
    <!-- /.sidebar -->
  </aside>


  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1>Chart S</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Charts</li>
            </ol>
          </div>
        </div>
      </div><!-- /.container-fluid -->
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-md-6">
            <!-- AREA CHART -->
            <div class="card card-primary">
              <div class="card-header">
                <h3 class="card-title">Area Chart</h3>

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
                  <canvas id="areaChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

            <!-- DONUT CHART -->
            <div class="card card-danger">
              <div class="card-header">
                <h3 class="card-title">Donut Chart</h3>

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
                <canvas id="donutChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

            <!-- PIE CHART -->
            <div class="card card-danger">
              <div class="card-header">
                <h3 class="card-title">Pie Chart</h3>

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
                <canvas id="pieChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

          </div>
          <!-- /.col (LEFT) -->
          <div class="col-md-6">
            <!-- LINE CHART -->
            <div class="card card-info">
              <div class="card-header">
                <h3 class="card-title">Line Chart</h3>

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
                  <canvas id="lineChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

            <!-- BAR CHART -->
            <div class="card card-success">
              <div class="card-header">
                <h3 class="card-title">Bar Chart</h3>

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
                  <canvas id="barChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

            <!-- STACKED BAR CHART -->
            <div class="card card-success">
              <div class="card-header">
                <h3 class="card-title">Stacked Bar Chart</h3>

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
                  <canvas id="stackedBarChart" style="min-height: 250px; height: 250px; max-height: 250px; max-width: 100%;"></canvas>
                </div>
              </div>
              <!-- /.card-body -->
            </div>
            <!-- /.card -->

          </div>
          <!-- /.col (RIGHT) -->
        </div>
        <!-- /.row -->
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
    /* ChartJS
     * -------
     * Here we will create a few charts using ChartJS
     */

    //--------------
    //- AREA CHART -
    //--------------

    // Get context with jQuery - using jQuery's .get() method.
    var areaChartCanvas = $('#areaChart').get(0).getContext('2d')

    var areaChartData = {
      labels  : ['January', 'February', 'March', 'April', 'May', 'June', 'July'],
      datasets: [
        {
          label               : 'Digital Goods',
          backgroundColor     : 'rgba(60,141,188,0.9)',
          borderColor         : 'rgba(60,141,188,0.8)',
          pointRadius          : false,
          pointColor          : '#3b8bba',
          pointStrokeColor    : 'rgba(60,141,188,1)',
          pointHighlightFill  : '#fff',
          pointHighlightStroke: 'rgba(60,141,188,1)',
          data                : [28, 48, 40, 19, 86, 27, 90]
        },
        {
          label               : 'Electronics',
          backgroundColor     : 'rgba(210, 214, 222, 1)',
          borderColor         : 'rgba(210, 214, 222, 1)',
          pointRadius         : false,
          pointColor          : 'rgba(210, 214, 222, 1)',
          pointStrokeColor    : '#c1c7d1',
          pointHighlightFill  : '#fff',
          pointHighlightStroke: 'rgba(220,220,220,1)',
          data                : [65, 59, 80, 81, 56, 55, 40]
        },
      ]
    }

    var areaChartOptions = {
      maintainAspectRatio : false,
      responsive : true,
      legend: {
        display: false
      },
      scales: {
        xAxes: [{
          gridLines : {
            display : false,
          }
        }],
        yAxes: [{
          gridLines : {
            display : false,
          }
        }]
      }
    }

    // This will get the first returned node in the jQuery collection.
    new Chart(areaChartCanvas, {
      type: 'line',
      data: areaChartData,
      options: areaChartOptions
    })

    //-------------
    //- LINE CHART -
    //--------------
    var lineChartCanvas = $('#lineChart').get(0).getContext('2d')
    var lineChartOptions = $.extend(true, {}, areaChartOptions)
    var lineChartData = $.extend(true, {}, areaChartData)
    lineChartData.datasets[0].fill = false;
    lineChartData.datasets[1].fill = false;
    lineChartOptions.datasetFill = false

    var lineChart = new Chart(lineChartCanvas, {
      type: 'line',
      data: lineChartData,
      options: lineChartOptions
    })

    //-------------
    //- DONUT CHART -
    //-------------
    // Get context with jQuery - using jQuery's .get() method.
    var donutChartCanvas = $('#donutChart').get(0).getContext('2d')
    var donutData        = {
      labels: [
          'Chrome',
          'IE',
          'FireFox',
          'Safari',
          'Opera',
          'Navigator',
      ],
      datasets: [
        {
          data: [700,500,400,600,300,100],
          backgroundColor : ['#f56954', '#00a65a', '#f39c12', '#00c0ef', '#3c8dbc', '#d2d6de'],
        }
      ]
    }
    var donutOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }
    //Create pie or douhnut chart
    // You can switch between pie and douhnut using the method below.
    new Chart(donutChartCanvas, {
      type: 'doughnut',
      data: donutData,
      options: donutOptions
    })

    //-------------
    //- PIE CHART -
    //-------------
    // Get context with jQuery - using jQuery's .get() method.
    var pieChartCanvas = $('#pieChart').get(0).getContext('2d')
    var pieData        = donutData;
    var pieOptions     = {
      maintainAspectRatio : false,
      responsive : true,
    }
    //Create pie or douhnut chart
    // You can switch between pie and douhnut using the method below.
    new Chart(pieChartCanvas, {
      type: 'pie',
      data: pieData,
      options: pieOptions
    })

    //-------------
    //- BAR CHART -
    //-------------
    var barChartCanvas = $('#barChart').get(0).getContext('2d')
    var barChartData = $.extend(true, {}, areaChartData)
    var temp0 = areaChartData.datasets[0]
    var temp1 = areaChartData.datasets[1]
    barChartData.datasets[0] = temp1
    barChartData.datasets[1] = temp0

    var barChartOptions = {
      responsive              : true,
      maintainAspectRatio     : false,
      datasetFill             : false
    }

    new Chart(barChartCanvas, {
      type: 'bar',
      data: barChartData,
      options: barChartOptions
    })

    //---------------------
    //- STACKED BAR CHART -
    //---------------------
    var stackedBarChartCanvas = $('#stackedBarChart').get(0).getContext('2d')
    var stackedBarChartData = $.extend(true, {}, barChartData)

    var stackedBarChartOptions = {
      responsive              : true,
      maintainAspectRatio     : false,
      scales: {
        xAxes: [{
          stacked: true,
        }],
        yAxes: [{
          stacked: true
        }]
      }
    }

    new Chart(stackedBarChartCanvas, {
      type: 'bar',
      data: stackedBarChartData,
      options: stackedBarChartOptions
    })
  })
</script>
</body>
</html>

@else

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('litigation::layouts.headerscript')
  
  <style>
    /* ===== MODERN LITIGATION DASHBOARD STYLES ===== */
    
    /* Page Header */
    .page-header-modern {
      background: linear-gradient(135deg, #2c3e50 0%, #34495e 50%, #5d6d7e 100%);
      color: white;
      padding: 2.5rem;
      border-radius: 15px;
      margin-bottom: 2rem;
      box-shadow: 0 8px 20px rgba(0,0,0,0.15);
      position: relative;
      overflow: hidden;
    }
    
    .page-header-modern::before {
      content: "";
      position: absolute;
      top: -100px;
      right: -100px;
      width: 300px;
      height: 300px;
      background: rgba(255,255,255,0.08);
      border-radius: 50%;
    }
    
    .page-header-modern h1 {
      color: white;
      margin: 0 0 0.5rem 0;
      font-size: 2.5rem;
      font-weight: 700;
      text-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    
    .page-header-modern p {
      margin: 0;
      opacity: 0.9;
      font-size: 1.1rem;
    }
    
    .breadcrumb-modern {
      background: transparent;
      padding: 0.75rem 0 0 0;
      margin: 0;
    }
    
    .breadcrumb-modern .breadcrumb-item {
      color: rgba(255,255,255,0.9);
    }
    
    .breadcrumb-modern .breadcrumb-item a {
      color: rgba(255,255,255,0.75);
      text-decoration: none;
      transition: all 0.3s ease;
    }
    
    .breadcrumb-modern .breadcrumb-item a:hover {
      color: white;
      text-decoration: underline;
    }
    
    .breadcrumb-modern .breadcrumb-item + .breadcrumb-item::before {
      color: rgba(255,255,255,0.5);
    }
    
    .breadcrumb-modern .breadcrumb-item.active {
      color: white;
    }

    /* Dashboard Hero Section */
    .dashboard-hero {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
      border-radius: 20px;
      color: #ffffff;
      padding: 2.5rem;
      margin-bottom: 2rem;
      position: relative;
      overflow: hidden;
      box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    }

    .dashboard-hero::after {
      content: "";
      position: absolute;
      top: -100px;
      right: -100px;
      width: 250px;
      height: 250px;
      background: rgba(255,255,255,0.12);
      border-radius: 50%;
    }

    .dashboard-hero::before {
      content: "";
      position: absolute;
      bottom: -50px;
      left: -50px;
      width: 150px;
      height: 150px;
      background: rgba(255,255,255,0.08);
      border-radius: 50%;
    }

    .dashboard-hero h2 {
      font-weight: 700;
      font-size: 2rem;
      margin-bottom: 0.5rem;
      text-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .dashboard-hero p {
      margin-bottom: 0;
      opacity: 0.95;
      font-size: 1.05rem;
    }

    .hero-actions .btn {
      border-radius: 30px;
      padding: 12px 28px;
      font-weight: 600;
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
      transition: all 0.3s ease;
      border: 2px solid rgba(255,255,255,0.3);
    }
    
    .hero-actions .btn:hover {
      transform: translateY(-3px);
      box-shadow: 0 6px 20px rgba(0,0,0,0.3);
      border-color: white;
    }

    /* Stat Pills */
    .stat-pill {
      background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
      border-radius: 18px;
      padding: 1.8rem;
      box-shadow: 0 5px 25px rgba(0,0,0,0.08);
      height: 100%;
      transition: all 0.3s ease;
      border: 1px solid rgba(0,0,0,0.04);
      position: relative;
      overflow: hidden;
    }

    .stat-pill::before {
      content: "";
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 4px;
      background: linear-gradient(90deg, #667eea, #764ba2);
    }

    .stat-pill:hover {
      transform: translateY(-5px);
      box-shadow: 0 10px 40px rgba(0,0,0,0.15);
    }

    .stat-pill .label {
      text-transform: uppercase;
      font-size: 11px;
      letter-spacing: 1.5px;
      color: #6c757d;
      font-weight: 600;
      margin-bottom: 0.5rem;
      display: block;
    }

    .stat-pill .value {
      display: block;
      font-size: 2.5rem;
      font-weight: 700;
      color: #2c3e50;
      margin: 0.5rem 0;
      line-height: 1;
      background: linear-gradient(135deg, #667eea, #764ba2);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }

    .stat-pill .desc {
      color: #6c757d;
      font-size: 0.875rem;
      margin-top: 0.5rem;
    }
    
    .stat-pill .desc i {
      color: #667eea;
    }

    /* Modern Card Styles */
    .card {
      border-radius: 15px;
      border: none;
      box-shadow: 0 3px 15px rgba(0,0,0,0.08);
      transition: all 0.3s ease;
      margin-bottom: 2rem;
    }
    
    .card:hover {
      box-shadow: 0 5px 25px rgba(0,0,0,0.12);
    }
    
    .card-header {
      border-radius: 15px 15px 0 0 !important;
      border-bottom: none;
      padding: 1.5rem;
      font-weight: 600;
    }
    
    .card-outline.card-primary {
      border: none;
      border-top: 4px solid #007bff;
    }
    
    .card-outline.card-primary .card-header {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      color: white;
    }
    
    .card-outline.card-info {
      border: none;
      border-top: 4px solid #17a2b8;
    }
    
    .card-outline.card-info .card-header {
      background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
      color: white;
    }
    
    .card-outline.card-warning {
      border: none;
      border-top: 4px solid #ffc107;
    }
    
    .card-outline.card-warning .card-header {
      background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
      color: white;
    }
    
    .card-outline.card-success {
      border: none;
      border-top: 4px solid #28a745;
    }
    
    .card-outline.card-success .card-header {
      background: linear-gradient(135deg, #0ba360 0%, #3cba92 100%);
      color: white;
    }
    
    .card-body {
      padding: 1.5rem;
    }

    /* Button Enhancements */
    .btn {
      border-radius: 10px;
      transition: all 0.3s ease;
      font-weight: 600;
      padding: 0.5rem 1.2rem;
      border: none;
    }
    
    .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    }
    
    .btn-sm {
      padding: 0.375rem 1rem;
      font-size: 0.875rem;
    }
    
    .btn-primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .btn-success {
      background: linear-gradient(135deg, #0ba360 0%, #3cba92 100%);
    }
    
    .btn-info {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }
    
    .btn-warning {
      background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }
    
    .btn-danger {
      background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
    }
    
    .btn-secondary {
      background: linear-gradient(135deg, #868f96 0%, #596164 100%);
    }
    
    .btn-outline-primary {
      border: 2px solid #667eea;
      color: #667eea;
      background: transparent;
    }
    
    .btn-outline-primary:hover {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }
    
    .btn-outline-secondary {
      border: 2px solid #868f96;
      color: #868f96;
      background: transparent;
    }
    
    .btn-outline-secondary:hover {
      background: #868f96;
      color: white;
    }

    /* Badge Enhancements */
    .badge {
      border-radius: 20px;
      padding: 0.4rem 0.9rem;
      font-weight: 600;
      font-size: 0.75rem;
    }
    
    .badge-lg {
      font-size: 0.85rem;
      padding: 0.5rem 1rem;
      border-radius: 25px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .badge-primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    }
    
    .badge-success {
      background: linear-gradient(135deg, #0ba360 0%, #3cba92 100%);
    }
    
    .badge-info {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    }
    
    .badge-warning {
      background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
    }
    
    .badge-danger {
      background: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
    }

    /* Table Enhancements */
    .table {
      border-radius: 10px;
      overflow: hidden;
    }
    
    .table thead th {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      font-weight: 600;
      color: white;
      text-transform: uppercase;
      font-size: 0.75rem;
      letter-spacing: 0.5px;
      padding: 1rem 0.75rem;
    }
    
    .table tbody tr {
      transition: all 0.3s ease;
    }
    
    .table tbody tr:hover {
      background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
      transform: scale(1.01);
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    
    .table td {
      vertical-align: middle;
      border-color: #f1f3f4;
      padding: 0.875rem 0.75rem;
    }
    
    .table-striped tbody tr:nth-of-type(odd) {
      background-color: rgba(0,0,0,0.02);
    }

    /* Form Enhancements */
    .form-control {
      border-radius: 10px;
      border: 2px solid #e9ecef;
      transition: all 0.3s ease;
      padding: 0.75rem 1rem;
    }
    
    .form-control:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
    }
    
    .form-group label {
      font-weight: 600;
      color: #495057;
      margin-bottom: 0.5rem;
    }
    
    .form-group label i {
      color: #667eea;
      margin-right: 0.25rem;
    }
    
    /* Select2 Enhancements */
    .select2-container--default .select2-selection--single {
      border-radius: 10px;
      border: 2px solid #e9ecef;
      transition: all 0.3s ease;
      height: calc(2.75rem + 2px);
      padding: 0.375rem 0.75rem;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 2.25rem;
    }
    
    .select2-container--default.select2-container--focus .select2-selection--single {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
    }

    /* Alert Enhancements */
    .alert {
      border-radius: 15px;
      border: none;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
      padding: 1.25rem 1.5rem;
    }
    
    .alert-success {
      background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
      border-left: 5px solid #28a745;
      color: #155724;
    }
    
    .alert-warning {
      background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
      border-left: 5px solid #ffc107;
      color: #856404;
    }
    
    .alert-info {
      background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
      border-left: 5px solid #17a2b8;
      color: #0c5460;
    }
    
    .alert-danger {
      background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
      border-left: 5px solid #dc3545;
      color: #721c24;
    }

    /* Progress Bar Animations */
    .progress {
      border-radius: 10px;
      overflow: hidden;
      box-shadow: inset 0 1px 3px rgba(0,0,0,0.1);
      height: 1.5rem;
    }
    
    .progress-bar {
      transition: width 1s ease-in-out;
      border-radius: 10px;
      background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
    }

    /* Small Box Enhancements */
    .small-box {
      transition: all 0.3s ease;
      border-radius: 15px;
      box-shadow: 0 5px 20px rgba(0,0,0,0.1);
      border: none;
      background: linear-gradient(135deg, rgba(255,255,255,0.9) 0%, rgba(248,249,250,0.9) 100%);
    }
    
    .small-box:hover {
      transform: translateY(-8px);
      box-shadow: 0 10px 35px rgba(0,0,0,0.2);
    }
    
    .small-box .icon {
      transition: all 0.3s ease;
    }
    
    .small-box:hover .icon {
      transform: scale(1.15) rotate(5deg);
    }

    /* Animation Classes */
    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    
    .fade-in-up {
      animation: fadeInUp 0.6s ease-out;
    }
    
    @keyframes pulse {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.05); }
    }
    
    .pulse-animation {
      animation: pulse 2s ease-in-out infinite;
    }
    
    @keyframes fa-bounce {
      0%, 20%, 53%, 80%, 100% { transform: translate3d(0,0,0); }
      40%, 43% { transform: translate3d(0,-10px,0); }
      70% { transform: translate3d(0,-5px,0); }
      90% { transform: translate3d(0,-2px,0); }
    }
    
    @keyframes fa-shake {
      0%, 100% { transform: translateX(0); }
      10%, 30%, 50%, 70%, 90% { transform: translateX(-3px); }
      20%, 40%, 60%, 80% { transform: translateX(3px); }
    }
    
    @keyframes fa-beat {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.15); }
    }
    
    .fa-pulse { animation: pulse 2s infinite; }
    .fa-bounce { animation: fa-bounce 2s infinite; }
    .fa-shake { animation: fa-shake 2s infinite; }
    .fa-beat { animation: fa-beat 2s infinite; }

    /* DataTables Custom Styling */
    .dataTables_wrapper .dataTables_length select,
    .dataTables_wrapper .dataTables_filter input {
      border-radius: 8px;
      border: 2px solid #e9ecef;
      padding: 0.375rem 0.75rem;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button {
      border-radius: 8px;
      margin: 0 2px;
    }
    
    .dataTables_wrapper .dataTables_paginate .paginate_button.current {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white !important;
      border: none;
    }

    /* Modern Data Card & Table Styling */
    .modern-table-section {
      background: #ffffff;
      border-radius: 24px;
      padding: 2rem;
      margin: 2.5rem 0;
      box-shadow: 0 25px 60px rgba(118, 75, 162, 0.12);
      border: 1px solid rgba(118, 75, 162, 0.08);
    }

    .modern-table-section .modern-table-header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 1.5rem;
      margin-bottom: 1.5rem;
    }

    .modern-table-section .section-eyebrow {
      text-transform: uppercase;
      font-size: 0.75rem;
      letter-spacing: 0.15rem;
      color: #a0aec0;
      margin-bottom: 0.35rem;
      display: block;
    }

    .modern-table-section .modern-table-header h3 {
      margin: 0;
      font-size: 1.6rem;
      font-weight: 700;
      color: #2d3748;
    }

    .modern-table-section .section-lede {
      margin: 0.15rem 0 0;
      color: #718096;
      font-size: 0.95rem;
    }

    .modern-table-section .section-actions {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      flex-wrap: wrap;
    }

    .dt-custom-toolbar .btn,
    .dt-custom-toolbar button {
      background: linear-gradient(135deg, #5b7cfa 0%, #8a63f1 100%);
      border: none;
      border-radius: 12px;
      color: #fff;
      font-weight: 600;
      padding: 0.65rem 1.5rem;
      box-shadow: 0 12px 30px rgba(102, 126, 234, 0.25);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .dt-custom-toolbar .btn:hover,
    .dt-custom-toolbar button:hover {
      transform: translateY(-2px);
      box-shadow: 0 18px 35px rgba(118, 75, 162, 0.3);
      color: #fff;
    }

    .table-modern thead th {
      background: linear-gradient(105deg, #5d5fef 0%, #8c4ad8 100%);
      color: #fff;
      text-transform: uppercase;
      font-size: 0.85rem;
      letter-spacing: 0.03em;
      border: none !important;
    }

    .table-modern tbody tr {
      background: linear-gradient(90deg, rgba(102, 126, 234, 0.03), rgba(118, 75, 162, 0.04));
      border-bottom: 1px solid rgba(99, 110, 255, 0.08);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .table-modern tbody tr:hover {
      transform: translateY(-2px);
      box-shadow: 0 15px 30px rgba(82, 63, 255, 0.15);
      background: #fff;
    }

    .table-modern tbody td {
      vertical-align: middle;
    }

    .logo-cell img {
      width: 56px;
      height: 56px;
      border-radius: 12px;
      object-fit: contain;
      border: 2px solid rgba(99, 110, 255, 0.2);
      background: #fff;
      padding: 0.25rem;
    }

    .btn-pill {
      border-radius: 999px !important;
      font-weight: 600;
    }

    .btn-gradient-danger {
      background: linear-gradient(135deg, #ff5f6d 0%, #ffc371 100%);
      border: none;
      color: #fff;
      font-weight: 600;
      border-radius: 12px;
      padding: 0.45rem 1.2rem;
      box-shadow: 0 12px 25px rgba(255, 95, 109, 0.35);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .btn-gradient-danger:hover {
      color: #fff;
      transform: translateY(-2px);
      box-shadow: 0 18px 32px rgba(255, 95, 109, 0.4);
    }

    .modern-pill-badge {
      border-radius: 999px;
      padding: 0.35rem 0.9rem;
      font-size: 0.85rem;
      font-weight: 600;
    }

    @media (max-width: 767px) {
      .modern-table-section {
        padding: 1.5rem;
      }

      .modern-table-section .modern-table-header {
        flex-direction: column;
        align-items: flex-start;
      }

      .dt-custom-toolbar .btn,
      .dt-custom-toolbar button {
        width: 100%;
        text-align: center;
      }
    }

    /* Scrollbar Styling */
    ::-webkit-scrollbar {
      width: 10px;
      height: 10px;
    }
    
    ::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 10px;
    }
    
    ::-webkit-scrollbar-thumb {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-radius: 10px;
    }
    
    ::-webkit-scrollbar-thumb:hover {
      background: linear-gradient(135deg, #764ba2 0%, #667eea 100%);
    }

    /* Responsive Utilities */
    @media (max-width: 768px) {
      .dashboard-hero h2 {
        font-size: 1.5rem;
      }
      
      .stat-pill .value {
        font-size: 2rem;
      }
      
      .hero-actions {
        margin-top: 1rem;
      }
      
      .hero-actions .btn {
        display: block;
        width: 100%;
        margin-bottom: 0.5rem;
      }
    }
  </style>

  <script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>


  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">

  <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>


  <link href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/4.0.0- 
     alpha/css/bootstrap.css" rel="stylesheet">
	
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

	<link rel="stylesheet" type="text/css" 
     href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
	
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/js/toastr.min.js"></script>


</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="dist/img/AdminLTELogo.png" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('litigation::layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')


  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">

        @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p>{{ $message }}</p>
        </div>
        @endif
        <div class="card">
               <!-- /.card-header -->
              <div class="card-body">
              <div class="dashboard-hero d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center">
                <div class="mb-3 mb-lg-0">
                  <h2>Welcome back, {{ auth()->user()->name }}!</h2>
                  <p>Stay on top of your litigation cases, procedures, and court hearings in one place.</p>
                </div>
                <div class="hero-actions">
                  <a href="{{ route('litigation.cases.create') }}" class="btn btn-light btn-sm text-primary mr-2">
                    <i class="fas fa-plus-circle mr-1"></i>New Case
                  </a>
                  <a href="{{ route('litigation.hearing.deadlines.index') }}" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-calendar-alt mr-1"></i>View Hearings
                  </a>
                </div>
              </div>

              <div class="row mb-4">
                <div class="col-12 col-md-6 col-xl-3 mb-3">
                  <div class="stat-pill">
                    <span class="label">Assigned Cases</span>
                    <span class="value">{{ $assignedCasesCount ?? $totalCases ?? 0 }}</span>
                    <span class="desc"><i class="fas fa-briefcase mr-1"></i>Active portfolio</span>
                  </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3 mb-3">
                  <div class="stat-pill">
                    <span class="label">Cases w/ Procedures</span>
                    <span class="value">{{ $casesWithProcedures ?? 0 }}</span>
                    <span class="desc"><i class="fas fa-project-diagram mr-1"></i>Configured workflows</span>
                  </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3 mb-3">
                  <div class="stat-pill">
                    <span class="label">Upcoming Hearings</span>
                    <span class="value">{{ $upcomingHearingsCount ?? 0 }}</span>
                    <span class="desc"><i class="fas fa-clock mr-1"></i>Next 7 days</span>
                  </div>
                </div>
                <div class="col-12 col-md-6 col-xl-3 mb-3">
                  <div class="stat-pill">
                    <span class="label">Pending Deadlines</span>
                    <span class="value">{{ $pendingDeadlines ?? 0 }}</span>
                    <span class="desc"><i class="fas fa-exclamation-triangle mr-1"></i>Awaiting action</span>
                  </div>
                </div>
              </div>

              @if(auth()->check())
              <!-- Three Tables Section - Only for Authenticated Users -->
              
              <!-- Table 1: Procedure Request Report -->
              <div class="modern-table-section mt-4">
                <div class="modern-table-header">
                  <div>
                    <span class="section-eyebrow">Procedure Request Report</span>
                    <h3>Procedure Request Report</h3>
                    <p class="section-lede">Cases with scheduled next procedure dates</p>
                  </div>
                  <div class="section-actions">
                    <a href="{{ route('litigation.reports.procedure.request_report') }}" class="btn btn-primary btn-sm">
                      <i class="fas fa-external-link-alt"></i> View Full Report
                    </a>
                  </div>
                </div>
                <div class="table-responsive">
                  <table id="procedureReportTable" class="table table-bordered table-striped table-modern align-middle">
                    <thead>
                      <tr>
                        <th>AIPT Ref</th>
                        <th>Case Number</th>
                        <th>Title</th>
                        <th>Next Procedure Date</th>
                        <th>Procedure</th>
                        <th>Client</th>
                        <th>Attorney</th>
                        <th>Country</th>
                        <th>Status</th>
                        <th>Actions</th>
                        <th>Mark as Done</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($procedureReportCases as $procCase)
                        @php
                          $procDate = $procCase->next_procedure_date ? \Carbon\Carbon::parse($procCase->next_procedure_date) : null;
                        @endphp
                        <tr>
                          <td>{{ $procCase->aiptref }}</td>
                          <td>{{ $procCase->case_number }}</td>
                          <td>{{ $procCase->title }}</td>
                          <td>
                            @if($procDate)
                              <strong>{{ $procDate->format('M d, Y') }}</strong>
                            @else
                              <span class="text-muted">Not Set</span>
                            @endif
                          </td>
                          <td>
                            @if($procCase->procedure_name)
                              <span class="badge badge-primary">{{ $procCase->procedure_name }}</span>
                            @else
                              <span class="badge badge-light">Not Assigned</span>
                            @endif
                          </td>
                          <td>{{ $procCase->client_name ?? 'N/A' }}</td>
                          <td>{{ $procCase->attorney_name ?? 'N/A' }}</td>
                          <td>{{ $procCase->country_name ?? 'N/A' }}</td>
                          <td>
                            @if($procCase->status_color)
                              <span class="badge" style="background-color: {{ $procCase->status_color }};">
                                {{ $procCase->status_name ?? 'N/A' }}
                              </span>
                            @else
                              <span class="badge badge-secondary">{{ $procCase->status_name ?? 'N/A' }}</span>
                            @endif
                          </td>
                          <td>
                            <a href="{{ route('litigation.cases.edit', $procCase->id) }}" class="btn btn-sm btn-info">
                              <i class="fas fa-eye"></i> View
                            </a>
                          </td>
                          <td>
                            <form action="{{ route('litigation.reports.procedure.done', ['id' => $procCase->id]) }}"
                                  method="POST" class="d-inline" onsubmit="return confirm('Mark this procedure as done?');">
                              @csrf
                              <button type="submit" class="btn btn-sm btn-success">
                                <i class="fas fa-check"></i> Mark Done
                              </button>
                            </form>


                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Table 2: Hearing Deadlines -->
              <div class="modern-table-section mt-4">
                <div class="modern-table-header">
                  <div>
                    <span class="section-eyebrow">Hearing Deadlines</span>
                    <h3>Hearing Deadlines Index</h3>
                    <p class="section-lede">Upcoming court hearings and deadlines</p>
                  </div>
                  <div class="section-actions">
                    <a href="{{ route('litigation.hearing.deadlines.index') }}" class="btn btn-primary btn-sm">
                      <i class="fas fa-external-link-alt"></i> View Full Report
                    </a>
                  </div>
                </div>
                <div class="table-responsive">
                  <table id="hearingDeadlinesTable" class="table table-bordered table-striped table-modern align-middle">
                    <thead>
                      <tr>
                        <th>Case</th>
                        <th>Hearing Date</th>
                        <th>Days Remaining</th>
                        <th>Court</th>
                        <th>Judge</th>
                        <th>Status</th>
                        <th>Actions</th>
                        <th>Mark as Done</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($hearingDeadlines as $deadline)
                        @php
                          $hearingDate = $deadline->hearing_date ? \Carbon\Carbon::parse($deadline->hearing_date) : null;
                          $today = \Carbon\Carbon::today();
                          $differenceInDays = $hearingDate ? (int) $today->diffInDays($hearingDate, false) : null;
                          $differenceClass = 'text-muted';
                          if (!is_null($differenceInDays)) {
                            if ($differenceInDays < 0) {
                              $differenceClass = 'text-danger';
                            } elseif ($differenceInDays <= 3) {
                              $differenceClass = 'text-warning';
                            } else {
                              $differenceClass = 'text-success';
                            }
                          }
                          $countryName = DB::table('li_countries')->where('id', $deadline->country_id)->value('name');
                          $methodRecord = DB::table('li_methodes')->where('id', $deadline->methode_id)->select('_methode_name', 'color')->first();
                          $statusLabel = $deadline->status ?? 'Scheduled';
                          $statusClass = $statusLabel === 'Completed' ? 'success' : ($statusLabel === 'Rescheduled' ? 'info' : ($statusLabel === 'Cancelled' ? 'secondary' : 'warning'));
                        @endphp
                        <tr>
                          <td>
                            <strong>{{ $deadline->title ?? 'Case #' . $deadline->case_id }}</strong><br>
                            <small class="text-muted">Case #{{ $deadline->case_number ?? 'N/A' }}</small>
                          </td>
                          <td>
                            @if($hearingDate)
                              <strong>{{ $hearingDate->format('M d, Y') }}</strong>
                            @else
                              <span class="text-muted">Not Set</span>
                            @endif
                          </td>
                          <td class="{{ $differenceClass }}">
                            @if(!is_null($differenceInDays))
                              {{ $differenceInDays }} day{{ abs($differenceInDays) === 1 ? '' : 's' }}
                            @else
                              N/A
                            @endif
                          </td>
                          <td>{{ $deadline->court_name ?? 'N/A' }}</td>
                          <td>{{ $deadline->judge_name ?? 'N/A' }}</td>
                          <td>
                            <span class="badge badge-{{ $statusClass }}">{{ $statusLabel }}</span>
                          </td>
                          <td>
                            <a href="{{ route('litigation.cases.edit', $deadline->case_id) }}" class="btn btn-sm btn-info mb-1">
                              <i class="fas fa-folder-open"></i> Case
                            </a>
                            @if($deadline->hearing_id)
                              <a href="{{ route('litigation.hearing.edit', $deadline->hearing_id) }}" class="btn btn-sm btn-primary">
                                <i class="fas fa-gavel"></i> Hearing
                              </a>
                            @endif
                          </td>
                          <td>
                            @if($deadline->hearing_id && is_null($deadline->completed_at))
                              <form action="{{ route('litigation.hearing.done', ['id' => $deadline->hearing_id, 'case_id' => $deadline->case_id]) }}"
                                    method="POST" class="d-inline" onsubmit="return confirm('Mark this hearing as done?');">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-success">
                                  <i class="fas fa-check"></i> Mark Done
                                </button>
                              </form>
                            @else
                              <span class="text-muted">Already done</span>
                            @endif
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Table 3: Cases Index -->
              <div class="modern-table-section mt-4">
                <div class="modern-table-header">
                  <div>
                    <span class="section-eyebrow">Cases Management</span>
                    <h3>Cases Index</h3>
                    <p class="section-lede">All litigation cases</p>
                  </div>
                  <div class="section-actions">
                    <a href="{{ route('litigation.cases.index') }}" class="btn btn-primary btn-sm">
                      <i class="fas fa-external-link-alt"></i> View Full Report
                    </a>
                  </div>
                </div>
                <div class="table-responsive">
                  <table id="casesIndexTable" class="table table-bordered table-striped table-modern align-middle">
                    <thead>
                      <tr>
                        <th>Logo</th>
                        <th>AIPT Ref</th>
                        <th>Case Number</th>
                        <th>Department</th>
                        <th>Case Type</th>
                        <th>Title</th>
                        <th>Filing Date</th>
                        <th>Closing Date</th>
                        <th>Country</th>
                        <th>Client</th>
                        <th>Status</th>
                        <th>Attorney</th>
                        <th>Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($allCases as $case)
                        <tr>
                          <td class="logo-cell text-center">
                            @if(!empty($case->img_path))
                              <img src="/public/Li_files_logos/{{ $case->img_path }}" alt="Case Logo" style="width: 50px; height: 50px; object-fit: contain;">
                            @else
                              <span class="text-muted">No logo</span>
                            @endif
                          </td>
                          <td>{{ $case->aiptref }}</td>
                          <td>{{ $case->case_number }}</td>
                          <td>
                            @if($case->department == 1)
                              PT & Factorial Models
                            @elseif($case->department == 2)
                              PT & Factorial Models
                            @elseif($case->department == 3)
                              TMW
                            @elseif($case->department == 4)
                              Litigation
                            @endif
                          </td>
                          <td>{{ $case->case_type }}</td>
                          <td>{{ $case->title }}</td>
                          <td>{{ $case->filing_date }}</td>
                          <td>{{ $case->closing_date ?? '-' }}</td>
                          <td>{{ $case->name ?? 'N/A' }}</td>
                          <td>{{ $case->client_name ?? 'N/A' }}</td>
                          <td>
                            @if($case->color)
                              <span class="badge" style="background-color: {{ $case->color }};">
                                {{ $case->_methode_name }}
                              </span>
                            @else
                              <span class="badge badge-secondary">{{ $case->_methode_name ?? 'N/A' }}</span>
                            @endif
                          </td>
                          <td>{{ $case->user ?? 'N/A' }}</td>
                          <td>
                            <a href="{{ route('litigation.cases.edit', $case->id) }}" class="btn btn-sm btn-info">
                              <i class="fas fa-eye"></i> View
                            </a>
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
              @endif

      <!-- /.container-fluid -->
    </section>
      <!-- /.content -->
  </div>

  @include('litigation::layouts.footer')
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('litigation::layouts.footerscript')


<script>
  $(function () {
    // Initialize DataTables for the 3 tables (only for authenticated users)
    @if(auth()->check())
    if ($('#procedureReportTable').length) {
      $('#procedureReportTable').DataTable({
        "paging": true,
        "lengthChange": true,
        "pageLength": 10,
        "searching": true,
        "ordering": true,
        "order": [[3, "asc"]],
        "info": true,
        "autoWidth": false,
        "responsive": true
      });
    }

    if ($('#hearingDeadlinesTable').length) {
      $('#hearingDeadlinesTable').DataTable({
        "paging": true,
        "lengthChange": true,
        "pageLength": 10,
        "searching": true,
        "ordering": true,
        "order": [[1, "asc"]],
        "info": true,
        "autoWidth": false,
        "responsive": true
      });
    }

    if ($('#casesIndexTable').length) {
      $('#casesIndexTable').DataTable({
        "paging": true,
        "lengthChange": true,
        "pageLength": 10,
        "searching": true,
        "ordering": true,
        "order": [[1, "desc"]],
        "info": true,
        "autoWidth": false,
        "responsive": true
      });
    }
    @endif
  });
</script>

</body>
</html>

@endif