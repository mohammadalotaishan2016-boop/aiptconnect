<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('litigation::layouts.headerscript')

  <link rel="stylesheet" href="{{ asset('plugins/summernote/summernote-bs4.min.css') }}">
<script src="{{ asset('plugins/summernote/summernote-bs4.min.js') }}"></script>
    <!-- Include jsPDF -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>


    <script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/2.4.3/purify.min.js"></script>


    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.2/html2pdf.bundle.min.js"></script>

<style>
  #content table {
    width: 100%;
    border-collapse: collapse;
  }

  #content table th,
  #content table td {
    border: 1px solid #000;
    padding: 8px;
    text-align: left;
  }

  #content table {
    word-wrap: break-word; /* Ensure text wraps */
    overflow-x: auto; /* Allow horizontal scroll if necessary */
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

                <h3 class="card-title">show Requirments </h3>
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


              <div class="container">
              <div class="row justify-content-center">
              <div class="col-md-8">
                
              
                <div class="card-body">
              
                  <div class="row g-3 align-items-center">
                  <span class="input-group-text">the Requirment</span>
                    <div class="input-group">
                    
                    <div id="content"></div>

<!-- Button to Download Content as PDF -->
<button class="btn btn-primary btn_submit" type="submit" id="download">Download as PDF</button>

<script>
  // Ensure DOM content is loaded before running the script
  document.addEventListener('DOMContentLoaded', function () {
    // Insert dynamic data into the content div
    const data = @json(\App\Support\HtmlSanitizer::clean($requirments->Requirements));
    document.getElementById('content').innerHTML = data;

    // Attach event listener to the download button
    document.getElementById('download').addEventListener('click', function () {
      // Select the content div
      const element = document.getElementById('content');

      // Configure options for html2pdf.js
      const options = {
        margin: 0.5, // Adjust margins to give more room
          filename: 'content.pdf',
          image: { type: 'jpeg', quality: 0.98 },
          html2canvas: { scale: 3 }, // Increase scale for better quality
          jsPDF: { unit: 'in', format: 'letter', orientation: 'landscape' } // Use landscape for wide tables
      };

      // Generate and download the PDF
      html2pdf().set(options).from(element).save();
    });
  });
</script>



                  </div>
                  </div> 
                    <br><br>
                  
                     
            <div class="card-body">
            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label>procedure :</label>
                  <td>{{ $requirments->procedure_name }}</td>
                </div>
                <div class="form-group">
                  <label>country :</label>
                  <td>{{ $requirments->country_name }}</td>
                </div>
              </div>

            </div>
          </div>
         
        </div>
            

                  <div class="col-xs-12 col-sm-12 col-md-12 text-center">
            
                <script type="text/javascript">
                function onSubmit() {
                  $('.btn_submit').attr('disabled', true);
                }
                </script>
                 </div>
               
              </form>
            </div> </div> </div> 










          
     

            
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
