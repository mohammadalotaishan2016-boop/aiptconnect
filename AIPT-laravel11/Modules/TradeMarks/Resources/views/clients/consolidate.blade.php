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
                    <h4>Consolidate Duplicate Clients</h4>
                    <p class="text-muted">Select which client to keep and which ones to consolidate into it.</p>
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

                    <form action="{{ route('clients.consolidate') }}" method="POST" id="consolidateForm">
                        @csrf
                        
                        <div class="form-group mb-4">
                            <label for="target_client_id" class="form-label">
                                <strong>Target Client (Keep This One)</strong>
                                <span class="text-danger">*</span>
                            </label>
                            <select name="target_client_id" id="target_client_id" class="form-control select2" style="width: 100%;" required>
                                <option value="">Select the client to keep...</option>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}">
                                        {{ $client->client_name }} (ID: {{ $client->id }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group mb-4">
                            <label for="source_client_ids" class="form-label">
                                <strong>Source Clients (Consolidate These)</strong>
                                <span class="text-danger">*</span>
                            </label>
                            <select name="source_client_ids[]" id="source_client_ids" class="form-control select2" multiple="multiple" style="width: 100%;" required>
                                @foreach($clients as $client)
                                    <option value="{{ $client->id }}">
                                        {{ $client->client_name }} (ID: {{ $client->id }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="form-text text-muted">
                                You can search and select multiple clients using the search box.
                            </small>
                        </div>

                        <div class="alert alert-warning">
                            <strong>⚠️ Warning:</strong> This action will:
                            <ul class="mb-0 mt-2">
                                <li>Update all foreign key references in trademark tickets and patent tickets</li>
                                <li>Permanently delete the selected source clients</li>
                                <li>This action cannot be undone!</li>
                            </ul>
                        </div>

                        <div class="form-group mb-4">
                            <label class="form-label">
                                <strong>Impact Summary</strong>
                            </label>
                            <div id="impactSummary" class="border rounded p-3 bg-light">
                                <p class="text-muted mb-0">Select clients above to see the impact summary.</p>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('clients.index') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Clients
                            </a>
                            <button type="submit" class="btn btn-danger" id="consolidateBtn">
                                <i class="fas fa-merge"></i> Consolidate Clients
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    // Initialize Select2 for target client (single select)
    $('#target_client_id').select2({
        placeholder: 'Select the client to keep...',
        allowClear: true,
        width: '100%',
        language: {
            noResults: function() {
                return "No clients found. Try a different search term.";
            }
        }
    });

    // Initialize Select2 for source clients (multiple select)
    $('#source_client_ids').select2({
        placeholder: 'Select clients to consolidate...',
        allowClear: true,
        width: '100%',
        closeOnSelect: false,
        language: {
            noResults: function() {
                return "No clients found. Try a different search term.";
            }
        }
    });

    // Form validation and confirmation
    $('#consolidateForm').on('submit', function(e) {
        const targetId = $('#target_client_id').val();
        const sourceIds = $('#source_client_ids').val();

        if (!targetId || !sourceIds || sourceIds.length === 0) {
            e.preventDefault();
            alert('Please select both target and source clients.');
            return;
        }

        if (sourceIds.includes(targetId)) {
            e.preventDefault();
            alert('Target client cannot be in the source list.');
            return;
        }

        if (!confirm('Are you sure you want to consolidate these clients? This action cannot be undone!')) {
            e.preventDefault();
            return;
        }
    });

    // Real-time validation feedback and impact summary
    $('#target_client_id, #source_client_ids').on('change', function() {
        validateForm();
        updateImpactSummary();
    });

    function validateForm() {
        const targetId = $('#target_client_id').val();
        const sourceIds = $('#source_client_ids').val();
        const consolidateBtn = $('#consolidateBtn');
        
        if (targetId && sourceIds && sourceIds.length > 0 && !sourceIds.includes(targetId)) {
            consolidateBtn.prop('disabled', false);
        } else {
            consolidateBtn.prop('disabled', true);
        }
    }

    function updateImpactSummary() {
        const targetId = $('#target_client_id').val();
        const sourceIds = $('#source_client_ids').val();
        const impactSummary = $('#impactSummary');

        if (!targetId || !sourceIds || sourceIds.length === 0) {
            impactSummary.html('<p class="text-muted mb-0">Select clients above to see the impact summary.</p>');
            return;
        }

        // Prevent self-consolidation
        if (sourceIds.includes(targetId)) {
            impactSummary.html('<p class="text-danger mb-0">❌ Error: Target client cannot be in the source list!</p>');
            return;
        }

        const targetText = $('#target_client_id option:selected').text();
        let sourceText = '';
        sourceIds.forEach(id => {
            const optionText = $(`#source_client_ids option[value="${id}"]`).text();
            sourceText += `<li>${optionText}</li>`;
        });

        const summary = `
            <div class="row">
                <div class="col-md-6">
                    <h6 class="text-success">✅ Target Client (Will Keep):</h6>
                    <p class="mb-2"><strong>${targetText}</strong></p>
                </div>
                <div class="col-md-6">
                    <h6 class="text-danger">❌ Source Clients (Will Delete):</h6>
                    <ul class="mb-0">
                        ${sourceText}
                    </ul>
                </div>
            </div>
            <hr>
            <p class="text-info mb-0">
                <i class="fas fa-info-circle"></i> 
                All trademark tickets and patent tickets will be updated to reference the target client.
            </p>
        `;

        impactSummary.html(summary);
    }

    // Initial validation and impact summary
    validateForm();
    updateImpactSummary();
});
</script>
            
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
    //Initialize Select2 Elements
    $('.select2').select2()

    //Initialize Select2 Elements
    $('.select2bs4').select2({
      theme: 'bootstrap4'
    })
  });
</script>
</body>
</html>
