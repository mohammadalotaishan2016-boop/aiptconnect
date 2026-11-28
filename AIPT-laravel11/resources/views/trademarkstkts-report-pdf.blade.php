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

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('layouts.sidebar')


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
        

            <div class="card-body">
              
        
        @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p>{{ $message }}</p>
        </div>
        @endif
    
              <!-- /.card-header -->
              <div class="card-body" id="test">
                
         
                <table id="example1" class="table table-bordered "> 
                  <thead id='headers'>
                    <tr>
                      
                       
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
                        Associate Name 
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
                            Filing NO.
                        </th>
                          <th style=>
                        Countries
                        </th>
                         <th style=>
                            Filing date.
                        </th>
                        <th style=>
                        Renewal date
                        </th>
                       
                        <th style=>
                        Status
                        </th>
                       
                       
                    </tr>
                  </thead>
                  <tbody>
              
                
                    
                  @foreach ($trademarkstkts as $trademarks)
                    <tr>    
                                     <?php //dd($trademarks->aiptref); ?>
                        <td>{{ $trademarks->aiptref }}</td>
                        <td>
                          <?php $procedure = DB::table('procedures')->where('procedures.id','=',$trademarks->procedure_id)->select('procedure_name')->get();?>
                         
                          {{ $procedure[0]->procedure_name }}
                        </td>
                        <td>
                          <?php $applicant = DB::table('applicants')->where('applicants.id','=',$trademarks->applicant_id)->select('name')->get();  ?>
                       
                          {{ $applicant[0]->name }}
                        </td>
                        <td>
                          <?php $associate = DB::table('associates')->where('associates.id','=',$trademarks->associate_id)->select('associate_name')->get();?>
                          
                          {{ $associate[0]->associate_name }}
                        </td>
                        <td>{{ $trademarks->trademark_name }}</td>
                        <td><img src="/public/TradeMarksLogo/{{ $trademarks->img_paths }}" width="100px" height="100px"></td>
                        <td>{{ $trademarks->class }}</td>
                        <td>{{ $trademarks->filing_no }}</td>
                          <td>
                        <?php $country = DB::table('countries')->where('countries.id','=',$trademarks->country_id)->select('country_name')->get();?>
                           {{ $country[0]->country_name }}
                        </td>
                         <td>{{ $trademarks->filing_date }}</td>
                           <td>{{ $trademarks->renewal_date }}</td>
                      
                        <?php $methode = DB::table('methodes')->where('methodes.id','=',$trademarks->methode_id)->select('_methode_name','color')->get();?>
                        <td color="{{ $methode[0]->color}}">
                         {{ $methode[0]->_methode_name }}
                        </td>
                        
                    </tr>
                  @endforeach
                  
                
                  </tbody>
                </table>
                <br>
                <div >
                   
                         <div class="d-flex justify-content-center ">
                    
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
