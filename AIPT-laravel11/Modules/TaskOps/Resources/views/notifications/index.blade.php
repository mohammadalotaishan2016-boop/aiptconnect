@extends('taskops::layouts.master')

@section('title', 'Notifications')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
        <h1 class="h3 font-weight-bold mb-1">
            TaskOps notifications
            @if(($taskopsUnreadNotificationCount ?? 0) > 0)
                <span class="badge badge-info align-middle ml-2" id="taskops-notifs-unread-badge">{{ $taskopsUnreadNotificationCount }} unread</span>
            @endif
        </h1>
        <p class="text-ops-muted small mb-0">Assignments, status changes, chat/attachments, reviews, checklist updates, and recurring-template issues. The assignee and their line manager (from the user profile) get alerts where applicable.</p>
    </div>
    <a href="{{ route('app-notifications.index') }}" class="btn btn-sm btn-outline-light">All app notifications</a>
</div>

<div class="card taskops-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 text-light">
                <thead>
                    <tr class="text-ops-muted small">
                        <th class="pl-4">When</th>
                        <th>Message</th>
                        <th>Task</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody id="taskops-notifs-tbody">
                    @forelse($notifications as $n)
                        @php
                            $d = $n->data ?? [];
                            $taskUrl = $d['task_url'] ?? (isset($d['work_item_id']) ? route('taskops.work-items.show', $d['work_item_id']) : null);
                        @endphp
                        <tr class="{{ $n->read() ? '' : 'table-active' }}">
                            <td class="pl-4 small text-ops-muted">{{ $n->created_at->format('Y-m-d H:i') }}</td>
                            <td>
                                @if(!$n->read())
                                    <span class="badge badge-info mr-1">New</span>
                                @endif
                                @if(!empty($d['reference']))
                                    <strong>{{ $d['reference'] }}</strong>
                                    <span class="text-ops-muted"> — </span>
                                @endif
                                {{ $d['message'] ?? '' }}
                            </td>
                            <td>
                                @if($taskUrl)
                                    <a href="{{ $taskUrl }}" class="text-ops-accent font-weight-bold">Open task</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-right pr-3">
                                @if(!$n->read())
                                    <a href="{{ route('app-notifications.go', $n->id) }}" class="btn btn-sm btn-outline-light">Mark read</a>
                                @else
                                    <span class="small text-ops-muted">Read</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="pl-4 text-ops-muted py-4">No TaskOps notifications yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $notifications->links() }}</div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    if (!window.EventSource) return;

    var tbody = document.getElementById('taskops-notifs-tbody');
    if (!tbody) return;

    function escapeHtml(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]);
        });
    }

    function setUnreadBadge(count) {
        var el = document.getElementById('taskops-notifs-unread-badge');
        if (!el) return;
        el.textContent = String(count) + ' unread';
    }

    function isoNowMinus(seconds) {
        try { return new Date(Date.now() - seconds * 1000).toISOString(); } catch (e) { return ''; }
    }

    // Start slightly in the past so we don't miss a notification that was created just before page load.
    var since = isoNowMinus(10);
    var url = "{{ route('taskops.notifications.stream') }}" + "?since=" + encodeURIComponent(since);
    var es = new EventSource(url, { withCredentials: true });

    es.addEventListener('taskops.notification', function (evt) {
        var payload = null;
        try { payload = JSON.parse(evt.data || '{}'); } catch (e) {}
        if (!payload || !payload.id) return;

        if (document.getElementById('taskops-notif-row-' + payload.id)) return;

        var d = payload.data || {};
        var createdAt = payload.created_at ? new Date(payload.created_at) : new Date();
        var when = createdAt.toLocaleString();

        var msg = (d.reference ? ('<strong>' + escapeHtml(d.reference) + '</strong><span class="text-ops-muted"> — </span>') : '')
            + escapeHtml(d.message || '');

        var taskUrl = d.task_url || null;
        if (!taskUrl && d.work_item_id) {
            taskUrl = "{{ route('taskops.work-items.show', 'WORK_ITEM_ID') }}".replace('WORK_ITEM_ID', String(d.work_item_id));
        }

        var markReadUrl = "{{ route('app-notifications.go', 'ID') }}".replace('ID', payload.id);

        var tr = document.createElement('tr');
        tr.id = 'taskops-notif-row-' + payload.id;
        tr.className = payload.read_at ? '' : 'table-active';

        tr.innerHTML =
            '<td class="pl-4 small text-ops-muted">' + escapeHtml(when) + '</td>' +
            '<td>' + (payload.read_at ? '' : '<span class="badge badge-info mr-1">New</span>') + msg + '</td>' +
            '<td>' + (taskUrl ? ('<a href="' + escapeHtml(taskUrl) + '" class="text-ops-accent font-weight-bold">Open task</a>') : '—') + '</td>' +
            '<td class="text-right pr-3">' +
              (payload.read_at ? '<span class="small text-ops-muted">Read</span>' : '<a href="' + escapeHtml(markReadUrl) + '" class="btn btn-sm btn-outline-light">Mark read</a>') +
            '</td>';

        // Insert newest at top
        if (tbody.firstChild) {
            tbody.insertBefore(tr, tbody.firstChild);
        } else {
            tbody.appendChild(tr);
        }

        // Best-effort bump unread badges (navbar polling SSE will also update it)
        var navBadge = document.getElementById('navbar-notification-badge');
        if (navBadge) {
            var current = parseInt((navBadge.textContent || '0').trim(), 10);
            if (!isNaN(current)) {
                navBadge.textContent = String(current + (payload.read_at ? 0 : 1));
            }
        }
    });
})();
</script>
@endpush
@endsection
