@extends("hr::layouts.app")

@section('title', 'Position Details - ' . $position->title)

@section('content')
<div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
    <h1 class="h2">
        <i class="fas fa-briefcase me-2"></i>
        Position Details
    </h1>
    <div class="btn-toolbar mb-2 mb-md-0">
        <div class="btn-group me-2">
            <a href="{{ route('hr.positions.index') }}" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left me-1"></i>
                Back to Positions
            </a>
            @if(auth()->check() && auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'hr_team')
                <a href="{{ route('hr.positions.edit', $position->id) }}" class="btn btn-primary">
                    <i class="fas fa-edit me-1"></i>
                    Edit Position
                </a>
            @endif
        </div>
    </div>
</div>

<!-- Position Header Card -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header bg-primary text-white">
                <h5 class="card-title mb-0">
                    <i class="fas fa-briefcase me-2"></i>
                    {{ $position->title }}
                    <span class="badge bg-light text-dark ms-2">{{ $position->code }}</span>
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Department</h6>
                        <p class="mb-3">
                            <i class="fas fa-building me-2"></i>
                            {{ $position->department->name ?? 'Not assigned' }}
                        </p>
                        
                        <h6 class="text-muted">Level</h6>
                        <p class="mb-3">
                            <i class="fas fa-layer-group me-2"></i>
                            {{ $position->formatted_level }}
                        </p>
                        
                        <h6 class="text-muted">Type</h6>
                        <p class="mb-3">
                            <i class="fas fa-clock me-2"></i>
                            {{ $position->formatted_type }}
                        </p>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Status</h6>
                        <p class="mb-3">
                            @if($position->status === 'active')
                                <span class="badge bg-success">
                                    <i class="fas fa-check-circle me-1"></i>
                                    Active
                                </span>
                            @elseif($position->status === 'filled')
                                <span class="badge bg-info">
                                    <i class="fas fa-user-check me-1"></i>
                                    Filled
                                </span>
                            @else
                                <span class="badge bg-secondary">
                                    <i class="fas fa-pause-circle me-1"></i>
                                    {{ $position->formatted_status }}
                                </span>
                            @endif
                        </p>
                        
                        <h6 class="text-muted">Headcount</h6>
                        <p class="mb-3">
                            <i class="fas fa-users me-2"></i>
                            {{ $position->filled_count }} / {{ $position->headcount }}
                            @if($availablePositions > 0)
                                <span class="text-success">({{ $availablePositions }} available)</span>
                            @endif
                        </p>
                        
                        <h6 class="text-muted">Salary Range</h6>
                        <p class="mb-3">
                            <i class="fas fa-dollar-sign me-2"></i>
                            {{ $position->salary_range }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Position Details -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    Position Information
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        @if($position->description)
                            <h6 class="text-muted">Description</h6>
                            <p class="mb-4">{{ $position->description }}</p>
                        @endif
                        
                        @if($position->responsibilities)
                            <h6 class="text-muted">Responsibilities</h6>
                            <div class="mb-4">
                                {!! nl2br(e($position->responsibilities)) !!}
                            </div>
                        @endif
                    </div>
                    <div class="col-md-6">
                        @if($position->requirements)
                            <h6 class="text-muted">Requirements</h6>
                            <div class="mb-4">
                                {!! nl2br(e($position->requirements)) !!}
                            </div>
                        @endif
                        
                        @if($position->open_date || $position->close_date)
                            <h6 class="text-muted">Recruitment Period</h6>
                            <p class="mb-2">
                                @if($position->open_date)
                                    <strong>Open Date:</strong> {{ $position->open_date->format('M d, Y') }}<br>
                                @endif
                                @if($position->close_date)
                                    <strong>Close Date:</strong> {{ $position->close_date->format('M d, Y') }}
                                @endif
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Skills and Benefits -->
@if($position->requiresSkills() || $position->hasBenefits())
<div class="row mb-4">
    @if($position->requiresSkills())
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-tools me-2"></i>
                    Required Skills
                </h5>
            </div>
            <div class="card-body">
                @foreach($position->required_skills as $skill)
                    <span class="badge bg-primary me-2 mb-2">{{ $skill }}</span>
                @endforeach
            </div>
        </div>
    </div>
    @endif
    
    @if($position->hasBenefits())
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-gift me-2"></i>
                    Benefits
                </h5>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    @foreach($position->benefits_list as $benefit)
                        <li class="mb-1">
                            <i class="fas fa-check text-success me-2"></i>
                            {{ $benefit }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
    @endif
</div>
@endif

<!-- Current Employees -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-users me-2"></i>
                    Current Employees ({{ $position->employees->count() }})
                </h5>
                @if($isRecruiting)
                    <span class="badge bg-warning">
                        <i class="fas fa-exclamation-triangle me-1"></i>
                        Recruiting
                    </span>
                @endif
            </div>
            <div class="card-body">
                @if($position->employees->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Employee</th>
                                    <th>Email</th>
                                    <th>Status</th>
                                    <th>Hire Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($position->employees as $employee)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            @if($employee->image)
                                                <img src="{{ asset('storage/' . $employee->image) }}" 
                                                     alt="{{ $employee->first_name }}" 
                                                     class="rounded-circle me-3" 
                                                     width="40" height="40">
                                            @else
                                                <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3" 
                                                     style="width: 40px; height: 40px;">
                                                    {{ substr($employee->first_name, 0, 1) }}{{ substr($employee->last_name, 0, 1) }}
                                                </div>
                                            @endif
                                            <div>
                                                <strong>{{ $employee->first_name }} {{ $employee->last_name }}</strong>
                                                @if($employee->user)
                                                    <br><small class="text-muted">{{ $employee->user->name }}</small>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $employee->email }}</td>
                                    <td>
                                        @if($employee->employment_status === 'active')
                                            <span class="badge bg-success">Active</span>
                                        @elseif($employee->employment_status === 'inactive')
                                            <span class="badge bg-secondary">Inactive</span>
                                        @else
                                            <span class="badge bg-warning">{{ ucfirst($employee->employment_status) }}</span>
                                        @endif
                                    </td>
                                    <td>{{ $employee->hire_date ? $employee->hire_date->format('M d, Y') : 'N/A' }}</td>
                                    <td>
                                        <a href="{{ route('hr.employees.show', $employee->id) }}" 
                                           class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-4">
                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No employees assigned to this position</h5>
                        @if($isRecruiting)
                            <p class="text-muted">This position is currently open for recruitment.</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Position Statistics -->
<div class="row">
    <div class="col-md-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <div class="stats-number">{{ $position->headcount }}</div>
                <div class="stats-label">Total Headcount</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <div class="stats-number">{{ $position->filled_count }}</div>
                <div class="stats-label">Filled Positions</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <div class="stats-number">{{ $availablePositions }}</div>
                <div class="stats-label">Available Positions</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stats-card">
            <div class="card-body text-center">
                <div class="stats-number">
                    @if($position->headcount > 0)
                        {{ round(($position->filled_count / $position->headcount) * 100) }}%
                    @else
                        0%
                    @endif
                </div>
                <div class="stats-label">Fill Rate</div>
            </div>
        </div>
    </div>
</div>
@endsection
