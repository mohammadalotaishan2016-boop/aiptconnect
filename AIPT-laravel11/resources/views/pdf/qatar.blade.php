<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Requirments</title>

  @include('layouts.headerscript')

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
  
   /* Hide headers and footers when printing */
    @media print {
      @page {
        margin: 0; /* Removes default margins, including space for headers and footers */
      }
      body {
        margin: 0; /* Ensure the content fits the page exactly */
      }
    }
    
     /* Hide the Print button during printing */
      button {
        display: none;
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
              <div class="container">
              <div class="row justify-content-center">
           
                
              
                <div class="card-body">
              
                  <div class="row g-3 align-items-center">
                    <div class="input-group">
                    
                    <div id="content"></div>

 <button onclick="window.print()">Print</button>
<script>
  // Ensure DOM content is loaded before running the script
  document.addEventListener('DOMContentLoaded', function () {
    // Insert dynamic data into the content div
    const data = `{!! $requirments->Requirements !!}`; // Blade syntax for unescaped HTML
    document.getElementById('content').innerHTML = data;

    // Attach event listener to the download button
    document.getElementById('download').addEventListener('click', function () {
      // Select the content div
      const element = document.getElementById('content');

      // Configure options for html2pdf.js
      const options = {
        margin: 0.5, // Adjust margins to give more room
          filename: 'Requirements.pdf',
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
        </div>
         
          
               
             
             </div> </div> 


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
