@extends("hr::layouts.app")

@section('title', 'Departments')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Departments</li>
                    </ol>
                </div>
                <h4 class="page-title">Department Management</h4>
            </div>
        </div>
    </div>

    <!-- Department Statistics -->
    <div class="row mb-3">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $departments->total() }}</h3>
                            <p class="stats-label mb-0">Total Departments</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-building fa-2x text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-success">{{ $departments->where('status', 'active')->count() }}</h3>
                            <p class="stats-label mb-0">Active Departments</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle fa-2x text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-info">{{ $departments->sum('employees_count') }}</h3>
                            <p class="stats-label mb-0">Total Employees</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-users fa-2x text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-warning">{{ $departments->where('status', 'suspended')->count() }}</h3>
                            <p class="stats-label mb-0">Suspended</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-pause-circle fa-2x text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Departments Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Departments</h5>
                    @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                        <a href="{{ route('hr.departments.create') }}" class="btn btn-success btn-sm">
                            <i class="fas fa-plus me-1"></i> Add Department
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    @if($departments->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Department</th>
                                        <th>Code</th>
                                        <th>Manager</th>
                                        <th>Employees</th>
                                        <th>Branch</th>
                                        <th>Location</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($departments as $department)
                                        <tr>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    @if($department->color_code)
                                                        <div class="department-color me-2" style="background-color: {{ $department->color_code }}; width: 20px; height: 20px; border-radius: 4px;"></div>
                                                    @endif
                                                    <div>
                                                        <strong>{{ $department->name }}</strong>
                                                        @if($department->description)
                                                            <br><small class="text-muted">{{ Str::limit($department->description, 50) }}</small>
                                                        @endif
                                                        @if($department->parentDepartment)
                                                            <br><small class="text-info">Parent: {{ $department->parentDepartment->name }}</small>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-light text-dark">{{ $department->code }}</span>
                                            </td>
                                            <td>
                                                @if($department->manager)
                                                    <div class="d-flex align-items-center">
                                                        <div class="avatar-sm me-2">
                                                            <div class="avatar-title bg-primary rounded-circle">
                                                                {{ strtoupper(substr($department->manager->first_name, 0, 1)) }}{{ strtoupper(substr($department->manager->last_name, 0, 1)) }}
                                                            </div>
                                                        </div>
                                                        <div>
                                                            <strong>{{ $department->manager->first_name }} {{ $department->manager->last_name }}</strong>
                                                            <br><small class="text-muted">{{ $department->manager->email }}</small>
                                                        </div>
                                                    </div>
                                                @else
                                                    <span class="text-muted">No manager assigned</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($department->employees_count > 0)
                                                    <span class="badge bg-info">{{ $department->employees_count }} employees</span>
                                                @else
                                                    <span class="text-muted">No employees</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($department->branch)
                                                    <span class="badge bg-primary">{{ $department->branch->name }}</span>
                                                    @if($department->branch->is_head_office)
                                                        <br><small class="text-warning"><i class="fas fa-crown"></i> Head Office</small>
                                                    @endif
                                                @else
                                                    <span class="text-muted">Not assigned</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($department->location)
                                                    <span class="text-muted">{{ $department->location }}</span>
                                                @else
                                                    <span class="text-muted">Not specified</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $department->status == 'active' ? 'success' : ($department->status == 'inactive' ? 'danger' : 'warning') }}">
                                                    {{ ucfirst($department->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.departments.show', $department) }}" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                                        <a href="{{ route('hr.departments.edit', $department) }}" class="btn btn-sm btn-outline-warning">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <a href="{{ route('hr.departments.employees', $department) }}" class="btn btn-sm btn-outline-info">
                                                            <i class="fas fa-users"></i>
                                                        </a>
                                                        <a href="{{ route('hr.departments.structure', $department) }}" class="btn btn-sm btn-outline-secondary">
                                                            <i class="fas fa-sitemap"></i>
                                                        </a>
                                                        <form action="{{ route('hr.departments.destroy', $department) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this department? This action cannot be undone.')">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination -->
                        @if($departments->hasPages())
                            <div class="d-flex justify-content-center mt-3">
                                {{ $departments->links() }}
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-building fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No departments found</h5>
                            <p class="text-muted">No departments have been created yet.</p>
                            @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                <a href="{{ route('hr.departments.create') }}" class="btn btn-primary">Create First Department</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Department Structure Overview -->
    @if($departments->count() > 0)
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Department Structure Overview</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        @foreach($departments->where('status', 'active') as $department)
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="department-card p-3 border rounded">
                                    <div class="d-flex align-items-center mb-2">
                                        @if($department->color_code)
                                            <div class="department-color me-2" style="background-color: {{ $department->color_code }}; width: 16px; height: 16px; border-radius: 3px;"></div>
                                        @endif
                                        <h6 class="mb-0">{{ $department->name }}</h6>
                                    </div>
                                    <div class="department-info">
                                        <small class="text-muted d-block">Code: {{ $department->code }}</small>
                                        <small class="text-muted d-block">Employees: {{ $department->employees_count }}</small>
                                        @if($department->manager)
                                            <small class="text-muted d-block">Manager: {{ $department->manager->first_name }} {{ $department->manager->last_name }}</small>
                                        @endif
                                        @if($department->location)
                                            <small class="text-muted d-block">Location: {{ $department->location }}</small>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<style>
.badge {
    font-size: 0.75rem;
}

.btn-group .btn {
    margin-right: 2px;
}

.btn-group .btn:last-child {
    margin-right: 0;
}

.table th {
    font-weight: 600;
    background-color: #f8f9fa;
}

.table td {
    vertical-align: middle;
}

.page-title-box {
    background: linear-gradient(135deg, #6f42c1 0%, #e83e8c 100%);
    color: white;
    padding: 1.5rem;
    border-radius: 0.5rem;
    margin-bottom: 1.5rem;
}

.page-title-box h4 {
    margin: 0;
    font-weight: 600;
}

.breadcrumb-item a {
    color: rgba(255, 255, 255, 0.8);
}

.breadcrumb-item.active {
    color: rgba(255, 255, 255, 0.6);
}

.stats-card {
    border: none;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    transition: all 0.3s ease;
}

.stats-card:hover {
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
}

.stats-number {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0;
}

.stats-label {
    font-size: 0.875rem;
    color: #6c757d;
}

.avatar-sm {
    width: 32px;
    height: 32px;
}

.avatar-title {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.875rem;
    font-weight: 600;
    color: white;
}

.department-card {
    transition: all 0.3s ease;
    background-color: #f8f9fa;
}

.department-card:hover {
    background-color: #e9ecef;
    transform: translateY(-2px);
    box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.1);
}

.department-color {
    border: 1px solid #dee2e6;
}

.department-info small {
    font-size: 0.75rem;
}
</style>
@endsection
