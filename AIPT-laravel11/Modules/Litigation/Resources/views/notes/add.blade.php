<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('litigation::layouts.headerscript')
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


  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Add Case Note</h1>
          </div>
          <div class="col-sm-6">
            <div class="d-flex justify-content-end align-items-center">
              
<!-- Tutorial Button -->
<button class="btn btn-info btn-sm mr-2" onclick="startPageTutorial()" title="Start Page Tutorial">
    <i class="fas fa-graduation-cap mr-1"></i>Page Tutorial
</button>
            </div>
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
      <div class="container-fluid">
        <div class="row">
          <div class="col-lg-8">
            <div class="card shadow-sm border-0">
              <div class="card-header d-flex justify-content-between align-items-start">
                <div>
                  <h3 class="card-title mb-1">Create Case Note</h3>
                  <p class="text-muted mb-0 small">Capture important updates, reminders, or context for the case timeline.</p>
                </div>
                <a href="{{ route('litigation.cases.edit', $id) }}" class="btn btn-outline-primary btn-sm" title="View case details">
                  <i class="fas fa-external-link-alt mr-1"></i>Back to Case
                </a>
              </div>
              <div class="card-body">
                @if ($errors->any())
                  <div class="alert alert-danger">
                    <div class="d-flex align-items-center mb-2">
                      <i class="fas fa-exclamation-triangle mr-2"></i>
                      <strong>There were some problems with your input.</strong>
                    </div>
                    <ul class="mb-0 pl-3">
                      @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                      @endforeach
                    </ul>
                  </div>
                @endif

                @if ($message = Session::get('success'))
                  <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle mr-2"></i>{{ $message }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                      <span aria-hidden="true">&times;</span>
                    </button>
                  </div>
                @endif

                <form action="{{ route('litigation.notes.store') }}" method="POST" class="mt-3">
                  @csrf
                  <input type="hidden" value="{{ $id }}" name="id">

                  <div class="form-group">
                    <label for="comment" class="font-weight-semibold">Note Details <span class="text-muted small">(max 500 characters)</span></label>
                    <textarea class="form-control" name="comment" id="comment" rows="6" maxlength="500" placeholder="Record the latest update, decision, or reminder for this case..." required>{{ old('comment') }}</textarea>
                    <div class="d-flex justify-content-between mt-1 small text-muted">
                      <span><i class="fas fa-info-circle mr-1"></i>Markdown or HTML is not supported.</span>
                      <span id="charCount">0 / 500</span>
                    </div>
                  </div>

                  <div class="d-flex justify-content-between mt-4">
                    <a href="{{ route('litigation.cases.edit', $id) }}" class="btn btn-light">
                      <i class="fas fa-arrow-left mr-1"></i>Cancel
                    </a>
                    <button type="submit" class="btn btn-primary">
                      <i class="fas fa-save mr-1"></i>Save Note
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
              <div class="card-header bg-white">
                <h3 class="card-title mb-0">Best Practices</h3>
              </div>
              <div class="card-body">
                <p class="text-muted small mb-3">Use notes to keep your team aligned and maintain a clear activity timeline.</p>
                <ul class="list-unstyled mb-0 small">
                  <li class="mb-2"><i class="fas fa-check text-success mr-2"></i>Be concise but include relevant dates, decisions, or action items.</li>
                  <li class="mb-2"><i class="fas fa-check text-success mr-2"></i>Mention team members or departments responsible for follow-up.</li>
                  <li class="mb-2"><i class="fas fa-check text-success mr-2"></i>Avoid personally identifiable information unless necessary.</li>
                  <li class="mb-0"><i class="fas fa-check text-success mr-2"></i>Review existing notes to prevent duplication.</li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>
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
  document.addEventListener('DOMContentLoaded', function () {
    var commentField = document.getElementById('comment');
    var charCount = document.getElementById('charCount');

    if (commentField && charCount) {
      var updateCount = function () {
        var length = commentField.value.length;
        charCount.textContent = length + ' / 500';
      };

      commentField.addEventListener('input', updateCount);
      updateCount();
    }
  });
</script>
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

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

<script>
// Page-specific tutorial steps
function startPageTutorial() {
    const steps = [
        {
            selector: '.dataTables_wrapper',
            title: 'Data Table',
            description: 'This table shows your data. You can sort columns, search, and filter records here.'
        },
        {
            selector: '.btn-primary',
            title: 'Primary Action',
            description: 'Click this button to perform the main action on this page.'
        },
        {
            selector: '.card-body',
            title: 'Content Area',
            description: 'This is the main content area where you can view and manage your data.'
        }
    ];
    
    startTutorial(steps);
}
</script>
</body>
</html>
