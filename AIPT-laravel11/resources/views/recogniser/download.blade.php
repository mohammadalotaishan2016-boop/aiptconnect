<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Download Sample Excel - Product Recogniser</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body class="bg-light">
<div class="container mt-5">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card shadow">
        <div class="card-header bg-primary text-white">
          <h3 class="mb-0"><i class="fas fa-download"></i> Download Sample Excel File</h3>
        </div>
        <div class="card-body">
          <div class="alert alert-info">
            <h5><i class="fas fa-info-circle"></i> Sample Excel File</h5>
            <p>This sample file contains 20 example products in the correct format for the Product Recogniser system.</p>
          </div>
          
          <div class="row">
            <div class="col-md-6">
              <div class="card border-success">
                <div class="card-header bg-success text-white">
                  <h5><i class="fas fa-file-excel"></i> Excel Format (.xlsx)</h5>
                </div>
                <div class="card-body text-center">
                  <i class="fas fa-file-excel fa-3x text-success mb-3"></i>
                  <p>Professional Excel file with formatting and styles</p>
                  <a href="{{ url('/sample-products-excel') }}" class="btn btn-success">
                    <i class="fas fa-download"></i> Download Excel (.xlsx)
                  </a>
                </div>
              </div>
            </div>
            
            <div class="col-md-6">
              <div class="card border-info">
                <div class="card-header bg-info text-white">
                  <h5><i class="fas fa-file-csv"></i> CSV Format (.csv)</h5>
                </div>
                <div class="card-body text-center">
                  <i class="fas fa-file-csv fa-3x text-info mb-3"></i>
                  <p>Simple CSV file for easy editing</p>
                  <a href="{{ url('/sample-products-csv') }}" class="btn btn-info">
                    <i class="fas fa-download"></i> Download CSV (.csv)
                  </a>
                </div>
              </div>
            </div>
          </div>
          
          <div class="mt-4">
            <h5><i class="fas fa-table"></i> File Format</h5>
            <p>Your Excel file should follow this exact format:</p>
            <div class="table-responsive">
              <table class="table table-bordered table-striped">
                <thead class="table-dark">
                  <tr>
                    <th>Column A (id)</th>
                    <th>Column B (en)</th>
                    <th>Column C (number)</th>
                    <th>Column D (ar)</th>
                    <th>Column E (class)</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td>Empty</td>
                    <td>Product Name in English</td>
                    <td>Product Number (Optional)</td>
                    <td>Product Name in Arabic (Optional)</td>
                    <td>Trademark Class (1-45)</td>
                  </tr>
                  <tr class="table-success">
                    <td></td>
                    <td>Abrading instruments [hand instruments]</td>
                    <td>AB001</td>
                    <td></td>
                    <td>8</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          
          <div class="mt-4">
            <h5><i class="fas fa-lightbulb"></i> Usage Instructions</h5>
            <ol>
              <li>Download the sample file</li>
              <li>Edit it with your product data</li>
              <li>Upload to the Product Recogniser system</li>
              <li>Select "Saudi Arabia" as country</li>
              <li>Set appropriate row range</li>
              <li>Click "Search Similar Products"</li>
            </ol>
          </div>
          
          <div class="mt-4 text-center">
            <a href="{{ route('recogniser.dashboard') }}" class="btn btn-secondary">
              <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
