@extends('hr::layouts.app')

@section('title', 'Import Attendance Records')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0">
                        <i class="fas fa-file-upload"></i>
                        Import Attendance Records
                    </h4>
                </div>
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle"></i>
                            {{ session('success') }}
                            @if(session('import_stats'))
                                <hr>
                                <strong>Import Statistics:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Total Rows: {{ session('import_stats')['total'] }}</li>
                                    <li class="text-success">Successfully Imported: {{ session('import_stats')['imported'] }}</li>
                                    <li class="text-warning">Skipped: {{ session('import_stats')['skipped'] }}</li>
                                    <li class="text-danger">Failed: {{ session('import_stats')['failed'] }}</li>
                                </ul>
                            @endif
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle"></i>
                            <strong>{{ session('error') }}</strong>
                            
                            @if(session('error_details'))
                                <hr>
                                <div style="max-height: 300px; overflow-y: auto;">
                                    <strong>Error Details:</strong>
                                    <ul class="mb-0 mt-2">
                                        @foreach(\Illuminate\Support\Arr::wrap(session('error_details')) as $detail)
                                            <li>{{ $detail }}</li>
                                        @endforeach
                                    </ul>
                                    @if(session('error_details_more'))
                                        <p class="mb-0 mt-2">... and {{ session('error_details_more') }} more errors</p>
                                    @endif
                                </div>
                            @endif
                            
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('warning'))
                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-triangle"></i>
                            <strong>{{ session('warning') }}</strong>
                            
                            @if(session('import_stats'))
                                <hr>
                                <strong>Import Statistics:</strong>
                                <ul class="mb-0 mt-2">
                                    <li>Total Rows: {{ session('import_stats')['total'] }}</li>
                                    <li class="text-success">Successfully Imported: {{ session('import_stats')['imported'] }}</li>
                                    <li class="text-warning">Skipped: {{ session('import_stats')['skipped'] }}</li>
                                    <li class="text-danger">Failed: {{ session('import_stats')['failed'] }}</li>
                                </ul>
                            @endif
                            
                            @if(session('error_details'))
                                <hr>
                                <div style="max-height: 300px; overflow-y: auto;">
                                    <strong>Error Details:</strong>
                                    <ul class="mb-0 mt-2">
                                        @foreach(\Illuminate\Support\Arr::wrap(session('error_details')) as $detail)
                                            <li>{{ $detail }}</li>
                                        @endforeach
                                    </ul>
                                    @if(session('error_details_more'))
                                        <p class="mb-0 mt-2">... and {{ session('error_details_more') }} more errors</p>
                                    @endif
                                </div>
                            @endif
                            
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <h5><i class="fas fa-exclamation-triangle"></i> Validation Errors:</h5>
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <!-- Download Sample Template -->
                    <div class="alert alert-success">
                        <div class="d-flex justify-content-between align-items-center flex-wrap">
                            <div class="mb-2 mb-md-0">
                                <h5 class="mb-2"><i class="fas fa-download"></i> Sample Template Available</h5>
                                <p class="mb-0">Download our sample attendance template to see the exact format required for import.</p>
                            </div>
                            <div>
                                <a href="{{ route('hr.attendances.import.template') }}" class="btn btn-success btn-lg">
                                    <i class="fas fa-file-excel"></i> Download Excel Template
                                </a>
                                <a href="{{ asset('sample_attendance_template.csv') }}" class="btn btn-outline-success btn-lg ms-2" download>
                                    <i class="fas fa-file-csv"></i> Download CSV Template
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Instructions -->
                    <div class="alert alert-info">
                        <h5><i class="fas fa-info-circle"></i> Import Instructions:</h5>
                        <ol class="mb-0">
                            <li>Upload an Excel file (.xlsx, .xls) or CSV file (.csv)</li>
                            <li><strong>REQUIRED columns:</strong> <code>Emp No.</code> or <code>Employee No</code> AND <code>Date</code></li>
                            <li>Optional columns: <code>Clock In</code>, <code>Clock Out</code>, <code>Work Time</code>, <code>Late</code>, <code>Early</code>, <code>Absent</code>, <code>OT Time</code></li>
                            <li>Column names are flexible: spaces, dots, and hyphens are ignored (e.g., "Emp No.", "EmpNo", "Emp_No" all work)</li>
                            <li>Employee numbers must match existing employees in the system</li>
                            <li>Date format: YYYY-MM-DD or DD/MM/YYYY</li>
                            <li>Time format: HH:MM (24-hour) or decimal hours</li>
                            <li>Maximum file size: 10MB</li>
                            <li><strong>🎯 Best Practice:</strong> Download the sample template above to ensure correct format</li>
                        </ol>
                    </div>

                    <!-- Upload Form -->
                    <form action="{{ route('hr.attendances.import.process') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="attendance_file" class="form-label">
                                        <i class="fas fa-file-excel"></i> Select Attendance File <span class="text-danger">*</span>
                                    </label>
                                    <input type="file" 
                                           class="form-control @error('attendance_file') is-invalid @enderror" 
                                           id="attendance_file" 
                                           name="attendance_file" 
                                           accept=".xlsx,.xls,.csv" 
                                           required>
                                    @error('attendance_file')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="form-text text-muted">
                                        Accepted formats: Excel (.xlsx, .xls) or CSV (.csv) - Max size: 10MB
                                    </small>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="import_mode" class="form-label">
                                        <i class="fas fa-cog"></i> Import Mode
                                    </label>
                                    <select class="form-select" id="import_mode" name="import_mode">
                                        <option value="skip">Skip Duplicates</option>
                                        <option value="update">Update Existing Records</option>
                                        <option value="replace">Replace All (Delete & Import)</option>
                                    </select>
                                    <small class="form-text text-muted">
                                        How to handle existing attendance records
                                    </small>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="validate_only" name="validate_only" value="1">
                                    <label class="form-check-label" for="validate_only">
                                        <i class="fas fa-check-double"></i> Validate Only (Don't Import)
                                    </label>
                                    <small class="form-text text-muted d-block">
                                        Check this to validate the file without actually importing the data
                                    </small>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <div class="d-flex justify-content-between">
                            <a href="{{ route('hr.attendances.index') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left"></i> Back to Attendance
                            </a>
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-upload"></i> Upload & Import
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Column Mapping Reference -->
            <div class="card mt-4">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-table"></i> Column Mapping Reference</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm">
                            <thead>
                                <tr>
                                    <th>Excel Column</th>
                                    <th>System Field</th>
                                    <th>Required</th>
                                    <th>Format/Notes</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><strong>Emp No.</strong><br><small class="text-muted">Also: EmpNo, Employee No, Emp_No, EmployeeID</small></td>
                                    <td>Employee ID</td>
                                    <td><span class="badge bg-danger">Yes</span></td>
                                    <td>Must match existing employee number (e.g., EMP2024001)</td>
                                </tr>
                                <tr>
                                    <td><strong>Date</strong><br><small class="text-muted">Also: Attendance Date, AttDate</small></td>
                                    <td>Attendance Date</td>
                                    <td><span class="badge bg-danger">Yes</span></td>
                                    <td>YYYY-MM-DD or DD/MM/YYYY (e.g., 2024-01-15)</td>
                                </tr>
                                <tr>
                                    <td><strong>Clock In</strong></td>
                                    <td>Check-in Time</td>
                                    <td><span class="badge bg-warning">Optional</span></td>
                                    <td>HH:MM 24-hour format (e.g., 09:00)</td>
                                </tr>
                                <tr>
                                    <td><strong>Clock Out</strong></td>
                                    <td>Check-out Time</td>
                                    <td><span class="badge bg-warning">Optional</span></td>
                                    <td>HH:MM 24-hour format (e.g., 17:00)</td>
                                </tr>
                                <tr>
                                    <td><strong>Work Time</strong></td>
                                    <td>Total Work Hours</td>
                                    <td><span class="badge bg-warning">Optional</span></td>
                                    <td>Decimal hours (e.g., 8.5) or HH:MM format</td>
                                </tr>
                                <tr>
                                    <td><strong>Late</strong></td>
                                    <td>Late Minutes</td>
                                    <td><span class="badge bg-warning">Optional</span></td>
                                    <td>Minutes or HH:MM format (e.g., 15 or 00:15)</td>
                                </tr>
                                <tr>
                                    <td><strong>Early</strong></td>
                                    <td>Early Departure Minutes</td>
                                    <td><span class="badge bg-warning">Optional</span></td>
                                    <td>Minutes or HH:MM format (e.g., 30 or 00:30)</td>
                                </tr>
                                <tr>
                                    <td><strong>Absent</strong></td>
                                    <td>Attendance Status</td>
                                    <td><span class="badge bg-warning">Optional</span></td>
                                    <td>If marked, sets status as 'absent'</td>
                                </tr>
                                <tr>
                                    <td><strong>OT Time</strong></td>
                                    <td>Overtime Hours</td>
                                    <td><span class="badge bg-warning">Optional</span></td>
                                    <td>Decimal hours (e.g., 2.5) or HH:MM format</td>
                                </tr>
                                <tr>
                                    <td><strong>Department</strong></td>
                                    <td>Reference Only</td>
                                    <td><span class="badge bg-secondary">Info</span></td>
                                    <td>Not imported (employee already has department)</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="alert alert-warning mt-3">
                        <i class="fas fa-lightbulb"></i> <strong>Tip:</strong> Make sure the first row contains the column headers as shown in the "Excel Column" above. The system will automatically detect and map the columns.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .alert ul {
        padding-left: 20px;
    }
    .table-responsive {
        max-height: 500px;
    }
</style>
@endpush
