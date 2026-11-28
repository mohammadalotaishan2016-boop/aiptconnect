@extends('layouts.master')

@section('content')
<div class="container-fluid py-3">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div>
            <h3 class="mb-0">Notifications</h3>
            <div class="text-muted small">All in-app notifications (TaskOps, CompanyTasks, etc.).</div>
        </div>
        <form method="POST" action="{{ route('app-notifications.read-all') }}">
            @csrf
            <button class="btn btn-sm btn-outline-secondary">Mark all as read</button>
        </form>
    </div>

    <div class="card">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr class="text-muted small">
                            <th class="pl-3">Message</th>
                            <th>When</th>
                            <th>Status</th>
                            <th class="text-right pr-3">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($notifications as $n)
                            @php
                                $data = is_array($n->data) ? $n->data : [];
                                $msg = $data['message'] ?? $data['title'] ?? ($data['type'] ?? class_basename($n->type));
                                $url = $data['task_url'] ?? $data['url'] ?? null;
                            @endphp
                            <tr class="{{ $n->read_at ? '' : 'table-warning' }}">
                                <td class="pl-3">
                                    <strong>{{ $msg }}</strong>
                                    <div class="text-muted small">{{ class_basename($n->type) }}</div>
                                </td>
                                <td class="text-muted small">{{ $n->created_at?->format('Y-m-d H:i') }}</td>
                                <td class="text-muted small">{{ $n->read_at ? 'read' : 'unread' }}</td>
                                <td class="text-right pr-3">
                                    @if($url)
                                        <a class="btn btn-xs btn-primary" href="{{ route('app-notifications.go', $n->id) }}">Open</a>
                                    @else
                                        <a class="btn btn-xs btn-outline-secondary" href="{{ route('app-notifications.go', $n->id) }}">View</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="pl-3 py-4 text-muted">No notifications.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="p-3">
                {{ $notifications->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

