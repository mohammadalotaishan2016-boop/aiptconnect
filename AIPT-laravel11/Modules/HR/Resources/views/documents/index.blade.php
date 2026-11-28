@extends("hr::layouts.app")

@section('title', 'Document Management')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-file-alt text-primary me-2"></i>
                        Document Management
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Manage all HR documents, policies, and employee files
                            @elseif(auth()->user()->hrEmployee->hr_role === 'director')
                            <span class="badge bg-info ms-2">Director</span>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'manager')
                                View documents in your department
                            @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                                Access your personal documents
                            @endif
                        @else
                            Manage all HR documents, policies, and employee files
                        @endif
                    </p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee)
                        @if(auth()->user()->hrEmployee->hr_role === 'manager')
                            <a href="{{ route('hr.dashboard.manager') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'hr_team')
                            <a href="{{ route('hr.dashboard.hr-team') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @elseif(auth()->user()->hrEmployee->hr_role === 'employee')
                            <a href="{{ route('hr.dashboard.employee') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @endif
                    @endif
                    
                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                        <a href="{{ route('hr.documents.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>
                            Upload Document
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Documents
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $documents->total() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-file-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Active Documents
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $documents->where('status', 'active')->count() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Document Types
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $documents->pluck('category')->unique()->count() }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-tags fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Total Size
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($documents->sum('file_size') / 1024 / 1024, 2) }} MB
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hdd fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-filter me-2"></i>
                        Filters
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-2">
                            <label for="typeFilter" class="form-label">Document Type</label>
                            <select class="form-control" id="typeFilter">
                                <option value="">All Types</option>
                                <option value="contract">Employment Contract</option>
                                <option value="id_document">ID Document</option>
                                <option value="certificate">Certificate</option>
                                <option value="policy">Policy</option>
                                <option value="form">Form</option>
                                <option value="report">Report</option>
                                <option value="other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="statusFilter" class="form-label">Status</label>
                            <select class="form-control" id="statusFilter">
                                <option value="">All Statuses</option>
                                <option value="active">Active</option>
                                <option value="archived">Archived</option>
                                <option value="expired">Expired</option>
                                <option value="draft">Draft</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="branchFilter" class="form-label">Branch</label>
                            <select class="form-control" id="branchFilter">
                                <option value="">All Branches</option>
                                @foreach($branches ?? [] as $branch)
                                    <option value="{{ $branch->name }}">{{ $branch->name }} @if($branch->is_head_office) (Head Office) @endif</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="departmentFilter" class="form-label">Department</label>
                            <select class="form-control" id="departmentFilter">
                                <option value="">All Departments</option>
                                @foreach($departments ?? [] as $department)
                                    <option value="{{ $department->id }}">{{ $department->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="employeeFilter" class="form-label">Employee</label>
                            <select class="form-control" id="employeeFilter">
                                <option value="">All Employees</option>
                                @foreach($employees ?? [] as $employee)
                                    <option value="{{ $employee->id }}">{{ $employee->full_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="dateFilter" class="form-label">Date Range</label>
                            <select class="form-control" id="dateFilter">
                                <option value="">All Time</option>
                                <option value="today">Today</option>
                                <option value="week">This Week</option>
                                <option value="month">This Month</option>
                                <option value="quarter">This Quarter</option>
                                <option value="year">This Year</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="searchInput" class="form-label">Search</label>
                            <input type="text" class="form-control" id="searchInput" placeholder="Search documents...">
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-12">
                            <button type="button" class="btn btn-primary" id="applyFilters">
                                <i class="fas fa-search me-2"></i>Apply Filters
                            </button>
                            <button type="button" class="btn btn-secondary ms-2" id="clearFilters">
                                <i class="fas fa-times me-2"></i>Clear Filters
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Documents Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-table me-2"></i>
                        Documents
                    </h4>
                </div>
                <div class="card-body">
                    @if($documents->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover" id="documentsTable">
                                <thead>
                                    <tr>
                                        <th>Document</th>
                                        <th>Type</th>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Branch</th>
                                        <th>Status</th>
                                        <th>Size</th>
                                        <th>Uploaded</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($documents as $document)
                                        <tr>
                                            <td>
                                                <div>
                                                    <div class="font-weight-bold text-dark">{{ $document->title }}</div>
                                                    <small class="text-muted">{{ $document->description ? Str::limit($document->description, 50) : 'No description' }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                @switch($document->category)
                                                    @case('contract')
                                                        <span class="badge bg-primary text-white">Contract</span>
                                                        @break
                                                    @case('id_card')
                                                        <span class="badge bg-info text-white">ID Document</span>
                                                        @break
                                                    @case('certificate')
                                                        <span class="badge bg-success text-white">Certificate</span>
                                                        @break
                                                    @case('policy')
                                                        <span class="badge bg-warning text-dark">Policy</span>
                                                        @break
                                                    @case('form')
                                                        <span class="badge bg-secondary text-white">Form</span>
                                                        @break
                                                    @case('report')
                                                        <span class="badge bg-dark text-white">Report</span>
                                                        @break
                                                    @case('template')
                                                        <span class="badge bg-info text-white">Template</span>
                                                        @break
                                                    @case('procedure')
                                                        <span class="badge bg-success text-white">Procedure</span>
                                                        @break
                                                    @default
                                                        <span class="badge bg-light text-dark">{{ ucfirst($document->category) }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                @if($document->documentable && $document->documentable_type === 'Modules\HR\Entities\Employee')
                                                    <div class="font-weight-bold text-dark">{{ $document->documentable->first_name }} {{ $document->documentable->last_name }}</div>
                                                    <small class="text-muted">{{ $document->documentable->employee_id }}</small>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($document->documentable && $document->documentable_type === 'Modules\HR\Entities\Employee' && $document->documentable->department)
                                                    <span class="badge badge-info">{{ $document->documentable->department->name }}</span>
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($document->branch)
                                                    <span class="badge badge-primary">{{ $document->branch->name }}</span>
                                                    @if($document->branch->is_head_office)
                                                        <br><small class="text-warning"><i class="fas fa-crown"></i> Head Office</small>
                                                    @endif
                                                @else
                                                    <span class="text-muted">N/A</span>
                                                @endif
                                            </td>
                                            <td>
                                                @switch($document->status)
                                                    @case('active')
                                                        <span class="badge bg-success text-white">Active</span>
                                                        @break
                                                    @case('archived')
                                                        <span class="badge bg-secondary text-white">Archived</span>
                                                        @break
                                                    @case('expired')
                                                        <span class="badge bg-danger text-white">Expired</span>
                                                        @break
                                                    @case('draft')
                                                        <span class="badge bg-warning text-dark">Draft</span>
                                                        @break
                                                    @default
                                                        <span class="badge bg-secondary text-white">{{ ucfirst($document->status) }}</span>
                                                @endswitch
                                            </td>
                                            <td>
                                                <div class="text-center">
                                                    <div class="font-weight-bold text-dark">{{ number_format($document->file_size / 1024, 1) }} KB</div>
                                                    <small class="text-muted">{{ strtoupper($document->file_extension) }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="text-center">
                                                    <div class="font-weight-bold text-dark">{{ $document->created_at->format('M d, Y') }}</div>
                                                    <small class="text-muted">{{ $document->created_at->format('H:i') }}</small>
                                                </div>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.documents.show', $document) }}" 
                                                       class="btn btn-sm btn-info" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    
                                                    @if($document->file_path)
                                                        <a href="{{ route('hr.documents.download', $document) }}" 
                                                           class="btn btn-sm btn-secondary" title="Download">
                                                            <i class="fas fa-download"></i>
                                                        </a>
                                                    @endif
                                                    
                                                    @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                                                        <a href="{{ route('hr.documents.edit', $document) }}" 
                                                           class="btn btn-sm btn-warning" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        
                                                        <button type="button" class="btn btn-sm btn-danger" 
                                                                onclick="deleteDocument({{ $document->id }})" title="Delete">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Pagination -->
                        <div class="d-flex justify-content-center mt-4">
                            {{ $documents->links() }}
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No Documents Found</h5>
                            <p class="text-muted">There are no documents to display at the moment.</p>
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee?->canManageEmployees())
                                <a href="{{ route('hr.documents.create') }}" class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>
                                    Upload First Document
                                </a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Document Categories -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-folder me-2"></i>
                        Document Categories
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <div class="card border-left-primary">
                                <div class="card-body text-center">
                                    <i class="fas fa-file-contract fa-2x text-primary mb-2"></i>
                                    <h6 class="card-title">Employment Contracts</h6>
                                    <p class="card-text text-muted">{{ $documents->where('category', 'contract')->count() }} documents</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card border-left-success">
                                <div class="card-body text-center">
                                    <i class="fas fa-id-card fa-2x text-success mb-2"></i>
                                    <h6 class="card-title">ID Documents</h6>
                                    <p class="card-text text-muted">{{ $documents->where('category', 'id_card')->count() }} documents</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card border-left-info">
                                <div class="card-body text-center">
                                    <i class="fas fa-certificate fa-2x text-info mb-2"></i>
                                    <h6 class="card-title">Certificates</h6>
                                    <p class="card-text text-muted">{{ $documents->where('category', 'certificate')->count() }} documents</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3 mb-3">
                            <div class="card border-left-warning">
                                <div class="card-body text-center">
                                    <i class="fas fa-book fa-2x text-warning mb-2"></i>
                                    <h6 class="card-title">Policies</h6>
                                    <p class="card-text text-muted">{{ $documents->where('category', 'policy')->count() }} documents</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Document Modal -->
<div class="modal fade" id="deleteDocumentModal" tabindex="-1" aria-labelledby="deleteDocumentModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="deleteDocumentModalLabel">Delete Document</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this document? This action cannot be undone.</p>
                <p class="text-danger"><strong>Warning:</strong> The file will be permanently removed from the system.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form id="deleteDocumentForm" method="POST" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete Document</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Filter functionality
    $('#applyFilters').click(function() {
        const type = $('#typeFilter').val();
        const status = $('#statusFilter').val();
        const department = $('#departmentFilter').val();
        const branch = $('#branchFilter').val();
        const employee = $('#employeeFilter').val();
        const dateRange = $('#dateFilter').val();
        const search = $('#searchInput').val();
        
        // Apply filters to table rows
        $('#documentsTable tbody tr').each(function() {
            let show = true;
            
            // Type filter
            if (type && !$(this).find('td:nth-child(2) .badge').text().toLowerCase().includes(type.toLowerCase())) {
                show = false;
            }
            
            // Status filter
            if (status && !$(this).find('td:nth-child(6) .badge').text().toLowerCase().includes(status.toLowerCase())) {
                show = false;
            }
            
            // Branch filter
            if (branch && !$(this).find('td:nth-child(5) .badge').text().toLowerCase().includes(branch.toLowerCase())) {
                show = false;
            }
            
            // Department filter
            if (department && !$(this).find('td:nth-child(4) .badge').text().toLowerCase().includes(department.toLowerCase())) {
                show = false;
            }
            
            // Employee filter
            if (employee && !$(this).find('td:nth-child(3) .font-weight-bold').text().toLowerCase().includes(employee.toLowerCase())) {
                show = false;
            }
            
            // Date range filter
            if (dateRange) {
                const uploadDate = new Date($(this).find('td:nth-child(7) .font-weight-bold').text());
                const now = new Date();
                let shouldShow = false;
                
                switch(dateRange) {
                    case 'today':
                        shouldShow = uploadDate.toDateString() === now.toDateString();
                        break;
                    case 'week':
                        const weekAgo = new Date(now.getTime() - 7 * 24 * 60 * 60 * 1000);
                        shouldShow = uploadDate >= weekAgo;
                        break;
                    case 'month':
                        const monthAgo = new Date(now.getFullYear(), now.getMonth() - 1, now.getDate());
                        shouldShow = uploadDate >= monthAgo;
                        break;
                    case 'quarter':
                        const quarterAgo = new Date(now.getFullYear(), now.getMonth() - 3, now.getDate());
                        shouldShow = uploadDate >= quarterAgo;
                        break;
                    case 'year':
                        const yearAgo = new Date(now.getFullYear() - 1, now.getMonth(), now.getDate());
                        shouldShow = uploadDate >= yearAgo;
                        break;
                }
                
                if (!shouldShow) {
                    show = false;
                }
            }
            
            // Search filter
            if (search) {
                const documentTitle = $(this).find('td:nth-child(1) .font-weight-bold').text().toLowerCase();
                const documentDesc = $(this).find('td:nth-child(1) small').text().toLowerCase();
                if (!documentTitle.includes(search.toLowerCase()) && !documentDesc.includes(search.toLowerCase())) {
                    show = false;
                }
            }
            
            $(this).toggle(show);
        });
    });
    
    // Clear filters
    $('#clearFilters').click(function() {
        $('#typeFilter, #statusFilter, #departmentFilter, #employeeFilter, #dateFilter').val('');
        $('#searchInput').val('');
        $('#applyFilters').click();
    });
    
    // Search on keyup
    $('#searchInput').on('keyup', function() {
        if ($(this).val() === '') {
            $('#applyFilters').click();
        }
    });
    
    // Auto-apply filters on change
    $('#typeFilter, #statusFilter, #departmentFilter, #employeeFilter, #dateFilter').on('change', function() {
        $('#applyFilters').click();
    });
});

// Delete document function
function deleteDocument(documentId) {
    $('#deleteDocumentForm').attr('action', `/hr/documents/${documentId}`);
    $('#deleteDocumentModal').modal('show');
}
</script>
@endpush

<style>
/* Ensure table text is visible */
.table {
    color: #212529;
}

.table th {
    color: #495057;
    font-weight: 600;
    background-color: #f8f9fa;
}

.table td {
    color: #212529;
    vertical-align: middle;
}

.table .font-weight-bold {
    color: #212529 !important;
}

.table .text-muted {
    color: #6c757d !important;
}

/* Badge styling */
.badge {
    font-size: 0.75rem;
    font-weight: 500;
}

.bg-primary {
    background-color: #007bff !important;
}

.bg-info {
    background-color: #17a2b8 !important;
}

.bg-success {
    background-color: #28a745 !important;
}

.bg-warning {
    background-color: #ffc107 !important;
}

.bg-secondary {
    background-color: #6c757d !important;
}

.bg-danger {
    background-color: #dc3545 !important;
}

.bg-dark {
    background-color: #343a40 !important;
}

.bg-light {
    background-color: #f8f9fa !important;
}

/* Button styling */
.btn-group .btn {
    margin-right: 2px;
}

.btn-group .btn:last-child {
    margin-right: 0;
}

/* Card styling */
.card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

/* Statistics cards */
.border-left-primary {
    border-left: 0.25rem solid #007bff !important;
}

.border-left-success {
    border-left: 0.25rem solid #28a745 !important;
}

.border-left-info {
    border-left: 0.25rem solid #17a2b8 !important;
}

.border-left-warning {
    border-left: 0.25rem solid #ffc107 !important;
}

.text-gray-800 {
    color: #5a5c69 !important;
}

.text-gray-300 {
    color: #dddfeb !important;
}

/* Document category cards */
.border-left-primary .card-body {
    transition: all 0.3s ease;
}

.border-left-primary:hover .card-body {
    background-color: #f8f9fa;
    transform: translateY(-2px);
}

.border-left-success .card-body {
    transition: all 0.3s ease;
}

.border-left-success:hover .card-body {
    background-color: #f8f9fa;
    transform: translateY(-2px);
}

.border-left-info .card-body {
    transition: all 0.3s ease;
}

.border-left-info:hover .card-body {
    background-color: #f8f9fa;
    transform: translateY(-2px);
}

.border-left-warning .card-body {
    transition: all 0.3s ease;
}

.border-left-warning:hover .card-body {
    background-color: #f8f9fa;
    transform: translateY(-2px);
}
</style>
