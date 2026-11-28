@extends('hr::layouts.app')

@section('title', 'Audit Logs')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-history"></i>
                        Audit Logs
                    </h3>
                    <div class="card-tools">
                        <a href="{{ route('hr.audit-logs.statistics') }}" class="btn btn-info btn-sm">
                            <i class="fas fa-chart-bar"></i>
                            Statistics
                        </a>
                        <button class="btn btn-success btn-sm" onclick="exportLogs()">
                            <i class="fas fa-download"></i>
                            Export
                        </button>
                    </div>
                </div>

                <div class="card-body">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('hr.audit-logs.index') }}" class="mb-4">
                        <div class="row">
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="event">Event</label>
                                    <select name="event" id="event" class="form-control form-control-sm">
                                        <option value="">All Events</option>
                                        @foreach($events as $event)
                                            <option value="{{ $event }}" {{ request('event') == $event ? 'selected' : '' }}>
                                                {{ ucfirst($event) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="model_type">Model Type</label>
                                    <select name="model_type" id="model_type" class="form-control form-control-sm">
                                        <option value="">All Models</option>
                                        @foreach($modelTypes as $type)
                                            <option value="{{ $type }}" {{ request('model_type') == $type ? 'selected' : '' }}>
                                                {{ class_basename($type) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="user_id">User</label>
                                    <select name="user_id" id="user_id" class="form-control form-control-sm">
                                        <option value="">All Users</option>
                                        @foreach($users as $user)
                                            <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>
                                                {{ $user->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="date_from">From Date</label>
                                    <input type="date" name="date_from" id="date_from" class="form-control form-control-sm" 
                                           value="{{ request('date_from') }}">
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label for="date_to">To Date</label>
                                    <input type="date" name="date_to" id="date_to" class="form-control form-control-sm" 
                                           value="{{ request('date_to') }}">
                                </div>
                            </div>
                            <div class="col-md-1">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="submit" class="btn btn-primary btn-sm btn-block">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label for="search">Search</label>
                                    <input type="text" name="search" id="search" class="form-control form-control-sm" 
                                           placeholder="Search in notes, IP, URL..." value="{{ request('search') }}">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="per_page">Per Page</label>
                                    <select name="per_page" id="per_page" class="form-control form-control-sm">
                                        <option value="25" {{ request('per_page') == 25 ? 'selected' : '' }}>25</option>
                                        <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                                        <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Audit Logs Table -->
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Event</th>
                                    <th>Model</th>
                                    <th>User</th>
                                    <th>Changes</th>
                                    <th>IP Address</th>
                                    <th>Date/Time</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($logs as $log)
                                    <tr>
                                        <td>{{ $log->id }}</td>
                                        <td>
                                            <span class="badge badge-{{ $log->event === 'created' ? 'success' : ($log->event === 'updated' ? 'warning' : ($log->event === 'deleted' ? 'danger' : 'info')) }}">
                                                {{ $log->formatted_event }}
                                            </span>
                                        </td>
                                        <td>
                                            <strong>{{ class_basename($log->auditable_type) }}</strong>
                                            @if($log->auditable_id)
                                                <br><small class="text-muted">ID: {{ $log->auditable_id }}</small>
                                            @endif
                                        </td>
                                        <td>
                                            @if($log->user)
                                                {{ $log->user->name }}
                                                <br><small class="text-muted">{{ $log->user->email }}</small>
                                            @else
                                                <span class="text-muted">System</span>
                                            @endif
                                        </td>
                                        <td>
                                            <small>{{ $log->change_summary }}</small>
                                            @if($log->changes_count > 0)
                                                <br><span class="badge badge-secondary">{{ $log->changes_count }} changes</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($log->ip_address)
                                                <small>{{ $log->ip_address }}</small>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td>
                                            {{ $log->created_at->format('M d, Y') }}
                                            <br><small class="text-muted">{{ $log->created_at->format('H:i:s') }}</small>
                                        </td>
                                        <td>
                                            <a href="{{ route('hr.audit-logs.show', $log) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted">
                                            <i class="fas fa-inbox fa-2x mb-2"></i><br>
                                            No audit logs found
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-between align-items-center mt-3">
                        <div>
                            Showing {{ $logs->firstItem() ?? 0 }} to {{ $logs->lastItem() ?? 0 }} 
                            of {{ $logs->total() }} entries
                        </div>
                        <div>
                            {{ $logs->appends(request()->query())->links() }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div class="modal fade" id="exportModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Export Audit Logs</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="exportForm" method="GET" action="{{ route('hr.audit-logs.export') }}">
                    @foreach(request()->query() as $key => $value)
                        @if($key !== 'format')
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    
                    <div class="form-group">
                        <label for="export_format">Export Format</label>
                        <select name="format" id="export_format" class="form-control">
                            <option value="csv">CSV</option>
                            <option value="xlsx">Excel (XLSX)</option>
                            <option value="pdf">PDF</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitExport()">Export</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function exportLogs() {
    $('#exportModal').modal('show');
}

function submitExport() {
    $('#exportForm').submit();
}
</script>
@endpush
@endsection
