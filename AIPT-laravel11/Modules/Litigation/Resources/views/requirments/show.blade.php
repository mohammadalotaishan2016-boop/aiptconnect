<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Requirement Details - Litigation</title>

  @include('litigation::layouts.headerscript')

  <link rel="stylesheet" href="{{ asset('plugins/summernote/summernote-bs4.min.css') }}">
  <script src="{{ asset('plugins/summernote/summernote-bs4.min.js') }}"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/dompurify/2.4.3/purify.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.9.2/html2pdf.bundle.min.js"></script>

  <style>
    /* Modern Design System */
    :root {
      --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --success-gradient: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%);
      --danger-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
      --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      --doc-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
      --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
    }

    /* Page Header */
    .page-header {
      background: var(--doc-gradient);
      color: white;
      padding: 2rem 0;
      margin-bottom: 2rem;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
    }

    .page-header h1 {
      font-size: 2rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }

    .breadcrumb-modern {
      background: rgba(255, 255, 255, 0.2);
      border-radius: 30px;
      padding: 0.5rem 1rem;
      margin-bottom: 0;
    }

    .breadcrumb-modern .breadcrumb-item a {
      color: white;
      text-decoration: none;
      font-weight: 500;
    }

    .breadcrumb-modern .breadcrumb-item.active {
      color: rgba(255, 255, 255, 0.8);
    }

    /* Info Bar */
    .info-bar {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      margin-bottom: 2rem;
      box-shadow: var(--card-shadow);
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 1rem;
    }

    .info-item {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }

    .info-icon {
      width: 50px;
      height: 50px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.5rem;
      color: white;
      box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
    }

    .info-text strong {
      display: block;
      font-size: 0.875rem;
      color: #6c757d;
      margin-bottom: 0.25rem;
    }

    .info-text span {
      font-size: 1.1rem;
      font-weight: 700;
      color: #2d3748;
    }

    /* Action Bar */
    .action-bar {
      background: white;
      border-radius: 15px;
      padding: 1.5rem;
      margin-bottom: 2rem;
      box-shadow: var(--card-shadow);
      display: flex;
      gap: 1rem;
      flex-wrap: wrap;
    }

    /* Buttons */
    .btn-modern {
      padding: 0.875rem 2rem;
      border-radius: 12px;
      font-weight: 600;
      border: none;
      transition: all 0.3s ease;
      display: inline-flex;
      align-items: center;
      gap: 0.75rem;
      position: relative;
      overflow: hidden;
      font-size: 1rem;
      text-decoration: none;
      cursor: pointer;
    }

    .btn-modern::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: rgba(255, 255, 255, 0.2);
      transition: left 0.3s ease;
    }

    .btn-modern:hover::before {
      left: 100%;
    }

    .btn-modern:hover {
      transform: translateY(-2px);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.2);
    }

    .btn-primary-modern {
      background: var(--primary-gradient);
      color: white;
    }

    .btn-success-modern {
      background: var(--success-gradient);
      color: white;
    }

    .btn-secondary-modern {
      background: linear-gradient(135deg, #6c757d 0%, #495057 100%);
      color: white;
    }

    /* Document Viewer Card */
    .document-card {
      background: white;
      border-radius: 15px;
      box-shadow: var(--card-shadow);
      overflow: hidden;
      margin-bottom: 2rem;
    }

    .document-header {
      background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
      padding: 1.5rem;
      border-bottom: 3px solid #667eea;
      display: flex;
      justify-content: between;
      align-items: center;
    }

    .document-header h3 {
      font-size: 1.5rem;
      font-weight: 700;
      color: #2d3748;
      margin: 0;
      display: flex;
      align-items: center;
      gap: 1rem;
    }

    .document-header i {
      color: #667eea;
      font-size: 1.75rem;
    }

    .document-body {
      padding: 3rem;
      background: white;
      min-height: 400px;
    }

    /* Content Styling */
    #content {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      line-height: 1.8;
      color: #2d3748;
    }

    #content h1, #content h2, #content h3, #content h4, #content h5, #content h6 {
      color: #667eea;
      font-weight: 700;
      margin-top: 1.5rem;
      margin-bottom: 1rem;
    }

    #content h1 { font-size: 2rem; }
    #content h2 { font-size: 1.75rem; }
    #content h3 { font-size: 1.5rem; }

    #content p {
      margin-bottom: 1rem;
    }

    #content table {
      width: 100%;
      border-collapse: collapse;
      margin: 1.5rem 0;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      border-radius: 8px;
      overflow: hidden;
    }

    #content table th {
      background: var(--doc-gradient);
      color: white;
      padding: 1rem;
      text-align: left;
      font-weight: 700;
      border: none;
    }

    #content table td {
      border: 1px solid #e2e8f0;
      padding: 0.875rem;
      background: white;
    }

    #content table tr:nth-child(even) td {
      background: #f8f9fa;
    }

    #content table tr:hover td {
      background: rgba(102, 126, 234, 0.05);
    }

    #content ul, #content ol {
      margin: 1rem 0;
      padding-left: 2rem;
    }

    #content li {
      margin-bottom: 0.5rem;
    }

    #content blockquote {
      border-left: 4px solid #667eea;
      padding-left: 1rem;
      margin: 1.5rem 0;
      color: #6c757d;
      font-style: italic;
    }

    #content code {
      background: rgba(102, 126, 234, 0.1);
      padding: 0.25rem 0.5rem;
      border-radius: 4px;
      font-family: 'Courier New', monospace;
      color: #667eea;
    }

    #content pre {
      background: #2d3748;
      color: #fff;
      padding: 1rem;
      border-radius: 8px;
      overflow-x: auto;
    }

    #content a {
      color: #667eea;
      text-decoration: none;
      font-weight: 600;
    }

    #content a:hover {
      text-decoration: underline;
    }

    /* Print Specific */
    @media print {
      @page {
        margin: 1cm;
      }
      
      body * {
        visibility: hidden;
      }
      
      #content, #content * {
        visibility: visible;
      }
      
      #content {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
      }
      
      .action-bar,
      .info-bar,
      .page-header,
      .breadcrumb-modern,
      .btn-modern,
      button,
      nav,
      aside,
      footer {
        display: none !important;
      }

      #content table th {
        background: #667eea !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
      }
    }

    /* Responsive */
    @media (max-width: 768px) {
      .page-header h1 {
        font-size: 1.5rem;
      }

      .document-body {
        padding: 1.5rem;
      }

      .action-bar {
        flex-direction: column;
      }

      .btn-modern {
        width: 100%;
        justify-content: center;
      }

      .info-bar {
        flex-direction: column;
      }

      #content table {
        font-size: 0.875rem;
      }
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

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <!-- Page Header -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-header">
          <div class="row align-items-center">
            <div class="col-md-6">
              <h1>
                <i class="fas fa-file-alt mr-2"></i>
                Requirement Document
              </h1>
              <p class="mb-0 mt-2" style="opacity: 0.9;">View and manage legal requirement details</p>
            </div>
            <div class="col-md-6 text-right">
              <button class="btn btn-light btn-modern mb-2" onclick="startPageTutorial()" title="Start Page Tutorial">
                <i class="fas fa-graduation-cap"></i>
                Tutorial
              </button>
              <ol class="breadcrumb breadcrumb-modern float-right mb-0">
                <li class="breadcrumb-item"><a href="{{ route('litigation') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('litigation.requirments.index') }}">Requirements</a></li>
                <li class="breadcrumb-item active">View</li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        <!-- Info Bar -->
        <div class="info-bar">
          <div class="info-item">
            <div class="info-icon" style="background: var(--primary-gradient);">
              <i class="fas fa-hashtag"></i>
            </div>
            <div class="info-text">
              <strong>Requirement ID</strong>
              <span>#{{ $requirments->id }}</span>
            </div>
          </div>

          @php
            $country = DB::table('li_countries')->where('id', $requirments->country_id)->first();
            $procedure = DB::table('li_procedures')->where('id', $requirments->procedure_id)->first();
          @endphp

          @if($country)
          <div class="info-item">
            <div class="info-icon" style="background: var(--success-gradient);">
              <i class="fas fa-globe"></i>
            </div>
            <div class="info-text">
              <strong>Country</strong>
              <span>{{ $country->name }}</span>
            </div>
          </div>
          @endif

          @if($procedure)
          <div class="info-item">
            <div class="info-icon" style="background: var(--info-gradient);">
              <i class="fas fa-tasks"></i>
            </div>
            <div class="info-text">
              <strong>Procedure</strong>
              <span>{{ $procedure->procedure_name }}</span>
            </div>
          </div>
          @endif

          <!-- Approval Status -->
          <div class="info-item">
            <div class="info-icon" style="background: {{ $requirments->approval_status == 'approved' ? 'linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%)' : ($requirments->approval_status == 'disapproved' ? 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)' : 'linear-gradient(135deg, #fa709a 0%, #fee140 100%)') }};">
              <i class="fas fa-{{ $requirments->approval_status == 'approved' ? 'check-circle' : ($requirments->approval_status == 'disapproved' ? 'times-circle' : 'clock') }}"></i>
            </div>
            <div class="info-text">
              <strong>Status</strong>
              <span>{{ ucfirst($requirments->approval_status ?? 'pending') }}</span>
            </div>
          </div>

          @if($requirments->approval_status == 'approved' && $requirments->approver_name)
          <div class="info-item">
            <div class="info-icon" style="background: var(--primary-gradient);">
              <i class="fas fa-user-check"></i>
            </div>
            <div class="info-text">
              <strong>Approved By</strong>
              <span>{{ $requirments->approver_name }}</span>
            </div>
          </div>
          @endif
        </div>

        @if($requirments->approval_status == 'disapproved' && $requirments->disapproval_reason)
        <div class="alert alert-danger" role="alert" style="margin-bottom: 2rem; border-radius: 15px;">
          <i class="fas fa-comment mr-2"></i>
          <strong>Disapproval Reason:</strong> {{ $requirments->disapproval_reason }}
        </div>
        @endif

        <!-- Action Bar -->
        <div class="action-bar">
          <a href="{{ route('litigation.requirments.index') }}" class="btn-modern btn-secondary-modern">
            <i class="fas fa-arrow-left"></i>
            Back to List
          </a>

          <a href="{{ route('litigation.requirments.edit', $requirments->id) }}" class="btn-modern btn-primary-modern">
            <i class="fas fa-edit"></i>
            Edit Requirements
          </a>

          @if($requirments->approval_status == 'pending')
          <form action="{{ route('litigation.requirments.approve', $requirments->id) }}" method="POST" style="display: inline;">
            @csrf
            <button type="submit" class="btn-modern" style="background: linear-gradient(135deg, #0cebeb 0%, #20e3b2 100%); color: white;">
              <i class="fas fa-check"></i>
              Approve
            </button>
          </form>

          <button type="button" class="btn-modern" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;" onclick="showDisapproveModal()">
            <i class="fas fa-times"></i>
            Disapprove
          </button>
          @endif

          <button onclick="window.print()" class="btn-modern" style="background: var(--warning-gradient); color: white;">
            <i class="fas fa-print"></i>
            Print Document
          </button>

          <button id="downloadPdf" class="btn-modern btn-success-modern">
            <i class="fas fa-file-pdf"></i>
            Download PDF
          </button>
        </div>

        <!-- Document Viewer -->
        <div class="document-card">
          <div class="document-header">
            <h3>
              <i class="fas fa-file-contract"></i>
              Requirement Details
            </h3>
          </div>

          <div class="document-body" id="content">
            <!-- Content will be loaded here by JavaScript -->
          </div>
        </div>

      </div>
    </section>
  </div>

  @include('litigation::layouts.footer')
  
  <!-- Disapprove Modal -->
  <div class="modal fade" id="disapproveModal" tabindex="-1" role="dialog" aria-labelledby="disapproveModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <form action="{{ route('litigation.requirments.disapprove', $requirments->id) }}" method="POST">
          @csrf
          <div class="modal-header" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); color: white;">
            <h5 class="modal-title" id="disapproveModalLabel">Disapprove Requirement</h5>
            <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
          <div class="modal-body">
            <div class="form-group">
              <label for="reason">Reason for Disapproval</label>
              <textarea class="form-control" name="reason" id="reason" rows="4" required placeholder="Please provide a reason..."></textarea>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-danger" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); border: none;">Submit Disapproval</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('litigation::layouts.footerscript')

