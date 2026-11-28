<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Export Client Trademarks</title>

  @include('layouts.headerscript')
  
  <!-- Custom Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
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
  <div class="content-wrapper" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh;">
    <!-- Content Header (Page header) -->
    <div class="content-header py-4">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-12 text-center">
            <div class="page-header-content">
              <div class="header-icon mb-3">
                <i class="fas fa-file-excel fa-3x text-white" style="text-shadow: 0 4px 6px rgba(0,0,0,0.2);"></i>
              </div>
              <h1 class="m-0 text-white font-weight-bold" style="font-family: 'Inter', sans-serif; font-size: 2.5rem; text-shadow: 0 2px 4px rgba(0,0,0,0.2);">
                Export Client Trademarks
              </h1>
              <p class="text-white-50 mt-2" style="font-size: 1.1rem;">
                Customize and generate professional Excel reports with drag & drop column ordering
              </p>
            </div>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content pb-5">
      <div class="container-fluid">
        
        <!-- Success/Error Messages -->
        @if(session('success'))
          <div class="alert alert-success alert-dismissible fade show shadow-lg modern-alert" role="alert" style="border-left: 4px solid #28a745;">
            <i class="fas fa-check-circle fa-lg"></i> <strong>Success!</strong> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        @if(session('error'))
          <div class="alert alert-danger alert-dismissible fade show shadow-lg modern-alert" role="alert" style="border-left: 4px solid #dc3545;">
            <i class="fas fa-exclamation-circle fa-lg"></i> <strong>Error!</strong> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        @if ($errors->any())
          <div class="alert alert-danger alert-dismissible fade show shadow-lg modern-alert" style="border-left: 4px solid #dc3545;">
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
            <strong><i class="fas fa-exclamation-triangle"></i> Validation Errors:</strong><br><br>
            <ul class="mb-0">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <!-- Export Form Card -->
        <div class="card modern-card shadow-lg" style="border-radius: 20px; border: none; overflow: hidden;">
          <div class="card-header modern-card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; padding: 25px;">
            <h3 class="card-title text-white" style="font-size: 1.5rem; font-weight: 600;">
              <i class="fas fa-magic"></i> Configure Your Export
            </h3>
            <div class="card-tools">
              <span class="badge badge-light badge-pill px-3 py-2" style="font-size: 0.9rem;">
                <i class="fas fa-star text-warning"></i> Smart Export
              </span>
            </div>
          </div>
          
          <form action="{{ route('trademarkstkts.export-client') }}" method="POST" id="exportForm">
            @csrf
            
            <div class="card-body" style="padding: 35px; background: #f8f9fe;">
              
              <!-- Step 1: Client & Date Field Selection -->
              <div class="step-section mb-4">
                <div class="step-header mb-4">
                  <span class="step-number">1</span>
                  <h4 class="step-title">Client & Date Field Selection</h4>
                </div>
                
                <div class="row">
                  <!-- Client Selection -->
                  <div class="col-md-6 mb-4">
                    <div class="modern-form-group">
                      <label for="client_id" class="modern-label">
                        <i class="fas fa-user-tie text-primary"></i> Select Client <span class="text-danger">*</span>
                      </label>
                      <select class="form-control modern-select select2" id="client_id" name="client_id" style="width: 100%;" required>
                        <option value="">🔍 Search and select a client...</option>
                        @foreach($clients as $client)
                          <option value="{{ $client->id }}" {{ old('client_id') == $client->id ? 'selected' : '' }}>
                            {{ $client->client_name }}
                          </option>
                        @endforeach
                      </select>
                      <small class="form-text text-muted mt-2">
                        <i class="fas fa-info-circle"></i> Choose the client whose trademarks you want to export
                      </small>
                    </div>
                  </div>

                  <!-- Date Field Selection (affects both filtering and sorting) -->
                  <div class="col-md-6 mb-4">
                    <div class="modern-form-group">
                      <label for="sort_by" class="modern-label">
                        <i class="fas fa-calendar-alt text-primary"></i> Filter & Sort By <span class="text-danger">*</span>
                      </label>
                      <select class="form-control modern-input" id="sort_by" name="sort_by" required>
                        <option value="received_date" selected>📥 Received Date</option>
                        <option value="creation_date">📅 System Created Date</option>
                        <option value="filing_date">📄 Filing Date</option>
                        <option value="renewal_date">🔄 Renewal Date</option>
                      </select>
                      <small class="form-text text-muted mt-2">
                        <i class="fas fa-info-circle"></i> Date range below will filter & sort by this field
                      </small>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Step 2: Date Range & Options -->
              <div class="step-section mb-4">
                <div class="step-header mb-4">
                  <span class="step-number">2</span>
                  <h4 class="step-title">Date Range & Options</h4>
                </div>
                
                <div class="row">
                  <!-- Export All Option -->
                  <div class="col-md-12 mb-4">
                    <div class="modern-form-group">
                      <div class="custom-control custom-checkbox" style="padding: 15px; background: #e8f5e9; border-radius: 10px; border: 2px solid #4caf50;">
                        <input type="checkbox" class="custom-control-input" id="export_all" name="export_all" value="1" {{ old('export_all') ? 'checked' : '' }}>
                        <label class="custom-control-label" for="export_all" style="font-weight: 600; color: #2e7d32;">
                          <i class="fas fa-list-ul text-success"></i> <strong>Export All Trademarks for this Client</strong>
                        </label>
                        <br>
                        <small class="form-text text-muted mt-2" style="margin-left: 24px;">
                          <i class="fas fa-info-circle"></i> Check this to export all trademarks regardless of date range
                        </small>
                      </div>
                    </div>
                  </div>

                  <!-- Date Range -->
                  <div class="col-md-4">
                    <div class="modern-form-group">
                      <label for="start_date" class="modern-label" id="start_date_label">
                        <i class="fas fa-calendar-plus text-success"></i> Start Received Date <span class="text-danger date-required">*</span>
                      </label>
                      <input type="date" 
                             class="form-control modern-input" 
                             id="start_date" 
                             name="start_date" 
                             value="{{ old('start_date', date('Y-01-01')) }}">
                      <small class="form-text text-muted mt-2">
                        <i class="fas fa-arrow-right"></i> From date (inclusive)
                      </small>
                    </div>
                  </div>

                  <div class="col-md-4">
                    <div class="modern-form-group">
                      <label for="end_date" class="modern-label" id="end_date_label">
                        <i class="fas fa-calendar-check text-danger"></i> End Received Date <span class="text-danger date-required">*</span>
                      </label>
                      <input type="date" 
                             class="form-control modern-input" 
                             id="end_date" 
                             name="end_date" 
                             value="{{ old('end_date', date('Y-m-d')) }}">
                      <small class="form-text text-muted mt-2">
                        <i class="fas fa-arrow-left"></i> To date (inclusive)
                      </small>
                    </div>
                  </div>

                  <!-- Sort Direction -->
                  <div class="col-md-4">
                    <div class="modern-form-group">
                      <label for="sort_direction" class="modern-label">
                        <i class="fas fa-arrows-alt-v text-success"></i> Sort Direction <span class="text-danger">*</span>
                      </label>
                      <select class="form-control modern-input" id="sort_direction" name="sort_direction" required>
                        <option value="desc" selected>Descending (Newest First)</option>
                        <option value="asc">Ascending (Oldest First)</option>
                      </select>
                      <small class="form-text text-muted mt-2">
                        <i class="fas fa-info-circle"></i> Choose sort order
                      </small>
                    </div>
                  </div>
                </div>
                
                <!-- Visual indicator showing which date field is being used -->
                <div class="alert alert-info mt-3 mb-0" style="border-radius: 10px; border-left: 4px solid #17a2b8;">
                  <i class="fas fa-lightbulb text-warning"></i>
                  <strong>Filtering by:</strong> <span id="filterFieldLabel">Received Date</span> — Records will be filtered and sorted by this date field
                </div>
              </div>

              <!-- Step 3: Column Selection -->
              <div class="step-section">
                <div class="step-header mb-4">
                  <span class="step-number">3</span>
                  <h4 class="step-title">Customize Columns & Order</h4>
                </div>
                
                <div class="modern-column-card shadow-sm">
                  <div class="column-card-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap">
                      <div class="header-left mb-2 mb-md-0">
                        <h5 class="mb-1">
                          <i class="fas fa-columns text-primary"></i> Column Selection
                        </h5>
                        <p class="text-muted small mb-0">
                          <i class="fas fa-hand-pointer"></i> Drag the <i class="fas fa-grip-vertical"></i> handle to reorder • Check to select
                        </p>
                      </div>
                      <div class="header-right">
                        <button type="button" class="btn btn-success btn-sm modern-btn mr-2" id="selectAllColumns">
                          <i class="fas fa-check-double"></i> Select All
                        </button>
                        <button type="button" class="btn btn-outline-secondary btn-sm modern-btn" id="deselectAllColumns">
                          <i class="fas fa-times"></i> Clear All
                        </button>
                      </div>
                    </div>
                  </div>
                  
                  <div class="column-card-body"  style="padding: 20px; background: white; border-radius: 0 0 15px 15px;">
                    <div class="column-counter mb-3 text-center">
                      <div class="counter-badge">
                        <i class="fas fa-check-circle text-success"></i>
                        <strong><span id="columnCount">12</span></strong> columns selected
                        <span class="text-muted">• Ready to export!</span>
                      </div>
                    </div>
                    
                    <div class="row">
                      <div class="col-md-12">
                        <div id="sortableColumns" class="list-group">
                          <!-- Sortable column items - Reordered as per user request -->
                          
                          <!-- 1. Received Date -->
                          <div class="list-group-item column-item" data-column="received_date">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_received_date" value="received_date" checked>
                              <label class="custom-control-label" for="col_received_date">
                                📥 Received Date
                              </label>
                            </div>
                          </div>
                          
                          <!-- 2. AIPT Reference (Ref) -->
                          <div class="list-group-item column-item" data-column="aiptref">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_aiptref" value="aiptref" checked>
                              <label class="custom-control-label" for="col_aiptref">
                                🔖 AIPT Reference
                              </label>
                            </div>
                          </div>
                          
                          <!-- 3. Procedure -->
                          <div class="list-group-item column-item" data-column="procedure">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_procedure" value="procedure" checked>
                              <label class="custom-control-label" for="col_procedure">
                                📋 Procedure
                              </label>
                            </div>
                          </div>
                          
                          <!-- 4. Logo -->
                          <div class="list-group-item column-item" data-column="logo">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_logo" value="logo" checked>
                              <label class="custom-control-label" for="col_logo">
                                🖼️ Trademark Logo
                              </label>
                            </div>
                          </div>
                          
                          <!-- 5. Trademark Name -->
                          <div class="list-group-item column-item" data-column="trademark_name">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_trademark_name" value="trademark_name" checked>
                              <label class="custom-control-label" for="col_trademark_name">
                                ™️ Trademark Name
                              </label>
                            </div>
                          </div>
                          
                          <!-- 6. Filing Date -->
                          <div class="list-group-item column-item" data-column="filing_date">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_filing_date" value="filing_date" checked>
                              <label class="custom-control-label" for="col_filing_date">
                                📄 Filing Date
                              </label>
                            </div>
                          </div>
                          
                          <!-- 7. Filing Number -->
                          <div class="list-group-item column-item" data-column="filing_no">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_filing_no" value="filing_no" checked>
                              <label class="custom-control-label" for="col_filing_no">
                                📝 Filing Number
                              </label>
                            </div>
                          </div>
                          
                          <!-- 8. Class -->
                          <div class="list-group-item column-item" data-column="class">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_class" value="class" checked>
                              <label class="custom-control-label" for="col_class">
                                🏷️ Class
                              </label>
                            </div>
                          </div>
                          
                          <!-- 9. Country -->
                          <div class="list-group-item column-item" data-column="country">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_country" value="country" checked>
                              <label class="custom-control-label" for="col_country">
                                🌍 Country
                              </label>
                            </div>
                          </div>
                          
                          <!-- 10. Client Name -->
                          <div class="list-group-item column-item" data-column="client_name">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_client_name" value="client_name" checked>
                              <label class="custom-control-label" for="col_client_name">
                                👤 Client Name
                              </label>
                            </div>
                          </div>
                          
                          <!-- 11. Status -->
                          <div class="list-group-item column-item" data-column="status">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_status" value="status" checked>
                              <label class="custom-control-label" for="col_status">
                                🚦 Status
                              </label>
                            </div>
                          </div>
                          
                          <!-- 12. Client Comments -->
                          <div class="list-group-item column-item" data-column="client_comments">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_client_comments" value="client_comments" checked>
                              <label class="custom-control-label" for="col_client_comments">
                                💬 Client Comments
                              </label>
                            </div>
                          </div>
                          
                          <!-- Additional columns (unchecked by default) -->
                          
                          <!-- System Created Date -->
                          <div class="list-group-item column-item" data-column="creation_date">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_creation_date" value="creation_date">
                              <label class="custom-control-label" for="col_creation_date">
                                📅 System Created Date
                              </label>
                            </div>
                          </div>
                          
                          <!-- Renewal Date -->
                          <div class="list-group-item column-item" data-column="renewal_date">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_renewal_date" value="renewal_date">
                              <label class="custom-control-label" for="col_renewal_date">
                                🔄 Renewal Date
                              </label>
                            </div>
                          </div>
                          
                          <!-- Registration Number -->
                          <div class="list-group-item column-item" data-column="register_no">
                            <span class="drag-handle">
                              <i class="fas fa-grip-vertical text-muted"></i>
                            </span>
                            <div class="custom-control custom-checkbox d-inline-block ml-2">
                              <input type="checkbox" class="custom-control-input column-checkbox" 
                                     id="col_register_no" value="register_no">
                              <label class="custom-control-label" for="col_register_no">
                                ✅ Registration No.
                              </label>
                            </div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

            </div>

            <div class="card-footer modern-footer" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border: none; padding: 30px; text-align: center;">
              <button type="submit" class="btn btn-lg btn-light modern-export-btn shadow-lg" id="exportButton" style="padding: 15px 40px; font-size: 1.1rem; border-radius: 50px; font-weight: 600;">
                <i class="fas fa-download mr-2"></i> Generate Excel Report
              </button>
              <a href="{{ route('trademarkstkts.index') }}" class="btn btn-lg btn-outline-light modern-cancel-btn ml-3" style="padding: 15px 30px; font-size: 1.1rem; border-radius: 50px; border-width: 2px;">
                <i class="fas fa-arrow-left mr-2"></i> Back to List
              </a>
              
              <div class="mt-4 text-white-50 small">
                <i class="fas fa-info-circle"></i> Your export will include <strong id="export_count_footer">12</strong> columns in custom order
              </div>
            </div>

          </form>
        </div>
        
        <!-- Help Card -->
        <div class="card mt-4 shadow-sm" style="border-radius: 15px; border: none; background: rgba(255,255,255,0.9);">
          <div class="card-body text-center py-4">
            <h5 class="mb-3"><i class="fas fa-question-circle text-info"></i> Need Help?</h5>
            <p class="text-muted mb-2">
              This tool allows you to export trademark data with customizable columns and ordering.
            </p>
            <div class="row text-left mt-4">
              <div class="col-md-4 mb-3">
                <div class="help-item">
                  <i class="fas fa-check text-success fa-lg mb-2"></i>
                  <h6>Select Columns</h6>
                  <small class="text-muted">Check which data fields you want</small>
                </div>
              </div>
              <div class="col-md-4 mb-3">
                <div class="help-item">
                  <i class="fas fa-arrows-alt text-primary fa-lg mb-2"></i>
                  <h6>Reorder</h6>
                  <small class="text-muted">Drag & drop to arrange columns</small>
                </div>
              </div>
              <div class="col-md-4 mb-3">
                <div class="help-item">
                  <i class="fas fa-file-excel text-warning fa-lg mb-2"></i>
                  <h6>Export</h6>
                  <small class="text-muted">Generate professional Excel report</small>
                </div>
              </div>
            </div>
          </div>
        </div>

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

