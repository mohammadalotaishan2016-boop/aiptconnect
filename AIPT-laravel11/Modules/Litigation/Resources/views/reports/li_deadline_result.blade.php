<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('litigation::layouts.headerscript')

 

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
            <h1 class="m-0">Dashboard</h1>
          </div>
          <div class="col-sm-6">
            <div class="d-flex justify-content-end align-items-center">
              
<!-- Tutorial Button -->
<button class="btn btn-info btn-sm mr-2" onclick="startPageTutorial()" title="Start Page Tutorial">
    <i class="fas fa-graduation-cap mr-1"></i>Page Tutorial
</button>
            </div>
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

        <h2>Cases </h2> 

        @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p>{{ $message }}</p>
        </div>
        @endif
        
        <h2>Cases of {{$countries}}</h2> 
        <h2>Count of result {{$count}}</h2> 
       
               <!-- /.card-header -->
              <div class="card-body">
                
                  <table id="example1" class="table table-bordered table-striped">
                    <thead>
                      <tr>
                        <th style=>Logo</th>
                        <th style=>AIPTRef. No.</th>
                        
                        <th style=>Case Number</th>
                      
                        <th style=>Department</th>

                        <th style=>Case Type</th>
                     
                        <th style=>Title</th>

                        <th style=>Filing No</th>

                        <th style=>Closing No</th>

                        <th style=>Country</th>
                      
                        <th style=>Client</th>
                        
                        <th style=>Status</th>
                       
                        <th style=>Responsible By</th>

                      </tr>
                    </thead>
                  <tbody>
                          
                  @foreach ($cases as $case)
                    
                    <tr> 
                      <td>
                        @php
                            // Check if case has img_path
                            $case_has_image = !is_null($case->img_path);
                            
                            // If case doesn't have image, check related TM
                            $tm_image = null;
                            if (!$case_has_image) {
                                $cases_ids = DB::table('li_cases_ids')->where('case_id', $case->id)->select('id_tkt')->get();
                                if (count($cases_ids) > 0) {
                                    $trademarkstkt = DB::table('trade_mark_tickets')
                                        ->where('trade_mark_tickets.id', $cases_ids[0]->id_tkt)
                                        ->select('img_paths')
                                        ->first();
                                    if ($trademarkstkt) {
                                        $tm_image = $trademarkstkt->img_paths;
                                    }
                                }
                            }
                        @endphp
                        
                        @if($case_has_image)
                                                            <img src="/public/Li_files_logos/{{ $case->img_path }}" 
                                 width="50px" height="50px" 
                                 style="object-fit: contain; border-radius: 5px;">
                        @elseif (!$case_has_image && !is_null($tm_image))
                                                            <img src="/public/TradeMarksLogo/{{ $tm_image }}" 
                                 width="50px" height="50px" 
                                 style="object-fit: contain; border-radius: 5px;">
                        @else
                            <span class="text-muted">No logo</span>
                        @endif
                      </td>
                      <td>{{ $case->aiptref }}</td>
                      <td>{{ $case->case_number }}</td>
                      @if($case->department == 1)
                      <td>PT & Factorial Models</td>
                      @elseif($case->department == 2)
                      <td>PT & Factorial Models</td>
                      @elseif($case->department == 3)
                      <td>TMW</td>
                      @elseif($case->department == 4)
                      <td>Litigation</td>
                      @endif 
                      <td>{{ $case->case_type }}</td>
                      <td>{{ $case->title }}</td>
                      <td>{{ $case->filing_date }}</td>
                      <td>{{ $case->closing_date }}</td>
                      <td>{{ DB::table('li_countries')->where('id', $case->country_id)->value('name') }}</td>
                      <td>{{ DB::table('li_clients')->where('id', $case->client_id)->value('client_name') }}</td>
                        @php $methode = DB::table('li_methodes')->where('id', $case->methode_id)->first(['_methode_name', 'color']); @endphp
                        <td @if($methode) color="{{ $methode->color }}" @endif>
                         {{ $methode->_methode_name ?? '' }}
                        </td>
                        <td>{{ DB::table('users')->where('id', $case->attorney_id)->value('name') }}</td>

                  
                   
                    </tr>
                  @endforeach
              
                  </tbody>
                </table>
                <br>
                <div >
                <div class="d-flex justify-content-center">
                {!! $cases->links() !!}  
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

  @include('litigation::layouts.footer')
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('litigation::layouts.footerscript')




<script>
  $(function () {
    $("#example1").DataTable({
            buttons: [
            {
                extend: 'excelHtml5',
                text: 'Export Excel',
                exportOptions: {
                    columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]
                }
            },
            {
                extend: 'pdfHtml5',
                text: 'Export PDF',
                orientation: 'landscape',
                pageSize: 'A4',
                exportOptions: {
                    columns: [1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11]
                },
            customize: function (doc) {
                doc.styles.tableHeader = {
                    bold: true,
                    fontSize: 10,
                    color: 'black',
                    fillColor: '#f2f2f2',
                    alignment: 'center'
                };
                doc.defaultStyle.fontSize = 8;
                doc.content[1].table.widths = ['auto', 'auto', '*', '*', '*', 'auto', '*', '*', '*', '*', '*', '*'
                ];
            }
        }
    ]
}).buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
    $('#example2').DataTable({
      "paging": false,
      "lengthChange": false,
      "searching": false,
      "ordering": true,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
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



