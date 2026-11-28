{{-- Audit log list used by the per-model and per-user pages. Needs $logs (paginator) and $title. --}}
@extends('hr::layouts.app')

@section('title', $title)

@section('content')
<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h3 class="card-title mb-0"><i class="fas fa-history"></i> {{ $title }}</h3>
            <a href="{{ route('hr.audit-logs.index') }}" class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-arrow-left"></i> All audit logs
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Event</th>
                            <th>Model</th>
                            <th>User</th>
                            <th>Changes</th>
                            <th>Date/Time</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($logs as $log)
                            <tr>
                                <td>{{ $log->id }}</td>
                                <td>{{ $log->formatted_event }}</td>
                                <td>
                                    <strong>{{ class_basename($log->auditable_type) }}</strong>
                                    @if($log->auditable_id)
                                        <br><small class="text-muted">ID: {{ $log->auditable_id }}</small>
                                    @endif
                                </td>
                                <td>{{ $log->user?->name ?? 'System' }}</td>
                                <td><small>{{ $log->change_summary }}</small></td>
                                <td>{{ $log->created_at->format('M d, Y H:i:s') }}</td>
                                <td>
                                    <a href="{{ route('hr.audit-logs.show', $log) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-muted">No audit logs found</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $logs->appends(request()->query())->links() }}
        </div>
    </div>
</div>
@endsection
