<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>View Associate | TradeMarks</title>

  @include('layouts.headerscript')
  
  <style>
    .profile-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 3rem 0;
      margin: -15px -15px 20px -15px;
      border-radius: 5px 5px 0 0;
    }
    
    .profile-image-container {
      text-align: center;
      margin-bottom: 20px;
    }
    
    .profile-image-large {
      width: 200px;
      height: 200px;
      border-radius: 50%;
      object-fit: cover;
      border: 5px solid white;
      box-shadow: 0 8px 16px rgba(0,0,0,0.2);
      background: white;
    }
    
    .profile-image-placeholder-large {
      width: 200px;
      height: 200px;
      border-radius: 50%;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      color: white;
      font-size: 80px;
      font-weight: bold;
      border: 5px solid white;
      box-shadow: 0 8px 16px rgba(0,0,0,0.2);
    }
    
    .profile-name {
      font-size: 32px;
      font-weight: 600;
      margin: 15px 0 5px 0;
      color: white;
    }
    
    .profile-subtitle {
      font-size: 16px;
      opacity: 0.9;
      margin-bottom: 20px;
    }
    
    .info-card {
      background: white;
      border-radius: 8px;
      padding: 25px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    
    .info-card h4 {
      font-size: 18px;
      font-weight: 600;
      color: #343a40;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #007bff;
    }
    
    .info-row {
      display: flex;
      padding: 12px 0;
      border-bottom: 1px solid #e9ecef;
    }
    
    .info-row:last-child {
      border-bottom: none;
    }
    
    .info-label {
      font-weight: 600;
      color: #6c757d;
      min-width: 150px;
      display: flex;
      align-items: center;
    }
    
    .info-label i {
      margin-right: 8px;
      width: 20px;
      text-align: center;
    }
    
    .info-value {
      color: #343a40;
      flex: 1;
    }
    
    .action-card {
      background: #f8f9fa;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      margin-bottom: 20px;
    }
    
    .action-card h5 {
      font-size: 16px;
      font-weight: 600;
      margin-bottom: 15px;
      color: #343a40;
    }
    
    .btn-action {
      margin-right: 10px;
      margin-bottom: 10px;
    }
    
    .stats-badge {
      display: inline-block;
      background: #007bff;
      color: white;
      padding: 8px 15px;
      border-radius: 20px;
      font-size: 14px;
      font-weight: 500;
      margin: 5px;
    }
    
    .image-preview-card {
      background: white;
      border-radius: 8px;
      padding: 25px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      margin-bottom: 20px;
      text-align: center;
    }
    
    .image-preview-card img {
      max-width: 100%;
      height: auto;
      border-radius: 8px;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .image-preview-card h4 {
      font-size: 18px;
      font-weight: 600;
      color: #343a40;
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid #007bff;
    }
    
    @media (max-width: 768px) {
      .profile-image-large,
      .profile-image-placeholder-large {
        width: 150px;
        height: 150px;
      }
      
      .profile-image-placeholder-large {
        font-size: 60px;
      }
      
      .profile-name {
        font-size: 24px;
      }
      
      .info-label {
        min-width: 120px;
        font-size: 14px;
      }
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
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('trademarks::layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-user-tie"></i> Associate Details</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('associates.index') }}">Associates</a></li>
              <li class="breadcrumb-item active">View</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        @if ($errors->any())
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <h5 class="alert-heading"><i class="fas fa-exclamation-triangle"></i> Error!</h5>
            <ul class="mb-0">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        @if(empty($associate))
          <div class="alert alert-danger">
            <h5><i class="fas fa-exclamation-circle"></i> Associate Not Found</h5>
            <p>The associate you're looking for doesn't exist or has been deleted.</p>
            <a href="{{ route('associates.index') }}" class="btn btn-primary">
              <i class="fas fa-arrow-left"></i> Back to Associates List
            </a>
          </div>
        @else
        
        <!-- Profile Header -->
        <div class="profile-header">
          <div class="container-fluid">
            <div class="profile-image-container">
              @if($associate[0]->img_path && file_exists(public_path('public/associateimage/' . $associate[0]->img_path)))
                <img src="{{ asset('public/associateimage/' . $associate[0]->img_path) }}" 
                     alt="{{ $associate[0]->associate_name }}" 
                     class="profile-image-large"
                     onerror="this.onerror=null; this.style.display='none'; this.nextElementSibling.style.display='inline-flex';">
                <div class="profile-image-placeholder-large" style="display: none;">
                  {{ strtoupper(substr($associate[0]->associate_name, 0, 1)) }}
                </div>
              @else
                <div class="profile-image-placeholder-large">
                  {{ strtoupper(substr($associate[0]->associate_name, 0, 1)) }}
                </div>
              @endif
            </div>
            <div class="text-center">
              <h1 class="profile-name">{{ $associate[0]->associate_name }}</h1>
              <p class="profile-subtitle">
                <i class="fas fa-briefcase"></i> Trademark Associate
              </p>
            </div>
          </div>
        </div>

        <div class="row">
          <!-- Left Column -->
          <div class="col-md-8">
            
            <!-- Basic Information Card -->
            <div class="info-card">
              <h4><i class="fas fa-info-circle"></i> Basic Information</h4>
              
              <div class="info-row">
                <div class="info-label">
                  <i class="fas fa-user-tie"></i> Associate Name
                </div>
                <div class="info-value">
                  <strong>{{ $associate[0]->associate_name }}</strong>
                </div>
              </div>
              
              <div class="info-row">
                <div class="info-label">
                  <i class="fas fa-globe"></i> Country
                </div>
                <div class="info-value">
                  @foreach ($countries as $country)
                    @if($country->id == $associate[0]->country_id)
                      <span class="badge badge-primary badge-lg">
                        <i class="fas fa-flag"></i> {{ $country->country_name }}
                      </span>
                    @endif
                  @endforeach
                </div>
              </div>
              
              <div class="info-row">
                <div class="info-label">
                  <i class="fas fa-user-plus"></i> Added By
                </div>
                <div class="info-value">
                  @foreach ($users as $user)
                    @if($user->id == $associate[0]->added_by)
                      <i class="fas fa-user-circle"></i> {{ $user->username }}
                    @endif
                  @endforeach
                </div>
              </div>
              
              <div class="info-row">
                <div class="info-label">
                  <i class="fas fa-hashtag"></i> Associate ID
                </div>
                <div class="info-value">
                  <code>#{{ $associate[0]->id }}</code>
                </div>
              </div>
            </div>

            <!-- Image Preview Card -->
            @if($associate[0]->img_path)
            <div class="image-preview-card">
              <h4><i class="fas fa-image"></i> Profile Image</h4>
              @if(file_exists(public_path('public/associateimage/' . $associate[0]->img_path)))
                <img src="{{ asset('public/associateimage/' . $associate[0]->img_path) }}" 
                     alt="{{ $associate[0]->associate_name }}"
                     onerror="this.onerror=null; this.src='{{ asset('dist/img/avatar.png') }}';">
                <p class="text-muted mt-3 mb-0">
                  <small><i class="fas fa-file"></i> {{ $associate[0]->img_path }}</small>
                </p>
              @else
                <div class="alert alert-warning">
                  <i class="fas fa-exclamation-triangle"></i> Image file not found on server
                </div>
              @endif
            </div>
            @endif

          </div>

          <!-- Right Column -->
          <div class="col-md-4">
            
            <!-- Actions Card -->
            <div class="action-card">
              <h5><i class="fas fa-tools"></i> Actions</h5>
              
              <a href="{{ route('associates.edit', $associate[0]->id) }}" class="btn btn-primary btn-block btn-action">
                <i class="fas fa-edit"></i> Edit Associate
              </a>
              
              <a href="{{ route('associates.index') }}" class="btn btn-secondary btn-block btn-action">
                <i class="fas fa-arrow-left"></i> Back to List
              </a>
              
              <form action="{{ route('associates.delete', $associate[0]->id) }}" 
                    method="POST" 
                    onsubmit="return confirm('Are you sure you want to delete this associate?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-block btn-action">
                  <i class="fas fa-trash"></i> Delete Associate
                </button>
              </form>
            </div>

            <!-- Quick Info Card -->
            <div class="info-card">
              <h4><i class="fas fa-chart-line"></i> Quick Stats</h4>
              
              <div class="text-center">
                <p class="text-muted mb-2">Associate Status</p>
                <span class="stats-badge">
                  <i class="fas fa-check-circle"></i> Active
                </span>
              </div>
              
              <hr>
              
              <div class="info-row">
                <div class="info-label">
                  <i class="fas fa-calendar-plus"></i> Created
                </div>
                <div class="info-value">
                  <small>{{ isset($associate[0]->created_at) ? \Carbon\Carbon::parse($associate[0]->created_at)->format('M d, Y') : 'N/A' }}</small>
                </div>
              </div>
              
              <div class="info-row">
                <div class="info-label">
                  <i class="fas fa-calendar-check"></i> Updated
                </div>
                <div class="info-value">
                  <small>{{ isset($associate[0]->updated_at) ? \Carbon\Carbon::parse($associate[0]->updated_at)->format('M d, Y') : 'N/A' }}</small>
                </div>
              </div>
            </div>

            <!-- Info Callout -->
            <div class="callout callout-info">
              <h5><i class="fas fa-info-circle"></i> Note</h5>
              <p class="mb-0">This associate is linked to trademark records. Deleting will soft-delete the record.</p>
            </div>

          </div>
        </div>

        @endif

      </div>
    </section>
    <!-- /.content -->
  </div>

  @include('layouts.footer')
  
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('layouts.footerscript')

<script>
  $(function () {
    // Initialize Select2
    $('.select2').select2({
      theme: 'bootstrap4'
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
      $('.alert').fadeOut('slow');
    }, 5000);
  });
</script>
</body>
</html>
