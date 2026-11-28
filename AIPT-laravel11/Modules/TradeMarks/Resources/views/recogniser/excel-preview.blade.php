<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Excel Preview</title>
  @include('layouts.headerscript')
  <style>
    .valid-row {
        background-color: #d4edda;
    }
    .invalid-row {
        background-color: #f8d7da;
    }
    .rtl-text {
        direction: rtl;
        text-align: right;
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
            <h1 class="m-0"><i class="fas fa-eye"></i> Excel Preview</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('recogniser.dashboard') }}">Product Recogniser</a></li>
              <li class="breadcrumb-item"><a href="{{ route('recogniser.enhanced.excel') }}">Excel Upload</a></li>
              <li class="breadcrumb-item active">Preview</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Statistics -->
        <div class="row">
          <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
              <div class="inner">
                <h3>{{ $statistics['total_rows'] }}</h3>
                <p>Total Rows</p>
              </div>
              <div class="icon">
                <i class="fas fa-list"></i>
              </div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
              <div class="inner">
                <h3>{{ $statistics['valid_rows'] }}</h3>
                <p>Valid Rows</p>
              </div>
              <div class="icon">
                <i class="fas fa-check-circle"></i>
              </div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
              <div class="inner">
                <h3>{{ $statistics['invalid_rows'] }}</h3>
                <p>Invalid Rows</p>
              </div>
              <div class="icon">
                <i class="fas fa-exclamation-circle"></i>
              </div>
            </div>
          </div>
          <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
              <div class="inner">
                <h3>{{ $statistics['has_arabic'] }}</h3>
                <p>Arabic Names</p>
              </div>
              <div class="icon">
                <i class="fas fa-language"></i>
              </div>
            </div>
          </div>
        </div>

        <!-- Column Structure Detected -->
        <div class="row">
          <div class="col-12">
            <div class="callout callout-info">
              <h5><i class="fas fa-info-circle"></i> Column Structure Detected</h5>
              <ul class="mb-0">
                @if($column_structure['ar_name_col'] !== null)
                  <li><strong>Arabic Name:</strong> Column {{ $column_structure['ar_name_col'] }}</li>
                @endif
                @if($column_structure['en_name_col'] !== null)
                  <li><strong>English Name:</strong> Column {{ $column_structure['en_name_col'] }}</li>
                @endif
                @if($column_structure['class_col'] !== null)
                  <li><strong>Class:</strong> Column {{ $column_structure['class_col'] }}</li>
                @endif
                @if($column_structure['country_col'] !== null)
                  <li><strong>Country:</strong> Column {{ $column_structure['country_col'] }}</li>
                @endif
              </ul>
            </div>
          </div>
        </div>

        <!-- Preview Table -->
        <div class="row">
          <div class="col-12">
            <div class="card">
              <div class="card-header">
                <h3 class="card-title">
                  <i class="fas fa-table"></i> Parsed Data Preview
                </h3>
              </div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-striped table-bordered m-0">
                    <thead>
                      <tr>
                        <th>Row #</th>
                        <th>Status</th>
                        <th>Arabic Name</th>
                        <th>English Name</th>
                        <th>Class</th>
                        <th>Country</th>
                        <th>Validation</th>
                      </tr>
                    </thead>
                    <tbody>
                      @foreach($parsed_rows as $row)
                      <tr class="{{ $row['is_valid'] ? 'valid-row' : 'invalid-row' }}">
                        <td><strong>{{ $row['row_number'] ?? 'N/A' }}</strong></td>
                        <td>
                          @if($row['is_valid'])
                            <span class="badge badge-success">
                              <i class="fas fa-check"></i> Valid
                            </span>
                          @else
                            <span class="badge badge-danger">
                              <i class="fas fa-times"></i> Invalid
                            </span>
                          @endif
                        </td>
                        <td class="rtl-text">{{ $row['data']['ar_name'] ?? '-' }}</td>
                        <td>{{ $row['data']['en_name'] ?? '-' }}</td>
                        <td>
                          @if($row['data']['class'])
                            <span class="badge badge-primary">{{ $row['data']['class'] }}</span>
                          @else
                            <span class="text-muted">-</span>
                          @endif
                        </td>
                        <td>
                          @if($row['data']['country_id'])
                            ID: {{ $row['data']['country_id'] }}
                          @else
                            <span class="text-muted">-</span>
                          @endif
                        </td>
                        <td>
                          @if(!$row['is_valid'])
                            <ul class="mb-0 text-danger small">
                              @foreach($row['errors'] as $error)
                                <li>{{ $error }}</li>
                              @endforeach
                            </ul>
                          @else
                            <span class="text-success">✓ OK</span>
                          @endif
                        </td>
                      </tr>
                      @endforeach
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="row mt-3">
          <div class="col-12">
            <div class="card">
              <div class="card-body">
                <h5>Next Steps:</h5>
                <p>Your Excel file has been parsed and validated. {{ $statistics['valid_rows'] }} rows are ready for product search.</p>
                
                <form method="POST" action="{{ route('recogniser.enhanced.excel.search', $batch_id) }}">
                  @csrf
                  <button type="submit" class="btn btn-primary btn-lg" {{ $statistics['valid_rows'] == 0 ? 'disabled' : '' }}>
                    <i class="fas fa-search"></i> Search Products for Valid Rows
                  </button>
                  <a href="{{ route('recogniser.enhanced.excel') }}" class="btn btn-default btn-lg ml-2">
                    <i class="fas fa-arrow-left"></i> Upload Different File
                  </a>
                </form>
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

