<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Log Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="#">
                <i class="fas fa-history"></i>
                Audit Log Dashboard
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="{{ route('audit-logs.index') }}">
                    <i class="fas fa-list"></i> View All Logs
                </a>
                <a class="nav-link" href="{{ route('audit-logs.statistics') }}">
                    <i class="fas fa-chart-bar"></i> Statistics
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-info-circle"></i>
                            Audit Logging System
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <h5><i class="fas fa-lightbulb"></i> What is Audit Logging?</h5>
                            <p class="mb-0">
                                Audit logging automatically tracks all changes made to your HR module data, including:
                                <strong>employee records, departments, positions, documents, attendance, performance reviews,</strong> and more.
                            </p>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-shield-alt"></i> Security & Compliance</h5>
                                    </div>
                                    <div class="card-body">
                                        <ul class="list-unstyled">
                                            <li><i class="fas fa-check text-success"></i> Track who made changes</li>
                                            <li><i class="fas fa-check text-success"></i> When changes were made</li>
                                            <li><i class="fas fa-check text-success"></i> What was changed</li>
                                            <li><i class="fas fa-check text-success"></i> IP address tracking</li>
                                            <li><i class="fas fa-check text-success"></i> Complete audit trail</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-cogs"></i> Features</h5>
                                    </div>
                                    <div class="card-body">
                                        <ul class="list-unstyled">
                                            <li><i class="fas fa-check text-success"></i> Real-time change tracking</li>
                                            <li><i class="fas fa-check text-success"></i> Detailed change history</li>
                                            <li><i class="fas fa-check text-success"></i> Export capabilities</li>
                                            <li><i class="fas fa-check text-success"></i> Advanced filtering</li>
                                            <li><i class="fas fa-check text-success"></i> Statistics & analytics</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-play-circle"></i> Quick Actions</h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <a href="{{ route('audit-logs.index') }}" class="btn btn-primary btn-lg w-100 mb-2">
                                                    <i class="fas fa-list"></i><br>
                                                    View All Logs
                                                </a>
                                            </div>
                                            <div class="col-md-4">
                                                <a href="{{ route('audit-logs.statistics') }}" class="btn btn-info btn-lg w-100 mb-2">
                                                    <i class="fas fa-chart-bar"></i><br>
                                                    View Statistics
                                                </a>
                                            </div>
                                            @if(Route::has('hr.employees.index'))
                                            <div class="col-md-4">
                                                <a href="{{ route('hr.employees.index') }}" class="btn btn-success btn-lg w-100 mb-2">
                                                    <i class="fas fa-users"></i><br>
                                                    HR Module
                                                </a>
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5><i class="fas fa-clock"></i> Recent Activity</h5>
                                    </div>
                                    <div class="card-body">
                                        @php
                                            $recentLogs = \App\Models\AuditLog::with(['user', 'auditable'])
                                                                               ->orderBy('created_at', 'desc')
                                                                               ->limit(5)
                                                                               ->get();
                                        @endphp
                                        
                                        @if($recentLogs->count() > 0)
                                            <div class="table-responsive">
                                                <table class="table table-sm">
                                                    <thead>
                                                        <tr>
                                                            <th>Time</th>
                                                            <th>Event</th>
                                                            <th>Model</th>
                                                            <th>User</th>
                                                            <th>Changes</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @foreach($recentLogs as $log)
                                                            <tr>
                                                                <td>
                                                                    <small>{{ $log->created_at->diffForHumans() }}</small>
                                                                </td>
                                                                <td>
                                                                    <span class="badge badge-{{ $log->event === 'created' ? 'success' : ($log->event === 'updated' ? 'warning' : ($log->event === 'deleted' ? 'danger' : 'info')) }}">
                                                                        {{ $log->formatted_event }}
                                                                    </span>
                                                                </td>
                                                                <td>
                                                                    <strong>{{ class_basename($log->auditable_type) }}</strong>
                                                                </td>
                                                                <td>
                                                                    {{ $log->user ? $log->user->name : 'System' }}
                                                                </td>
                                                                <td>
                                                                    <small>{{ $log->change_summary }}</small>
                                                                </td>
                                                            </tr>
                                                        @endforeach
                                                    </tbody>
                                                </table>
                                            </div>
                                        @else
                                            <div class="text-center text-muted py-4">
                                                <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                                No recent activity found
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

