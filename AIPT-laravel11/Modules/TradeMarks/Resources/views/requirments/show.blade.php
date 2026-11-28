<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>View Requirement | TradeMarks Module</title>

  @include('layouts.headerscript')

  <!-- Font Awesome for icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  
  <style>
    .page-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 2.5rem 0;
      margin-bottom: 2rem;
      border-radius: 0.5rem;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .document-card {
      background: white;
      border-radius: 15px;
      overflow: hidden;
      box-shadow: 0 4px 20px rgba(0,0,0,0.1);
      margin-bottom: 2rem;
    }
    
    .document-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 1.5rem 2rem;
    }
    
    .document-header h4 {
      margin: 0;
      font-weight: 600;
      font-size: 1.3rem;
    }
    
    .document-header small {
      opacity: 0.9;
    }
    
    .document-meta {
      background: #f8f9fc;
      padding: 1.5rem 2rem;
      border-bottom: 1px solid #e3e6f0;
    }
    
    .meta-item {
      display: inline-flex;
      align-items: center;
      margin-right: 2rem;
      color: #5a5c69;
    }
    
    .meta-item i {
      color: #667eea;
      margin-right: 0.5rem;
      font-size: 1.1rem;
    }
    
    .meta-label {
      font-weight: 600;
      margin-right: 0.5rem;
    }
    
    .meta-badge {
      display: inline-block;
      padding: 0.4rem 1rem;
      border-radius: 20px;
      font-size: 0.9rem;
      font-weight: 500;
      background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
      color: #333;
    }
    
    .document-content {
      padding: 2.5rem;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      font-size: 1rem;
      line-height: 1.8;
      color: #333;
      min-height: 400px;
    }
    
    .document-content h1,
    .document-content h2,
    .document-content h3,
    .document-content h4,
    .document-content h5,
    .document-content h6 {
      color: #2c3e50;
      margin-top: 1.5rem;
      margin-bottom: 1rem;
      font-weight: 600;
    }
    
    .document-content h1 {
      font-size: 2rem;
      border-bottom: 3px solid #667eea;
      padding-bottom: 0.75rem;
    }
    
    .document-content h2 {
      font-size: 1.75rem;
      border-bottom: 2px solid #f093fb;
      padding-bottom: 0.5rem;
    }
    
    .document-content h3 {
      font-size: 1.5rem;
      color: #764ba2;
    }
    
    .document-content p {
      margin-bottom: 1rem;
      text-align: justify;
    }
    
    .document-content ul,
    .document-content ol {
      margin-bottom: 1rem;
      padding-left: 2rem;
    }
    
    .document-content li {
      margin-bottom: 0.5rem;
    }
    
    .document-content table {
      width: 100%;
      border-collapse: collapse;
      margin: 1.5rem 0;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
      border-radius: 8px;
      overflow: hidden;
    }
    
    .document-content th,
    .document-content td {
      border: 1px solid #ddd;
      padding: 1rem;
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

    .document-content .requirement-fee-table {
      width: 100%;
      border-collapse: collapse;
      margin: 1rem 0 0.5rem;
      box-shadow: none;
      border-radius: 0;
      overflow: visible;
      color: #000;
    }

    .document-content .requirement-fee-table th,
    .document-content .requirement-fee-table td {
      border: 1px solid #000;
      padding: 0.65rem 0.5rem;
      text-align: center;
      vertical-align: middle;
      background: #d4f1f9;
      color: #000;
      font-weight: 600;
    }

    .document-content .requirement-fee-table thead th {
      background: #c5ebfb;
    }

    .document-content .requirement-fee-table thead th.fee-procedure {
      background: #fff;
      width: 28%;
      text-align: center;
      vertical-align: middle;
    }

    .document-content .requirement-fee-table thead th.fee-total {
      background: #7ec8ea;
    }

    .document-content .requirement-fee-table .fee-unit-row th {
      background: #c5ebfb;
      font-weight: 500;
      font-style: italic;
      text-decoration: underline;
      font-size: 0.92rem;
    }

    .document-content .requirement-fee-table .fee-unit-row th.fee-vat-note {
      font-style: normal;
      text-decoration: none;
      font-size: 0.85rem;
    }

    .document-content .requirement-fee-table .fee-procedure-cell {
      background: #fff;
      text-align: center;
      vertical-align: middle;
    }

    .document-content .requirement-fee-table tr:nth-child(even) td,
    .document-content .requirement-fee-table tr:nth-child(even) th {
      background: #d4f1f9;
    }

    .document-content .requirement-fee-table tr:nth-child(even) td.fee-procedure-cell {
      background: #fff;
    }

    .document-content .fee-catalog-note {
      margin: 0.35rem 0 1rem;
      font-size: 0.85rem;
      color: #6c757d;
      text-align: left;
    }

    .fee-catalog-links {
      padding: 0 2.5rem 1rem;
      font-size: 0.85rem;
    }
    
    .document-content blockquote {
      border-left: 4px solid #667eea;
      margin: 1.5rem 0;
      padding: 1rem 1.5rem;
      background: #f8f9fa;
      font-style: italic;
      border-radius: 0 8px 8px 0;
    }
    
    .document-content code {
      background: #f1f2f6;
      padding: 0.2rem 0.5rem;
      border-radius: 4px;
      font-family: 'Courier New', monospace;
      font-size: 0.9rem;
      color: #e74c3c;
    }
    
    .document-content pre {
      background: #2c3e50;
      color: #ecf0f1;
      padding: 1rem;
      border-radius: 8px;
      overflow-x: auto;
      margin: 1.5rem 0;
    }
    
    .document-footer {
      background: #f8f9fc;
      padding: 1.5rem 2rem;
      border-top: 1px solid #e3e6f0;
    }
    
    .action-btn-group {
      display: flex;
      gap: 0.75rem;
      flex-wrap: wrap;
    }
    
    .action-btn {
      padding: 0.75rem 2rem;
      border-radius: 25px;
      font-weight: 600;
      border: none;
      transition: all 0.3s ease;
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }
    
    .action-btn i {
      margin-right: 0.5rem;
    }
    
    .action-btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0,0,0,0.2);
    }
    
    .btn-print {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
    }
    
    .btn-pdf {
      background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
      color: white;
    }
    
    .btn-edit-action {
      background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
      color: white;
    }
    
    .btn-back-action {
      background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
      color: white;
    }
    
    /* Print Styles */
    @media print {
      .page-header,
      .document-header,
      .document-meta,
      .document-footer,
      .action-btn-group,
      .no-print {
        display: none !important;
      }
      
      .document-card {
        box-shadow: none;
        border-radius: 0;
      }
      
      .document-content {
        padding: 0;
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
  @include('trademarks::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    
    <!-- Page Header -->
    <div class="page-header no-print">
      <div class="container-fluid">
        <div class="row align-items-center">
          <div class="col-md-8">
            <h1 class="mb-0">
              <i class="fas fa-file-alt mr-2"></i>
              Requirement Details
            </h1>
            <p class="mb-0 mt-2 opacity-75">View complete requirement document</p>
          </div>
          <div class="col-md-4 text-right">
            <a href="{{ route('requirments.edit', $requirments->id) }}" class="action-btn btn-edit-action">
              <i class="fas fa-edit"></i>Edit
            </a>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">
        <div class="row">
          <div class="col-lg-10 offset-lg-1">
            
            <!-- Document Card -->
            <div class="document-card">
              
              <!-- Document Header -->
              <div class="document-header">
                <div class="row align-items-center">
                  <div class="col-md-8">
                    <h4 class="mb-1">
                      <i class="fas fa-file-contract mr-2"></i>
                      Requirements Document
                    </h4>
                    <small>Professional Document Viewer</small>
                  </div>
                  <div class="col-md-4 text-right">
                    <span style="background: rgba(255,255,255,0.2); padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.85rem;">
                      ID: {{ $requirments->id }}
                    </span>
                  </div>
                </div>
              </div>
              
              <!-- Document Metadata -->
              <div class="document-meta">
                <div class="meta-item">
                  <i class="fas fa-tasks"></i>
                  <span class="meta-label">Procedure:</span>
                  <span class="meta-badge">{{ $requirments->procedure_name ?? 'N/A' }}</span>
                </div>
                <div class="meta-item">
                  <i class="fas fa-globe"></i>
                  <span class="meta-label">Country:</span>
                  <span class="meta-badge">{{ $requirments->country_name ?? 'N/A' }}</span>
                </div>
                <div class="meta-item">
                  <i class="fas fa-calendar"></i>
                  <span class="meta-label">Generated:</span>
                  <span id="current-date"></span>
                </div>
                <div class="meta-item">
                  <i class="fas fa-check-circle"></i>
                  <span class="meta-label">Status:</span>
                  @if($requirments->approval_status == 'approved')
                    <span style="background: #28a745; color: white; padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.85rem; margin-right: 0.5rem;">
                      <i class="fas fa-check mr-1"></i> Approved
                    </span>
                    <span style="background: #ffc107; color: #212529; padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.9rem; border: 1px solid #212529;">
                      <i class="fas fa-check-double mr-1" style="font-size: 1.25rem;"></i> Certified
                    </span>
                    @if($requirments->approver_name)
                      <small class="ml-2 text-muted">By: {{ $requirments->approver_name }}</small>
                    @endif
                  @elseif($requirments->approval_status == 'disapproved')
                    <span style="background: #dc3545; color: white; padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.85rem;">
                      <i class="fas fa-times mr-1"></i> Disapproved
                    </span>
                    @if($requirments->disapproval_reason)
                      <div class="w-100 mt-2 small text-danger">
                        <i class="fas fa-comment mr-1"></i>Reason: {{ $requirments->disapproval_reason }}
                      </div>
                    @endif
                  @else
                    <span style="background: #ffc107; color: #212529; padding: 0.4rem 1rem; border-radius: 20px; font-size: 0.85rem;">
                      <i class="fas fa-clock mr-1"></i> Pending
                    </span>
                  @endif
                </div>
              </div>
              
              <!-- Document Content -->
              <div id="content" class="document-content">
                @if(!empty($feeSchedule))
                  {!! $feeSchedule['before'] !!}
                  @include('trademarks::requirments.partials.fee-schedule', ['schedule' => $feeSchedule])
                  {!! $feeSchedule['after'] !!}
                @else
                  {!! $requirments->Requirements !!}
                @endif
              </div>
              @if(!empty($feeSchedule))
              <div class="fee-catalog-links no-print">
                @foreach($feeSchedule['rows'] as $row)
                  @if($row['officialFeeId'] && Route::has('feemanagement.official-fees.show'))
                    @can('feemanagement-official-view')
                      <a href="{{ route('feemanagement.official-fees.show', $row['officialFeeId']) }}">Official fee in Fee Management</a>
                    @endcan
                  @endif
                  @if($row['attorneyFeeId'] && Route::has('feemanagement.attorney-fees.show'))
                    @can('feemanagement-attorney-view')
                      <a href="{{ route('feemanagement.attorney-fees.show', $row['attorneyFeeId']) }}" class="ml-3">Attorney fee in Fee Management</a>
                    @endcan
                  @endif
                @endforeach
              </div>
              @endif
              
              <!-- Document Footer -->
              <div class="document-footer">
                <div class="row align-items-center">
                  <div class="col-md-12">
                    <div class="action-btn-group">
                      @if($requirments->approval_status == 'pending')
                      <form action="{{ route('trademarks.requirments.approve', $requirments->id) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="action-btn" style="background: #28a745; color: white;">
                          <i class="fas fa-check"></i>Approve
                        </button>
                      </form>
                      <button type="button" class="action-btn" style="background: #dc3545; color: white;" onclick="showDisapproveModal()">
                        <i class="fas fa-times"></i>Disapprove
                      </button>
                      @endif
                      
                      <button type="button" class="action-btn btn-print" onclick="printDocument()" title="Print Document">
                        <i class="fas fa-print"></i>Print Document
                      </button>
                      <a href="{{ route('requirments.pdf', $requirments->id) }}" class="action-btn btn-pdf" title="Download PDF">
                        <i class="fas fa-file-pdf"></i>Download PDF
                      </a>
                      <a href="{{ route('requirments.edit', $requirments->id) }}" class="action-btn btn-edit-action" title="Edit Requirement">
                        <i class="fas fa-edit"></i>Edit
                      </a>
                      <a href="{{ route('requirments.index') }}" class="action-btn btn-back-action" title="Back to List">
                        <i class="fas fa-arrow-left"></i>Back to List
                      </a>
                    </div>
                  </div>
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </section>
    <!-- /.content -->
  </div>

  @include('layouts.footer')
  
  <!-- Disapprove Modal -->
  <div class="modal fade" id="disapproveModal" tabindex="-1" role="dialog" aria-labelledby="disapproveModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <form action="{{ route('trademarks.requirments.disapprove', $requirments->id) }}" method="POST">
          @csrf
          <div class="modal-header bg-danger text-white">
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
            <button type="submit" class="btn btn-danger">Submit Disapproval</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('layouts.footerscript')

<script>
  // Show Disapprove Modal
  function showDisapproveModal() {
    $('#disapproveModal').modal('show');
  }
  
  // Set current date
  document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('current-date').textContent = new Date().toLocaleDateString('en-US', {
      year: 'numeric',
      month: 'long',
      day: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  });

  // Professional Print Function
  function printDocument() {
    const content = document.getElementById('content').innerHTML;
    const printWindow = window.open('', '_blank', 'width=900,height=700');
    
    printWindow.document.write(`
      <!DOCTYPE html>
      <html>
      <head>
        <title>Requirements Document - {{ $requirments->id }}</title>
        <style>
          @page {
            margin: 1.5cm;
          }
          
          body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 12px;
            line-height: 1.6;
            margin: 0;
            padding: 0;
            color: #333;
          }
          
          .print-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 3px solid #667eea;
          }
          
          .print-header h1 {
            color: #2c3e50;
            margin: 0;
            font-size: 24px;
          }
          
          .print-meta {
            margin-bottom: 25px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
          }
          
          .print-meta p {
            margin: 5px 0;
            font-size: 11px;
          }
          
          h1, h2, h3, h4, h5, h6 {
            color: #2c3e50;
            margin-top: 20px;
            margin-bottom: 10px;
            font-weight: 600;
            page-break-after: avoid;
          }
          
          h1 {
            font-size: 22px;
            border-bottom: 2px solid #667eea;
            padding-bottom: 8px;
          }
          
          h2 {
            font-size: 18px;
            border-bottom: 1px solid #f093fb;
            padding-bottom: 6px;
          }
          
          h3 {
            font-size: 16px;
            color: #764ba2;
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

          .requirement-fee-table th,
          .requirement-fee-table td {
            border: 1px solid #000;
            text-align: center;
            background: #d4f1f9;
            color: #000;
          }

          .requirement-fee-table thead th.fee-procedure,
          .requirement-fee-table .fee-procedure-cell {
            background: #fff;
            text-align: center;
            vertical-align: middle;
          }

          .requirement-fee-table thead th.fee-total {
            background: #7ec8ea;
          }

          .fee-catalog-note {
            font-size: 10px;
            color: #666;
          }
          
          blockquote {
            border-left: 4px solid #667eea;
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
          
          .print-footer {
            margin-top: 40px;
            text-align: center;
            font-size: 10px;
            color: #95a5a6;
            border-top: 1px solid #ecf0f1;
            padding-top: 15px;
          }
        </style>
      </head>
      <body>
        <div class="print-header">
          <h1>Trademark Filing Requirements</h1>
        </div>
        <div class="print-meta">
          <p><strong>Procedure:</strong> {{ $requirments->procedure_name ?? 'N/A' }}</p>
          <p><strong>Country:</strong> {{ $requirments->country_name ?? 'N/A' }}</p>
          <p><strong>Document ID:</strong> {{ $requirments->id }}</p>
          <p><strong>Generated:</strong> ${new Date().toLocaleDateString('en-US', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' })}</p>
        </div>
        <div class="print-content">
          ${content}
        </div>
        <div class="print-footer">
          <p>This document was generated from the AIPT Trademark Requirements Management System</p>
          <p>&copy; ${new Date().getFullYear()} AIPT. All rights reserved.</p>
        </div>
      </body>
      </html>
    `);
    
    printWindow.document.close();
    
    // Wait for content to load, then print
    setTimeout(() => {
      printWindow.focus();
      printWindow.print();
    }, 500);
  }

  // Add animation on page load
  $(document).ready(function() {
    $('.document-card').hide().fadeIn(800);
  });
</script>

</body>
</html>
