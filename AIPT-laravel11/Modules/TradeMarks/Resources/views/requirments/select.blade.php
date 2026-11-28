<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Select Requirements | TradeMarks Module</title>

  @include('layouts.headerscript')

  <style>
    .search-hero {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      padding: 4rem 0;
      margin-bottom: 3rem;
      border-radius: 15px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.2);
      position: relative;
      overflow: hidden;
    }
    
    .search-hero::before {
      content: '';
      position: absolute;
      top: -50%;
      right: -20%;
      width: 600px;
      height: 600px;
      background: rgba(255,255,255,0.1);
      border-radius: 50%;
    }
    
    .search-hero h2 {
      color: white;
      font-size: 2.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
      text-shadow: 0 2px 4px rgba(0,0,0,0.2);
    }
    
    .search-hero p {
      color: rgba(255,255,255,0.9);
      font-size: 1.1rem;
    }
    
    .search-card {
      background: white;
      border-radius: 15px;
      padding: 3rem;
      box-shadow: 0 10px 40px rgba(0,0,0,0.1);
      margin-top: -2rem;
      position: relative;
      z-index: 10;
    }
    
    .form-group label {
      font-weight: 600;
      color: #333;
      margin-bottom: 0.75rem;
      font-size: 1rem;
      display: block;
    }
    
    .form-group label i {
      color: #667eea;
      margin-right: 0.5rem;
    }
    
    .select2-container--default .select2-selection--single {
      height: 55px !important;
      border: 2px solid #e0e0e0 !important;
      border-radius: 12px !important;
      transition: all 0.3s ease !important;
    }
    
    .select2-container--default .select2-selection--single:hover {
      border-color: #667eea !important;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1) !important;
    }
    
    .select2-container--default.select2-container--focus .select2-selection--single {
      border-color: #667eea !important;
      box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2) !important;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 51px !important;
      padding-left: 20px !important;
      color: #333 !important;
      font-size: 1rem !important;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 51px !important;
      right: 15px !important;
    }
    
    .btn-search {
      background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
      color: white;
      padding: 1.2rem 3rem;
      border-radius: 50px;
      font-weight: 600;
      font-size: 1.2rem;
      border: none;
      box-shadow: 0 6px 20px rgba(56, 239, 125, 0.4);
      transition: all 0.3s ease;
      width: 100%;
      margin-top: 2rem;
    }
    
    .btn-search:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 30px rgba(56, 239, 125, 0.6);
      color: white;
    }
    
    .btn-search i {
      margin-right: 0.75rem;
      font-size: 1.3rem;
    }
    
    .btn-back {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      color: white;
      padding: 0.75rem 2rem;
      border-radius: 25px;
      font-weight: 600;
      border: none;
      box-shadow: 0 4px 15px rgba(79, 172, 254, 0.3);
      transition: all 0.3s ease;
      display: inline-block;
      text-decoration: none;
    }
    
    .btn-back:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(79, 172, 254, 0.4);
      color: white;
    }
    
    .info-box {
      background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
      padding: 1.5rem;
      border-radius: 12px;
      margin-bottom: 2rem;
      border-left: 5px solid #ff9a8b;
      display: flex;
      align-items: center;
    }
    
    .info-box i {
      font-size: 2rem;
      color: #ff6b6b;
      margin-right: 1.5rem;
      flex-shrink: 0;
    }
    
    .info-box-text {
      color: #333;
      line-height: 1.6;
    }
    
    .filter-icon {
      width: 80px;
      height: 80px;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 1.5rem;
      box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
      position: relative;
      z-index: 1;
    }
    
    .filter-icon i {
      font-size: 2.5rem;
      color: white;
    }
    
    .form-hint {
      margin-top: 0.5rem;
      font-size: 0.85rem;
      color: #666;
      display: flex;
      align-items: center;
    }
    
    .form-hint i {
      color: #11998e;
      margin-right: 0.5rem;
      font-size: 0.9rem;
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

  <div class="content-wrapper">
    <!-- Main content -->
    <section class="content">
      <div class="container-fluid py-4">
        
        <!-- Search Hero Section -->
        <div class="search-hero text-center">
          <div class="filter-icon">
            <i class="fas fa-filter"></i>
          </div>
          <h2>Find Trademark Requirements</h2>
          <p>Search by procedure and country to find specific trademark requirements</p>
        </div>

        <!-- Search Form Card -->
        <div class="row">
          <div class="col-lg-8 offset-lg-2 col-md-10 offset-md-1">
            <div class="search-card">
              
              <!-- Info Box -->
              <div class="info-box">
                <i class="fas fa-lightbulb"></i>
                <div class="info-box-text">
                  <strong>Quick Tip:</strong> Select a procedure and/or country to filter requirements. Select both for specific results, or just one to see all matching requirements.
                </div>
              </div>

              <form action="{{ route('requirments.result') }}" method="GET" id="search-form"> 
                @csrf
                
                <div class="row">
                  
                  <!-- Procedure Selection -->
                  <div class="col-md-6 mb-4">
                    <div class="form-group">
                      <label>
                        <i class="fas fa-tasks"></i>Procedure
                      </label>
                      <select class="select2" name="procedures" style="width: 100%;" id="procedure-select">
                        <option value="0" selected>All Procedures</option>
                        @foreach ($procedures as $procedure)
                        <option value="{{ $procedure->id }}">{{ $procedure->procedure_name }}</option>
                        @endforeach
                      </select>
                      <div class="form-hint">
                        <i class="fas fa-info-circle"></i>
                        Select a specific procedure type
                      </div>
                    </div>
                  </div>
                  
                  <!-- Country Selection -->
                  <div class="col-md-6 mb-4">
                    <div class="form-group">
                      <label>
                        <i class="fas fa-globe"></i>Country
                      </label>
                      <select class="select2" name="countries" style="width: 100%;" id="country-select">
                        <option value="0" selected>All Countries</option>
                        @foreach ($countries as $country)
                        <option value="{{ $country->id }}">{{ $country->country_name }}</option>
                        @endforeach
                      </select>
                      <div class="form-hint">
                        <i class="fas fa-info-circle"></i>
                        Select a specific country or region
                      </div>
                    </div>
                  </div>
                  
                </div>

                <!-- Search Button -->
                <div class="row">
                  <div class="col-12">
                    <button type="submit" class="btn btn-search">
                      <i class="fas fa-search"></i>
                      Search Requirements
                    </button>
                  </div>
                </div>

              </form>

              <!-- Quick Actions -->
              <div class="text-center mt-4 pt-3" style="border-top: 1px solid #eee;">
                <a href="{{ route('requirments.index') }}" class="btn-back">
                  <i class="fas fa-list mr-2"></i>View All Requirements
                </a>
                <a href="{{ route('requirments.create') }}" class="btn-back ml-2" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                  <i class="fas fa-plus mr-2"></i>Add New Requirement
                </a>
              </div>

            </div>
          </div>
        </div>

      </div>
    </section>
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
    //Initialize Select2 Elements with enhanced styling
    $('.select2').select2({
      theme: 'bootstrap4',
      placeholder: function() {
        return $(this).data('placeholder');
      },
      allowClear: false,
      width: '100%'
    });
  });
  
  // Add animation and interactivity
  $(document).ready(function() {
    // Fade in animation
    $('.search-card').hide().fadeIn(800);
    
    // Form validation
    $('#search-form').on('submit', function(e) {
      const procedure = $('#procedure-select').val();
      const country = $('#country-select').val();
      
      if(procedure === '0' && country === '0') {
        e.preventDefault();
        Swal.fire({
          title: 'Please select a filter',
          text: 'Select at least a procedure or country to search',
          icon: 'info',
          confirmButtonText: 'OK',
          confirmButtonColor: '#667eea'
        });
        return false;
      }
    });
    
    // Highlight when value selected
    $('.select2').on('change', function() {
      const $formGroup = $(this).closest('.form-group');
      if($(this).val() != '0') {
        $formGroup.find('label').css('color', '#667eea');
        $formGroup.find('.form-hint i').css('color', '#11998e');
      } else {
        $formGroup.find('label').css('color', '#333');
        $formGroup.find('.form-hint i').css('color', '#11998e');
      }
    });
  });
</script>

</body>
</html>
