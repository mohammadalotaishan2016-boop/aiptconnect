@extends('taskops::layouts.master')

@section('title', 'Chat thread')

@section('content')
@push('styles')
<style>
    .taskops-chat-scroll { max-height: 520px; overflow-y: auto; background: rgba(0,0,0,0.2); border-radius: 12px; }
    .taskops-chat-row { display:flex; margin-bottom:0.75rem; width:100%; }
    .taskops-chat-me { justify-content:flex-end; }
    .taskops-chat-bubble { max-width: 85%; padding: 0.65rem 0.9rem; border-radius: 14px; line-height: 1.45; word-break: break-word; }
    .taskops-chat-me .taskops-chat-bubble { background: linear-gradient(135deg, rgba(62, 224, 200, 0.35) 0%, rgba(42, 157, 143, 0.25) 100%); border: 1px solid rgba(62, 224, 200, 0.25); border-bottom-right-radius: 4px; }
    .taskops-chat-row:not(.taskops-chat-me) .taskops-chat-bubble { background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.08); border-bottom-left-radius: 4px; }
    .taskops-chat-meta { font-size: 0.72rem; color: var(--ops-muted); margin-bottom: 0.25rem; }
    .taskops-rec-dot { animation: taskopsPulse 1.2s ease-in-out infinite; color: #e76f51; }
    @keyframes taskopsPulse { 50% { opacity: 0.35; } }
</style>
@endpush

@php
    $parts = $thread->participants;
    $title = $thread->type === 'group'
        ? ($thread->title ?: 'Group #'.$thread->id)
        : ($parts->pluck('user.name')->filter()->reject(fn($n)=>$n===auth()->user()->name)->first() ?: 'DM');
@endphp

<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h1 class="h3 font-weight-bold mb-1">{{ $title }}</h1>
        <p class="text-ops-muted small mb-0">{{ $thread->type }} • {{ $parts->count() }} participant(s)</p>
    </div>
    <a class="btn btn-sm btn-outline-light" href="{{ route('taskops.chat.index') }}">Back</a>
</div>

@if($thread->type === 'group' && ($canManageGroup ?? false))
    <div class="card taskops-card mb-3">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between mb-2">
                <div>
                    <strong>Group settings</strong>
                    <div class="text-ops-muted small">Rename group and manage members.</div>
                </div>
            </div>

            <form method="POST" action="{{ route('taskops.chat.group.update', $thread) }}" class="mb-3">
                @csrf
                @method('PATCH')
                <div class="form-row align-items-end">
                    <div class="col-md-8 mb-2 mb-md-0">
                        <label class="text-ops-muted small mb-1">Group title</label>
                        <input class="form-control bg-dark text-light border-secondary" name="title" maxlength="255" value="{{ $thread->title }}" placeholder="e.g. Ops team">
                    </div>
                    <div class="col-md-4 text-md-right">
                        <button class="btn btn-sm btn-outline-info">Save</button>
                    </div>
                </div>
            </form>

            <div class="form-row">
                <div class="col-md-6 mb-3 mb-md-0">
                    <label class="text-ops-muted small mb-1">Add participants</label>
                    <form method="POST" action="{{ route('taskops.chat.participants.add', $thread) }}">
                        @csrf
                        <div class="input-group">
                            <select name="participant_ids[]" class="form-control bg-dark text-light border-secondary" multiple size="6" required>
                                @foreach(($manageUsers ?? collect()) as $u)
                                    @php
                                        $already = $parts->firstWhere('user_id', $u->id);
                                    @endphp
                                    @if($already) @continue @endif
                                    <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                                @endforeach
                            </select>
                            <div class="input-group-append">
                                <button class="btn btn-outline-info">Add</button>
                            </div>
                        </div>
                        <div class="text-ops-muted small mt-1">Users already in the group are hidden from this list.</div>
                    </form>
                </div>
                <div class="col-md-6">
                    <label class="text-ops-muted small mb-1">Members</label>
                    <div class="table-responsive">
                        <table class="table table-sm table-dark mb-0">
                            <thead>
                                <tr class="text-ops-muted small">
                                    <th>User</th>
                                    <th>Role</th>
                                    <th class="text-right">Remove</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($parts as $p)
                                    <tr>
                                        <td>{{ $p->user?->name ?? 'User' }}</td>
                                        <td class="text-ops-muted small">{{ $p->role }}</td>
                                        <td class="text-right">
                                            @if((int)$p->user_id !== (int)auth()->id())
                                                <form method="POST" action="{{ route('taskops.chat.participants.remove', [$thread, $p->user_id]) }}" onsubmit="return confirm('Remove this participant?');" style="display:inline;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="btn btn-xs btn-outline-danger">Remove</button>
                                                </form>
                                            @else
                                                <span class="text-ops-muted small">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="text-ops-muted small mt-1">You can’t remove yourself here.</div>
                </div>
            </div>
        </div>
    </div>
@endif

<div class="taskops-chat-scroll p-3 mb-3" id="taskops-chat-scroll">
    <div id="taskops-chat-live-hook"></div>
    @forelse($messages as $m)
        @php $isMe = (int)$m->user_id === (int)auth()->id(); @endphp
        <div class="taskops-chat-row {{ $isMe ? 'taskops-chat-me' : '' }}">
            <div style="max-width:88%;">
                <div class="taskops-chat-meta">{{ $m->user?->name ?? 'User' }} · {{ $m->created_at->format('M j, H:i') }}</div>
                <div class="taskops-chat-bubble text-light">
                    @if($m->body)
                        {!! nl2br(e($m->body)) !!}
                    @elseif($m->attachments->isEmpty())
                        <span class="text-ops-muted">(empty)</span>
                    @endif
                    @foreach($m->attachments as $att)
                        @php $dl = route('taskops.chat.attachments.download', [$thread, $m, $att]); @endphp
                        @if($att->isAudio())
                            <div class="mt-2">
                                <div class="small text-ops-muted mb-1"><i class="fas fa-microphone me-1"></i> {{ $att->original_name }}</div>
                                <audio controls class="w-100" preload="metadata" src="{{ $dl }}"></audio>
                            </div>
                        @else
                            <div class="mt-2 small">
                                <a href="{{ $dl }}" class="text-ops-accent" target="_blank" rel="noopener">
                                    <i class="fas fa-paperclip me-1"></i>{{ $att->original_name }}
                                </a>
                            </div>
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
    @empty
        <div class="text-ops-muted text-center py-4">No messages yet.</div>
    @endforelse
</div>

<div class="card taskops-card">
    <div class="card-body">
        <form method="POST" action="{{ route('taskops.chat.messages.send', $thread) }}" enctype="multipart/form-data">
            @csrf
            <div class="form-group">
                <label class="text-ops-muted small mb-1">Message</label>
                <textarea name="body" class="form-control bg-dark text-light border-secondary" rows="2" maxlength="10000" placeholder="Write a message…"></textarea>
            </div>
            <div class="form-row align-items-end mb-2">
                <div class="col-md-6 mb-2 mb-md-0">
                    <label class="text-ops-muted small d-block">Attachments</label>
                    <input type="file" name="attachments[]" class="form-control-file text-light small" multiple>
                </div>
                <div class="col-md-6 text-md-right">
                    <input type="file" name="voice_recordings[]" id="taskops-voice-file" class="d-none" accept="audio/*,video/webm">
                    <button type="button" class="btn btn-sm btn-outline-secondary mr-2" id="taskops-rec-btn">
                        <i class="fas fa-microphone me-1"></i><span id="taskops-rec-label">Record</span>
                    </button>
                    <span id="taskops-rec-status" class="small text-ops-muted"></span>
                </div>
            </div>
            <button class="btn btn-light font-weight-bold"><i class="fas fa-paper-plane me-1"></i> Send</button>
        </form>
    </div>
</div>

@push('scripts')
<script src="https://js.pusher.com/8.4.0/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
<script>
(function () {
    var el = document.getElementById('taskops-chat-scroll');
    if (el) { el.scrollTop = el.scrollHeight; }
})();

(function () {
    // Realtime: listen for TaskOps.ChatMessageCreated on private channel taskops.thread.{id}
    var threadId = {{ (int) $thread->id }};
    var myUserId = {{ (int) auth()->id() }};
    var scrollEl = document.getElementById('taskops-chat-scroll');

    function escapeHtml(s) {
        return String(s || '').replace(/[&<>"']/g, function (c) {
            return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]);
        });
    }

    function fmtTime(iso) {
        try {
            var d = iso ? new Date(iso) : new Date();
            return d.toLocaleString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
        } catch (e) {
            return '';
        }
    }

    function ensureAtBottom() {
        if (!scrollEl) return;
        scrollEl.scrollTop = scrollEl.scrollHeight;
    }

    function addMessage(payload) {
        if (!payload || !payload.message) return;
        var m = payload.message;

        // prevent duplicates
        if (document.getElementById('taskops-chat-msg-' + m.id)) return;

        var isMe = parseInt(m.user_id, 10) === myUserId;

        var row = document.createElement('div');
        row.className = 'taskops-chat-row ' + (isMe ? 'taskops-chat-me' : '');
        row.id = 'taskops-chat-msg-' + m.id;

        var wrap = document.createElement('div');
        wrap.style.maxWidth = '88%';

        var meta = document.createElement('div');
        meta.className = 'taskops-chat-meta';
        meta.textContent = (m.user_name || 'User') + ' · ' + fmtTime(m.created_at);

        var bubble = document.createElement('div');
        bubble.className = 'taskops-chat-bubble text-light';

        if (m.body) {
            bubble.innerHTML = escapeHtml(m.body).replace(/\n/g, '<br>');
        }

        // attachments: show as download links (and audio if voice/audio)
        if (Array.isArray(m.attachments)) {
            m.attachments.forEach(function (a) {
                var id = a.id;
                var url = "{{ route('taskops.chat.attachments.download', [$thread, 'MESSAGE_ID', 'ATTACHMENT_ID']) }}";
                url = url.replace('MESSAGE_ID', String(m.id)).replace('ATTACHMENT_ID', String(id));

                var isAudio = a.is_voice || (a.mime_type && String(a.mime_type).indexOf('audio/') === 0);
                var div = document.createElement('div');
                div.className = 'mt-2 small';
                if (isAudio) {
                    div.innerHTML =
                        '<div class="small text-ops-muted mb-1"><i class="fas fa-microphone me-1"></i> ' + escapeHtml(a.original_name || 'audio') + '</div>' +
                        '<audio controls class="w-100" preload="metadata" src="' + url + '"></audio>';
                } else {
                    div.innerHTML = '<a href="' + url + '" class="text-ops-accent" target="_blank" rel="noopener">' +
                        '<i class="fas fa-paperclip me-1"></i>' + escapeHtml(a.original_name || 'file') + '</a>';
                }
                bubble.appendChild(div);
            });
        }

        wrap.appendChild(meta);
        wrap.appendChild(bubble);
        row.appendChild(wrap);

        // Insert before the live hook so pagination/structure stays stable
        var hook = document.getElementById('taskops-chat-live-hook');
        if (hook && hook.parentNode) {
            hook.parentNode.insertBefore(row, hook.nextSibling);
        } else if (scrollEl) {
            scrollEl.appendChild(row);
        }

        ensureAtBottom();
    }

    // Echo bootstrap
    var broadcaster = "{{ config('broadcasting.default') }}";
    if (!window.Pusher || !window.Echo || broadcaster === 'log' || broadcaster === 'null') {
        // Broadcasting not enabled: fallback to SSE (no Node/npm required).
        if (!window.EventSource) return;
        var lastId = 0;
        try {
            var nodes = document.querySelectorAll('[id^="taskops-chat-msg-"]');
            if (nodes && nodes.length) {
                var lastNode = nodes[nodes.length - 1];
                var m = (lastNode.id || '').match(/taskops-chat-msg-(\d+)/);
                if (m) lastId = parseInt(m[1], 10) || 0;
            }
        } catch (e) {}

        var url = "{{ route('taskops.chat.stream', $thread) }}" + "?last_id=" + encodeURIComponent(String(lastId));
        var es = new EventSource(url, { withCredentials: true });
        es.addEventListener('TaskOps.ChatMessageCreated', function (evt) {
            try { addMessage(JSON.parse(evt.data)); } catch (e) {}
        });
        es.addEventListener('error', function () {
            // browser will auto-reconnect; no-op
        });
        return;
    }

    var EchoCtor = window.Echo;
    window.Echo = new EchoCtor({
        broadcaster: 'pusher',
        key: "{{ (string) config('broadcasting.connections.pusher.key') }}",
        cluster: "{{ (string) config('broadcasting.connections.pusher.options.cluster') }}",
        wsHost: "{{ (string) (config('broadcasting.connections.pusher.options.host') ?: request()->getHost()) }}",
        wsPort: {{ (int) (config('broadcasting.connections.pusher.options.port') ?: 6001) }},
        wssPort: {{ (int) (config('broadcasting.connections.pusher.options.port') ?: 6001) }},
        forceTLS: {{ (config('broadcasting.connections.pusher.options.scheme') === 'https') ? 'true' : 'false' }},
        enabledTransports: ['ws', 'wss'],
        authEndpoint: "{{ url('/broadcasting/auth') }}",
        auth: {
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
            }
        }
    });

    window.Echo.private('taskops.thread.' + threadId)
        .listen('.TaskOps.ChatMessageCreated', function (e) {
            addMessage(e);
        });
})();

