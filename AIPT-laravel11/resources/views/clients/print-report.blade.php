<!DOCTYPE html>
<html lang="zxx">
<head>
    <title>AIP&T</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    
    <meta charset="UTF-8">

    <!-- External CSS libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" integrity="sha512-Kc323vGBEqzTmouAECnVceyQqyqdsSiqLQISBL29aUW4U/M7pSPA/gEUZQqv1cwx4OnYxTxve5UMg5GT6L4JJg==" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <!-- Favicon icon -->
    <link rel="shortcut icon" href="assets/img/favicon.ico" type="image/x-icon" >

    <!-- DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">

    <!-- jQuery (required for DataTables) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

    <!-- DataTables JS -->
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>

    <!-- Google fonts -->
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Poppins:100,200,300,400,500,600,700,800,900">

    <!-- Custom Stylesheet -->
  <style>

    /* Add to main CSS */
.table-responsive {
    width: 100%;
    overflow: visible !important;
}

.contrast-cell {
    page-break-inside: avoid;
}

tr {
    page-break-inside: avoid;
    page-break-after: auto;
}

/* Fix for image display */
.logo-img {
    max-width: 100px;
    max-height: 100px;
    object-fit: contain;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 2px;
}

.placeholder-img {
    width: 100px;
    height: 100px;
    background-color: #f8f9fa;
    border: 1px solid #ddd;
    border-radius: 4px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    color: #6c757d;
    text-align: center;
}

/** Print **/
@media print {
    /* Reset all elements to full width */
    * {
        max-width: 100% !important;
        min-width: 0 !important;
    }

    /* Full page width container */
    .container {
        width: 100% !important;
        max-width: 100% !important;
        margin: 0 !important;
        padding: 0 15px !important;
    }

    /* Remove Bootstrap column padding */
    .row {
        margin-left: 0 !important;
        margin-right: 0 !important;
    }
    
    .col-sm-1, .col-sm-2, .col-sm-3, .col-sm-4, .col-sm-5, .col-sm-6,
    .col-sm-7, .col-sm-8, .col-sm-9, .col-sm-10, .col-sm-11, .col-sm-12 {
        float: none !important;
        width: 100% !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

    /* Table adjustments */
    table {
        width: 100% !important;
        margin: 0 !important;
        table-layout: auto !important;
    }

    /* Force table cells to full width */
    td, th {
        width: auto !important;
        max-width: none !important;
        min-width: 0 !important;
    }

    /* Remove background colors and shadows */
    .invoice-2 {
        background: transparent !important;
        padding: 0 !important;
    }

    .invoice-info {
        box-shadow: none !important;
        border: none !important;
    }

    /* Image adjustments */
    img {
        max-width: 100% !important;
        height: auto !important;
    }

    /* Hide unnecessary elements */
    .main-footer,
    .card,
    .dataTables_length,
    .dataTables_filter,
    .dataTables_info,
    .dataTables_paginate {
        display: none !important;
    }

    /* Fix header alignment */
    .invoice-headar {
        padding: 0 !important;
        margin-bottom: 20px !important;
    }

    /* Force visibility of text colors */
    .contrast-cell {
        -webkit-print-color-adjust: exact !important;
        color-adjust: exact !important;
    }

    /* Remove empty space around content */
    @page {
        margin: 1cm;
        size: auto;
    }
}
</style>

</head>
<body>
<?php //dd($query); ?>
<!-- Invoice 2 start -->
<div class="invoice-2 invoice-content">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="invoice-inner clearfix">
                    <div class="invoice-info clearfix" id="invoice_wrapper">
                        <div class="invoice-headar">
                            <div class="row">
                                <div class="col-sm-6">

                                    <div class="invoice-logo">
                                        <!-- logo started -->
                                        <div class="logo">
                                        </div>

                                        <!-- logo ended -->
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="invoice-id">
                                        <div class="info">
                                            <?php //dd($trademarkstkts); ?>
                                            <h1 class="inv-header-1">Report to {{ $client_name[0]->client_name }}</h1>
                                            <p class="mb-0">Report Date: <span>{{today()}}</span></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>


<?php

    // Enable error reporting
//    error_reporting(E_ALL);
    ini_set('display_errors', 1);

function getContrastColor($hexColor) {
    $hexColor = strtoupper(ltrim((string)$hexColor, '#'));
    
    // Validate hex format
    if (!preg_match('/^([A-F0-9]{3}){1,2}$/i', $hexColor)) {
        return '#000000';
    }

    // Expand short format
    if (strlen($hexColor) === 3) {
        $hexColor = preg_replace('/./', '$0$0', $hexColor);
    }

    // Convert to RGB
    $rgb = sscanf($hexColor, '%02x%02x%02x');
    
    // Calculate relative luminance (WCAG 2.1 formula)
    $luminance = (0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2]) / 255;
    
    return $luminance > 0.179 ? '#000000' : '#FFFFFF';
}

