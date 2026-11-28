<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Requirments</title>

  @include('layouts.headerscript')

  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <!-- Include jsPDF -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/2.4.3/purify.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.2/html2pdf.bundle.min.js"></script>
  
  <!-- Professional Document Styles -->
  <style>
    .document-content {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      font-size: 14px;
      line-height: 1.6;
      color: #333;
      padding: 20px;
      background: white;
      border-radius: 8px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    }
    
    .document-content h1,
    .document-content h2,
    .document-content h3,
    .document-content h4,
    .document-content h5,
    .document-content h6 {
      color: #2c3e50;
      margin-top: 25px;
      margin-bottom: 15px;
      font-weight: 600;
    }
    
    .document-content h1 {
      font-size: 28px;
      border-bottom: 3px solid #3498db;
      padding-bottom: 10px;
    }
    
    .document-content h2 {
      font-size: 24px;
      border-bottom: 2px solid #e74c3c;
      padding-bottom: 8px;
    }
    
    .document-content h3 {
      font-size: 20px;
      color: #8e44ad;
    }
    
    .document-content p {
      margin-bottom: 15px;
      text-align: justify;
    }
    
    .document-content ul,
    .document-content ol {
      margin-bottom: 15px;
      padding-left: 30px;
    }
    
    .document-content li {
      margin-bottom: 8px;
    }
    
    .document-content table {
      width: 100%;
      border-collapse: collapse;
      margin: 20px 0;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }
    
    .document-content th,
    .document-content td {
      border: 1px solid #ddd;
      padding: 12px;
      text-align: left;
    }
    
    .document-content th {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      font-weight: 600;
    }
    
    .document-content tr:nth-child(even) {
      background-color: #f8f9fa;
    }
    
    .document-content blockquote {
      border-left: 4px solid #3498db;
      margin: 20px 0;
      padding: 15px 20px;
      background: #f8f9fa;
      font-style: italic;
    }
    
    .document-content code {
      background: #f1f2f6;
      padding: 2px 6px;
      border-radius: 4px;
      font-family: 'Courier New', monospace;
      font-size: 13px;
    }
    
    .document-content pre {
      background: #2c3e50;
      color: #ecf0f1;
      padding: 15px;
      border-radius: 8px;
      overflow-x: auto;
      margin: 20px 0;
    }
    
    .document-content img {
      max-width: 100%;
      height: auto;
      border-radius: 8px;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
      margin: 15px 0;
      transition: all 0.3s ease;
    }
    
    .document-content img:hover {
      transform: scale(1.02);
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.2);
    }
    
    /* Preserve image alignment from editor */
    .document-content img.image-style-align-left {
      float: left;
      margin: 10px 15px 10px 0;
    }
    
    .document-content img.image-style-align-center {
      display: block;
      margin: 10px auto;
    }
    
    .document-content img.image-style-align-right {
      float: right;
      margin: 10px 0 10px 15px;
    }
    
    .document-content img.image-style-side {
      float: right;
      margin: 10px 0 10px 15px;
      max-width: 50%;
    }
    
    .document-content img.image-style-full {
      width: 100%;
      height: auto;
      display: block;
      margin: 15px 0;
    }
    
    /* Clear floats after images */
    .document-content::after {
      content: "";
      display: table;
      clear: both;
    }
    
    .btn-group .btn {
      margin-left: 5px;
      border-radius: 6px;
      transition: all 0.3s ease;
    }
    
    .btn-group .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    /* Print Styles */
    @media print {
      .card-header,
      .card-footer,
      .btn-group {
        display: none !important;
      }
      
      .document-content {
        box-shadow: none;
        padding: 0;
        margin: 0;
      }
      
      body {
        margin: 0;
        padding: 20px;
        font-size: 12px;
        line-height: 1.4;
      }
      
      .document-content h1 {
        font-size: 24px;
        page-break-after: avoid;
      }
      
      .document-content h2 {
        font-size: 20px;
        page-break-after: avoid;
      }
      
      .document-content table {
        page-break-inside: avoid;
      }
    }
    
    /* Fullscreen Styles */
    .fullscreen {
      position: fixed;
      top: 0;
      left: 0;
      width: 100vw;
      height: 100vh;
      background: white;
      z-index: 9999;
      overflow-y: auto;
    }
    
    .fullscreen .document-content {
      max-width: 1200px;
      margin: 0 auto;
      padding: 40px;
    }
  </style>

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
           
                <!-- Professional Document Header -->
                <div class="card">
                  <div class="card-header" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <div class="row align-items-center">
                      <div class="col-md-8">
                        <h4 class="mb-0">
                          <i class="fas fa-file-alt"></i>
                          Requirements Document
                        </h4>
                        <small>Professional Document Viewer</small>
                      </div>
                      <div class="col-md-4 text-right">
                        <div class="btn-group" role="group">
                          <button type="button" class="btn btn-light btn-sm" onclick="printDocument()" title="Print Document">
                            <i class="fas fa-print"></i> Print
                          </button>
                          <button type="button" class="btn btn-light btn-sm" onclick="downloadPDF()" title="Download PDF" id="download">
                            <i class="fas fa-download"></i> PDF
                          </button>
                          <button type="button" class="btn btn-light btn-sm" onclick="toggleFullscreen()" title="Fullscreen">
                            <i class="fas fa-expand"></i> Fullscreen
                          </button>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div class="card-body">
                    <!-- Document Content -->
                    <div id="content" class="document-content"></div>
                  </div>
                  
                  <!-- Document Footer -->
                  <div class="card-footer" style="background: #f8f9fc; border-top: 1px solid #e3e6f0;">
                    <div class="row align-items-center">
                      <div class="col-md-6">
                        <small class="text-muted">
                          <i class="fas fa-calendar"></i> Generated on: <span id="current-date"></span>
                        </small>
                      </div>
                      <div class="col-md-6 text-right">
                        <small class="text-muted">
                          <i class="fas fa-info-circle"></i> Document ID: {{ $requirments->id }}
                        </small>
                      </div>
                    </div>
                  </div>
                </div>
