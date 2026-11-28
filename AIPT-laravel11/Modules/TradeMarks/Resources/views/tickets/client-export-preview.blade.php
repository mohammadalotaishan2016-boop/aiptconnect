<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Select Trademarks to Export</title>

  @include('layouts.headerscript')
  
  <style>
    .trademark-row:hover {
      background-color: #f8f9fa;
    }
    .status-badge {
      padding: 5px 10px;
      border-radius: 4px;
      font-weight: bold;
      display: inline-block;
    }
    .select-info {
      position: sticky;
      top: 0;
      z-index: 100;
      background: white;
      padding: 10px;
      border-bottom: 2px solid #dee2e6;
    }
    .table-responsive {
      max-height: 600px;
      overflow-y: auto;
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
            <h1 class="m-0">Select Trademarks to Export</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('trademarkstkts.index') }}">Trademarks</a></li>
              <li class="breadcrumb-item"><a href="{{ route('trademarkstkts.client-export-form') }}">Client Export</a></li>
              <li class="breadcrumb-item active">Select Trademarks</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        
        <!-- Success/Error Messages -->
        @if(session('error'))
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <!-- Export Form Card -->
        <div class="card card-primary">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-file-excel"></i> {{ $client->client_name }} - Trademarks ({{ $start_date }} to {{ $end_date }})
            </h3>
          </div>
          
          <form action="{{ route('trademarkstkts.export-client') }}" method="POST" id="exportForm">
            @csrf
            
            <!-- Hidden fields to pass the client and date info -->
            <input type="hidden" name="client_id" value="{{ $client->id }}">
            <input type="hidden" name="start_date" value="{{ $start_date }}">
            <input type="hidden" name="end_date" value="{{ $end_date }}">
            
            <div class="card-body">
              
              @if($trademarks->count() > 0)
                <!-- Selection Info Bar -->
                <div class="select-info">
                  <div class="row align-items-center">
                    <div class="col-md-6">
                      <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="select_all">
                        <label class="custom-control-label" for="select_all">
                          <strong>Select All / Deselect All</strong>
                        </label>
                      </div>
                    </div>
                    <div class="col-md-6 text-right">
                      <span class="badge badge-info badge-lg" id="selection_count">
                        <i class="fas fa-check-square"></i> <span id="count">0</span> selected out of {{ $trademarks->count() }}
                      </span>
                    </div>
                  </div>
                </div>

                <!-- Trademarks Table -->
                <div class="table-responsive mt-3">
                  <table class="table table-bordered table-hover" id="trademarksTable">
                    <thead class="thead-light">
                      <tr>
                        <th style="width: 50px;">
                          <input type="checkbox" id="select_all_header" title="Select All">
                        </th>
                        <th>Created</th>
                        <th>AIPT Ref.</th>
                        <th>Procedure</th>
                        <th>TM Name</th>
                        <th>Filing No.</th>
                        <th>Class</th>
                        <th>Country</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($trademarks as $trademark)
                        <tr class="trademark-row">
                          <td class="text-center">
                            <input type="checkbox" 
                                   class="trademark-checkbox" 
                                   name="trademark_ids[]" 
                                   value="{{ $trademark->id }}"
                                   data-name="{{ $trademark->trademark_name }}">
                          </td>
                          <td>{{ $trademark->created_at ? date('Y-m-d', strtotime($trademark->created_at)) : 'N/A' }}</td>
                          <td>{{ $trademark->aiptref ?? 'N/A' }}</td>
                          <td>{{ $trademark->procedure_name ?? 'N/A' }}</td>
                          <td><strong>{{ $trademark->trademark_name ?? 'N/A' }}</strong></td>
                          <td>{{ $trademark->filing_no ?? 'N/A' }}</td>
                          <td>{{ $trademark->class ?? 'N/A' }}</td>
                          <td>{{ $trademark->country_name ?? 'N/A' }}</td>
                          <td>
                            @if($trademark->status)
                              <span class="status-badge" 
                                    style="background-color: {{ $trademark->status_color ?? '#6c757d' }}; 
                                           color: {{ $trademark->text_color ?? '#ffffff' }};">
                                {{ $trademark->status }}
                              </span>
                            @else
                              <span class="badge badge-secondary">N/A</span>
                            @endif
                          </td>
                        </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>

                <!-- Information Alert -->
                <div class="alert alert-info mt-3">
                  <h5><i class="icon fas fa-info-circle"></i> Instructions</h5>
                  <ul class="mb-0">
                    <li>Select the trademarks you want to export by checking the boxes</li>
                    <li>Use "Select All" to quickly select or deselect all trademarks</li>
                    <li>At least one trademark must be selected to export</li>
                    <li>The exported Excel file will include only the selected trademarks</li>
                  </ul>
                </div>

              @else
                <!-- No Results -->
                <div class="alert alert-warning">
                  <h5><i class="icon fas fa-exclamation-triangle"></i> No Trademarks Found</h5>
                  <p class="mb-0">No trademarks found for <strong>{{ $client->client_name }}</strong> between <strong>{{ $start_date }}</strong> and <strong>{{ $end_date }}</strong>.</p>
                </div>
              @endif

            </div>

            <div class="card-footer">
              @if($trademarks->count() > 0)
                <button type="submit" class="btn btn-success btn-lg" id="exportButton" disabled>
                  <i class="fas fa-download"></i> Export Selected Trademarks (<span id="export_count">0</span>)
                </button>
              @endif
              <a href="{{ route('trademarkstkts.client-export-form') }}" class="btn btn-secondary btn-lg">
                <i class="fas fa-arrow-left"></i> Back to Form
              </a>
            </div>

          </form>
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

