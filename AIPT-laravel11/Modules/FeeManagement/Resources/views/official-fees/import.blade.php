@extends('feemanagement::layouts.master')

@section('title', 'Import Official Fees')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-upload"></i> Import Official Fees</h2>
            <p class="text-muted mb-0">Bulk import official fees from Excel file</p>
        </div>
        <div>
            <a href="{{ route('feemanagement.official-fees.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to List
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8 offset-md-2">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title mb-4">
                    <i class="bi bi-file-earmark-excel text-success"></i> Upload Excel File
                </h5>

                <!-- Instructions -->
                <div class="alert alert-info">
                    <h6 class="alert-heading"><i class="bi bi-info-circle"></i> Import Instructions</h6>
                    <ul class="mb-0 small">
                        <li>Download the template below to see the required format</li>
                        <li>Fill in your data following the template structure</li>
                        <li>Required fields: <code>fee_type_code</code>, <code>base_amount</code></li>
                        <li>Supported formats: XLSX, XLS, CSV</li>
                        <li>Maximum file size: 10MB</li>
                        <li>The first row must contain column headers</li>
                    </ul>
                </div>

                <!-- Download Template -->
                <div class="mb-4">
                    <a href="{{ route('feemanagement.official-fees.template') }}" class="btn btn-success">
                        <i class="bi bi-download"></i> Download Import Template
                    </a>
                    <small class="text-muted ms-2">Excel file with sample data and instructions</small>
                </div>

                <hr>

                <!-- Import Form -->
                <form action="{{ route('feemanagement.official-fees.import.process') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="mb-4">
                        <label for="file" class="form-label">Select Excel File *</label>
                        <input type="file" 
                               class="form-control @error('file') is-invalid @enderror" 
                               id="file" 
                               name="file" 
                               accept=".xlsx,.xls,.csv"
                               required>
                        @error('file')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="text-muted">Accepted formats: XLSX, XLS, CSV (Max: 10MB)</small>
                    </div>

                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> 
                        <strong>Important:</strong> This will import all valid rows from your file. 
                        Invalid rows will be skipped and reported.
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary btn-lg">
                            <i class="bi bi-upload"></i> Import Official Fees
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Import Errors (if any) -->
        @if(session('import_errors'))
            <div class="card mt-4">
                <div class="card-header bg-danger text-white">
                    <i class="bi bi-exclamation-triangle"></i> Import Errors
                </div>
                <div class="card-body">
                    <div style="max-height: 400px; overflow-y: auto;">
                        @foreach(session('import_errors') as $error)
                            <div class="alert alert-danger mb-2 small">{{ $error }}</div>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <!-- Column Reference -->
        <div class="card mt-4">
            <div class="card-header">
                <i class="bi bi-table"></i> Column Reference
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Column Name</th>
                                <th>Required</th>
                                <th>Description</th>
                                <th>Example</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><code>fee_type_code</code></td>
                                <td><span class="badge bg-danger">Yes</span></td>
                                <td>Fee type code (must exist)</td>
                                <td>TM-FILING</td>
                            </tr>
                            <tr>
                                <td><code>country_code</code></td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>2-letter country code</td>
                                <td>SA, US, GB</td>
                            </tr>
                            <tr>
                                <td><code>country_id</code></td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>Country database ID</td>
                                <td>192</td>
                            </tr>
                            <tr>
                                <td><code>official_body</code></td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>Name of official organization</td>
                                <td>SAIP, USPTO</td>
                            </tr>
                            <tr>
                                <td><code>base_amount</code></td>
                                <td><span class="badge bg-danger">Yes</span></td>
                                <td>Fee amount</td>
                                <td>1000.00</td>
                            </tr>
                            <tr>
                                <td><code>currency</code></td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>3-letter currency code</td>
                                <td>SAR, USD, EUR</td>
                            </tr>
                            <tr>
                                <td><code>exchange_rate</code></td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>Exchange rate to SAR</td>
                                <td>1.00, 3.75</td>
                            </tr>
                            <tr>
                                <td><code>effective_from</code></td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>Start date (YYYY-MM-DD)</td>
                                <td>2025-01-01</td>
                            </tr>
                            <tr>
                                <td><code>effective_to</code></td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>End date (YYYY-MM-DD)</td>
                                <td>2025-12-31</td>
                            </tr>
                            <tr>
                                <td><code>status</code></td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>draft, active, archived, superseded</td>
                                <td>active</td>
                            </tr>
                            <tr>
                                <td><code>reference_number</code></td>
                                <td><span class="badge bg-secondary">No</span></td>
                                <td>Official reference number</td>
                                <td>SAIP-TM-2025-001</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