?>
 

                        <div class="card" >
                            <img src="https://aipterp.com/public/images/WhatsApp.jpg" width="400px" height="200px">
                            
                        <div class="card-body">
                            <h5 class="card-title">Report</h5>
                            @if(!empty($from) && !empty($to))
                            <p class="card-text">about your Trade marks with us from {{ $from }} till {{ $to }}</p>
                            @endif
                        </div>
                        </div>
                       
                        <div class="invoice-center">
                            <div class="table-responsive">
                                	

    <table id="example" class="table table-bordered "> 
                  <thead id='headers'>
                   <th >LOGO</th>
                    <th >Reference</th>
                    <th >Procedure</th>
                    <th >Applicant's Name</th>
                    <th >Status</th>
                    <th >Trademark Name</th>
                  </thead>
                  <tbody>
            
                 
                 @if(!empty($trademarkstkts))
                  @foreach ($trademarkstkts as $trademarkstkt)
                    
                    <tr>    
                        <td>
                          
                                <img src="https://aipterp.com/public/TradeMarksLogo/<?php echo $trademarkstkt['img_paths']; ?>" class="logo-img" alt="Trademark Logo">
                   
                        </td>                           
                        <td>{{ $trademarkstkt['aiptref'] }}</td>
                        <td>
                          <?php $procedure = DB::table('procedures')->where('procedures.id','=',86)->select('procedure_name')->get();?>
                          {{ $procedure[0]->procedure_name }}
                        </td>
                        <td>
                          @php
                            $applicant = DB::table('applicants')->where('id', $trademarkstkt['applicant_id'] ?? 0)->select('id', 'name', 'code')->first();
                          @endphp
                          {{ $applicant ? identity_label('applicant', $applicant->name, $applicant->code ?? null, $applicant->id) : '' }}
                        </td>
                        
                        <?php
                        try {
                            $methode = DB::table('methodes')
                                ->where('id', $trademarkstkt['methode_id'])
                                ->select('_methode_name', 'color')
                                ->first();

                            // Fallback if no record found
                            if (!$methode) {
                                $methode = (object)[
                                    '_methode_name' => 'Unknown Method',
                                    'color' => '#FFFFFF'
                                ];
                            }

                            $bgColor = ltrim($methode->color, '#');
                            $bgColor = $bgColor ? '#' . $bgColor : '#FFFFFF';
                            $textColor = getContrastColor($bgColor);

                        } catch (\Exception $e) {
                            $bgColor = '#FF0000'; // Error indicator
                            $textColor = '#FFFFFF';
                            $methode = (object)['_methode_name' => 'DB Error'];
                        }
                        ?>
                        
                        <td class="contrast-cell"
                            style="background-color: <?= $bgColor ?> !important;
                                   color: <?= $textColor ?> !important;">
                            <?= htmlspecialchars($methode->_methode_name) ?>
                        </td>

                        <td>{{ $trademarkstkt['trademark_name'] }}</td>
                      
                       
                    </tr>
                  @endforeach
                  @else
                    <tr>
                        <td colspan="6">No data found.</td>
                    </tr>
                @endif
                
                  </tbody>
                </table>
                            </div>
                        </div>
                        
                       
                    </div>


                    



                    <!-- <div class="invoice-btn-section clearfix d-print-none">
                        <a href="javascript:window.print()" class="btn btn-lg btn-print">
                            <i class="fa fa-print"></i> Print Report
                        </a>
                      
                    </div> -->
                </div>
            </div>
        </div>
    </div>
</div>
<!-- Invoice 2 end -->

<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- DataTables JS -->
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>


<script>
    const table = new DataTable('#example', {
    paging: false,
    scrollY: false,
    scrollX: false,
    searching: false,
    info: false,
    ordering: true,
    responsive: true
});
 
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
 
<!-- /.content-wrapper -->
  <footer class="main-footer">
    <strong>Copyright &copy; AIP&T .</strong>
    All rights reserved.
  </footer>
</body>
</html>