<script>
  $(function () {
    const checkboxes = $('.trademark-checkbox');
    const selectAllCheckbox = $('#select_all');
    const selectAllHeaderCheckbox = $('#select_all_header');
    const exportButton = $('#exportButton');
    const countSpan = $('#count');
    const exportCountSpan = $('#export_count');

    // Function to update selection count
    function updateSelectionCount() {
      const checkedCount = checkboxes.filter(':checked').length;
      countSpan.text(checkedCount);
      exportCountSpan.text(checkedCount);
      
      // Enable/disable export button based on selection
      if (checkedCount > 0) {
        exportButton.prop('disabled', false);
      } else {
        exportButton.prop('disabled', true);
      }

      // Update select all checkboxes
      const allChecked = checkedCount === checkboxes.length;
      const someChecked = checkedCount > 0;
      
      selectAllCheckbox.prop('checked', allChecked);
      selectAllHeaderCheckbox.prop('checked', allChecked);
      selectAllCheckbox.prop('indeterminate', someChecked && !allChecked);
      selectAllHeaderCheckbox.prop('indeterminate', someChecked && !allChecked);
    }

    // Select All / Deselect All functionality
    function toggleSelectAll(checked) {
      checkboxes.prop('checked', checked);
      updateSelectionCount();
    }

    selectAllCheckbox.on('change', function() {
      toggleSelectAll($(this).prop('checked'));
    });

    selectAllHeaderCheckbox.on('change', function() {
      toggleSelectAll($(this).prop('checked'));
    });

    // Individual checkbox change
    checkboxes.on('change', function() {
      updateSelectionCount();
    });

    // Form submission validation
    $('#exportForm').on('submit', function(e) {
      const checkedCount = checkboxes.filter(':checked').length;
      
      if (checkedCount === 0) {
        e.preventDefault();
        alert('Please select at least one trademark to export.');
        return false;
      }

      // Show loading state
      exportButton.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Generating Excel...');
      
      return true;
    });

    // Initialize count on page load
    updateSelectionCount();

    // Row click to toggle checkbox (optional enhancement)
    $('.trademark-row').on('click', function(e) {
      if (!$(e.target).is('input[type="checkbox"]')) {
        const checkbox = $(this).find('.trademark-checkbox');
        checkbox.prop('checked', !checkbox.prop('checked')).trigger('change');
      }
    });
  });
</script>

</body>
</html>

