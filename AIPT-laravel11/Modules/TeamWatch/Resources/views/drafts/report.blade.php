<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Trademark Search - TeamWatch</title>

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
            <h1 class="m-0">Trademark Search</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('tmw.index') }}">TeamWatch</a></li>
              <li class="breadcrumb-item"><a href="{{ route('tmw.drafts.index') }}">Drafts</a></li>
              <li class="breadcrumb-item active">Search</li>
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

        <!-- Search Section -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-search mr-1"></i>
              Search Trademarks
            </h3>
            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
              </button>
            </div>
          </div>
          <div class="card-body">
            <form action="{{ route('tmw.tm.index') }}" method="GET" id="searchForm">
              <div class="row">
                <div class="col-md-8">
                  <div class="form-group">
                    <label for="search">Search Term:</label>
                    <div class="input-group input-group-lg">
                      <div class="input-group-prepend">
                        <span class="input-group-text">
                          <i class="fas fa-search"></i>
                        </span>
                      </div>
                      <input type="text" 
                             class="form-control" 
                             name="search" 
                             id="search"
                             placeholder="Enter trademark name, reference, or keywords..." 
                             value="{{ request('search') }}"
                             autocomplete="off">
                      <div class="input-group-append">
                        <button type="submit" class="btn btn-primary btn-lg">
                          <i class="fas fa-search mr-1"></i>Search
                        </button>
                      </div>
                    </div>
                    <small class="form-text text-muted">
                      <i class="fas fa-info-circle mr-1"></i>
                      Search supports exact matches, partial matches, and phonetic matching (SOUNDEX)
                    </small>
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="form-group">
                    <label for="linked_only">Filter:</label>
                    <select name="linked_only" id="linked_only" class="form-control form-control-lg">
                      <option value="0" {{ request('linked_only') != '1' ? 'selected' : '' }}>All Trademarks</option>
                      <option value="1" {{ request('linked_only') == '1' ? 'selected' : '' }}>Linked to Cases Only</option>
                    </select>
                  </div>
                </div>
                <div class="col-md-2">
                  <div class="form-group">
                    <label>&nbsp;</label>
                    <div>
                      <a href="{{ route('tmw.tm.index') }}" class="btn btn-secondary btn-lg btn-block">
                        <i class="fas fa-times mr-1"></i>Clear
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </form>
          </div>
        </div>

        <!-- Search Results Section -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-list mr-1"></i>
              Search Results
              @if(isset($results))
                <span class="badge badge-info ml-2">{{ $results->total() }} found</span>
              @elseif(isset($paginatedItems))
                <span class="badge badge-info ml-2">{{ $paginatedItems->total() }} total</span>
              @endif
            </h3>
            <div class="card-tools">
              <button type="button" class="btn btn-tool" data-card-widget="collapse">
                <i class="fas fa-minus"></i>
              </button>
            </div>
          </div>
          <div class="card-body">
            @if(isset($results) && $results->count() > 0)
              <!-- Search Results -->
              <div class="table-responsive">
                <table id="searchResultsTable" class="table table-bordered table-striped table-hover">
                  <thead class="thead-dark">
                    <tr>
                      <th>Reference</th>
                      <th>Trademark Name</th>
                      <th>Linked to Case</th>
                      <th>Logo</th>
                      <th>Class</th>
                      <th>Country</th>
                      <th>Registration No.</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($results as $trademark)
                      <tr>
                        <td>
                          <span class="badge badge-primary">{{ $trademark->aiptref }}</span>
                        </td>
                        <td>
                          <strong>{{ $trademark->trademark_name }}</strong>
                        </td>
                        <td>
                          @if(isset($trademark->is_linked_to_case) && $trademark->is_linked_to_case == 1)
                            <div>
                              <span class="badge badge-success mb-1">
                                <i class="fas fa-link mr-1"></i>Linked to Case
                              </span>
                              @if(isset($trademark->case_title))
                                <br>
                                <small class="text-muted">
                                  <strong>Case:</strong> {{ $trademark->case_title }}
                                </small>
                                <br>
                                <small class="text-muted">
                                  <strong>AIPTREF:</strong> {{ $trademark->case_aiptref ?? 'N/A' }}
                                </small>
                              @endif
                            </div>
                          @else
                            <span class="badge badge-secondary">Not Linked</span>
                          @endif
                        </td>
                        <td>
                          <div class="text-center">
                            @if($trademark->img_paths)
                              <img src="/public/TradeMarksLogo/{{ $trademark->img_paths }}" 
                                   class="img-thumbnail" 
                                   style="width: 80px; height: 80px; object-fit: cover;"
                                   alt="Trademark Logo">
                            @else
                              <div class="bg-light d-flex align-items-center justify-content-center" 
                                   style="width: 80px; height: 80px; margin: 0 auto;">
                                <i class="fas fa-image text-muted"></i>
                              </div>
                            @endif
                          </div>
                        </td>
                        <td>
                          <span class="badge badge-secondary">{{ $trademark->class }}</span>
                        </td>
                        <td>
                          @php 
                            $country = DB::table('countries')->where('id', $trademark->country_id)->select('country_name', 'code')->first();
                          @endphp
                          @if($country)
                            <span class="badge badge-light">{{ $country->country_name }}</span>
                          @else
                            <span class="text-muted">N/A</span>
                          @endif
                        </td>
                        <td>
                          <code>{{ $trademark->register_no ?? 'N/A' }}</code>
                        </td>
                        <td>
                          <div class="btn-group" role="group">
                            <a href="{{ route('trademarkstkts.show', $trademark->id) }}" 
                               class="btn btn-sm btn-info" 
                               title="View Details">
                              <i class="fas fa-eye"></i>
                            </a>
                            <button type="button" 
                                    class="btn btn-sm btn-success" 
                                    title="Create Draft"
                                    onclick="createDraft({{ $trademark->id }})">
                              <i class="fas fa-plus"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              
              <!-- Search Results Pagination -->
              <div class="d-flex justify-content-center mt-3">
                {!! $results->appends(request()->query())->links() !!}
              </div>

            @elseif(isset($paginatedItems) && $paginatedItems->count() > 0)
              <!-- All Trademarks -->
              <div class="table-responsive">
                <table id="allTrademarksTable" class="table table-bordered table-striped table-hover">
                  <thead class="thead-dark">
                    <tr>
                      <th>Reference</th>
                      <th>Trademark Name</th>
                      <th>Linked to Case</th>
                      <th>Logo</th>
                      <th>Class</th>
                      <th>Country</th>
                      <th>Registration No.</th>
                      <th>Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    @foreach ($paginatedItems as $trademark)
                      <tr>
                        <td>
                          <span class="badge badge-primary">{{ $trademark->aiptref }}</span>
                        </td>
                        <td>
                          <strong>{{ $trademark->trademark_name }}</strong>
                        </td>
                        <td>
                          @if(isset($trademark->is_linked_to_case) && $trademark->is_linked_to_case == 1)
                            <div>
                              <span class="badge badge-success mb-1">
                                <i class="fas fa-link mr-1"></i>Linked to Case
                              </span>
                              @if(isset($trademark->case_title))
                                <br>
                                <small class="text-muted">
                                  <strong>Case:</strong> {{ $trademark->case_title }}
                                </small>
                                <br>
                                <small class="text-muted">
                                  <strong>AIPTREF:</strong> {{ $trademark->case_aiptref ?? 'N/A' }}
                                </small>
                              @endif
                            </div>
                          @else
                            <span class="badge badge-secondary">Not Linked</span>
                          @endif
                        </td>
                        <td>
                          <div class="text-center">
                            @if($trademark->img_paths)
                              <img src="/public/TradeMarksLogo/{{ $trademark->img_paths }}" 
                                   class="img-thumbnail" 
                                   style="width: 80px; height: 80px; object-fit: cover;"
                                   alt="Trademark Logo">
                            @else
                              <div class="bg-light d-flex align-items-center justify-content-center" 
                                   style="width: 80px; height: 80px; margin: 0 auto;">
                                <i class="fas fa-image text-muted"></i>
                              </div>
                            @endif
                          </div>
                        </td>
                        <td>
                          <span class="badge badge-secondary">{{ $trademark->class }}</span>
                        </td>
                        <td>
                          @php 
                            $country = DB::table('countries')->where('id', $trademark->country_id)->select('country_name', 'code')->first();
                          @endphp
                          @if($country)
                            <span class="badge badge-light">{{ $country->country_name }}</span>
                          @else
                            <span class="text-muted">N/A</span>
                          @endif
                        </td>
                        <td>
                          <code>{{ $trademark->register_no ?? 'N/A' }}</code>
                        </td>
                        <td>
                          <div class="btn-group" role="group">
                            <a href="{{ route('trademarkstkts.show', $trademark->id) }}" 
                               class="btn btn-sm btn-info" 
                               title="View Details">
                              <i class="fas fa-eye"></i>
                            </a>
                            <button type="button" 
                                    class="btn btn-sm btn-success" 
                                    title="Create Draft"
                                    onclick="createDraft({{ $trademark->id }})">
                              <i class="fas fa-plus"></i>
                            </button>
                          </div>
                        </td>
                      </tr>
                    @endforeach
                  </tbody>
                </table>
              </div>
              
              <!-- All Trademarks Pagination -->
              <div class="d-flex justify-content-center mt-3">
                {!! $paginatedItems->links() !!}
              </div>

            @else
              <!-- No Results -->
              <div class="text-center py-5">
                <div class="text-muted">
                  <i class="fas fa-search fa-4x mb-4"></i>
                  <h4>No trademarks found</h4>
                  <p class="mb-4">
                    @if(request('search'))
                      No trademarks match your search criteria. Try different keywords or check your spelling.
                    @else
                      No trademarks available. Contact your administrator if you believe this is an error.
                    @endif
                  </p>
                  @if(request('search'))
                    <a href="{{ route('tmw.tm.index') }}" class="btn btn-primary">
                      <i class="fas fa-list mr-1"></i>View All Trademarks
                    </a>
                  @endif
                </div>
              </div>
            @endif
          </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
          <div class="card-header">
            <h3 class="card-title">
              <i class="fas fa-bolt mr-1"></i>
              Quick Actions
            </h3>
          </div>
          <div class="card-body">
            <div class="row">
              <div class="col-md-3">
                <a href="{{ route('tmw.drafts.create') }}" class="btn btn-primary btn-block">
                  <i class="fas fa-plus mr-2"></i>Create New Draft
                </a>
              </div>
              <div class="col-md-3">
                <a href="{{ route('tmw.drafts.index') }}" class="btn btn-info btn-block">
                  <i class="fas fa-list mr-2"></i>View All Drafts
                </a>
              </div>
              <div class="col-md-3">
                <a href="{{ route('tmw.index') }}" class="btn btn-success btn-block">
                  <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                </a>
              </div>
              <div class="col-md-3">
                <a href="{{ route('tmw.drafts.exportOftFile') }}" class="btn btn-warning btn-block">
                  <i class="fas fa-download mr-2"></i>Export Reports
                </a>
              </div>
            </div>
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
    // Initialize DataTable for search results
    $('#searchResultsTable, #allTrademarksTable').DataTable({
        "responsive": true,
        "lengthChange": false,
        "autoWidth": false,
        "pageLength": 25,
        "order": [[1, 'asc']], // Sort by trademark name
        "columnDefs": [
            { "orderable": false, "targets": [2, 3, 7] } // Disable sorting on linked case, logo and actions columns
        ],
        "language": {
            "emptyTable": "No trademarks found",
            "zeroRecords": "No trademarks match your search criteria"
        }
    });

    // Auto-submit form on Enter key
    $('#search').on('keypress', function(e) {
        if (e.which === 13) {
            $('#searchForm').submit();
        }
    });

    // Search with debounce
    let searchTimeout;
    $('#search').on('keyup', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(function() {
            if ($('#search').val().length >= 3) {
                $('#searchForm').submit();
            }
        }, 1000);
    });

    // Highlight search terms in results
    @if(request('search'))
        highlightSearchTerms('{{ request('search') }}');
    @endif
});

function createDraft(trademarkId) {
    // Redirect to create draft with pre-filled trademark ID
    window.location.href = "{{ route('tmw.drafts.autofiled') }}?id=" + trademarkId;
}

function highlightSearchTerms(searchTerm) {
    // Simple text highlighting for search results
    $('td').each(function() {
        let text = $(this).text();
        if (text.toLowerCase().includes(searchTerm.toLowerCase())) {
            let highlightedText = text.replace(
                new RegExp(searchTerm, 'gi'), 
                '<mark class="bg-warning">$&</mark>'
            );
            $(this).html(highlightedText);
        }
    });
}

// Add loading state to search button
$('#searchForm').on('submit', function() {
    $('button[type="submit"]').html('<i class="fas fa-spinner fa-spin mr-1"></i>Searching...');
    $('button[type="submit"]').prop('disabled', true);
});
</script>

</body>
</html>