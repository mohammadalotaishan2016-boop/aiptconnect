<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Consolidate Procedures - TradeMarks</title>

  @include('layouts.headerscript')
  <style>
    .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px;
        padding-left: 12px;
    }
    
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }
    
    .select2-container--default .select2-selection--multiple {
        border: 1px solid #ced4da;
        border-radius: 0.25rem;
        min-height: 38px;
    }
    
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #667eea;
        border: 1px solid #5a67d8;
        color: white;
        border-radius: 4px;
        padding: 2px 8px;
        margin: 2px;
    }
    
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: white;
        margin-right: 5px;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-label {
        font-weight: 600;
        margin-bottom: 0.5rem;
    }
    
    .page-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 2rem;
        border-radius: 10px;
        margin-bottom: 2rem;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .page-header h1 {
        color: white;
        margin: 0;
        font-size: 2rem;
        font-weight: 600;
    }
    
    .page-header p {
        margin: 0.5rem 0 0 0;
        opacity: 0.9;
    }
    
    .consolidate-card {
        border: none;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        overflow: hidden;
    }
    
    .consolidate-card .card-header {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        padding: 1.25rem 1.5rem;
    }
    
    .consolidate-card .card-header h4 {
        margin: 0;
        font-size: 1.25rem;
        font-weight: 600;
        color: white;
    }
    
    .btn-back {
        background: #6c757d;
        border: none;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
    }
    
    .btn-back:hover {
        background: #5a6268;
        color: white;
    }
    
    .btn-consolidate {
        background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%);
        border: none;
        color: white;
        padding: 0.75rem 1.5rem;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.3s;
        box-shadow: 0 2px 4px rgba(229, 62, 62, 0.3);
    }
    
    .btn-consolidate:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(229, 62, 62, 0.4);
        color: white;
    }
    
    .procedure-badge {
        padding: 0.2rem 0.5rem;
        border-radius: 4px;
        font-size: 0.75rem;
        margin-left: 0.5rem;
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
            <h1 class="m-0">Consolidate Procedures</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('trademarks.dashboard') }}"><i class="fas fa-home"></i> Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('procedures.index') }}">Procedures</a></li>
              <li class="breadcrumb-item active">Consolidate</li>
            </ol>
          </div>
        </div>
      </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Page Header -->
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-12">
              <h1><i class="fas fa-compress-arrows-alt"></i> Consolidate Duplicate Procedures</h1>
              <p>Merge multiple procedures into one. All trademark tickets and requirements will be updated to reference the target procedure.</p>
            </div>
          </div>
        </div>

        <div class="row justify-content-center">
          <div class="col-md-10">
            <div class="card consolidate-card">
              <div class="card-header">
                <h4><i class="fas fa-object-group mr-2"></i> Procedure Consolidation</h4>
                <p class="mb-0 mt-2" style="opacity: 0.9; font-size: 0.9rem;">Select which procedure to keep and which ones to consolidate into it.</p>
              </div>
              <div class="card-body">
                @if ($errors->any())
                  <div class="alert alert-danger">
                    <strong>Whoops!</strong> There were some problems with your input.<br><br>
                    <ul>
                      @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                      @endforeach
                    </ul>
                  </div>
                @endif

                @if ($message = Session::get('error'))
                  <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    <strong>Error!</strong> {{ $message }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                @endif

                <form action="{{ route('procedures.consolidate.merge') }}" method="POST" id="consolidateForm">
                  @csrf
                  
                  <div class="form-group mb-4">
                    <label for="target_procedure_id" class="form-label">
                      <strong><i class="fas fa-bullseye text-success mr-1"></i> Target Procedure (Keep This One)</strong>
                      <span class="text-danger">*</span>
                    </label>
                    <select name="target_procedure_id" id="target_procedure_id" class="form-control select2" style="width: 100%;" required>
                      <option value="">Select the procedure to keep...</option>
                      @foreach($procedures as $procedure)
                        <option value="{{ $procedure->id }}" data-methode="{{ $procedure->_methode_name }}">
                          {{ $procedure->procedure_name }} (ID: {{ $procedure->id }}) - {{ $procedure->_methode_name ?? 'No Status' }}
                        </option>
                      @endforeach
                    </select>
                    <small class="form-text text-muted">
                      This procedure will be kept and all references will point to it.
                    </small>
                  </div>

                  <div class="form-group mb-4">
                    <label for="source_procedure_ids" class="form-label">
                      <strong><i class="fas fa-compress text-danger mr-1"></i> Source Procedures (Consolidate These)</strong>
                      <span class="text-danger">*</span>
                    </label>
                    <select name="source_procedure_ids[]" id="source_procedure_ids" class="form-control select2" multiple="multiple" style="width: 100%;" required>
                      @foreach($procedures as $procedure)
                        <option value="{{ $procedure->id }}" data-methode="{{ $procedure->_methode_name }}">
                          {{ $procedure->procedure_name }} (ID: {{ $procedure->id }}) - {{ $procedure->_methode_name ?? 'No Status' }}
                        </option>
                      @endforeach
                    </select>
                    <small class="form-text text-muted">
                      You can search and select multiple procedures. These will have their references updated to point to the target.
                    </small>
                  </div>

                  <div class="alert alert-warning">
                    <strong><i class="fas fa-exclamation-triangle mr-1"></i> Warning:</strong> This action will:
                    <ul class="mb-0 mt-2">
                      <li>Update all foreign key references in <strong>trademark tickets</strong></li>
                      <li>Update all foreign key references in <strong>requirements</strong></li>
                      <li>Source procedures will be <strong>preserved</strong> (not deleted)</li>
                      <li>You may want to manually delete or soft-delete source procedures afterward</li>
                    </ul>
                  </div>

                  <div class="form-group mb-4">
                    <label class="form-label">
                      <strong><i class="fas fa-chart-pie mr-1"></i> Impact Summary</strong>
                    </label>
                    <div id="impactSummary" class="border rounded p-3 bg-light">
                      <p class="text-muted mb-0"><i class="fas fa-info-circle mr-1"></i> Select procedures above to see the impact summary.</p>
                    </div>
                  </div>

                  <hr>

                  <div class="d-flex justify-content-between">
                    <a href="{{ route('procedures.index') }}" class="btn btn-back">
                      <i class="fas fa-arrow-left mr-1"></i> Back to Procedures
                    </a>
                    <button type="submit" class="btn btn-consolidate" id="consolidateBtn" disabled>
                      <i class="fas fa-compress-arrows-alt mr-1"></i> Consolidate Procedures
                    </button>
                  </div>
                </form>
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
<script>
$(document).ready(function() {
    // Initialize Select2 for target procedure (single select)
    $('#target_procedure_id').select2({
        placeholder: 'Select the procedure to keep...',
        allowClear: true,
        width: '100%',
        language: {
            noResults: function() {
                return "No procedures found. Try a different search term.";
            }
        }
    });

    // Initialize Select2 for source procedures (multiple select)
    $('#source_procedure_ids').select2({
        placeholder: 'Select procedures to consolidate...',
        allowClear: true,
        width: '100%',
        closeOnSelect: false,
        language: {
            noResults: function() {
                return "No procedures found. Try a different search term.";
            }
        }
    });

    // Form validation and confirmation
    $('#consolidateForm').on('submit', function(e) {
        const targetId = $('#target_procedure_id').val();
        const sourceIds = $('#source_procedure_ids').val();

        if (!targetId || !sourceIds || sourceIds.length === 0) {
            e.preventDefault();
            alert('Please select both target and source procedures.');
            return;
        }

        if (sourceIds.includes(targetId)) {
            e.preventDefault();
            alert('Target procedure cannot be in the source list.');
            return;
        }

        if (!confirm('Are you sure you want to consolidate these procedures?\n\nAll trademark tickets and requirements referencing the source procedures will be updated to reference the target procedure.\n\nThis action cannot be easily undone!')) {
            e.preventDefault();
            return;
        }
    });

    // Real-time validation feedback and impact summary
    $('#target_procedure_id, #source_procedure_ids').on('change', function() {
        validateForm();
        updateImpactSummary();
    });

    function validateForm() {
        const targetId = $('#target_procedure_id').val();
        const sourceIds = $('#source_procedure_ids').val();
        const consolidateBtn = $('#consolidateBtn');
        
        if (targetId && sourceIds && sourceIds.length > 0 && !sourceIds.includes(targetId)) {
            consolidateBtn.prop('disabled', false);
        } else {
            consolidateBtn.prop('disabled', true);
        }
    }

    function updateImpactSummary() {
        const targetId = $('#target_procedure_id').val();
        const sourceIds = $('#source_procedure_ids').val();
        const impactSummary = $('#impactSummary');

        if (!targetId || !sourceIds || sourceIds.length === 0) {
            impactSummary.html('<p class="text-muted mb-0"><i class="fas fa-info-circle mr-1"></i> Select procedures above to see the impact summary.</p>');
            return;
        }

        // Prevent self-consolidation
        if (sourceIds.includes(targetId)) {
            impactSummary.html('<p class="text-danger mb-0"><i class="fas fa-times-circle mr-1"></i> Error: Target procedure cannot be in the source list!</p>');
            return;
        }

        const targetText = $('#target_procedure_id option:selected').text();
        let sourceText = '';
        sourceIds.forEach(id => {
            const optionText = $(`#source_procedure_ids option[value="${id}"]`).text();
            sourceText += `<li class="mb-1">${optionText}</li>`;
        });

        const summary = `
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-success"><i class="fas fa-check-circle mr-1"></i> Target Procedure (Will Keep):</h6>
                    <p class="mb-2 ml-3"><strong>${targetText}</strong></p>
                </div>
                <div class="col-md-6">
                    <h6 class="text-warning"><i class="fas fa-exchange-alt mr-1"></i> Source Procedures (Will Update References):</h6>
                    <ul class="mb-0 ml-2" style="list-style-type: none; padding-left: 0;">
                        ${sourceText}
                    </ul>
                </div>
            </div>
            <hr>
            <p class="text-info mb-0">
                <i class="fas fa-info-circle mr-1"></i> 
                All trademark tickets and requirements will be updated to reference the target procedure.
                <br>
                <small class="text-muted">Source procedures will NOT be deleted - you can manually remove them afterward if needed.</small>
            </p>
        `;

        impactSummary.html(summary);
    }

    // Initial validation and impact summary
    validateForm();
    updateImpactSummary();
});
</script>
</body>
</html>
