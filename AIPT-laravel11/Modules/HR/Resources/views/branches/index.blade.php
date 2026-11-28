@extends('hr::layouts.app')

@section('title', 'Branches')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Branches</li>
                    </ol>
                </div>
                <h4 class="page-title">Branches</h4>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $stats['total_branches'] }}</h4>
                            <p class="mb-0">Total Branches</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-building fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $stats['active_branches'] }}</h4>
                            <p class="mb-0">Active Branches</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-check-circle fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $stats['head_offices'] }}</h4>
                            <p class="mb-0">Head Offices</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-crown fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <div>
                            <h4 class="mb-0">{{ $stats['total_employees'] }}</h4>
                            <p class="mb-0">Total Employees</p>
                        </div>
                        <div class="align-self-center">
                            <i class="fas fa-users fa-2x"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Branches Table -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-building"></i>
                        Branches
                    </h3>
                    <div class="card-tools">
                        @if(\Modules\HR\Support\HrRole::isHrTeam(auth()->user()->hrEmployee?->hr_role))
                        <a href="{{ route('hr.branches.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i>
                            Add Branch
                        </a>
                        @endif
                    </div>
                </div>
                
                <div class="card-body">
                    <!-- Search and Filters -->
                    <div class="row mb-3">
                        <div class="col-md-8">
                            <div class="input-group">
                                <input type="text" class="form-control" placeholder="Search branches..." id="searchInput">
                                <div class="input-group-append">
                                    <button class="btn btn-outline-secondary" type="button">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <select class="form-control" id="statusFilter">
                                <option value="">All Status</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                                <option value="head_office">Head Office</option>
                            </select>
                        </div>
                    </div>

                    <!-- Branches Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="branchesTable">
                            <thead>
                                <tr>
                                    <th>Branch Code</th>
                                    <th>Name</th>
                                    <th>Location</th>
                                    <th>Manager</th>
                                    <th>Employees</th>
                                    <th>Status</th>
                                    <th>Type</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($branches as $branch)
                                <tr>
                                    <td>
                                        <strong>{{ $branch->code }}</strong>
                                    </td>
                                    <td>
                                        <div>
                                            <div class="font-weight-bold">{{ $branch->name }}</div>
                                            @if($branch->description)
                                                <small class="text-muted">{{ Str::limit($branch->description, 50) }}</small>
                                            @endif
                                        </div>
                                    </td>
                                    <td>
                                        <div>
                                            <div>{{ $branch->city }}, {{ $branch->state }}</div>
                                            <small class="text-muted">{{ $branch->country }}</small>
                                        </div>
                                    </td>
                                    <td>
                                        @if($branch->manager_name)
                                            <div>{{ $branch->manager_name }}</div>
                                            <small class="text-muted">{{ $branch->manager_email }}</small>
                                        @else
                                            <span class="text-muted">Not assigned</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge bg-primary">{{ $branch->employees_count }}</span>
                                        <small class="text-muted d-block">Active: {{ $branch->active_employees_count }}</small>
                                    </td>
                                    <td>
                                        @if($branch->is_active)
                                            <span class="badge bg-success">Active</span>
                                        @else
                                            <span class="badge bg-danger">Inactive</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($branch->is_head_office)
                                            <span class="badge bg-warning">
                                                <i class="fas fa-crown"></i> Head Office
                                            </span>
                                        @else
                                            <span class="badge bg-secondary">Branch</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            @if(auth()->user()->hrEmployee?->hasOrganizationScope())
                                            <a href="{{ route('hr.branches.show', $branch) }}" class="btn btn-sm btn-outline-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            @endif
                                            @if(\Modules\HR\Support\HrRole::isHrTeam(auth()->user()->hrEmployee?->hr_role))
                                            <a href="{{ route('hr.branches.edit', $branch) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            @if(!$branch->is_head_office)
                                                <form action="{{ route('hr.branches.set-head-office', $branch) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-warning" title="Set as Head Office">
                                                        <i class="fas fa-crown"></i>
                                                    </button>
                                                </form>
                                            @endif
                                            <form action="{{ route('hr.branches.toggle-status', $branch) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-{{ $branch->is_active ? 'danger' : 'success' }}" 
                                                        title="{{ $branch->is_active ? 'Deactivate' : 'Activate' }}">
                                                    <i class="fas fa-{{ $branch->is_active ? 'times' : 'check' }}"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <div class="text-muted">
                                            <i class="fas fa-building fa-3x mb-3"></i>
                                            <p>No branches found</p>
                                            @if(\Modules\HR\Support\HrRole::isHrTeam(auth()->user()->hrEmployee?->hr_role))
                                            <a href="{{ route('hr.branches.create') }}" class="btn btn-primary">
                                                <i class="fas fa-plus"></i> Create First Branch
                                            </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center">
                        {{ $branches->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript for search and filtering -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const statusFilter = document.getElementById('statusFilter');
    const table = document.getElementById('branchesTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

    function filterTable() {
        const searchTerm = searchInput.value.toLowerCase();
        const statusValue = statusFilter.value.toLowerCase();

        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const name = row.cells[1].textContent.toLowerCase();
            const location = row.cells[2].textContent.toLowerCase();
            const status = row.cells[5].textContent.toLowerCase();
            const type = row.cells[6].textContent.toLowerCase();

            const matchesSearch = name.includes(searchTerm) || location.includes(searchTerm);
            const matchesStatus = !statusValue || 
                (statusValue === 'active' && status.includes('active')) ||
                (statusValue === 'inactive' && status.includes('inactive')) ||
                (statusValue === 'head_office' && type.includes('head office'));

            if (matchesSearch && matchesStatus) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        }
    }

    searchInput.addEventListener('input', filterTable);
    statusFilter.addEventListener('change', filterTable);
});
</script>
@endsection