<style>
  /* Global Styles */
  body {
    font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
  }
  
  /* Modern Alerts */
  .modern-alert {
    border-radius: 12px;
    padding: 20px;
    animation: slideInDown 0.5s ease-out;
  }
  
  @keyframes slideInDown {
    from {
      transform: translateY(-20px);
      opacity: 0;
    }
    to {
      transform: translateY(0);
      opacity: 1;
    }
  }
  
  /* Step Sections */
  .step-section {
    background: white;
    border-radius: 15px;
    padding: 25px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
  }
  
  .step-section:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.12);
  }
  
  .step-header {
    display: flex;
    align-items: center;
    gap: 15px;
  }
  
  .step-number {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    width: 40px;
    height: 40px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    font-size: 1.2rem;
    box-shadow: 0 4px 8px rgba(102, 126, 234, 0.3);
  }
  
  .step-title {
    margin: 0;
    font-weight: 600;
    color: #2d3748;
    font-size: 1.4rem;
  }
  
  /* Modern Form Groups */
  .modern-form-group {
    margin-bottom: 0;
  }
  
  .modern-label {
    font-weight: 600;
    color: #2d3748;
    margin-bottom: 10px;
    font-size: 1rem;
  }
  
  .modern-input,
  .modern-select {
    border: 2px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 16px;
    font-size: 1rem;
    transition: all 0.3s ease;
    background: white;
  }
  
  .modern-input:focus,
  .modern-select:focus {
    border-color: #667eea;
    box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    outline: none;
  }
  
  /* Modern Column Card */
  .modern-column-card {
    border-radius: 15px;
    overflow: hidden;
    border: none;
    background: white;
  }
  
  .column-card-header {
    background: linear-gradient(135deg, #f6f8fb 0%, #e9ecef 100%);
    padding: 20px;
    border-bottom: 2px solid #e2e8f0;
  }
  
  .modern-btn {
    border-radius: 8px;
    padding: 8px 20px;
    font-weight: 500;
    transition: all 0.3s ease;
    border: none;
  }
  
  .modern-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.15);
  }
  
  /* Counter Badge */
  .counter-badge {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    padding: 12px 30px;
    border-radius: 50px;
    display: inline-block;
    font-size: 1.1rem;
    box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    animation: pulse 2s ease-in-out infinite;
  }
  
  @keyframes pulse {
    0%, 100% {
      transform: scale(1);
    }
    50% {
      transform: scale(1.05);
    }
  }
  
  /* Column Items - Drag & Drop */
  .column-item {
    cursor: move;
    transition: all 0.3s ease;
    padding: 15px 20px;
    border-left: 4px solid transparent;
    border-radius: 10px;
    margin-bottom: 8px;
    background: #f8f9fe;
    border: 1px solid #e2e8f0;
  }
  
  .column-item:hover {
    background: linear-gradient(135deg, #e3f2fd 0%, #f3e5f5 100%);
    border-left-color: #667eea;
    transform: translateX(5px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  }
  
  .column-item.ui-sortable-helper {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-left-color: #fff;
    box-shadow: 0 8px 24px rgba(102, 126, 234, 0.4);
    transform: scale(1.05) rotate(2deg);
  }
  
  .column-item.ui-sortable-helper .custom-control-label,
  .column-item.ui-sortable-helper .drag-handle i {
    color: white !important;
  }
  
  .column-item.ui-sortable-placeholder {
    background: linear-gradient(45deg, #f0f0f0 25%, transparent 25%, transparent 75%, #f0f0f0 75%, #f0f0f0),
                linear-gradient(45deg, #f0f0f0 25%, transparent 25%, transparent 75%, #f0f0f0 75%, #f0f0f0);
    background-size: 20px 20px;
    background-position: 0 0, 10px 10px;
    border: 3px dashed #667eea;
    visibility: visible !important;
    height: 60px;
    border-radius: 10px;
  }
  
  .drag-handle {
    cursor: grab;
    padding: 5px 10px;
    transition: all 0.2s ease;
  }
  
  .drag-handle:hover {
    transform: scale(1.2);
  }
  
  .drag-handle:active {
    cursor: grabbing;
  }
  
  .drag-handle i {
    font-size: 18px;
    color: #cbd5e0;
    transition: color 0.2s ease;
  }
  
  .column-item:hover .drag-handle i {
    color: #667eea;
  }
  
  #sortableColumns {
    max-height: 500px;
    overflow-y: auto;
    padding: 10px;
    background: white;
    border-radius: 10px;
  }
  
  #sortableColumns::-webkit-scrollbar {
    width: 8px;
  }
  
  #sortableColumns::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 10px;
  }
  
  #sortableColumns::-webkit-scrollbar-thumb {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 10px;
  }
  
  .column-item .custom-control-label {
    font-weight: 500;
    user-select: none;
    font-size: 1rem;
    cursor: pointer;
  }
  
  .column-item .custom-control-input:checked ~ .custom-control-label {
    color: #667eea;
    font-weight: 600;
  }
  
  /* Export Button */
  .modern-export-btn {
    background: white;
    color: #667eea;
    font-weight: 600;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
  }
  
  .modern-export-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    background: white;
    color: #764ba2;
  }
  
  .modern-export-btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
  }
  
  .modern-cancel-btn {
    transition: all 0.3s ease;
  }
  
  .modern-cancel-btn:hover {
    background: white;
    color: #667eea;
    transform: translateY(-3px);
  }
  
  /* Help Items */
  .help-item {
    text-align: center;
    padding: 15px;
    border-radius: 10px;
    transition: all 0.3s ease;
  }
  
  .help-item:hover {
    background: #f8f9fe;
    transform: translateY(-5px);
  }
  
  /* Loading Animation */
  @keyframes spin {
    from {
      transform: rotate(0deg);
    }
    to {
      transform: rotate(360deg);
    }
  }
  
  .fa-spinner {
    animation: spin 1s linear infinite;
  }
  
  /* Responsive */
  @media (max-width: 768px) {
    .step-number {
      width: 35px;
      height: 35px;
      font-size: 1rem;
    }
    
    .step-title {
      font-size: 1.2rem;
    }
    
    .modern-export-btn,
    .modern-cancel-btn {
      width: 100%;
      margin-bottom: 10px;
    }
  }