<script>
$(document).ready(function() {
  // Load requirement content
  const data = @json(\App\Support\HtmlSanitizer::clean($requirments->Requirements));
  document.getElementById('content').innerHTML = data;

  // Download PDF functionality
  $('#downloadPdf').on('click', function() {
    const $btn = $(this);
    const originalText = $btn.html();
    
    // Show loading state
    $btn.html('<i class="fas fa-spinner fa-spin"></i> Generating PDF...');
    $btn.prop('disabled', true);

    // Select the content div
    const element = document.getElementById('content');

    // Configure options for html2pdf.js
    const options = {
      margin: 0.5,
      filename: 'Requirement_{{ $requirments->id }}.pdf',
      image: { type: 'jpeg', quality: 0.98 },
      html2canvas: { 
        scale: 3,
        useCORS: true,
        logging: false
      },
      jsPDF: { 
        unit: 'in', 
        format: 'letter', 
        orientation: 'portrait'
      }
    };

    // Generate and download the PDF
    html2pdf().set(options).from(element).save().then(function() {
      // Reset button
      $btn.html(originalText);
      $btn.prop('disabled', false);
      
      // Show success message
      showNotification('PDF downloaded successfully!', 'success');
    }).catch(function(error) {
      console.error('PDF generation error:', error);
      $btn.html(originalText);
      $btn.prop('disabled', false);
      showNotification('Failed to generate PDF', 'error');
    });
  });

  // Notification function
  function showNotification(message, type) {
    const bgColor = type === 'success' 
      ? 'linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%)' 
      : 'linear-gradient(135deg, #ffd6e8 0%, #ffe0d6 100%)';
    
    const notification = $('<div>')
      .css({
        position: 'fixed',
        top: '20px',
        right: '20px',
        background: bgColor,
        color: type === 'success' ? '#155724' : '#721c24',
        padding: '1rem 1.5rem',
        borderRadius: '10px',
        boxShadow: '0 10px 30px rgba(0, 0, 0, 0.2)',
        zIndex: 9999,
        display: 'flex',
        alignItems: 'center',
        gap: '0.75rem',
        fontWeight: '600'
      })
      .html(`<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>${message}`);
    
    $('body').append(notification);
    
    setTimeout(function() {
      notification.fadeOut(500, function() {
        $(this).remove();
      });
    }, 3000);
  }
});

// Show Disapprove Modal
function showDisapproveModal() {
  $('#disapproveModal').modal('show');
}

// Tutorial functionality
function startPageTutorial() {
  const steps = [
    {
      selector: '.info-bar',
      title: 'Requirement Information',
      description: 'Key details about this requirement including ID, country, and associated procedure.'
    },
    {
      selector: '.action-bar',
      title: 'Quick Actions',
      description: 'Use these buttons to go back to the list, edit the requirement, print the document, or download it as PDF.'
    },
    {
      selector: '.document-card',
      title: 'Document Viewer',
      description: 'The requirement content is displayed here in a professional document format with proper styling.'
    },
    {
      selector: '#downloadPdf',
      title: 'Download PDF',
      description: 'Click here to generate and download a PDF version of this requirement document for offline viewing or archival.'
    },
    {
      selector: '#content table',
      title: 'Content Tables',
      description: 'Tables in the document are automatically styled with gradient headers and hover effects for better readability.'
    }
  ];
  
  if (typeof startTutorial === 'function') {
    startTutorial(steps);
  } else {
    alert('Tutorial system not available.');
  }
}
</script>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

</body>
</html>
