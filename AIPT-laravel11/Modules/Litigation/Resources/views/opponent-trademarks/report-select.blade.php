<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Opponent Trademarks Reports - Litigation</title>

  @include('litigation::layouts.headerscript')

  <style>
    /* ===== MODERN SEARCH PAGE STYLES ===== */
    
    /* Page Header */
    .page-header-modern {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 3rem 2rem;
      border-radius: 20px;
      margin-bottom: 2rem;
      box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);
      position: relative;
      overflow: hidden;
      animation: fadeInDown 0.6s ease-out;
    }
    
    .page-header-modern::before {
      content: "";
      position: absolute;
      top: -120px;
      right: -120px;
      width: 300px;
      height: 300px;
      background: rgba(255,255,255,0.1);
      border-radius: 50%;
    }
    
    .page-header-modern::after {
      content: "";
      position: absolute;
      bottom: -80px;
      left: -80px;
      width: 200px;
      height: 200px;
      background: rgba(255,255,255,0.08);
      border-radius: 50%;
    }
    
    .page-header-modern h1 {
      color: white;
      margin: 0 0 0.5rem 0;
      font-size: 2.5rem;
      font-weight: 700;
      text-shadow: 0 2px 10px rgba(0,0,0,0.2);
      position: relative;
      z-index: 2;
    }
    
    .page-header-modern p {
      margin: 0;
      opacity: 0.95;
      font-size: 1.1rem;
      position: relative;
      z-index: 2;
    }
    
    /* Search Card */
    .search-card {
      background: white;
      border-radius: 20px;
      padding: 2.5rem;
      box-shadow: 0 10px 40px rgba(0,0,0,0.08);
      border: none;
      animation: fadeInUp 0.6s ease-out 0.2s both;
    }
    
    .search-card-header {
      text-align: center;
      margin-bottom: 2.5rem;
      padding-bottom: 1.5rem;
      border-bottom: 3px solid;
      border-image: linear-gradient(90deg, transparent, #667eea, #764ba2, transparent) 1;
    }
    
    .search-card-header h2 {
      font-size: 1.75rem;
      font-weight: 700;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      margin: 0 0 0.5rem 0;
    }
    
    .search-card-header p {
      color: #6c757d;
      margin: 0;
      font-size: 1rem;
    }
    
    /* Section Headers */
    .section-header {
      display: flex;
      align-items: center;
      margin: 2rem 0 1.5rem 0;
      padding-bottom: 0.75rem;
      border-bottom: 2px solid #f0f0f0;
    }
    
    .section-header i {
      font-size: 1.5rem;
      margin-right: 0.75rem;
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    
    .section-header h3 {
      margin: 0;
      font-size: 1.25rem;
      font-weight: 700;
      color: #2c3e50;
    }
    
    /* Form Group Styling */
    .form-group label {
      font-weight: 600;
      color: #495057;
      margin-bottom: 0.75rem;
      display: flex;
      align-items: center;
      font-size: 0.95rem;
    }
    
    .form-group label i {
      margin-right: 0.5rem;
      color: #667eea;
      font-size: 1rem;
    }
    
    .form-control {
      border-radius: 12px;
      border: 2px solid #e9ecef;
      padding: 0.875rem 1.25rem;
      transition: all 0.3s ease;
      font-size: 0.95rem;
    }
    
    .form-control:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
      transform: translateY(-1px);
    }
    
    /* Date Input Group */
    .date-input-group {
      display: flex;
      gap: 1rem;
      align-items: center;
    }
    
    .date-input-group .date-separator {
      font-weight: 700;
      color: #667eea;
      font-size: 1.25rem;
    }
    
    /* Select2 Enhanced Styling */
    .select2-container--default .select2-selection--single {
      border-radius: 12px;
      border: 2px solid #e9ecef;
      height: calc(3.25rem + 2px);
      padding: 0.5rem 0.75rem;
      transition: all 0.3s ease;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__rendered {
      line-height: 2.25rem;
      color: #495057;
      padding-left: 0.5rem;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: calc(3.25rem);
      right: 0.75rem;
    }
    
    .select2-container--default.select2-container--focus .select2-selection--single,
    .select2-container--default.select2-container--open .select2-selection--single {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.15);
    }
    
    /* Search Box */
    .search-box-wrapper {
      background: linear-gradient(135deg, rgba(102, 126, 234, 0.05) 0%, rgba(118, 75, 162, 0.05) 100%);
      padding: 2rem;
      border-radius: 15px;
      margin-top: 2rem;
      border: 2px dashed #667eea;
    }
    
    .search-input-group {
      position: relative;
      margin-top: 1rem;
    }
    
    .search-input-group input {
      padding-right: 120px;
      height: 60px;
      font-size: 1.1rem;
      border-radius: 15px;
      border: 3px solid #e9ecef;
    }
    
    .search-input-group input:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.3rem rgba(102, 126, 234, 0.15);
    }
    
    .search-input-group .search-btn {
      position: absolute;
      right: 5px;
      top: 50%;
      transform: translateY(-50%);
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      color: white;
      padding: 0 2rem;
      height: 50px;
      border-radius: 12px;
      font-weight: 600;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }
    
    .search-input-group .search-btn:hover {
      transform: translateY(-50%) scale(1.05);
      box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4);
    }
    
    /* Action Buttons */
    .btn-modern-primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      color: white;
      padding: 0.875rem 2rem;
      border-radius: 12px;
      font-weight: 600;
      font-size: 1.05rem;
      transition: all 0.3s ease;
      box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
    }
    
    .btn-modern-primary:hover {
      transform: translateY(-3px);
      box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
      color: white;
    }
    
    .btn-modern-secondary {
      background: white;
      border: 2px solid #cbd5e0;
      color: #4a5568;
      padding: 0.875rem 2rem;
      border-radius: 12px;
      font-weight: 600;
      font-size: 1.05rem;
      transition: all 0.3s ease;
    }
    
    .btn-modern-secondary:hover {
      background: #f7fafc;
      border-color: #a0aec0;
      transform: translateY(-3px);
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .action-buttons {
      display: flex;
      gap: 1rem;
      justify-content: center;
      margin-top: 2.5rem;
      padding-top: 2rem;
      border-top: 2px solid #f0f0f0;
    }
    
    /* Filter Grid */
    .filter-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 1.5rem;
      margin-bottom: 2rem;
    }
    
    /* Animations */
    @keyframes fadeInDown {
      from {
        opacity: 0;
        transform: translateY(-30px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }
    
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
    
    /* Breadcrumb */
    .breadcrumb-modern {
      background: transparent;
      padding: 0;
      margin: 1rem 0 0 0;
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
    }
    
    .breadcrumb-modern .breadcrumb-item + .breadcrumb-item::before {
      color: rgba(255,255,255,0.5);
    }
    
    .breadcrumb-modern .breadcrumb-item.active {
      color: white;
    }
    
    /* Helper Text */
    .helper-text {
      font-size: 0.875rem;
      color: #6c757d;
      margin-top: 0.5rem;
      font-style: italic;
    }
    
    .helper-text i {
      color: #667eea;
      margin-right: 0.25rem;
    }
    
    /* Responsive */
    @media (max-width: 768px) {
      .page-header-modern h1 {
        font-size: 1.75rem;
      }
      
      .search-card {
        padding: 1.5rem;
      }
      
      .filter-grid {
        grid-template-columns: 1fr;
      }
      
      .date-input-group {
        flex-direction: column;
        gap: 0.5rem;
      }
      
      .action-buttons {
        flex-direction: column;
      }
      
      .search-input-group input {
        font-size: 1rem;
        height: 50px;
      }
      
      .search-input-group .search-btn {
        position: static;
        transform: none;
        width: 100%;
        margin-top: 0.5rem;
      }
      
      .search-input-group .search-btn:hover {
        transform: scale(1.02);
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
  @include('litigation::layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')


  <div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-header-modern">
          <div class="row align-items-center">
            <div class="col-lg-8">
              <h1><i class="fas fa-search mr-3"></i>Advanced Opponent Trademarks Search</h1>
              <p>Find opponent trademarks using multiple filters and search criteria</p>
            </div>
            <div class="col-lg-4 text-right">
              <a href="{{ route('litigation') }}" class="btn btn-light mr-2">
                <i class="fas fa-arrow-left mr-1"></i> Back to Dashboard
              </a>
              <a href="{{ route('litigation.opponent-trademarks.index') }}" class="btn btn-outline-light">
                <i class="fas fa-list mr-1"></i> View All
              </a>
            </div>
          </div>
          <nav aria-label="breadcrumb" class="mt-3">
            <ol class="breadcrumb breadcrumb-modern">
              <li class="breadcrumb-item"><a href="{{ route('home') }}"><i class="fas fa-home mr-1"></i>Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Litigation</a></li>
              <li class="breadcrumb-item"><a href="{{ route('litigation.opponent-trademarks.index') }}">Opponent Trademarks</a></li>
              <li class="breadcrumb-item active">Reports</li>
            </ol>
          </nav>
        </div>
      </div>
    </div>
    
    <!-- Main content -->
    <section class="content">
        <div class="container-fluid">
            <div class="row justify-content-center">
                <div class="col-lg-11">
                    <div class="search-card">
                        <div class="search-card-header">
                            <h2><i class="fas fa-filter"></i> Filter & Search Opponent Trademarks</h2>
                            <p>Use the filters below to narrow down your search results</p>
                        </div>

                        <form action="{{ route('litigation.opponent-trademarks.report.result') }}" method="GET"> 
                            <!-- Basic Filters Section -->
                            <div class="section-header">
                                <i class="fas fa-sliders-h"></i>
                                <h3>Basic Filters</h3>
                            </div>
                            
                            <div class="filter-grid">
                                <div class="form-group">
                                    <label><i class="fas fa-flag"></i> Status</label>
                                    <select class="select2" name="methodes" style="width: 100%;" data-placeholder="Select status">
                                        <option value="0">All Statuses</option>
                                        @foreach ($methodes as $methode)
                                            <option value="{{ $methode->id }}">{{ $methode->_methode_name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="helper-text"><i class="fas fa-info-circle"></i> Filter by status</p>
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-globe"></i> Country</label>
                                    <select class="select2" name="countries" style="width: 100%;" data-placeholder="Select country">
                                        <option value="0">All Countries</option>
                                        @foreach ($countries as $country)
                                            <option value="{{ $country->id }}">{{ $country->name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="helper-text"><i class="fas fa-info-circle"></i> Filter by jurisdiction</p>
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-building"></i> Client</label>
                                    <select class="select2" name="clients" style="width: 100%;" data-placeholder="Select client">
                                        <option value="0">All Clients</option>
                                        @foreach ($clients as $client)
                                            <option value="{{ $client->id }}">{{ $client->client_name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="helper-text"><i class="fas fa-info-circle"></i> Filter by client name</p>
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-user-tie"></i> Assigned To</label>
                                    <select class="select2" name="users" style="width: 100%;" data-placeholder="Select user">
                                        <option value="0">All Users</option>
                                        @foreach ($users as $user)
                                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="helper-text"><i class="fas fa-info-circle"></i> Filter by assigned user</p>
                                </div>

                                <div class="form-group">
                                    <label><i class="fas fa-gavel"></i> Procedure</label>
                                    <select class="select2" name="procedures" style="width: 100%;" data-placeholder="Select procedure">
                                        <option value="0">All Procedures</option>
                                        @foreach ($procedures as $procedure)
                                            <option value="{{ $procedure->id }}">{{ $procedure->procedure_name }}</option>
                                        @endforeach
                                    </select>
                                    <p class="helper-text"><i class="fas fa-info-circle"></i> Filter by procedure</p>
                                </div>

                                <div class="form-group">
                                    <label><i class="fas fa-folder"></i> Related Case</label>
                                    <select class="select2" name="cases" style="width: 100%;" data-placeholder="Select case">
                                        <option value="0">All Cases</option>
                                        @foreach ($cases as $case)
                                            <option value="{{ $case->id }}">{{ $case->aiptref }} - {{ $case->title }}</option>
                                        @endforeach
                                    </select>
                                    <p class="helper-text"><i class="fas fa-info-circle"></i> Filter by related case</p>
                                </div>
                            </div>
                            
                            <!-- Date Filters Section -->
                            <div class="section-header">
                                <i class="fas fa-calendar-alt"></i>
                                <h3>Date Range Filters</h3>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-calendar-check"></i> Filing Date Range</label>
                                        <div class="date-input-group">
                                            <input type="date" class="form-control" name="starts_at" placeholder="Start date">
                                            <span class="date-separator">→</span>
                                            <input type="date" class="form-control" name="ends_at" placeholder="End date">
                                        </div>
                                        <p class="helper-text"><i class="fas fa-info-circle"></i> Filter by filing date</p>
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label><i class="fas fa-calendar-plus"></i> Creation Date Range</label>
                                        <div class="date-input-group">
                                            <input type="date" class="form-control" name="starts_create_at" placeholder="Start date">
                                            <span class="date-separator">→</span>
                                            <input type="date" class="form-control" name="ends_create_at" placeholder="End date">
                                        </div>
                                        <p class="helper-text"><i class="fas fa-info-circle"></i> Filter by system creation date</p>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Search Section -->
                            <div class="search-box-wrapper">
                                <div class="section-header" style="border-bottom: none; margin: 0 0 1rem 0;">
                                    <i class="fas fa-search"></i>
                                    <h3>Keyword Search</h3>
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-list"></i> Search Field Type</label>
                                    <select class="select2" name="type" style="width: 100%;">
                                        <option value="">Select search field</option>
                                        <option value="1">Opponent Name</option>
                                        <option value="2">Reference</option>
                                        <option value="3">Filing Number</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label><i class="fas fa-keyboard"></i> Search Keywords</label>
                                    <div class="search-input-group">
                                        <input type="search" 
                                               class="form-control" 
                                               placeholder="Type your search keywords here..." 
                                               name="search">
                                        <button type="submit" class="search-btn">
                                            <i class="fas fa-search mr-2"></i>Search
                                        </button>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Action Buttons -->
                            <div class="action-buttons">
                                <button type="submit" class="btn btn-modern-primary">
                                    <i class="fas fa-search mr-2"></i>Generate Report
                                </button>
                                <button type="reset" class="btn btn-modern-secondary" onclick="resetForm()">
                                    <i class="fas fa-redo mr-2"></i>Reset Filters
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
  </div>

  @include('litigation::layouts.footer')
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('litigation::layouts.footerscript')

<script>
  $(document).ready(function() {
    $('.select2').select2({
      theme: 'bootstrap4',
      allowClear: true
    });
  });

  function resetForm() {
    $('.select2').val(null).trigger('change');
    $('input[type="date"]').val('');
    $('input[type="search"]').val('');
  }
</script>

</body>
</html>