</style>

<script>
  $(function () {
    // Initialize Select2 Elements
    $('.select2').select2({
      theme: 'bootstrap4',
      placeholder: '-- Select a Client --',
      allowClear: true
    });

    // Handle "Export All" checkbox
    function toggleDateFields() {
      var exportAll = $('#export_all').is(':checked');
      
      if (exportAll) {
        // Disable date fields and remove required attribute
        $('#start_date, #end_date').prop('required', false).prop('disabled', true);
        $('.date-required').hide();
        $('#start_date, #end_date').closest('.col-md-6').addClass('opacity-50');
      } else {
        // Enable date fields and add required attribute
        $('#start_date, #end_date').prop('required', true).prop('disabled', false);
        $('.date-required').show();
        $('#start_date, #end_date').closest('.col-md-6').removeClass('opacity-50');
      }
    }

    // Initialize on page load
    toggleDateFields();

    // Handle checkbox change
    $('#export_all').on('change', function() {
      toggleDateFields();
    });

    // Date validation
    $('#end_date').on('change', function() {
      var startDate = $('#start_date').val();
      var endDate = $(this).val();
      
      if (startDate && endDate && endDate < startDate) {
        alert('End date must be greater than or equal to start date');
        $(this).val(startDate);
      }
    });

    $('#start_date').on('change', function() {
      var startDate = $(this).val();
      var endDate = $('#end_date').val();
      
      if (startDate && endDate && endDate < startDate) {
        $('#end_date').val(startDate);
      }
    });

    // Initialize jQuery UI Sortable
    $('#sortableColumns').sortable({
      handle: '.drag-handle',
      placeholder: 'ui-sortable-placeholder',
      helper: 'clone',
      opacity: 0.8,
      cursor: 'grabbing',
      tolerance: 'pointer',
      start: function(e, ui) {
        ui.placeholder.height(ui.item.height());
      }
    });

    // Column selection functionality
    const columnCheckboxes = $('.column-checkbox');
    const columnCount = $('#columnCount');
    const exportButton = $('#exportButton');

    // Update column count
    function updateColumnCount() {
      const checked = columnCheckboxes.filter(':checked').length;
      columnCount.text(checked);
      $('#export_count_footer').text(checked);
      
      // Enable/disable export button based on selection
      if (checked > 0) {
        exportButton.prop('disabled', false);
        exportButton.removeClass('btn-secondary').addClass('btn-light');
      } else {
        exportButton.prop('disabled', true);
        exportButton.removeClass('btn-light').addClass('btn-secondary');
      }
    }

    // Select all columns
    $('#selectAllColumns').on('click', function() {
      columnCheckboxes.prop('checked', true);
      updateColumnCount();
    });

    // Deselect all columns
    $('#deselectAllColumns').on('click', function() {
      columnCheckboxes.prop('checked', false);
      updateColumnCount();
    });

    // Update count when checkbox changes
    columnCheckboxes.on('change', updateColumnCount);

    // Date field selection - updates labels dynamically
    const dateFieldLabels = {
      'received_date': 'Received Date',
      'creation_date': 'System Created Date',
      'filing_date': 'Filing Date',
      'renewal_date': 'Renewal Date'
    };
    
    function updateDateFieldLabels() {
      const sortBy = $('#sort_by').val();
      const label = dateFieldLabels[sortBy] || 'Received Date';
      
      // Update the info alert
      $('#filterFieldLabel').text(label);
      
      // Update the date input labels
      $('#start_date_label').html('<i class="fas fa-calendar-plus text-success"></i> Start ' + label + ' <span class="text-danger date-required">*</span>');
      $('#end_date_label').html('<i class="fas fa-calendar-check text-danger"></i> End ' + label + ' <span class="text-danger date-required">*</span>');
      
      console.log('Filter & Sort by: ' + label);
    }
    
    $('#sort_by').on('change', function() {
      updateDateFieldLabels();
    });
    
    // Initialize labels on page load
    updateDateFieldLabels();

    $('#sort_direction').on('change', function() {
      const direction = $(this).val();
      const label = $(this).find('option:selected').text();
      console.log('Sort direction: ' + label);
    });

    // Form validation and column ordering
    $('#exportForm').on('submit', function(e) {
      const checked = columnCheckboxes.filter(':checked').length;
      
      if (checked === 0) {
        e.preventDefault();
        alert('Please select at least one column to export.');
        return false;
      }
      
      // Remove existing column inputs to avoid duplicates
      $('input[name="columns[]"]').remove();
      
      // Get columns in the order they appear (after sorting)
      $('#sortableColumns .column-item').each(function() {
        const checkbox = $(this).find('.column-checkbox');
        if (checkbox.is(':checked')) {
          const columnValue = checkbox.val();
          // Create hidden input to maintain order
          $('<input>').attr({
            type: 'hidden',
            name: 'columns[]',
            value: columnValue
          }).appendTo('#exportForm');
        }
      });
      
      // Show loading state
      exportButton.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generating Excel...');
      
      return true;
    });

    // Initialize count
    updateColumnCount();
  });
</script>

</body>
</html>

