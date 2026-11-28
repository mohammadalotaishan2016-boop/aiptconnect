@extends('tasks::layouts.app')

@section('title', 'Chat')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
        <h2 class="mb-0"><i class="fa-solid fa-comments me-2"></i> Chat</h2>
        <span class="text-muted">Task threads are shared with everyone on the task. Use private messages for 1:1.</span>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-5">
            <div class="tk-card tk-card-padded">
                <h6 class="mb-2"><i class="fa-solid fa-lock me-1"></i> New private message</h6>
                <p class="text-muted small mb-3">Only you and the person you choose can see this conversation.</p>
                @if(($dmUsers ?? collect())->isEmpty())
                    <p class="text-muted small mb-0">No other users in the system.</p>
                @else
                    <form method="get" action="" id="dm-start-form" class="d-flex flex-column gap-2">
                        <select name="user_id" id="dm-user-select" class="form-select" required>
                            <option value="">Choose a person…</option>
                            @foreach($dmUsers as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}{{ $u->email ? ' · ' . $u->email : '' }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="btn-tk btn-sm"><i class="fa-solid fa-paper-plane me-1"></i> Open private chat</button>
                    </form>
                @endif
            </div>
        </div>
        <div class="col-lg-7">
            <div class="tk-card tk-card-padded small text-muted">
                <strong class="text-body">Already on a thread?</strong>
                <ul class="mb-0 mt-2 ps-3">
                    <li><code>/tasks/chat/1</code> is a <em>shared</em> thread (task or group) — everyone listed as a participant can read messages.</li>
                    <li>To message someone privately, use <strong>New private message</strong> or open a thread whose scope is <span class="tk-chip">dm</span>.</li>
                    <li>From a task, <strong>Open chat</strong> creates a group thread with assignees and watchers.</li>
                </ul>
            </div>
        </div>
    </div>

    @php
        $dmThreads = $threads->where('scope', 'dm');
        $groupThreads = $threads->where('scope', '!=', 'dm');
    @endphp

    @if($dmThreads->isNotEmpty())
        <h6 class="text-muted text-uppercase small mb-2">Private messages</h6>
        <div class="tk-card mb-4">
            <table class="table align-middle mb-0">
                <thead><tr><th>Conversation</th><th>Last activity</th></tr></thead>
                <tbody>
                    @foreach($dmThreads as $t)
                        <tr>
                            <td>
                                <a href="{{ route('tasks.chat.show', $t) }}">
                                    <i class="fa-solid fa-lock text-muted me-1"></i>
                                    {{ $t->displayTitleFor((int) auth()->id()) }}
                                </a>
                            </td>
                            <td class="text-muted small">{{ $t->last_message_at?->diffForHumans() ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <h6 class="text-muted text-uppercase small mb-2">Task &amp; group threads</h6>
    <div class="tk-card">
        <table class="table align-middle mb-0">
            <thead><tr><th>Thread</th><th>Scope</th><th>Last activity</th><th class="text-end">Participants</th></tr></thead>
            <tbody>
                @forelse($groupThreads as $t)
                    <tr>
                        <td><a href="{{ route('tasks.chat.show', $t) }}">{{ $t->title ?? '#' . $t->id }}</a></td>
                        <td><span class="tk-chip">{{ $t->scope }}</span></td>
                        <td class="text-muted small">{{ $t->last_message_at?->diffForHumans() ?: '—' }}</td>
                        <td class="text-end">{{ $t->participants->count() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No group threads yet. Open chat from a task page.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

@push('scripts')
<script>
(function () {
    const form = document.getElementById('dm-start-form');
    const sel = document.getElementById('dm-user-select');
    if (!form || !sel) return;
    const base = @json(url('/tasks/chat/dm'));
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        const id = sel.value;
        if (!id) return;
        window.location.href = base + '/' + encodeURIComponent(id);
    });
})();
</script>
@endpush
