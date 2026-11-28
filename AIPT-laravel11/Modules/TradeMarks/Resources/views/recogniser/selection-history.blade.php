<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Selection History</title>
  @include('layouts.headerscript')
  <style>
    .match-badge {
        font-size: 12px;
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

  <!-- Main Sidebar Container -->
  @include('trademarks::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Content Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0"><i class="fas fa-history"></i> Selection History</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('recogniser.dashboard') }}">Product Recogniser</a></li>
              <li class="breadcrumb-item active">History</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <div class="row">
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-list"></i> Your Selection History
                </h3>
                <div class="card-tools">
                  <a href="{{ route('recogniser.enhanced.search') }}" class="btn btn-primary btn-sm">
                    <i class="fas fa-search"></i> New Search
                  </a>
                </div>
              </div>

              <div class="card-body">
                <!-- Search Filter -->
                <form method="GET" class="mb-3">
                  <div class="row">
                    <div class="col-md-10">
                      <input type="text" 
                             name="search_term" 
                             class="form-control" 
                             placeholder="Filter by search term..."
                             value="{{ request('search_term') }}">
                    </div>
                    <div class="col-md-2">
                      <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-filter"></i> Filter
                      </button>
                    </div>
                  </div>
                </form>

                @if($selections->count() > 0)
                  <div class="table-responsive">
                    <table class="table table-hover table-striped">
                      <thead>
                        <tr>
                          <th>Date</th>
                          <th>Search Term</th>
                          <th>Language</th>
                          <th>Selected Product</th>
                          <th>Match Type</th>
                          <th>Confidence</th>
                          <th>Country</th>
                          <th>Class</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach($selections as $selection)
                        <tr>
                          <td>{{ $selection->created_at->format('M d, Y H:i') }}</td>
                          <td>
                            <strong class="{{ $selection->search_language === 'ar' ? 'text-right' : '' }}">
                              {{ $selection->search_term }}
                            </strong>
                          </td>
                          <td>
                            <span class="badge badge-secondary">
                              {{ $selection->search_language === 'ar' ? 'Arabic' : 'English' }}
                            </span>
                          </td>
                          <td>
                            @if($selection->selectedProduct)
                              <small>
                                <strong>{{ $selection->selectedProduct->product_number }}</strong><br>
                                {{ Str::limit($selection->selectedProduct->en_name, 30) }}
                              </small>
                            @else
                              <span class="text-muted">N/A</span>
                            @endif
                          </td>
                          <td>
                            @if($selection->match_type === 'exact')
                              <span class="badge badge-success match-badge">Exact</span>
                            @elseif($selection->match_type === 'like')
                              <span class="badge badge-warning match-badge">Like</span>
                            @elseif($selection->match_type === 'synonym')
                              <span class="badge badge-info match-badge">Synonym</span>
                            @else
                              <span class="badge badge-secondary match-badge">None</span>
                            @endif
                          </td>
                          <td>
                            @if($selection->confidence_score)
                              <strong>{{ $selection->confidence_score }}%</strong>
                            @else
                              <span class="text-muted">-</span>
                            @endif
                          </td>
                          <td>
                            @if($selection->country)
                              {{ $selection->country->country_name }}
                            @else
                              <span class="text-muted">All</span>
                            @endif
                          </td>
                          <td>
                            @if($selection->class)
                              <span class="badge badge-primary">{{ $selection->class }}</span>
                            @else
                              <span class="text-muted">-</span>
                            @endif
                          </td>
                        </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>

                  <!-- Pagination -->
                  <div class="mt-3">
                    {{ $selections->links() }}
                  </div>
                @else
                  <div class="text-center py-5">
                    <i class="fas fa-history text-muted" style="font-size: 64px;"></i>
                    <h4 class="mt-3">No History Yet</h4>
                    <p class="text-muted">Your search history will appear here once you start making selections.</p>
                    <a href="{{ route('recogniser.enhanced.search') }}" class="btn btn-primary mt-3">
                      <i class="fas fa-search"></i> Start Searching
                    </a>
                  </div>
                @endif
              </div>
            </div>
          </div>
        </div>

      </div>
    </section>
  </div>

  @include('layouts.footer')
  
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('layouts.footerscript')

</body>
</html>
