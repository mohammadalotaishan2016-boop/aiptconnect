<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Drafts Management - TeamWatch</title>

  @include('teamwatch::layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('teamwatch::layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('teamwatch::layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Drafts Management</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('tmw.index') }}">TeamWatch</a></li>
              <li class="breadcrumb-item active">Drafts</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        @if ($message = Session::get('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="fas fa-check-circle mr-2"></i>
          {{ $message }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        <!-- Filters Card -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-filter mr-1"></i>
              Filters & Search
            </h3>
            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
              </button>
            </div>
          </div>
          <div class="card-body">
            <form id="filterForm" method="GET" action="{{ route('tmw.drafts.index') }}">
              <div class="row">
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="type">Status Filter:</label>
                    <select name="type" id="type" class="form-control select2">
                      <option value="">All Statuses</option>
                      <option value="created" {{ request('type') == 'created' ? 'selected' : '' }}>Created</option>
                      <option value="assigned" {{ request('type') == 'assigned' ? 'selected' : '' }}>Assigned</option>
                      <option value="rejected" {{ request('type') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                      <option value="sent to client" {{ request('type') == 'sent to client' ? 'selected' : '' }}>Sent to Client</option>
                      <option value="client responded" {{ request('type') == 'client responded' ? 'selected' : '' }}>Client Responded</option>
                      <option value="sent to ligitation" {{ request('type') == 'sent to ligitation' ? 'selected' : '' }}>Sent to Litigation</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="search">Search:</label>
                    <input type="text" name="search" id="search" class="form-control" placeholder="Search by applicant, client, or filing number..." value="{{ request('search') }}">
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label>&nbsp;</label>
                    <div class="form-check">
                      <input type="checkbox" name="me" id="me" class="form-check-input" {{ request('me') ? 'checked' : '' }}>
                      <label class="form-check-label" for="me">
                        My Drafts Only
                      </label>
                    </div>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label>&nbsp;</label>
                    <div class="btn-group w-100">
                      <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search mr-1"></i>Filter
                      </button>
                      <a href="{{ route('tmw.drafts.index') }}" class="btn btn-secondary">
                        <i class="fas fa-times mr-1"></i>Clear
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- Drafts Table Card -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-list mr-1"></i>
              Drafts List
              <span class="badge badge-info ml-2">{{ $drafts->total() }} total</span>
            </h3>
            <div class="card-tools">
              <a href="{{ route('tmw.drafts.create') }}" class="btn btn-primary btn-sm">
                <i class="fas fa-plus mr-1"></i>Create New Draft
              </a>
            </div>
          </div>
          <div class="card-body">
            <div class="table-responsive">
              <table id="draftsTable" class="table table-bordered table-striped table-hover">
                <thead class="thead-dark">
                  <tr>
                    <th>Status</th>
                    <th>Published Trademark</th>
                    <th>Country</th>
                    <th>Class</th>
                    <th>Filing #</th>
                    <th>Filing Date</th>
                    <th>Publication Date</th>
                    <th>Client Mark</th>
                    <th>Client Class</th>
                    <th>Client Country</th>
                    <th>Reg. No.</th>
                    <th>Client Name</th>
                    <th>Assigned To</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @forelse ($drafts as $draft)
                    <tr>
                      <td>
                        @php
                          $statusColors = [
                            'created' => 'primary',
                            'assigned' => 'info',
                            'rejected' => 'danger',
                            'sent to client' => 'warning',
                            'client responded' => 'success',
                            'sent to ligitation' => 'dark'
                          ];
                          $color = $statusColors[$draft->status] ?? 'secondary';
                        @endphp
                        <span class="badge badge-{{ $color }}">{{ ucfirst($draft->status) }}</span>
                      </td>
                      
                      <td>
                        <div class="d-flex align-items-center">
                          <div class="mr-3">
                            @if($draft->similar_img_paths)
                              <img src="/TMW/{{ $draft->similar_img_paths }}" 
                                   class="img-thumbnail" 
                                   style="width: 60px; height: 60px; object-fit: cover;"
                                   alt="Similar Logo">
                            @else
                              <div class="bg-light d-flex align-items-center justify-content-center" 
                                   style="width: 60px; height: 60px;">
                                <i class="fas fa-image text-muted"></i>
                              </div>
                            @endif
                          </div>
                          <div>
                            <strong>{{ $draft->Applicant }}</strong>
                          </div>
                        </div>
                      </td>
                      
                      @php $country = DB::table('countries')->where('countries.id','=',$draft->country_id_similar)->select('country_name','code')->first(); @endphp
                      <td>
                        @if($country)
                          <span class="badge badge-light">{{ $country->country_name }}</span>
                        @else
                          <span class="text-muted">N/A</span>
                        @endif
                      </td>
                      
                      <td><span class="badge badge-secondary">{{ $draft->similar_class }}</span></td>
                      <td><code>{{ $draft->similar_filing_no }}</code></td>
                      <td>{{ $draft->similar_filing_date ? \Carbon\Carbon::parse($draft->similar_filing_date)->format('M d, Y') : 'N/A' }}</td>
                      <td>{{ $draft->similar_publication_date ? \Carbon\Carbon::parse($draft->similar_publication_date)->format('M d, Y') : 'N/A' }}</td>
                      
                      <td>
                        <div class="d-flex align-items-center">
                          <div class="mr-3">
                            @if($draft->img_paths)
                              <img src="/public/TradeMarksLogo/{{ $draft->img_paths }}" 
                                   class="img-thumbnail" 
                                   style="width: 60px; height: 60px; object-fit: cover;"
                                   alt="Client Logo">
                            @else
                              <div class="bg-light d-flex align-items-center justify-content-center" 
                                   style="width: 60px; height: 60px;">
                                <i class="fas fa-image text-muted"></i>
                              </div>
                            @endif
                          </div>
                          <div>
                            @php $applicant = DB::table('applicants')->where('applicants.id','=',$draft->applicant_id)->select('name')->first(); @endphp
                            @if($applicant && $applicant->name)
                              <strong>{{ $applicant->name }}</strong>
                            @else
                              <span class="text-muted">N/A</span>
                            @endif
                          </div>
                        </div>
                      </td>
                      
                      <td><span class="badge badge-secondary">{{ $draft->class }}</span></td>
                      
                      @php $clientCountry = DB::table('countries')->where('countries.id','=',$draft->country_id)->select('country_name','code')->first(); @endphp
                      <td>
                        @if($clientCountry)
                          <span class="badge badge-light">{{ $clientCountry->country_name }}</span>
                        @else
                          <span class="text-muted">N/A</span>
                        @endif
                      </td>
                      
                      <td><code>{{ $draft->register_no }}</code></td>
                      
                      @php $client = DB::table('clients')->where('clients.id','=',$draft->client_id)->select('client_name')->first(); @endphp
                      <td>
                        @if($client && $client->client_name)
                          <strong>{{ $client->client_name }}</strong>
                        @else
                          <span class="text-muted">N/A</span>
                        @endif
                      </td>
                      
                      @php $user = DB::table('users')->where('users.id','=',$draft->assigned_to)->select('name')->first(); @endphp
                      <td>
                        @if($user && $user->name)
                          <span class="badge badge-info">{{ $user->name }}</span>
                        @else
                          <span class="text-muted">N/A</span>
                        @endif
                      </td>
                      
                      <td>
                        <div class="btn-group" role="group">
                          <a href="{{ route('tmw.drafts.edit', $draft->id) }}" 
                             class="btn btn-sm btn-info" 
                             title="View/Edit Draft">
                            <i class="fas fa-eye"></i>
                          </a>
                          <a href="{{ route('tmw.drafts.mail', $draft->id) }}" 
                             class="btn btn-sm btn-success" 
                             title="Generate Mail Template"
                             target="_blank">
                            <i class="fas fa-envelope"></i>
                          </a>
                          <button type="button" 
                                  class="btn btn-sm btn-secondary" 
                                  title="View Details"
                                  onclick="showDraftDetails({{ $draft->id }})">
                            <i class="fas fa-info-circle"></i>
                          </button>
                        </div>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="14" class="text-center py-4">
                        <div class="text-muted">
                          <i class="fas fa-inbox fa-3x mb-3"></i>
                          <h5>No drafts found</h5>
                          <p>Try adjusting your filters or create a new draft.</p>
                          <a href="{{ route('tmw.drafts.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus mr-1"></i>Create New Draft
                          </a>
                        </div>
                      </td>
                    </tr>
                  @endforelse
                </tbody>
              </table>
            </div>
            
            <!-- Pagination -->
            @if($drafts->hasPages())
              <div class="d-flex justify-content-center mt-3">
                {!! $drafts->appends(request()->query())->links() !!}
              </div>
            @endif
          </div>
        </div>

      </div>
    </section>
  </div>

  @include('teamwatch::layouts.footer')
</div>

@include('teamwatch::layouts.footerscript')

<script>
$(document).ready(function() {
    // Initialize DataTable
    $('#draftsTable').DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "pageLength": 25,
        "order": [[0, 'desc']],
        "columnDefs": [
            { "orderable": false, "targets": [13] } // Disable sorting on actions column
        ]
    });

    // Auto-submit form on filter change
    $('#type, #me').change(function() {
        $('#filterForm').submit();
    });

    // Search with debounce
    let searchTimeout;
    $('#search').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            $('#filterForm').submit();
        }, 500);
    });
});

function showDraftDetails(draftId) {
    // This would typically open a modal with draft details
    // For now, redirect to edit page
    window.location.href = "{{ route('tmw.drafts.edit', '__ID__') }}".replace('__ID__', draftId);
}
</script>

</body>
</html>