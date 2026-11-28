<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('layouts.headerscript')

</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
@php
  use Modules\TradeMarks\Support\TrademarkReportColumns;

  $availableColumns = TrademarkReportColumns::definitions();
  $includeActionsTimeline = !empty($actionsTimelineMap);


  $selectedColumnsList = TrademarkReportColumns::parseSelected(
    $selectedColumns ?? request('selected_columns'),
    $includeActionsTimeline
  );


  $visibleColumnCount = count(array_filter($selectedColumnsList, function ($colKey) use ($includeActionsTimeline) {
    return !($colKey === 'actions_latest' && !$includeActionsTimeline);
  }));
@endphp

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
        <div class="container-fluid">
            <h2 class="text-center display-4">Result of  Search</h2>
            
        </div>
   
        <h2>Trade Marks of {{$countries}}</h2> 
        
        
        <h2>Count of result {{$count}}</h2>

        <form method="GET" action="{{ route('trademarkstkts.report') }}" class="mb-3">
            @foreach (request()->except(['starts_at', 'ends_at', 'page']) as $key => $value)
                @if (is_array($value))
                    @foreach ($value as $item)
                        <input type="hidden" name="{{ $key }}[]" value="{{ $item }}">
                    @endforeach
                @else
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endif
            @endforeach
            <div class="card card-outline card-primary">
                <div class="card-body">
                    <div class="font-weight-bold mb-2">Filing Date Range</div>
                    <div class="form-row align-items-end">
                        <div class="form-group col-md-3 mb-0">
                            <label>From Date</label>
                            <input type="date" name="starts_at" class="form-control" value="{{ request('starts_at') }}">
                        </div>
                        <div class="form-group col-md-3 mb-0">
                            <label>To Date</label>
                            <input type="date" name="ends_at" class="form-control" value="{{ request('ends_at') }}">
                        </div>
                        <div class="form-group col-md-2 mb-0">
                            <button type="submit" class="btn btn-primary">Apply</button>
                        </div>
                    </div>
                </div>
            </div>
        </form>

            <div class="card-body">
                @php
                    $colsValue = '';
                    if (!empty($selectedColumnsList) && is_array($selectedColumnsList)) {
                        $filtered = array_values(array_filter($selectedColumnsList, function ($k) {
                            return $k !== 'show' && $k !== 'actions_latest';
                        }));
                        $colsValue = implode(',', $filtered);
                    }
                    $queryCols = request()->query('selected_columns', '');
                    if (empty($colsValue) && !empty($queryCols)) {
                        $colsValue = $queryCols;
                    }
                @endphp

             <form class="form-group" action="{{route('trademarkstkts.excel')}}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('POST')
              @foreach ($ids as $trademarkstkt)
              <input type="hidden" class="form-control" name="fname[]"  value="{{ $trademarkstkt->id }}">
                  @endforeach
            
              <div class="col-xs-12 col-sm-12 col-md-12 text-center">
                                @foreach($selectedColumnsList as $col)
                  <input type="hidden" name="selected_columns[]" value="{{ $col }}">
                                @endforeach
                <button type="submit" class="btn btn-primary">Export to Excel</button>
                 </div>
            </form>



            <form class="form-group" action="{{route('trademarkstkts.pdf')}}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('POST')
              @foreach ($ids as $trademarkstkt)
              <input type="hidden" class="form-control" name="fname[]"  value="{{ $trademarkstkt->id }}">
              @endforeach
              <input type="hidden" class="form-control" name="cntry"  value="{{ $countries }}">
              <input type="hidden" class="form-control" name="cont"  value="{{ $count }}">
              <input type="hidden" name="selected_columns" value="{{ $colsValue }}">
              <div class="col-xs-12 col-sm-12 col-md-12 text-center">
                <button type="submit" class="btn btn-primary">Export to Pdf</button>
                 </div>
            </form>
        
        @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p>{{ $message }}</p>
        </div>
        @endif
        @if ($message = Session::get('error'))
        <div class="alert alert-danger">
            <p>{{ $message }}</p>
        </div>
        @endif
    
              <!-- /.card-header -->
              <div class="card-body" id="test">
                
         
                <table id="example1" class="table table-bordered "> 
                  <thead id='headers'>
                    <tr>
                      @foreach ($selectedColumnsList as $colKey)
                        @if ($colKey === 'actions_latest' && empty($actionsTimelineMap))
                          @continue
                        @endif
                        <th>{{ $availableColumns[$colKey] }}</th>
                      @endforeach
                       
                    </tr>
                  </thead>
                  <tbody>
              
                
                    
                  @foreach ($paginatedItems as $trademarks)
                    <tr>    
                                     <?php //dd($trademarks->aiptref); ?>                   
                        @foreach ($selectedColumnsList as $colKey)
                          @if ($colKey === 'actions_latest' && empty($actionsTimelineMap))
                            @continue
                          @endif
                          @include('trademarks::partials.report-column-cell', [
                            'colKey' => $colKey,
                            'trademark' => $trademarks,
                            'actionsTimelineMap' => $actionsTimelineMap ?? [],
                          ])
                        @endforeach
                    </tr>
                    @if (!empty($actionsTimelineMap))
                      @php $allEvents = $actionsTimelineMap[$trademarks->id] ?? []; @endphp
                      @if (!empty($allEvents))
                        <tr>
                          <td colspan="{{ $visibleColumnCount }}" style="background: #fafafa;">
                            <details>
                              <summary style="cursor: pointer; font-weight: 700;">View actions timeline ({{ count($allEvents) }})</summary>
                              <div class="table-responsive" style="margin-top: 0.75rem;">
                                <table class="table table-sm table-bordered mb-0">
                                  <thead>
                                    <tr>
                                      <th>Type</th>
                                      <th>From</th>
                                      <th>To</th>
                                      <th>Action date</th>
                                      <th>Entered at</th>
                                      <th>Due</th>
                                      <th>By</th>
                                    </tr>
                                  </thead>
                                  <tbody>
                                    @foreach ($allEvents as $evt)
                                      <tr>
                                        <td>{{ ($evt['type'] ?? '') === 'status_change' ? 'Status' : 'Procedure' }}</td>
                                        <td>{{ $evt['from'] ?? '-' }}</td>
                                        <td>{{ $evt['to'] ?? '-' }}</td>
                                        <td>{{ !empty($evt['done_at']) ? \Carbon\Carbon::parse($evt['done_at'])->format('Y-m-d') : '-' }}</td>
                                        <td>{{ !empty($evt['entered_at']) ? \Carbon\Carbon::parse($evt['entered_at'])->format('Y-m-d H:i') : '-' }}</td>
                                        <td>{{ $evt['due_at'] ?? '-' }}</td>
                                        <td>{{ $evt['changed_by'] ?? '-' }}</td>
                                      </tr>
                                    @endforeach
                                  </tbody>
                                </table>
                              </div>
                            </details>
                          </td>
                        </tr>
                      @endif
                    @endif
                  @endforeach
                  
                
                  </tbody>
                </table>
                <br>
                <div >
                   
                         <div class="d-flex justify-content-center ">
                     <div class="pagination">
                         
                     {{ $paginatedItems->appends(request()->query())->links() }}   <!-- This will render pagination buttons -->
                    </div>
                      </div> 
                </div>
                
            <div >
         
            
            </div>

              </div>
              <!-- /.card-body -->
          
      <!-- /.container-fluid -->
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


    
</body>
</html>
