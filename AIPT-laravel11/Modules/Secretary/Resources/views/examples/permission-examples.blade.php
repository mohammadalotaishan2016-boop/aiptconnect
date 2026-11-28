{{-- Secretary Module Permission Examples --}}
@extends('secretary::layouts.master')

@section('title', 'Permission Examples')
@section('page-title', 'Permission Examples')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Atty Management  Module Permission Examples</h3>
            </div>
            <div class="card-body">
                
                {{-- Basic Permission Checks --}}
                <h4>Basic Permission Checks</h4>
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5>Using @can directive</h5>
                        @can('secretary-ticket-create')
                            <div class="alert alert-success">
                                <i class="fas fa-check"></i> You can create tickets
                            </div>
                        @else
                            <div class="alert alert-danger">
                                <i class="fas fa-times"></i> You cannot create tickets
                            </div>
                        @endcan
                    </div>
                    
                    <div class="col-md-6">
                        <h5>Using @secretarycan directive</h5>
                        @secretarycan('secretary-ticket-edit')
                            <div class="alert alert-success">
                                <i class="fas fa-check"></i> You can edit tickets
                            </div>
                        @else
                            <div class="alert alert-danger">
                                <i class="fas fa-times"></i> You cannot edit tickets
                            </div>
                        @endsecretarycan
                    </div>
                </div>

                {{-- Role-based Checks --}}
                <h4>Role-based Checks</h4>
                <div class="row mb-4">
                    <div class="col-md-4">
                        <h5>Admin Check</h5>
                        @secretaryadmin
                            <div class="alert alert-info">
                                <i class="fas fa-crown"></i> You have admin privileges
                            </div>
                        @else
                            <div class="alert alert-secondary">
                                <i class="fas fa-user"></i> You are not an admin
                            </div>
                        @endsecretaryadmin
                    </div>
                    
                    <div class="col-md-4">
                        <h5>Manager Check</h5>
                        @secretarymanager
                            <div class="alert alert-warning">
                                <i class="fas fa-user-tie"></i> You have manager privileges
                            </div>
                        @else
                            <div class="alert alert-secondary">
                                <i class="fas fa-user"></i> You are not a manager
                            </div>
                        @endsecretarymanager
                    </div>
                    
                    <div class="col-md-4">
                        <h5>Role Check</h5>
                        @secretaryrole('Secretary Agent')
                            <div class="alert alert-primary">
                                <i class="fas fa-user-cog"></i> You are a Atty Management  Agent
                            </div>
                        @else
                            <div class="alert alert-secondary">
                                <i class="fas fa-user"></i> You are not a Atty Management  Agent
                            </div>
                        @endsecretaryrole
                    </div>
                </div>

                {{-- Action Buttons with Permissions --}}
                <h4>Action Buttons with Permissions</h4>
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="btn-group" role="group">
                            @can('secretary-ticket-create')
                                <a href="{{ route('secretary.tickets.create') }}" class="btn btn-success">
                                    <i class="fas fa-plus"></i> Create Ticket
                                </a>
                            @endcan
                            
                            @can('secretary-ticket-list')
                                <a href="{{ route('secretary.tickets.index') }}" class="btn btn-primary">
                                    <i class="fas fa-list"></i> View Tickets
                                </a>
                            @endcan
                            
                            @can('secretary-report-view')
                                <a href="{{ route('secretary.analytics.index') }}" class="btn btn-info">
                                    <i class="fas fa-chart-bar"></i> Reports
                                </a>
                            @endcan
                            
                            @can('secretary-settings-view')
                                <a href="{{ route('secretary.settings.categories') }}" class="btn btn-warning">
                                    <i class="fas fa-cog"></i> Settings
                                </a>
                            @endcan
                        </div>
                    </div>
                </div>

                {{-- Conditional Content --}}
                <h4>Conditional Content</h4>
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5>Admin Panel</h5>
                        @secretaryadmin
                            <div class="card border-danger">
                                <div class="card-header bg-danger text-white">
                                    <h6 class="mb-0">Admin Panel</h6>
                                </div>
                                <div class="card-body">
                                    <p>This content is only visible to admins.</p>
                                    @can('secretary-admin-settings')
                                        <button class="btn btn-sm btn-outline-danger">Admin Settings</button>
                                    @endcan
                                </div>
                            </div>
                        @else
                            <div class="alert alert-secondary">
                                Admin panel not available
                            </div>
                        @endsecretaryadmin
                    </div>
                    
                    <div class="col-md-6">
                        <h5>Manager Panel</h5>
                        @secretarymanager
                            <div class="card border-warning">
                                <div class="card-header bg-warning text-dark">
                                    <h6 class="mb-0">Manager Panel</h6>
                                </div>
                                <div class="card-body">
                                    <p>This content is visible to managers and admins.</p>
                                    @can('secretary-ticket-bulk-actions')
                                        <button class="btn btn-sm btn-outline-warning">Bulk Actions</button>
                                    @endcan
                                </div>
                            </div>
                        @else
                            <div class="alert alert-secondary">
                                Manager panel not available
                            </div>
                        @endsecretarymanager
                    </div>
                </div>

                {{-- Permission Matrix --}}
                <h4>Your Current Permissions</h4>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Permission</th>
                                <th>Status</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>secretary-dashboard-view</td>
                                <td>
                                    @can('secretary-dashboard-view')
                                        <span class="badge badge-success">Granted</span>
                                    @else
                                        <span class="badge badge-danger">Denied</span>
                                    @endcan
                                </td>
                                <td>View the Atty Mohamed Decisions dashboard</td>
                            </tr>
                            <tr>
                                <td>secretary-ticket-create</td>
                                <td>
                                    @can('secretary-ticket-create')
                                        <span class="badge badge-success">Granted</span>
                                    @else
                                        <span class="badge badge-danger">Denied</span>
                                    @endcan
                                </td>
                                <td>Create new tickets</td>
                            </tr>
                            <tr>
                                <td>secretary-ticket-edit</td>
                                <td>
                                    @can('secretary-ticket-edit')
                                        <span class="badge badge-success">Granted</span>
                                    @else
                                        <span class="badge badge-danger">Denied</span>
                                    @endcan
                                </td>
                                <td>Edit existing tickets</td>
                            </tr>
                            <tr>
                                <td>secretary-ticket-delete</td>
                                <td>
                                    @can('secretary-ticket-delete')
                                        <span class="badge badge-success">Granted</span>
                                    @else
                                        <span class="badge badge-danger">Denied</span>
                                    @endcan
                                </td>
                                <td>Delete tickets</td>
                            </tr>
                            <tr>
                                <td>secretary-comment-internal</td>
                                <td>
                                    @can('secretary-comment-internal')
                                        <span class="badge badge-success">Granted</span>
                                    @else
                                        <span class="badge badge-danger">Denied</span>
                                    @endcan
                                </td>
                                <td>Create internal comments</td>
                            </tr>
                            <tr>
                                <td>secretary-report-analytics</td>
                                <td>
                                    @can('secretary-report-analytics')
                                        <span class="badge badge-success">Granted</span>
                                    @else
                                        <span class="badge badge-danger">Denied</span>
                                    @endcan
                                </td>
                                <td>View analytics reports</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- JavaScript Permission Check Example --}}
                <h4>JavaScript Permission Check</h4>
                <div class="row">
                    <div class="col-12">
                        <button id="permissionTestBtn" class="btn btn-primary">
                            Test Permission Check
                        </button>
                        <div id="permissionResult" class="mt-2"></div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Example JavaScript permission check
    document.getElementById('permissionTestBtn').addEventListener('click', function() {
        // In a real application, you would pass permissions from the backend
        const userPermissions = @json(auth()->user()->getAllPermissions()->pluck('name'));
        
        const resultDiv = document.getElementById('permissionResult');
        
        if (userPermissions.includes('secretary-ticket-create')) {
            resultDiv.innerHTML = '<div class="alert alert-success">You can create tickets!</div>';
        } else {
            resultDiv.innerHTML = '<div class="alert alert-danger">You cannot create tickets.</div>';
        }
    });
});
</script>
@endsection
