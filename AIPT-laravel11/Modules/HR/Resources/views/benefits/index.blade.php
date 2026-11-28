@extends("hr::layouts.app")

@section('title', 'Employee Benefits')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Benefits</li>
                    </ol>
                </div>
                <h4 class="page-title">Employee Benefits</h4>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form method="GET" action="{{ route('hr.benefits.index') }}" class="row g-3">
                        <div class="col-md-2">
                            <label for="benefit_type" class="form-label">Benefit Type</label>
                            <select class="form-select" id="benefit_type" name="benefit_type">
                                <option value="">All Types</option>
                                @foreach($benefitTypes as $type)
                                    <option value="{{ $type }}" {{ request('benefit_type') == $type ? 'selected' : '' }}>
                                        {{ ucfirst(str_replace('_', ' ', $type)) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="department_id" class="form-label">Department</label>
                            <select class="form-select" id="department_id" name="department_id">
                                <option value="">All Departments</option>
                                @foreach($departments as $department)
                                    <option value="{{ $department->id }}" {{ request('department_id') == $department->id ? 'selected' : '' }}>
                                        {{ $department->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="status" class="form-label">Status</label>
                            <select class="form-select" id="status" name="status">
                                <option value="">All Statuses</option>
                                <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                <option value="draft" {{ request('status') == 'draft' ? 'selected' : '' }}>Draft</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label for="min_cost" class="form-label">Min Cost</label>
                            <input type="number" class="form-control" id="min_cost" name="min_cost" 
                                   value="{{ request('min_cost') }}" placeholder="0" min="0" step="0.01">
                        </div>
                        <div class="col-md-2">
                            <label for="max_cost" class="form-label">Max Cost</label>
                            <input type="number" class="form-control" id="max_cost" name="max_cost" 
                                   value="{{ request('max_cost') }}" placeholder="1000" min="0" step="0.01">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary me-2">Apply Filters</button>
                            <a href="{{ route('hr.benefits.index') }}" class="btn btn-secondary">Reset</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Benefits Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Benefits</h5>
                    @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                        <a href="{{ route('hr.benefits.create') }}" class="btn btn-success btn-sm">
                            <i class="fas fa-plus me-1"></i> Add Benefit
                        </a>
                    @endif
                </div>
                <div class="card-body">
                    @if($benefits->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Benefit Name</th>
                                        <th>Type</th>
                                        <th>Department</th>
                                        <th>Cost</th>
                                        <th>Coverage</th>
                                        <th>Employees</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($benefits as $benefit)
                                        <tr>
                                            <td>
                                                <strong>{{ $benefit->name }}</strong>
                                                @if($benefit->description)
                                                    <br><small class="text-muted">{{ Str::limit($benefit->description, 50) }}</small>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $benefit->benefit_type == 'health_insurance' ? 'success' : ($benefit->benefit_type == 'retirement' ? 'primary' : ($benefit->benefit_type == 'paid_time_off' ? 'warning' : 'info')) }}">
                                                    {{ ucfirst(str_replace('_', ' ', $benefit->benefit_type)) }}
                                                </span>
                                            </td>
                                            <td>
                                                @if($benefit->department)
                                                    <span class="badge bg-secondary">{{ $benefit->department->name }}</span>
                                                @else
                                                    <span class="badge bg-light text-dark">Company-wide</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($benefit->cost)
                                                    <span class="fw-bold text-{{ $benefit->cost > 0 ? 'success' : 'info' }}">
                                                        {{ $benefit->cost > 0 ? '$' . number_format($benefit->cost, 2) : 'Free' }}
                                                    </span>
                                                    @if($benefit->cost_frequency)
                                                        <br><small class="text-muted">per {{ $benefit->cost_frequency }}</small>
                                                    @endif
                                                @else
                                                    <span class="text-muted">Not specified</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($benefit->coverage_details)
                                                    <span class="text-muted">{{ Str::limit($benefit->coverage_details, 40) }}</span>
                                                @else
                                                    <span class="text-muted">Standard coverage</span>
                                                @endif
                                            </td>
                                            <td>
                                                @if($benefit->employees && $benefit->employees->count() > 0)
                                                    <span class="badge bg-info">{{ $benefit->employees->count() }} employees</span>
                                                @else
                                                    <span class="text-muted">No employees</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge bg-{{ $benefit->status == 'active' ? 'success' : ($benefit->status == 'inactive' ? 'danger' : 'warning') }}">
                                                    {{ ucfirst($benefit->status) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <a href="{{ route('hr.benefits.show', $benefit) }}" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                                        <a href="{{ route('hr.benefits.edit', $benefit) }}" class="btn btn-sm btn-outline-warning">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <form action="{{ route('hr.benefits.destroy', $benefit) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this benefit?')">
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
                        @if($benefits->hasPages())
                            <div class="d-flex justify-content-center mt-3">
                                {{ $benefits->links() }}
                            </div>
                        @endif
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-gift fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No benefits found</h5>
                            <p class="text-muted">No benefits match your current filters.</p>
                            @if(auth()->user() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                                <a href="{{ route('hr.benefits.create') }}" class="btn btn-primary">Add First Benefit</a>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Benefits Summary Cards -->
    @if($benefits->count() > 0)
    <div class="row mt-4">
        <div class="col-xl-3 col-md-6">
            <div class="card stats-card">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="flex-grow-1">
                            <h3 class="stats-number text-primary">{{ $benefits->where('status', 'active')->count() }}</h3>
                            <p class="stats-label mb-0">Active Benefits</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-check-circle fa-2x text-primary"></i>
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
                            <h3 class="stats-number text-success">{{ $benefits->where('benefit_type', 'health_insurance')->count() }}</h3>
                            <p class="stats-label mb-0">Health Benefits</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-heartbeat fa-2x text-success"></i>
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
                            <h3 class="stats-number text-info">{{ $benefits->where('benefit_type', 'retirement')->count() }}</h3>
                            <p class="stats-label mb-0">Retirement Plans</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-piggy-bank fa-2x text-info"></i>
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
                            <h3 class="stats-number text-warning">{{ $benefits->where('benefit_type', 'paid_time_off')->count() }}</h3>
                            <p class="stats-label mb-0">Time Off Benefits</p>
                        </div>
                        <div class="flex-shrink-0">
                            <i class="fas fa-calendar-alt fa-2x text-warning"></i>
                        </div>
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
    background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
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

.fw-bold {
    font-weight: 600 !important;
}
</style>
@endsection
