<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Opponent Trademarks Report Results - Litigation</title>

  @include('litigation::layouts.headerscript')

  <style>
    .page-header-modern {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 2rem;
      border-radius: 15px;
      margin-bottom: 2rem;
      box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    }
    
    .result-card {
      background: white;
      border-radius: 15px;
      padding: 2rem;
      box-shadow: 0 5px 20px rgba(0,0,0,0.08);
      margin-bottom: 2rem;
    }
    
    .result-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1.5rem;
      padding-bottom: 1rem;
      border-bottom: 2px solid #f0f0f0;
    }
    
    .result-count {
      font-size: 1.1rem;
      color: #667eea;
      font-weight: 600;
    }
    
    .table-modern {
      border-collapse: separate;
      border-spacing: 0;
    }
    
    .table-modern thead th {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      font-weight: 600;
      text-transform: uppercase;
      font-size: 0.85rem;
      padding: 1rem;
      border: none;
    }
    
    .table-modern tbody tr {
      transition: all 0.3s ease;
    }
    
    .table-modern tbody tr:hover {
      background: #f8f9ff;
      transform: scale(1.01);
    }
    
    .table-modern tbody td {
      padding: 1rem;
      vertical-align: middle;
      border-bottom: 1px solid #f0f0f0;
    }
    
    .badge-status {
      padding: 0.5rem 1rem;
      border-radius: 20px;
      font-size: 0.85rem;
      font-weight: 600;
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
    <!-- Content Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-header-modern">
          <div class="row align-items-center">
            <div class="col-lg-8">
              <h1><i class="fas fa-file-alt mr-3"></i>Opponent Trademarks Report Results</h1>
              <p class="mb-0">Search results for opponent trademarks</p>
            </div>
            <div class="col-lg-4 text-right">
              <a href="{{ route('litigation.opponent-trademarks.report.select') }}" class="btn btn-light mr-2">
                <i class="fas fa-arrow-left mr-1"></i> New Search
              </a>
              <a href="{{ route('litigation.opponent-trademarks.index') }}" class="btn btn-outline-light">
                <i class="fas fa-list mr-1"></i> View All
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="result-card">
          <div class="result-header">
            <h3 class="mb-0"><i class="fas fa-list mr-2"></i>Search Results</h3>
            <div class="result-count">
              <i class="fas fa-check-circle mr-1"></i>Total: {{ $totalCount }} record(s) found
            </div>
          </div>

          @if($trademarks->count() > 0)
            <div class="table-responsive">
              <table class="table table-modern table-hover">
                <thead>
                  <tr>
                    <th>Reference</th>
                    <th>Opponent Name</th>
                    <th>Case</th>
                    <th>Client</th>
                    <th>Country</th>
                    <th>Filing No</th>
                    <th>Filing Date</th>
                    <th>Next Hearing</th>
                    <th>Status</th>
                    <th>Assigned To</th>
                    <th class="text-center">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($trademarks as $tm)
                    <tr>
                      <td>{{ $tm->reference ?? 'N/A' }}</td>
                      <td><strong>{{ $tm->opponent_name }}</strong></td>
                      <td>
                        @if($tm->case_id && $tm->case_title)
                          <a href="{{ route('litigation.cases.edit', $tm->case_id) }}" class="text-primary">
                            {{ $tm->case_aiptref ?? 'N/A' }}
                          </a>
                        @else
                          N/A
                        @endif
                      </td>
                      <td>{{ $tm->client_name ?? 'N/A' }}</td>
                      <td>{{ $tm->country_name ?? 'N/A' }}</td>
                      <td>{{ $tm->filing_no ?? 'N/A' }}</td>
                      <td>{{ $tm->filing_date ? \Carbon\Carbon::parse($tm->filing_date)->format('M d, Y') : 'N/A' }}</td>
                      <td>{{ $tm->next_hearing_date ? \Carbon\Carbon::parse($tm->next_hearing_date)->format('M d, Y') : 'N/A' }}</td>
                      <td>
                        @if($tm->methode_name)
                          <span class="badge badge-status" style="background-color: {{ $tm->methode_color ?? '#667eea' }}; color: white;">
                            {{ $tm->methode_name }}
                          </span>
                        @else
                          <span class="badge badge-secondary">N/A</span>
                        @endif
                      </td>
                      <td>{{ $tm->assigned_to_name ?? 'N/A' }}</td>
                      <td class="text-center">
                        <a href="{{ route('litigation.opponent-trademarks.show', $tm->id) }}" class="btn btn-sm btn-info" title="View">
                          <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('litigation.opponent-trademarks.edit', $tm->id) }}" class="btn btn-sm btn-primary" title="Edit">
                          <i class="fas fa-edit"></i>
                        </a>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
              {{ $trademarks->links() }}
            </div>
          @else
            <div class="alert alert-info text-center">
              <i class="fas fa-info-circle mr-2"></i>No opponent trademarks found matching your search criteria.
            </div>
          @endif
        </div>
      </div>
    </section>
  </div>

  @include('litigation::layouts.footer')
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('litigation::layouts.footerscript')

</body>
</html>

