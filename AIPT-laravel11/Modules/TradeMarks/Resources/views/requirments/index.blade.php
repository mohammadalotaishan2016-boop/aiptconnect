<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trademark Requirements | TradeMarks Module</title>

  @include('layouts.headerscript')
  
  <style>
    .page-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 2rem 0;
      margin-bottom: 2rem;
      border-radius: 0.5rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .stats-card {
      background: white;
      border-radius: 10px;
      padding: 1.5rem;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      transition: all 0.3s ease;
      border-left: 4px solid #667eea;
    }
    
    .stats-card:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 15px rgba(0,0,0,0.2);
    }
    
    .stats-icon {
      font-size: 2.5rem;
      opacity: 0.8;
    }
    
    .modern-table {
      background: white;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    
    .modern-table thead {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }
    
    .modern-table thead th {
      border: none;
      padding: 1rem;
      font-weight: 600;
      text-transform: uppercase;
      font-size: 0.85rem;
      letter-spacing: 0.5px;
    }
    
    .modern-table tbody tr {
      transition: all 0.3s ease;
      border-bottom: 1px solid #f0f0f0;
    }
    
    .modern-table tbody tr:hover {
      background-color: #f8f9ff;
      transform: scale(1.01);
    }
    
    .modern-table tbody td {
      padding: 1rem;
      vertical-align: middle;
    }
    
    .action-btn {
      padding: 0.4rem 1rem;
      border-radius: 20px;
      font-size: 0.85rem;
      font-weight: 500;
      transition: all 0.3s ease;
      border: none;
      margin: 0 0.2rem;
    }
    
    .btn-view {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }
    
    .btn-view:hover {
      transform: scale(1.05);
      box-shadow: 0 4px 8px rgba(102, 126, 234, 0.4);
      color: white;
    }
    
    .btn-edit {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      color: white;
    }
    
    .btn-edit:hover {
      transform: scale(1.05);
      box-shadow: 0 4px 8px rgba(245, 87, 108, 0.4);
      color: white;
    }
    
    .btn-delete {
      background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
      color: white;
    }
    
    .btn-delete:hover {
      transform: scale(1.05);
      box-shadow: 0 4px 8px rgba(250, 112, 154, 0.4);
      color: white;
    }
    
    .btn-add-new {
      background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
      color: white;
      padding: 0.75rem 2rem;
      border-radius: 25px;
      font-weight: 600;
      border: none;
      box-shadow: 0 4px 15px rgba(56, 239, 125, 0.3);
      transition: all 0.3s ease;
    }
    
    .btn-add-new:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(56, 239, 125, 0.4);
      color: white;
    }
    
    .btn-select {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      color: white;
      padding: 0.75rem 2rem;
      border-radius: 25px;
      font-weight: 600;
      border: none;
      box-shadow: 0 4px 15px rgba(79, 172, 254, 0.3);
      transition: all 0.3s ease;
    }
    
    .btn-select:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(79, 172, 254, 0.4);
      color: white;
    }
    
    .requirement-badge {
      display: inline-block;
      padding: 0.4rem 1rem;
      border-radius: 20px;
      font-size: 0.85rem;
      font-weight: 500;
      background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
      color: #333;
    }
    
    .country-badge {
      display: inline-block;
      padding: 0.3rem 0.8rem;
      border-radius: 15px;
      font-size: 0.8rem;
      font-weight: 500;
      background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
      color: #333;
    }
    
    .procedure-badge {
      display: inline-block;
      padding: 0.3rem 0.8rem;
      border-radius: 15px;
      font-size: 0.8rem;
      font-weight: 500;
      background: linear-gradient(135deg, #d299c2 0%, #fef9d7 100%);
      color: #333;
    }
    
    .alert-modern {
      border-radius: 10px;
      border: none;
      box-shadow: 0 4px 8px rgba(0,0,0,0.1);
      padding: 1rem 1.5rem;
    }
    
    .search-box {
      background: white;
      border-radius: 10px;
      padding: 1.5rem;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      margin-bottom: 1.5rem;
    }
    
    .empty-state {
      text-align: center;
      padding: 4rem 2rem;
    }
    
    .empty-state-icon {
      font-size: 5rem;
      color: #ddd;
      margin-bottom: 1rem;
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
    
    <!-- Page Header -->
    <div class="page-header">
      <div class="container-fluid">
        <div class="row align-items-center">
          <div class="col-md-6">
            <h1 class="mb-0">
              <i class="fas fa-file-contract mr-2"></i>
              Trademark Requirements
            </h1>
            <p class="mb-0 mt-2 opacity-75">Manage requirements for trademark procedures by country</p>
          </div>
          <div class="col-md-6 text-right">
            <a href="{{ route('requirments.create') }}" class="btn btn-add-new">
              <i class="fas fa-plus mr-2"></i>Add New Requirement
            </a>
            <a href="{{ route('requirments.select') }}" class="btn btn-select ml-2">
              <i class="fas fa-search mr-2"></i>Select Requirements
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Statistics Cards -->
        <div class="row mb-4">
          <div class="col-lg-4 col-md-6 mb-3">
            <div class="stats-card">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3 class="mb-0 font-weight-bold" style="color: #667eea;">{{ $requirments->total() }}</h3>
                  <p class="mb-0 text-muted">Total Requirements</p>
                </div>
                <div class="stats-icon" style="color: #667eea;">
                  <i class="fas fa-list"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-md-6 mb-3">
            <div class="stats-card" style="border-left-color: #f093fb;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3 class="mb-0 font-weight-bold" style="color: #f093fb;">{{ $requirments->count() }}</h3>
                  <p class="mb-0 text-muted">Current Page</p>
                </div>
                <div class="stats-icon" style="color: #f093fb;">
                  <i class="fas fa-file-alt"></i>
                </div>
              </div>
            </div>
          </div>
          
          <div class="col-lg-4 col-md-6 mb-3">
            <div class="stats-card" style="border-left-color: #11998e;">
              <div class="d-flex justify-content-between align-items-center">
                <div>
                  <h3 class="mb-0 font-weight-bold" style="color: #11998e;">{{ $requirments->lastPage() }}</h3>
                  <p class="mb-0 text-muted">Total Pages</p>
                </div>
                <div class="stats-icon" style="color: #11998e;">
                  <i class="fas fa-copy"></i>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Success Message -->
        @if ($message = Session::get('success'))
        <div class="alert alert-success alert-modern alert-dismissible fade show" role="alert">
          <i class="fas fa-check-circle mr-2"></i>
          <strong>Success!</strong> {{ $message }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        <!-- Requirements Table -->
        <div class="card modern-table">
          <div class="card-body p-0">
            @if($requirments->count() > 0)
            <div class="table-responsive">
              <table class="table mb-0">
                <thead>
                  <tr>
                    <th style="width: 5%;">#</th>
                    <th style="width: 20%;">
                      <i class="fas fa-tasks mr-1"></i>Procedure
                    </th>
                    <th style="width: 15%;">
                      <i class="fas fa-globe mr-1"></i>Country
                    </th>
                    <th style="width: 30%;">
                      <i class="fas fa-file-contract mr-1"></i>Requirements
                    </th>
                    <th style="width: 15%;">
                      <i class="fas fa-check-circle mr-1"></i>Status
                    </th>
                    <th style="width: 25%;" class="text-center">
                      <i class="fas fa-cog mr-1"></i>Actions
                    </th>
                  </tr>
                </thead>
                <tbody>
                  @foreach ($requirments as $index => $requirment)
                  <tr>
                    <td class="font-weight-bold text-muted">
                      {{ $requirments->firstItem() + $index }}
                    </td>
                    <td>
                      <span class="procedure-badge">
                        {{ $requirment->procedure_name ?? 'N/A' }}
                      </span>
                    </td>
                    <td>
                      <span class="country-badge">
                        <i class="fas fa-flag mr-1"></i>
                        {{ $requirment->country_name ?? 'N/A' }}
                      </span>
                    </td>
                    <td>
                      <div class="requirement-badge">
                        {{ Str::limit(strip_tags($requirment->Requirements), 80) }}
                      </div>
                    </td>
                    <td>
                      @if($requirment->approval_status == 'approved')
                        <div class="d-flex flex-column">
                          <div class="d-flex align-items-center gap-2">
                            <span class="badge badge-success p-2">
                              <i class="fas fa-check-circle mr-1"></i> Approved
                            </span>
                            <span class="badge badge-warning text-dark p-2 border border-dark" style="font-size: 0.9rem;">
                              <i class="fas fa-check-double ml-1 mr-1" style="font-size: 1.25rem;"></i> Certified
                            </span>
                          </div>
                          <div class="small text-muted mt-1">By: {{ $requirment->approver_name ?? 'System' }}</div>
                        </div>
                      @elseif($requirment->approval_status == 'disapproved')
                        <span class="badge badge-danger p-2" title="Reason: {{ $requirment->disapproval_reason }}">
                          <i class="fas fa-times-circle mr-1"></i> Disapproved
                        </span>
                        <div class="small text-danger mt-1">Reason: {{ Str::limit($requirment->disapproval_reason, 20) }}</div>
                      @else
                        <span class="badge badge-warning p-2">
                          <i class="fas fa-clock mr-1"></i> Pending
                        </span>
                      @endif
                    </td>
                    <td class="text-center">
                      <div class="btn-group" role="group">
                        @if($requirment->approval_status == 'pending')
                        <form action="{{ route('trademarks.requirments.approve', $requirment->id) }}" method="POST" class="d-inline">
                          @csrf
                          <button type="submit" class="action-btn btn-success" title="Approve">
                            <i class="fas fa-check"></i>
                          </button>
                        </form>

                        <button type="button" class="action-btn btn-danger" title="Disapprove" 
                                onclick="showDisapproveModal({{ $requirment->id }})">
                          <i class="fas fa-times"></i>
                        </button>
                        @endif

                        <a href="{{ route('requirments.show', $requirment->id) }}" 
                           class="action-btn btn-view" 
                           title="View Details">
                          <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('requirments.edit', $requirment->id) }}" 
                           class="action-btn btn-edit" 
                           title="Edit">
                          <i class="fas fa-edit"></i>
                        </a>
                        <form action="{{ route('requirments.delete', $requirment->id) }}" 
                              method="POST" 
                              style="display: inline-block;"
                              onsubmit="return confirmDelete(event, '{{ $requirment->procedure_name }}')">
                          @csrf
                          @method('DELETE')
                          <button type="submit" class="action-btn btn-delete" title="Delete">
                            <i class="fas fa-trash-alt"></i>
                          </button>
                        </form>
                      </div>
                    </td>
                  </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
            @else
            <div class="empty-state">
              <div class="empty-state-icon">
                <i class="fas fa-folder-open"></i>
              </div>
              <h4 class="text-muted">No Requirements Found</h4>
              <p class="text-muted">Start by adding your first requirement</p>
              <a href="{{ route('requirments.create') }}" class="btn btn-add-new mt-3">
                <i class="fas fa-plus mr-2"></i>Add First Requirement
              </a>
            </div>
            @endif
          </div>
        </div>

        <!-- Pagination -->
        @if($requirments->hasPages())
        <div class="d-flex justify-content-center mt-4">
          {{ $requirments->appends(request()->query())->links() }}
        </div>
        @endif

      </div>
    </section>
    <!-- /.content -->
  </div>

  @include('layouts.footer')
  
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

  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('layouts.footerscript')

<script>
  function showDisapproveModal(id) {
    var url = "{{ route('trademarks.requirments.disapprove', ':id') }}";
    url = url.replace(':id', id);
    $('#disapproveForm').attr('action', url);
    $('#disapproveModal').modal('show');
  }

  function confirmDelete(event, procedureName) {
    event.preventDefault();
    
    Swal.fire({
      title: 'Are you sure?',
      html: `You are about to delete the requirement for:<br><strong>${procedureName}</strong>`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Yes, delete it!',
      cancelButtonText: 'Cancel',
      reverseButtons: true
    }).then((result) => {
      if (result.isConfirmed) {
        event.target.submit();
      }
    });
    
    return false;
  }
  
  // Add animation on page load
  $(document).ready(function() {
    $('.stats-card').each(function(index) {
      $(this).delay(100 * index).fadeIn(500);
    });
    
    $('.modern-table tbody tr').each(function(index) {
      $(this).delay(50 * index).fadeIn(300);
    });
  });
</script>

</body>
</html>
