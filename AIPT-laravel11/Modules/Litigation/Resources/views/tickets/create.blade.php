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

                <h3 class="card-title">Add ticket Details </h3>
              <br>  <br>  <br>

             
              @if ($errors->any())
                  <div class="alert alert-danger">
                      <strong>Whoops!</strong> There were some problems with your input.<br><br> 
                      <ul>
                          @foreach ($errors->all() as $error)
                              <li>{{ $error }}</li>
                          @endforeach
                      </ul>
                  </div>
              @endif
            
              @if(session()->has('message'))
                <p class="alert alert-danger"> {{ session()->get('message') }}</p>
                @endif

            <div class="card">
                <div class="card-body p-4">
                    <h5 class="card-title">Add ticket </h5>
                    <br>
                 
                    <hr>

                    <form class="form-group" action="{{route('litigation.requests.store')}}" id="repeaterForm" method="POST" enctype="multipart/form-data" onsubmit="onSubmit()">
                    @csrf
                    <div class="row">
                      <div class="col">
                      <label for="exampleFormControlSelect1">Type of ticket :</label>
                      <select class="form-control" id="exampleFormControlSelect1" name="type">
                        <option  value="">choose type of ticket</option>
                        <option value="complain">complain</option>
                        <option value="inquiry">inquiry</option>
                       
                      </select>
                      </div>
                      <div class="col">
                      <label for="exampleFormControlSelect1">Assign to :</label>
                      <select class="form-control select2" id="Assign" name="Assign">
                        <option value="">choose an employee</option>
                        @foreach ($users as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                      </select>
                      </div>
                    </div>

                   <script>
                        $(document).ready(function() {
                            $('#Assign').select2({
                                placeholder: "Select associate", // Optional placeholder text
                                allowClear: true           // Adds a clear button
                            });
                        });
                        // Change color dynamically for selected items
                        $('#Assign').on('select2:select', function(e) {
                            $('.select2-selection__choice').css('color', 'green'); // Change color dynamically
                        });
                    </script>

                    <br><br>
                    <div class="row">
                      <div class="col">
                      <label for="exampleFormControlSelect1">name  :</label>
                        <input type="text" class="form-control" placeholder="name" name="name" value="{{ old('name') }}">
                      </div>
                      <div class="col">
                      <label for="exampleFormControlSelect1">email :</label>
                      <input type="email" class="form-control" id="exampleFormControlInput1" placeholder="email" value="{{ old('email') }}" name="email">
                      </div>
                      <div class="col">
                      <label for="exampleFormControlSelect1">phone  :</label>
                        <input type="text" class="form-control" placeholder="phone" name="phone">
                      </div>
                    </div>
                    <br><br>
                    <div class="row">
                      <div class="col">
                      <label for="exampleFormControlSelect1">subject :</label>
                        <input type="text" class="form-control" placeholder="subject" value="{{ old('subject') }}" name="subject">
                      </div>
                      <div class="col">
                      <label for="exampleFormControlSelect1">related Tickets (if existed) :</label>
                      <select class="form-control select2" id="exampleFormControlSelect1" name="related">
                        <option value="">choose</option>
                        @foreach ($tkts as $tkt)
                        <option value="{{ $tkt->id }}">{{ $tkt->aiptref }}</option>
                        @endforeach
                      </select> 
                      </div>
                    </div>
 
                    
                    <div class="form-group">
                      <label for="exampleFormControlTextarea1">the message</label>
                      <textarea class="form-control" id="exampleFormControlTextarea1" value="{{ old('message') }}" rows="3" name="message"></textarea>
                    </div>
                    <button class="btn btn-primary btn_submit" type="submit">Submit</button>

                    <script type="text/javascript">
                    function onSubmit() {
                      $('.btn_submit').attr('disabled', true);
                    }
                    </script>
                  </form>

                </div>
            </div>



          
            <br>
      

            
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
    //Initialize Select2 Elements
    $('.select2').select2()

    //Initialize Select2 Elements
    $('.select2bs4').select2({
      theme: 'bootstrap4'
    })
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
