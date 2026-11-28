{{-- Team chat: comments + file attachments + voice recording --}}
@push('styles')
<style>
    .taskops-chat-card { overflow: hidden; }
    .taskops-chat-scroll {
        max-height: 420px;
        overflow-y: auto;
        min-height: 120px;
        background: rgba(0,0,0,0.2);
    }
    .taskops-chat-row {
        display: flex;
        margin-bottom: 0.75rem;
        width: 100%;
    }
    .taskops-chat-row.taskops-chat-me {
        justify-content: flex-end;
    }
    .taskops-chat-row:not(.taskops-chat-me) {
        justify-content: flex-start;
    }
    .taskops-chat-bubble {
        max-width: 85%;
        padding: 0.65rem 0.9rem;
        border-radius: 14px;
        line-height: 1.45;
        word-break: break-word;
    }
    .taskops-chat-me .taskops-chat-bubble {
        background: linear-gradient(135deg, rgba(62, 224, 200, 0.35) 0%, rgba(42, 157, 143, 0.25) 100%);
        border: 1px solid rgba(62, 224, 200, 0.25);
        border-bottom-right-radius: 4px;
    }
    .taskops-chat-row:not(.taskops-chat-me) .taskops-chat-bubble {
        background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.08);
        border-bottom-left-radius: 4px;
    }
    .taskops-chat-meta {
        font-size: 0.72rem;
        color: var(--ops-muted);
        margin-bottom: 0.25rem;
    }
    .taskops-chat-form textarea {
        resize: vertical;
        min-height: 44px;
    }
    .taskops-chat-attach { font-size: 0.75rem; }
    .taskops-rec-dot { animation: taskopsPulse 1.2s ease-in-out infinite; color: #e76f51; }
    @keyframes taskopsPulse { 50% { opacity: 0.35; } }
</style>
@endpush

<div class="taskops-card p-0 mb-3 taskops-chat-card">
    <div class="p-3 border-bottom border-secondary d-flex justify-content-between align-items-center flex-wrap">
        <h5 class="mb-0"><i class="fas fa-comments text-ops-accent me-2"></i> Team chat</h5>
        <div class="d-flex align-items-center flex-wrap">
            @can('comment', $workItem)
                @if($workItem->assignee_id)
                    <button type="button" class="btn btn-sm btn-outline-light mr-2 mb-1 mb-md-0" id="taskops-ping-assignee-btn" title="Prefill a short message to the assignee">
                        <i class="fas fa-bell me-1"></i> Ping assignee
                    </button>
                @endif
            @endcan
            @php $mc = $workItem->comments->count(); @endphp
            <span class="small text-ops-muted">{{ $mc }} message{{ $mc === 1 ? '' : 's' }}</span>
        </div>
    </div>
    <div class="taskops-chat-scroll px-3 py-3" id="taskops-chat-scroll">
        @forelse($workItem->comments as $comment)
            @php $isMe = (int) $comment->user_id === (int) auth()->id(); @endphp
            <div class="taskops-chat-row {{ $isMe ? 'taskops-chat-me' : '' }}">
                <div style="max-width: 88%;">
                    <div class="taskops-chat-meta">
                        {{ $comment->user->name ?? 'User' }}
                        · {{ $comment->created_at->format('M j, H:i') }}
                    </div>
                    <div class="taskops-chat-bubble text-light">
                        @if($comment->body)
                            {!! nl2br(e($comment->body)) !!}
                        @elseif($comment->attachments->isEmpty())
                            <span class="text-ops-muted">(empty)</span>
                        @endif
                        @foreach($comment->attachments as $att)
                            @php
                                $dl = route('taskops.work-items.comments.attachments.download', [$workItem, $comment, $att]);
                            @endphp
                            @if($att->isAudio())
                                <div class="mt-2">
                                    <div class="small text-ops-muted mb-1"><i class="fas fa-microphone me-1"></i> {{ $att->original_name }}</div>
                                    <audio controls class="w-100" preload="metadata" src="{{ $dl }}"></audio>
                                </div>
                            @else
                                <div class="mt-2 taskops-chat-attach">
                                    <a href="{{ $dl }}" class="text-ops-accent" target="_blank" rel="noopener"><i class="fas fa-paperclip me-1"></i>{{ $att->original_name }}</a>
                                    @if($att->size_bytes)
                                        <span class="text-ops-muted">({{ number_format($att->size_bytes / 1024, 1) }} KB)</span>
                                    @endif
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>
        @empty
            <p class="text-ops-muted text-center mb-0 py-4">No messages yet — start the conversation below.</p>
        @endforelse
    </div>
    @can('comment', $workItem)
    <div class="p-3 border-top border-secondary bg-dark bg-opacity-25">
        <form method="post" action="{{ route('taskops.work-items.comments.store', $workItem) }}" class="taskops-chat-form" enctype="multipart/form-data">
            @csrf
            <div class="mb-2">
                <label class="small text-ops-muted">Message</label>
                <textarea name="body" id="taskops-chat-body" class="form-control bg-dark text-light border-secondary" rows="2" placeholder="Write a message…" maxlength="10000"></textarea>
            </div>
            <div class="form-row align-items-end mb-2">
                <div class="col-md-6 mb-2 mb-md-0">
                    <label class="small text-ops-muted d-block">Attachments</label>
                    <input type="file" name="attachments[]" class="form-control-file text-light small" multiple accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.zip">
                </div>
                <div class="col-md-6 text-md-right">
                    <input type="file" name="voice_recordings[]" id="taskops-voice-file" class="d-none" accept="audio/*,video/webm">
                    <button type="button" class="btn btn-sm btn-outline-secondary mr-2" id="taskops-rec-btn"><i class="fas fa-microphone me-1"></i><span id="taskops-rec-label">Record</span></button>
                    <span id="taskops-rec-status" class="small text-ops-muted"></span>
                </div>
            </div>
            <button type="submit" class="btn btn-light font-weight-bold">
                <i class="fas fa-paper-plane me-1"></i> Send
            </button>
        </form>
    </div>
    @else
    <div class="p-3 small text-ops-muted border-top border-secondary">You cannot post messages on this task.</div>
    @endcan
</div>

@push('scripts')
<script>
(function () {
    var el = document.getElementById('taskops-chat-scroll');
    if (el) { el.scrollTop = el.scrollHeight; }
})();
(function () {
    var btn = document.getElementById('taskops-ping-assignee-btn');
    var ta = document.getElementById('taskops-chat-body');
    var scrollEl = document.getElementById('taskops-chat-scroll');
    if (!btn || !ta) return;
    var template = {!! json_encode('Hi '.($workItem->assignee->name ?? 'there').' — could you take a look at '.$workItem->reference.' when you have a moment? Thanks.') !!};
    btn.addEventListener('click', function () {
        ta.value = ta.value ? (ta.value + '\n\n' + template) : template;
        ta.focus();
        if (scrollEl) { scrollEl.scrollTop = scrollEl.scrollHeight; }
    });
})();
@can('comment', $workItem)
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
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.stop();
            return;
        }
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
@endcan
</script>
@endpush
