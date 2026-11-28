<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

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
        background-color: #007bff;
        border: 1px solid #0056b3;
        color: rgb(0, 0, 0);
        border-radius: 4px;
        padding: 2px 8px;
        margin: 2px;
    }
    
    .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: rgb(0, 0, 0);
        margin-right: 5px;
    }
    
    .form-group {
        margin-bottom: 1.5rem;
    }
    
    .form-label {
        font-weight: 600;
        margin-bottom: 0.5rem;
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
            <h1 class="m-0">Dashboard</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Dashboard v1</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">
                        <h4>Consolidate Duplicate Associates</h4>
                        <p class="text-muted">Select which associate to keep and which ones to consolidate into it.</p>
                    </div>
                    <div class="card-header bg-info text-white">
                        <h6 class="mb-0"><i class="fas fa-info-circle"></i> How to Use:</h6>
                        <ol class="mb-0 mt-2">
                            <li><strong>Target Associate:</strong> Choose the associate you want to keep</li>
                            <li><strong>Source Associates:</strong> Choose the associates to consolidate</li>
                            <li><strong>Review:</strong> Check the impact summary to confirm your selection</li>
                            <li><strong>Consolidate:</strong> Click the button to complete the process</li>
                        </ol>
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

                        <form action="{{ route('associates.consolidate') }}" method="POST" id="consolidateForm">
                            @csrf
                            
                            <div class="form-group mb-4">
                                <label for="target_associate_id" class="form-label">
                                    <strong>Target Associate (Keep This One)</strong>
                                    <span class="text-danger">*</span>
                                </label>
                                <select name="target_associate_id" id="target_associate_id" class="form-control select2" style="width: 100%;" required>
                                    <option value="">Select the associate to keep...</option>
                                    @foreach($associates as $associate)
                                        <option value="{{ $associate->id }}">
                                            {{ $associate->associate_name }} (ID: {{ $associate->id }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="form-group mb-4">
                                <label for="source_associate_ids" class="form-label">
                                    <strong>Source Associates (Consolidate These)</strong>
                                    <span class="text-danger">*</span>
                                </label>
                                <select name="source_associate_ids[]" id="source_associate_ids" class="form-control select2" multiple="multiple" style="width: 100%;" required>
                                    @foreach($associates as $associate)
                                        <option value="{{ $associate->id }}">
                                            {{ $associate->associate_name }} (ID: {{ $associate->id }})
                                        </option>
                                    @endforeach
                                </select>
                                <small class="form-text text-muted">
                                    You can search and select multiple associates using the search box.
                                </small>
                            </div>

                            <div class="alert alert-warning">
                                <strong>⚠️ Warning:</strong> This action will:
                                <ul class="mb-0 mt-2">
                                    <li>Update all foreign key references in trademark tickets, patent tickets, and clients</li>
                                    <li>Permanently delete the selected source associates</li>
                                    <li>This action cannot be undone!</li>
                                </ul>
                            </div>

                            <div class="form-group mb-4">
                                <label class="form-label">
                                    <strong>Impact Summary</strong>
                                </label>
                                <div id="impactSummary" class="border rounded p-3 bg-light">
                                    <p class="text-muted mb-0">Select associates above to see the impact summary.</p>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between">
                                <a href="{{ route('associates.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i> Back to Associates
                                </a>
                                <button type="submit" class="btn btn-danger" id="consolidateBtn">
                                    <i class="fas fa-merge"></i> Consolidate Associates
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
    // Initialize Select2 for target associate (single select)
    $('#target_associate_id').select2({
        placeholder: 'Select the associate to keep...',
        allowClear: true,
        width: '100%',
        language: {
            noResults: function() {
                return "No associates found. Try a different search term.";
            }
        }
    });

    // Initialize Select2 for source associates (multiple select)
    $('#source_associate_ids').select2({
        placeholder: 'Select associates to consolidate...',
        allowClear: true,
        width: '100%',
        closeOnSelect: false,
        language: {
            noResults: function() {
                return "No associates found. Try a different search term.";
            }
        }
    });

    // Form validation and confirmation
    $('#consolidateForm').on('submit', function(e) {
        const targetId = $('#target_associate_id').val();
        const sourceIds = $('#source_associate_ids').val();

        if (!targetId || !sourceIds || sourceIds.length === 0) {
            e.preventDefault();
            alert('Please select both target and source associates.');
            return;
        }

        if (sourceIds.includes(targetId)) {
            e.preventDefault();
            alert('Target associate cannot be in the source list.');
            return;
        }

        if (!confirm('Are you sure you want to consolidate these associates? This action cannot be undone!')) {
            e.preventDefault();
            return;
        }
    });

    // Real-time validation feedback and impact summary
    $('#target_associate_id, #source_associate_ids').on('change', function() {
        validateForm();
        updateImpactSummary();
    });

    function validateForm() {
        const targetId = $('#target_associate_id').val();
        const sourceIds = $('#source_associate_ids').val();
        const consolidateBtn = $('#consolidateBtn');
        
        if (targetId && sourceIds && sourceIds.length > 0 && !sourceIds.includes(targetId)) {
            consolidateBtn.prop('disabled', false);
        } else {
            consolidateBtn.prop('disabled', true);
        }
    }

    function updateImpactSummary() {
        const targetId = $('#target_associate_id').val();
        const sourceIds = $('#source_associate_ids').val();
        const impactSummary = $('#impactSummary');

        if (!targetId || !sourceIds || sourceIds.length === 0) {
            impactSummary.html('<p class="text-muted mb-0">Select associates above to see the impact summary.</p>');
            return;
        }

        // Prevent self-consolidation
        if (sourceIds.includes(targetId)) {
            impactSummary.html('<p class="text-danger mb-0">❌ Error: Target associate cannot be in the source list!</p>');
            return;
        }

        const targetText = $('#target_associate_id option:selected').text();
        let sourceText = '';
        sourceIds.forEach(id => {
            const optionText = $(`#source_associate_ids option[value="${id}"]`).text();
            sourceText += `<li>${optionText}</li>`;
        });

        const summary = `
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-success">✅ Target Associate (Will Keep):</h6>
                    <p class="mb-2"><strong>${targetText}</strong></p>
                </div>
                <div class="col-md-6">
                    <h6 class="text-danger">❌ Source Associates (Will Delete):</h6>
                    <ul class="mb-0">
                        ${sourceText}
                    </ul>
                </div>
            </div>
            <hr>
            <p class="text-info mb-0">
                <i class="fas fa-info-circle"></i> 
                All trademark tickets, patent tickets, and clients will be updated to reference the target associate.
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
