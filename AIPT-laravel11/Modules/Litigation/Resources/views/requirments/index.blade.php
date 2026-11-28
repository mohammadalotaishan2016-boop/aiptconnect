<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Requirements Management</title>

  @include('litigation::layouts.headerscript')

  <style>
    .requirements-hero {
      background: linear-gradient(135deg, #134e5e 0%, #71b280 100%);
      border-radius: 18px;
      color: #ffffff;
      padding: 30px;
      margin-bottom: 30px;
      position: relative;
      overflow: hidden;
    }

    .requirements-hero::after {
      content: "";
      position: absolute;
      top: -80px;
      right: -80px;
      width: 220px;
      height: 220px;
      background: rgba(255,255,255,0.15);
      border-radius: 50%;
    }

    .requirements-hero h2 {
      font-weight: 600;
      font-size: 28px;
      margin-bottom: 8px;
    }

    .requirements-hero p {
      margin-bottom: 0;
      opacity: 0.9;
    }

    .hero-actions .btn {
      border-radius: 25px;
      padding: 10px 22px;
      font-weight: 500;
      box-shadow: 0 10px 20px rgba(0,0,0,0.15);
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


  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Requirements Management</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
              <li class="breadcrumb-item active">Requirements</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <div class="requirements-hero d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
          <div class="mb-3 mb-md-0">
            <h2>
              @if($showTrashed)
                <i class="fas fa-trash-restore mr-2"></i>Trashed Requirements
              @else
                <i class="fas fa-clipboard-list mr-2"></i>Procedure Requirements
              @endif
            </h2>
            <p>
              @if($showTrashed)
                View and manage deleted requirements - restore or permanently delete
              @else
                Manage required documents and criteria for litigation procedures across different jurisdictions
              @endif
            </p>
          </div>
          <div class="hero-actions">
            @if(!$showTrashed)
              <a href="{{ route('litigation.requirments.create') }}" class="btn btn-light text-success mr-2">
                <i class="fas fa-plus-circle mr-1"></i>New Requirement
              </a>
              <a href="{{ route('litigation.requirments.trashed') }}" class="btn btn-outline-light mr-2">
                <i class="fas fa-trash-alt mr-1"></i>View Trash
              </a>
              <a href="{{ route('litigation') }}" class="btn btn-outline-light">
                <i class="fas fa-arrow-left mr-1"></i>Dashboard
              </a>
            @else
              <a href="{{ route('litigation.requirments.index') }}" class="btn btn-light">
                <i class="fas fa-arrow-left mr-1"></i>Back to Active
              </a>
            @endif
          </div>
        </div>

        @if ($message = Session::get('success'))
          <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle mr-2"></i>{{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        @if ($message = Session::get('error'))
          <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-triangle mr-2"></i>{{ $message }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white">
            <h3 class="card-title mb-0">
              <i class="fas {{ $showTrashed ? 'fa-trash' : 'fa-list-check' }} mr-2"></i>
              {{ $showTrashed ? 'Trashed' : 'All' }} Requirements
            </h3>
          </div>
          <div class="card-body">
            <table id="requirementsTable" class="table table-bordered table-striped">
              <thead>
                <tr>
                  <th>Procedure Name</th>
                  <th>Country</th>
                  <th>Requirements Summary</th>
                  <th>Status</th>
                  <th class="text-center">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($requirments as $requirment)
                  <tr class="{{ $showTrashed ? 'table-secondary' : '' }}" style="{{ $showTrashed ? 'opacity: 0.7;' : '' }}">
                    <td>
                      <span class="badge badge-primary badge-lg" style="{{ $showTrashed ? 'text-decoration: line-through;' : '' }}">
                        <i class="fas fa-tasks"></i> {{ $requirment->procedure ? $requirment->procedure->procedure_name : 'N/A' }}
                      </span>
                      @if($showTrashed)
                        <span class="badge badge-danger ml-2">DELETED</span>
                      @endif
                    </td>
                    <td style="{{ $showTrashed ? 'text-decoration: line-through;' : '' }}">
                      {{ $requirment->country ? $requirment->country->name : 'N/A' }}
                    </td>
                    <td>
                      <a href="{{route('litigation.requirments.show',$requirment->id)}}" class="text-primary">
                        <i class="fas fa-file-alt mr-1"></i>View detailed requirements
                      </a>
                    </td>
                    <td>
                      @if($requirment->approval_status == 'approved')
                        <span class="badge badge-success">
                          <i class="fas fa-check-circle"></i> Approved
                        </span>
                        <div class="small text-muted">By: {{ $requirment->approvedByUser ? $requirment->approvedByUser->name : 'System' }}</div>
                      @elseif($requirment->approval_status == 'disapproved')
                        <span class="badge badge-danger" title="Reason: {{ $requirment->disapproval_reason }}">
                          <i class="fas fa-times-circle"></i> Disapproved
                        </span>
                        <div class="small text-danger">Reason: {{ Str::limit($requirment->disapproval_reason, 20) }}</div>
                      @else
                        <span class="badge badge-warning">
                          <i class="fas fa-clock"></i> Pending
                        </span>
                      @endif
                    </td>
                    <td class="text-center">
                      @if(!$showTrashed)
                        @if($requirment->approval_status == 'pending')
                        <form action="{{ route('litigation.requirments.approve', $requirment->id) }}" method="POST" class="d-inline">
                          @csrf
                          <button type="submit" class="btn btn-sm btn-success" title="Approve">
                            <i class="fas fa-check"></i>
                          </button>
                        </form>

                        <button type="button" class="btn btn-sm btn-danger" title="Disapprove" 
                                onclick="showDisapproveModal({{ $requirment->id }})">
                          <i class="fas fa-times"></i>
                        </button>
                        @endif

                        <a class="btn btn-sm btn-outline-info" href="{{route('litigation.requirments.show',$requirment->id)}}">
                          <i class="fas fa-eye"></i> View
                        </a>
                        <a class="btn btn-sm btn-outline-primary" href="{{route('litigation.requirments.edit',$requirment->id)}}">
                          <i class="fas fa-pencil-alt"></i> Edit
                        </a>
                        <form action="{{route('litigation.requirments.delete',$requirment->id)}}" method="POST" class="d-inline">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('Move this requirement to trash?');">
                            <i class="fas fa-trash"></i> Delete
                          </button>
                        </form>
                      @else
                        <form action="{{route('litigation.requirments.restore',$requirment->id)}}" method="POST" class="d-inline">
                          @csrf
                          <button type="submit" class="btn btn-sm btn-outline-success" onclick="return confirm('Restore this requirement?');">
                            <i class="fas fa-undo"></i> Restore
                          </button>
                        </form>
                        <form action="{{route('litigation.requirments.force-delete',$requirment->id)}}" method="POST" class="d-inline">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="btn btn-sm btn-outline-danger" onclick="return confirm('⚠️ WARNING: This will PERMANENTLY delete this requirement. This action cannot be undone!\n\nAre you absolutely sure?');">
                            <i class="fas fa-times-circle"></i> Delete Forever
                          </button>
                        </form>
                      @endif
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="4" class="text-center text-muted">
                      @if($showTrashed)
                        No trashed requirements found.
                      @else
                        No requirements defined yet.
                      @endif
                    </td>
                  </tr>
                @endforelse
              </tbody>
            </table>

            <div class="d-flex justify-content-center mt-3">
              {!! $requirments->links() !!}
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

<!-- Disapprove Modal -->
<div class="modal fade" id="disapproveModal" tabindex="-1" role="dialog" aria-labelledby="disapproveModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form id="disapproveForm" method="POST">
        @csrf
        <div class="modal-header bg-danger text-white">
          <h5 class="modal-title" id="disapproveModalLabel">Disapprove Requirement</h5>
          <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        <div class="modal-body">
          <div class="form-group">
            <label for="reason">Reason for Disapproval</label>
            <textarea class="form-control" name="reason" id="reason" rows="4" required placeholder="Please provide a reason..."></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-danger">Submit Disapproval</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
  function showDisapproveModal(id) {
    $('#disapproveForm').attr('action', "{{ url('litigation/requirments/disapprove') }}/" + id);
    $('#disapproveModal').modal('show');
  }

  $(function () {
    if ($('#requirementsTable').length) {
      $('#requirementsTable').DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "order": [[0, 'asc']],
        "buttons": ["copy", "csv", "excel", "pdf", "print"]
      }).buttons().container().appendTo('#requirementsTable_wrapper .col-md-6:eq(0)');
    }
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