<script>
  // Ensure DOM content is loaded before running the script
  document.addEventListener('DOMContentLoaded', function () {
    // Insert dynamic data into the content div
    const data = `{!! $requirments->Requirements !!}`; // Blade syntax for unescaped HTML
    document.getElementById('content').innerHTML = data;
    
    // Set current date
    document.getElementById('current-date').textContent = new Date().toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });

    // Attach event listener to the download button
    document.getElementById('download').addEventListener('click', function () {
      downloadPDF();
    });
  });

  // Professional Print Function
  function printDocument() {
    // Create a new window for printing
    const printWindow = window.open('', '_blank', 'width=800,height=600');
    const content = document.getElementById('content').innerHTML;
    
    printWindow.document.write(`
      <!DOCTYPE html>
      <html>
      <head>
        <title>Requirements Document - Print</title>
        <style>
          body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 12px;
            line-height: 1.4;
            margin: 0;
            padding: 20px;
            color: #333;
          }
          
          h1, h2, h3, h4, h5, h6 {
            color: #2c3e50;
            margin-top: 20px;
            margin-bottom: 10px;
            font-weight: 600;
          }
          
          h1 {
            font-size: 24px;
            border-bottom: 3px solid #3498db;
            padding-bottom: 8px;
            page-break-after: avoid;
          }
          
          h2 {
            font-size: 20px;
            border-bottom: 2px solid #e74c3c;
            padding-bottom: 6px;
            page-break-after: avoid;
          }
          
          h3 {
            font-size: 18px;
            color: #8e44ad;
            page-break-after: avoid;
          }
          
          p {
            margin-bottom: 12px;
            text-align: justify;
          }
          
          ul, ol {
            margin-bottom: 12px;
            padding-left: 25px;
          }
          
          li {
            margin-bottom: 6px;
          }
          
          table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
            page-break-inside: avoid;
          }
          
          th, td {
            border: 1px solid #ddd;
            padding: 8px;
            text-align: left;
          }
          
          th {
            background-color: #667eea;
            color: white;
            font-weight: 600;
          }
          
          tr:nth-child(even) {
            background-color: #f8f9fa;
          }
          
          blockquote {
            border-left: 4px solid #3498db;
            margin: 15px 0;
            padding: 12px 15px;
            background: #f8f9fa;
            font-style: italic;
          }
          
          code {
            background: #f1f2f6;
            padding: 2px 4px;
            border-radius: 3px;
            font-family: 'Courier New', monospace;
            font-size: 11px;
          }
          
          pre {
            background: #2c3e50;
            color: #ecf0f1;
            padding: 12px;
            border-radius: 6px;
            overflow-x: auto;
            margin: 15px 0;
            page-break-inside: avoid;
          }
          
          img {
            max-width: 100%;
            height: auto;
            margin: 10px 0;
            page-break-inside: avoid;
          }
          
          /* Preserve image alignment in print */
          img.image-style-align-left {
            float: left;
            margin: 10px 15px 10px 0;
          }
          
          img.image-style-align-center {
            display: block;
            margin: 10px auto;
          }
          
          img.image-style-align-right {
            float: right;
            margin: 10px 0 10px 15px;
          }
          
          img.image-style-side {
            float: right;
            margin: 10px 0 10px 15px;
            max-width: 50%;
          }
          
          img.image-style-full {
            width: 100%;
            height: auto;
            display: block;
            margin: 15px 0;
          }
          
          @media print {
            body { margin: 0; padding: 15px; }
            h1, h2, h3 { page-break-after: avoid; }
            table { page-break-inside: avoid; }
            pre { page-break-inside: avoid; }
          }
        </style>
      </head>
      <body>
        <div style="text-align: center; margin-bottom: 30px; border-bottom: 2px solid #3498db; padding-bottom: 15px;">
          <h1 style="margin: 0; color: #2c3e50;">Requirements Document</h1>
          <p style="margin: 5px 0; color: #7f8c8d;">Document ID: {{ $requirments->id }} | Generated: ${new Date().toLocaleDateString()}</p>
        </div>
        ${content}
        <div style="margin-top: 40px; text-align: center; font-size: 10px; color: #95a5a6; border-top: 1px solid #ecf0f1; padding-top: 15px;">
          <p>This document was generated from the AIPT Requirements Management System</p>
        </div>
      </body>
      </html>
    `);
    
    printWindow.document.close();
    
    // Wait for content to load, then print
    printWindow.onload = function() {
      printWindow.focus();
      printWindow.print();
      printWindow.close();
    };
  }

  // Enhanced PDF Download Function
  function downloadPDF() {
    const element = document.getElementById('content');
    const options = {
      margin: [0.5, 0.5, 0.5, 0.5],
      filename: `Requirements_Document_${new Date().getTime()}.pdf`,
      image: { type: 'jpeg', quality: 0.98 },
      html2canvas: { 
        scale: 2,
        useCORS: true,
        letterRendering: true
      },
      jsPDF: { 
        unit: 'in', 
        format: 'a4', 
        orientation: 'portrait',
        compress: true
      }
    };

    // Show loading message
    const downloadBtn = document.getElementById('download');
    const originalText = downloadBtn.innerHTML;
    downloadBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
    downloadBtn.disabled = true;

    // Generate and download the PDF
    html2pdf().set(options).from(element).save().then(() => {
      // Reset button
      downloadBtn.innerHTML = originalText;
      downloadBtn.disabled = false;
      
      // Show success message
      showNotification('PDF downloaded successfully!', 'success');
    }).catch((error) => {
      console.error('PDF generation error:', error);
      downloadBtn.innerHTML = originalText;
      downloadBtn.disabled = false;
      showNotification('Error generating PDF. Please try again.', 'error');
    });
  }

  // Fullscreen Toggle Function
  function toggleFullscreen() {
    const container = document.querySelector('.container');
    const fullscreenBtn = document.querySelector('[onclick="toggleFullscreen()"]');
    
    if (container.classList.contains('fullscreen')) {
      // Exit fullscreen
      container.classList.remove('fullscreen');
      fullscreenBtn.innerHTML = '<i class="fas fa-expand"></i> Fullscreen';
      document.body.style.overflow = '';
    } else {
      // Enter fullscreen
      container.classList.add('fullscreen');
      fullscreenBtn.innerHTML = '<i class="fas fa-compress"></i> Exit';
      document.body.style.overflow = 'hidden';
    }
  }

  // Notification Function
  function showNotification(message, type = 'info') {
    // Create notification element
    const notification = document.createElement('div');
    notification.style.cssText = `
      position: fixed;
      top: 20px;
      right: 20px;
      padding: 15px 20px;
      border-radius: 8px;
      color: white;
      font-weight: 500;
      z-index: 10000;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
      transform: translateX(100%);
      transition: transform 0.3s ease;
    `;
    
    // Set background color based on type
    const colors = {
      success: '#27ae60',
      error: '#e74c3c',
      info: '#3498db',
      warning: '#f39c12'
    };
    notification.style.backgroundColor = colors[type] || colors.info;
    
    notification.innerHTML = `
      <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
      ${message}
    `;
    
    document.body.appendChild(notification);
    
    // Animate in
    setTimeout(() => {
      notification.style.transform = 'translateX(0)';
    }, 100);
    
    // Remove after 3 seconds
    setTimeout(() => {
      notification.style.transform = 'translateX(100%)';
      setTimeout(() => {
        document.body.removeChild(notification);
      }, 300);
    }, 3000);
  }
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
