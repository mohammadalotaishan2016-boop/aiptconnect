@extends('hr::layouts.app')

@section('title', 'Employees')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-users"></i>
                        Employees
                    </h3>
                    <div class="card-tools">
                        @if(\Modules\HR\Support\HrRole::isHrTeam(auth()->user()->hrEmployee?->hr_role))
                        <a href="{{ route('hr.employees.import') }}" class="btn btn-success btn-sm">
                            <i class="fas fa-file-import"></i>
                            Import & Export
                        </a>
                        <a href="{{ route('hr.employees.create') }}" class="btn btn-primary btn-sm ml-1">
                            <i class="fas fa-plus"></i>
                            Add Employee
                        </a>
                        @endif
                    </div>
                </div>
                
                <div class="card-body">
                    @php
                        $currentSort = request('sort');
                        $currentDirection = request('direction', 'desc');

                        $employeeSortUrl = function (string $column) use ($currentSort, $currentDirection) {
                            $direction = ($currentSort === $column && $currentDirection === 'asc') ? 'desc' : 'asc';

                            return request()->fullUrlWithQuery([
                                'sort' => $column,
                                'direction' => $direction,
                                'page' => null,
                            ]);
                        };

                        $employeeSortIcon = function (string $column) use ($currentSort, $currentDirection) {
                            if ($currentSort !== $column) {
                                return 'fa-sort text-muted';
                            }

                            return $currentDirection === 'asc' ? 'fa-sort-up' : 'fa-sort-down';
                        };
                    @endphp

                    <!-- Search and Filters -->
                    <form method="GET" action="{{ route('hr.employees.index') }}" id="searchForm">
                        @if(request('sort'))
                            <input type="hidden" name="sort" value="{{ request('sort') }}">
                        @endif
                        @if(request('direction'))
                            <input type="hidden" name="direction" value="{{ request('direction') }}">
                        @endif
                        <div class="row mb-3">
                            <div class="col-md-8">
                                <div class="input-group">
                                    <input type="text" 
                                           class="form-control" 
                                           placeholder="Search employees by name, ID, or email..." 
                                           name="search" 
                                           id="searchInput"
                                           value="{{ request('search') }}">
                                    <div class="input-group-append">
                                        <button class="btn btn-outline-secondary" type="submit">
                                            <i class="fas fa-search"></i>
                                        </button>
                                        @if(request('search'))
                                        <a href="{{ route('hr.employees.index', array_filter([
                                            'department' => request('department'),
                                            'sort' => request('sort'),
                                            'direction' => request('direction'),
                                        ])) }}" 
                                           class="btn btn-outline-danger" 
                                           title="Clear search">
                                            <i class="fas fa-times"></i>
                                        </a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <select class="form-control" name="department" id="departmentFilter" onchange="this.form.submit()">
                                    <option value="">All Departments</option>
                                    @foreach($departments ?? [] as $department)
                                        <option value="{{ $department->id }}" {{ request('department') == $department->id ? 'selected' : '' }}>
                                            {{ $department->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </form>

                    <!-- Employees Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-hover" id="employeesTable">
                            <thead>
                                <tr>
                                    <th>
                                        <a href="{{ $employeeSortUrl('employee_id') }}" class="text-decoration-none text-dark">
                                            Employee ID <i class="fas {{ $employeeSortIcon('employee_id') }} ms-1"></i>
                                        </a>
                                    </th>
                                    <th>
                                        <a href="{{ $employeeSortUrl('name') }}" class="text-decoration-none text-dark">
                                            Name <i class="fas {{ $employeeSortIcon('name') }} ms-1"></i>
                                        </a>
                                    </th>
                                    <th>
                                        <a href="{{ $employeeSortUrl('branch') }}" class="text-decoration-none text-dark">
                                            Branch <i class="fas {{ $employeeSortIcon('branch') }} ms-1"></i>
                                        </a>
                                    </th>
                                    <th>
                                        <a href="{{ $employeeSortUrl('department') }}" class="text-decoration-none text-dark">
                                            Department <i class="fas {{ $employeeSortIcon('department') }} ms-1"></i>
                                        </a>
                                    </th>
                                    <th>
                                        <a href="{{ $employeeSortUrl('position') }}" class="text-decoration-none text-dark">
                                            Position <i class="fas {{ $employeeSortIcon('position') }} ms-1"></i>
                                        </a>
                                    </th>
                                    <th>
                                        <a href="{{ $employeeSortUrl('hr_role') }}" class="text-decoration-none text-dark">
                                            HR Role <i class="fas {{ $employeeSortIcon('hr_role') }} ms-1"></i>
                                        </a>
                                    </th>
                                    <th>
                                        <a href="{{ $employeeSortUrl('status') }}" class="text-decoration-none text-dark">
                                            Status <i class="fas {{ $employeeSortIcon('status') }} ms-1"></i>
                                        </a>
                                    </th>
                                    <th>
                                        <a href="{{ $employeeSortUrl('hire_date') }}" class="text-decoration-none text-dark">
                                            Hire Date <i class="fas {{ $employeeSortIcon('hire_date') }} ms-1"></i>
                                        </a>
                                    </th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($employees ?? [] as $employee)
                                <tr>
                                    <td>
                                        <strong>{{ $employee->employee_id }}</strong>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm mr-3">
                                                @if($employee->image)
                                                    <img src="/public/employee_images/{{ $employee->image }}" 
                                                         alt="{{ $employee->first_name }}" class="rounded-circle" width="40" height="40"
                                                         onerror="this.src='https://ui-avatars.com/api/?name={{ urlencode($employee->first_name . ' ' . $employee->last_name) }}&color=7F9CF5&background=EBF4FF'">
                                                @else
                                                    <img src="https://ui-avatars.com/api/?name={{ urlencode($employee->first_name . ' ' . $employee->last_name) }}&color=7F9CF5&background=EBF4FF" 
                                                         alt="{{ $employee->first_name }}" class="rounded-circle" width="40" height="40">
                                                @endif
                                            </div>
                                            <div>
                                                <div class="font-weight-bold">{{ $employee->first_name }} {{ $employee->last_name }}</div>
                                                <small class="text-muted">{{ $employee->email }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge badge-primary">{{ $employee->branch->name ?? 'N/A' }}</span>
                                        @if($employee->branch && $employee->branch->is_head_office)
                                            <br><small class="text-warning"><i class="fas fa-crown"></i> Head Office</small>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge badge-info">{{ $employee->department->name ?? 'N/A' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge badge-secondary">{{ $employee->position->title ?? 'N/A' }}</span>
                                    </td>
                                    <td>
                                        @switch($employee->hr_role)
                                            @case('hr_team')
                                                <span class="badge badge-danger">HR Team</span>
                                                @break
                                            @case('manager')
                                                <span class="badge badge-warning">Manager</span>
                                                @break
                                            @case('director')
                                                <span class="badge badge-info">Director</span>
                                                @break
                                            @default
                                                <span class="badge badge-primary">Employee</span>
                                        @endswitch
                                    </td>
                                    <td>
                                        @switch($employee->employment_status)
                                            @case('active')
                                                <span class="badge badge-success">Active</span>
                                                @break
                                            @case('inactive')
                                                <span class="badge badge-secondary">Inactive</span>
                                                @break
                                            @case('terminated')
                                                <span class="badge badge-danger">Terminated</span>
                                                @break
                                            @default
                                                <span class="badge badge-light">{{ ucfirst($employee->employment_status) }}</span>
                                        @endswitch
                                    </td>
                                    <td>
                                        {{ $employee->hire_date ? $employee->hire_date->format('M d, Y') : 'N/A' }}
                                    </td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <a href="{{ route('hr.employees.show', $employee) }}" class="btn btn-sm btn-info" title="View">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a href="{{ route('hr.employees.edit', $employee) }}" class="btn btn-sm btn-warning" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <button type="button" class="btn btn-sm btn-danger" title="Delete" 
                                                    onclick="deleteEmployee({{ $employee->id }})">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="text-center py-4">
                                        <div class="text-muted">
                                            <i class="fas fa-users fa-3x mb-3"></i>
                                            <p>No employees found</p>
                                            @if(\Modules\HR\Support\HrRole::isHrTeam(auth()->user()->hrEmployee?->hr_role))
                                            <a href="{{ route('hr.employees.create') }}" class="btn btn-primary">
                                                <i class="fas fa-plus"></i>
                                                Add First Employee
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
                    @if(isset($employees) && $employees->hasPages())
                    <div class="d-flex justify-content-center">
                        {{ $employees->links('hr::pagination.bootstrap-5') }}
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirm Delete</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to delete this employee? This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <form id="deleteForm" method="POST" style="display: inline;">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Allow Enter key to submit search form
    $('#searchInput').on('keypress', function(e) {
        if (e.which === 13) { // Enter key
            e.preventDefault();
            $('#searchForm').submit();
        }
    });

    // Show search result count if search is active
    @if(request('search'))
        const searchTerm = '{{ request('search') }}';
        const totalResults = {{ $employees->total() }};
        console.log('Search results for "' + searchTerm + '": ' + totalResults + ' employees found');
        
        // Show notification if no results
        @if($employees->total() == 0)
            if (!$('.alert-no-results').length) {
                $('.card-body').prepend(
                    '<div class="alert alert-info alert-no-results">' +
                    '<i class="fas fa-info-circle"></i> No employees found matching "' + searchTerm + '". ' +
                    '<a href="{{ route('hr.employees.index', ['department' => request('department')]) }}" class="alert-link">Clear search</a>' +
                    '</div>'
                );
            }
        @endif
    @endif
    
    // Log total employees loaded
    console.log('Total employees on this page: ' + $('#employeesTable tbody tr').length);
    console.log('Total employees (all pages): ' + {{ $employees->total() }});
});

function deleteEmployee(employeeId) {
    if (confirm('Are you sure you want to delete this employee?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = `/hr/employees/${employeeId}`;
        
        const csrfToken = document.createElement('input');
        csrfToken.type = 'hidden';
        csrfToken.name = '_token';
        csrfToken.value = '{{ csrf_token() }}';
        
        const methodField = document.createElement('input');
        methodField.type = 'hidden';
        methodField.name = '_method';
        methodField.value = 'DELETE';
        
        form.appendChild(csrfToken);
        form.appendChild(methodField);
        document.body.appendChild(form);
        form.submit();
    }
}
</script>
@endpush
































