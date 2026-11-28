@extends('accounting::layouts.app')

@section('title', 'Permission Analytics')

@section('content')
<div class="row">
    <div class="col-md-12">
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body">
                        <div class="d-flex justify-content-between">
                            <div>
                                <h4 class="mb-0">{{ $analytics['roles_count'] }}</h4>
                                <small>Total Roles</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-users-cog fa-2x"></i>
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
                                <h4 class="mb-0">{{ $analytics['permissions_count'] }}</h4>
                                <small>Total Permissions</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-key fa-2x"></i>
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
                                <h4 class="mb-0">{{ $analytics['users_count'] }}</h4>
                                <small>Active Users</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-user-check fa-2x"></i>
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
                                <h4 class="mb-0">{{ count($analytics['permissions_by_module']) }}</h4>
                                <small>Permission Modules</small>
                            </div>
                            <div class="align-self-center">
                                <i class="fas fa-cubes fa-2x"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row -->
        <div class="row mb-4">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-pie me-2"></i>Users by Role
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="usersByRoleChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-chart-bar me-2"></i>Permissions by Module
                        </h5>
                    </div>
                    <div class="card-body">
                        <canvas id="permissionsByModuleChart" width="400" height="200"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Most Used Permissions -->
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-star me-2"></i>Most Used Permissions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Permission</th>
                                        <th>Module</th>
                                        <th>Roles Using</th>
                                        <th>Usage %</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($analytics['most_used_permissions'] as $permission)
                                        <tr>
                                            <td>
                                                <code>{{ $permission['name'] }}</code>
                                            </td>
                                            <td>
                                                @php
                                                    $module = explode('-', $permission['name'])[1] ?? 'other';
                                                @endphp
                                                <span class="badge bg-secondary">{{ ucfirst($module) }}</span>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary">{{ $permission['count'] }}</span>
                                            </td>
                                            <td>
                                                @php
                                                    $percentage = ($permission['count'] / $analytics['roles_count']) * 100;
                                                @endphp
                                                <div class="progress" style="height: 20px;">
                                                    <div class="progress-bar" role="progressbar" 
                                                         style="width: {{ $percentage }}%"
                                                         aria-valuenow="{{ $percentage }}" 
                                                         aria-valuemin="0" aria-valuemax="100">
                                                        {{ number_format($percentage, 1) }}%
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Role Details -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">
                            <i class="fas fa-list me-2"></i>Role Details
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($roles as $role)
                                <div class="col-md-6 mb-3">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0">{{ $role->name }}</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <strong>Permissions:</strong> {{ $role->permissions->count() }}<br>
                                                    <strong>Users:</strong> {{ $role->users->count() }}
                                                </div>
                                                <div class="col-md-6">
                                                    <strong>Modules:</strong><br>
                                                    @php
                                                        $modules = $role->permissions->map(function($permission) {
                                                            return explode('-', $permission->name)[1] ?? 'other';
                                                        })->unique();
                                                    @endphp
                                                    @foreach($modules as $module)
                                                        <span class="badge bg-info">{{ ucfirst($module) }}</span>
                                                    @endforeach
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Users by Role Chart
    const usersByRoleCtx = document.getElementById('usersByRoleChart').getContext('2d');
    const usersByRoleData = @json($analytics['users_by_role']);
    
    new Chart(usersByRoleCtx, {
        type: 'doughnut',
        data: {
            labels: Object.keys(usersByRoleData),
            datasets: [{
                data: Object.values(usersByRoleData),
                backgroundColor: [
                    '#007bff',
                    '#28a745',
                    '#17a2b8',
                    '#ffc107',
                    '#dc3545',
                    '#6c757d'
                ]
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Permissions by Module Chart
    const permissionsByModuleCtx = document.getElementById('permissionsByModuleChart').getContext('2d');
    const permissionsByModuleData = @json($analytics['permissions_by_module']);
    
    new Chart(permissionsByModuleCtx, {
        type: 'bar',
        data: {
            labels: Object.keys(permissionsByModuleData),
            datasets: [{
                label: 'Permissions',
                data: Object.values(permissionsByModuleData),
                backgroundColor: '#28a745',
                borderColor: '#28a745',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            },
            plugins: {
                legend: {
                    display: false
                }
            }
        }
    });
});
</script>
@endpush 