(function () {
    var btn = document.getElementById('taskops-rec-btn');
    var label = document.getElementById('taskops-rec-label');
    var status = document.getElementById('taskops-rec-status');
    var voiceInput = document.getElementById('taskops-voice-file');
    if (!btn || !voiceInput || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        if (btn) btn.style.display = 'none';
        return;
    }
    var mediaRecorder = null;
    var chunks = [];
    var stream = null;
    function stopTracks() {
        if (stream) {
            stream.getTracks().forEach(function (t) { t.stop(); });
            stream = null;
        }
    }
    btn.addEventListener('click', function () {
        if (mediaRecorder && mediaRecorder.state === 'recording') { mediaRecorder.stop(); return; }
        chunks = [];
        var mime = MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : (MediaRecorder.isTypeSupported('video/webm') ? 'video/webm' : '');
        navigator.mediaDevices.getUserMedia({ audio: true }).then(function (s) {
            stream = s;
            mediaRecorder = new MediaRecorder(s, mime ? { mimeType: mime } : undefined);
            mediaRecorder.ondataavailable = function (e) { if (e.data.size) chunks.push(e.data); };
            mediaRecorder.onstop = function () {
                stopTracks();
                var blob = new Blob(chunks, { type: mediaRecorder.mimeType || 'audio/webm' });
                var ext = blob.type.indexOf('webm') !== -1 ? 'webm' : 'ogg';
                var file = new File([blob], 'voice-' + Date.now() + '.' + ext, { type: blob.type });
                var dt = new DataTransfer();
                dt.items.add(file);
                voiceInput.files = dt.files;
                if (status) status.textContent = 'Recording ready — press Send to attach.';
                if (label) label.textContent = 'Record';
            };
            mediaRecorder.start();
            if (label) label.textContent = 'Stop';
            if (status) status.innerHTML = '<span class="taskops-rec-dot">●</span> Recording…';
        }).catch(function () {
            if (status) status.textContent = 'Microphone access denied.';
        });
    });
})();
</script>
@endpush
@endsection

