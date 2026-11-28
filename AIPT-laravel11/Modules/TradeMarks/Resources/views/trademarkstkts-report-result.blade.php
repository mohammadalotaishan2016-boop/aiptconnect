<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('layouts.headerscript')

 @php
    use Modules\TradeMarks\Support\TrademarkReportColumns;

    $availableColumns = TrademarkReportColumns::definitions();

    $selectedColumns = TrademarkReportColumns::parseSelected(
        request('selected_columns')
    );
@endphp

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
        <div class="container-fluid">
            <h2 class="text-center display-4">Result of  Search</h2>
            
        </div>
   
        <h2>Trade Marks</h2> 
    
        <form class="form-group" action="{{route('trademarkstkts.excel')}}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('POST')
              @foreach ($trademarkstkts as $trademarkstkt)
              <input type="hidden" aria-label="First name" class="form-control" name="fname[]"  value="{{ $trademarkstkt->id }}" placeholder="">
                  @endforeach
              <div class="col-xs-12 col-sm-12 col-md-12 text-center">
                
                <button type="submit" class="btn btn-primary">Export to Excel</button>
                 </div>
        </form>
        
        
        <form class="form-group" action="{{route('trademarkstkts.pdf')}}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('POST')
              @foreach ($ids as $trademarkstkt)
              <input type="hidden" aria-label="First name" class="form-control" name="fname[]"  value="{{ $trademarkstkt->id }}" placeholder="">
                  @endforeach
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
                
         
                <table id="example1" class="table table-bordered table-striped">
                  <thead>
                    <thead>
    <tr>
        @foreach($selectedColumns as $column)
            <th>{{ $availableColumns[$column] }}</th>
        @endforeach
    </tr>
</thead>
                    <!-- <tr>
                      <th style=>
                        Reference
                        </th>
                        <th style=>
                        Procedure
                        </th>
                         <th style=>
                        Applicant's Name
                        </th>
                        <th style=>
                        Trademark Name 
                        </th>
                        <th style=>
                        LOGO
                        </th>
                        <th style=>
                        Class
                        </th>
                        <th style=>
                        Reg. No.
                        </th>
                         <th style=>
                        Filing Date
                        </th>
                        <th style=>
                        Client
                        </th>
                        <th style=>
                        Status
                        </th>
                        <th style=>
                        Renewal date
                        </th>
                        <th style=>
                        Responsible By
                        </th>
                        <th style="" class="text-center">
                            actions
                        </th>
                      
                    </tr> -->
                  </thead>
                  <tbody>
               <?php   ?>
                  
                  <!-- @foreach ($trademarkstkts as $trademarkstkt)
                    <tr>                                          
                        <td>{{ $trademarkstkt->aiptref }}</td>
                        <td>{{ $trademarkstkt->procedure_name }}</td>
                         <td>{{ $trademarkstkt->apname }}</td>
                        <td>{{ $trademarkstkt->trademark_name }}</td> 
                        <td> <img src="/public/TradeMarksLogo/{{ $trademarkstkt->img_paths }}" width="150px" height="150px"></td>
                        <td>{{ $trademarkstkt->class }}</td>
                        <td>{{ $trademarkstkt->register_no }}</td>
                        <td>{{ $trademarkstkt->filing_date }}</td>
                        <td>{{ $trademarkstkt->client_name }}</td>
                        <td style="color:{{ $trademarkstkt->color }}">{{ $trademarkstkt->_methode_name }}</td>
                          <td>{{ $trademarkstkt->renewal_date }}</td>
                        <td>{{ $trademarkstkt->name }}</td>
                       
                        <td class="project-actions text-right">
                       
                        <a class="btn btn-info" href="{{ route('trademarkstkts.show',$trademarkstkt->id) }}"> <i class="fas fa-folder"></i>Show</a>
                      
                        </td>
    
                    </tr>
                @endforeach -->
              @foreach ($trademarkstkts as $trademarkstkt)
<tr>
    @foreach ($selectedColumns as $column)
        @include('trademarks::partials.report-column-cell', [
            'colKey' => $column,
            'trademark' => $trademarkstkt,
            'actionsTimelineMap' => []
        ])
    @endforeach
</tr>
@endforeach
                  </tbody>
                </table>
                <br>
                <div >
               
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
