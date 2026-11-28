@extends('tasks::layouts.app')

@section('title', $displayTitle ?? ($thread->title ?: ('Thread #' . $thread->id)))

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('tasks.chat.index') }}" class="text-muted"><i class="fa-solid fa-arrow-left"></i></a>
            <h4 class="mb-0">
                @if($isDirect ?? false)
                    <i class="fa-solid fa-lock text-muted me-1"></i>
                @endif
                {{ $displayTitle ?? ($thread->title ?: 'Thread #' . $thread->id) }}
            </h4>
            @if(!($isDirect ?? false))
                <span class="tk-chip ms-2">{{ $thread->scope }}</span>
            @else
                <span class="tk-chip ms-2">private</span>
            @endif
        </div>
        <span class="text-muted small">
            @if($isDirect ?? false)
                Only you and {{ $participants->firstWhere('user_id', '!=', auth()->id())?->user?->name ?? 'the other person' }} can see this
            @else
                {{ $participants->count() }} participant(s)
            @endif
        </span>
    </div>

    <div class="tk-chat-shell">
        <div class="tk-chat-list">
            <div class="fw-semibold small text-muted mb-2 px-1" style="text-transform:uppercase;letter-spacing:.06em;">
                <i class="fa-solid fa-users me-1"></i> Participants
            </div>
            @foreach($participants as $p)
                <div class="tk-thread d-flex align-items-center gap-2" style="padding: 6px 4px;">
                    <span class="tk-avatar" style="background:hsl({{ ($p->user_id * 47) % 360 }} 60% 55%);">{{ strtoupper(mb_substr($p->user?->name ?? '?', 0, 1)) }}</span>
                    <div class="flex-grow-1 overflow-hidden">
                        <div class="text-truncate fw-medium">{{ $p->user?->name ?? 'User #'.$p->user_id }}</div>
                        <div class="text-muted" style="font-size:11px;">{{ $p->user?->email }}</div>
                    </div>
                    @if(($isAdmin ?? false) && !($isDirect ?? false) && $p->user_id !== auth()->id())
                        <form method="post" action="{{ route('tasks.chat.participants.remove', [$thread, $p->user_id]) }}" onsubmit="return confirm('Remove this participant?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn-tk-ghost btn-sm" style="padding:2px 6px;" title="Remove"><i class="fa-solid fa-xmark text-danger"></i></button>
                        </form>
                    @endif
                </div>
            @endforeach

            @if($isAdmin && $invitableUsers->isNotEmpty())
                <hr style="border-color:var(--tk-border);margin:10px 0;">
                <div class="fw-semibold small text-muted mb-2 px-1" style="text-transform:uppercase;letter-spacing:.06em;">
                    <i class="fa-solid fa-user-plus me-1"></i> Invite people
                </div>
                <form method="post" action="{{ route('tasks.chat.participants.add', $thread) }}">
                    @csrf
                    @include('tasks::partials.chip-picker', [
                        'name'      => 'user_ids',
                        'options'   => $invitableUsers->map(fn ($u) => (object) ['id' => $u->id, 'label' => $u->name, 'sub' => $u->email]),
                        'selected'  => [],
                        'emptyHint' => 'Search and pick users to invite…',
                        'searchable' => true,
                    ])
                    <button type="submit" class="btn-tk btn-sm w-100 mt-2"><i class="fa-solid fa-user-plus me-1"></i> Add to thread</button>
                </form>
            @elseif($isAdmin)
                <p class="text-muted small px-1 mt-2">All users are already in this thread.</p>
            @endif
        </div>

        <div class="tk-chat-thread">
            <div id="tk-chat-messages" class="tk-chat-messages">
                @foreach($messages as $m)
                    @include('tasks::partials.chat-message', ['m' => $m, 'thread' => $thread])
                @endforeach
            </div>

            <form id="tk-chat-form" class="tk-chat-composer" method="post" action="{{ route('tasks.chat.messages.send', $thread) }}" enctype="multipart/form-data">
                @csrf
                <div class="d-flex gap-2 align-items-end">
                    <textarea name="body" rows="2" placeholder="Write a message…" class="form-control" id="tk-chat-body"></textarea>
                </div>
                <div class="d-flex gap-2 align-items-center mt-2">
                    <input type="file" name="attachments[]" multiple class="form-control form-control-sm" style="max-width: 280px;">
                    <button type="button" class="btn-tk-ghost btn-sm" id="btn-record-chat"><i class="fa-solid fa-microphone"></i> Record</button>
                    <span class="text-muted small" id="rec-status-chat"></span>
                    <button class="btn-tk btn-sm ms-auto"><i class="fa-solid fa-paper-plane"></i> Send</button>
                </div>
            </form>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://js.pusher.com/8.4.0/pusher.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/laravel-echo@1.16.1/dist/echo.iife.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    (function () {
        const threadId = {{ (int) $thread->id }};
        const myUserId = {{ (int) auth()->id() }};
        const broadcaster = @json(config('broadcasting.default'));
        const messagesEl = document.getElementById('tk-chat-messages');
        const form = document.getElementById('tk-chat-form');
        const body = document.getElementById('tk-chat-body');
        const fileInp = form ? form.querySelector('input[type="file"][name="attachments[]"]') : null;
        const offlineBadgeId = 'tasks-chat-offline';

        if (!messagesEl) return;
        messagesEl.scrollTop = messagesEl.scrollHeight;

        function ensureOfflineBadge() {
            let el = document.getElementById(offlineBadgeId);
            if (el) return el;
            el = document.createElement('div');
            el.id = offlineBadgeId;
            el.className = 'alert alert-warning py-2 small d-none';
            el.textContent = 'Realtime connection offline — will retry.';
            messagesEl.parentElement.insertBefore(el, messagesEl);
            return el;
        }

        function setOffline(isOffline) {
            const b = ensureOfflineBadge();
            b.classList.toggle('d-none', !isOffline);
        }

        function lastMessageId() {
            const nodes = messagesEl.querySelectorAll('[id^=\"tasks-chat-msg-\"]');
            if (!nodes.length) return 0;
            const last = nodes[nodes.length - 1].id.replace('tasks-chat-msg-', '');
            return parseInt(last, 10) || 0;
        }

        function firstMessageId() {
            const nodes = messagesEl.querySelectorAll('[id^=\"tasks-chat-msg-\"]');
            if (!nodes.length) return 0;
            const first = nodes[0].id.replace('tasks-chat-msg-', '');
            return parseInt(first, 10) || 0;
        }

        function appendHtml(html) {
            if (!html) return;
            // Dedup: if the html contains an element id tasks-chat-msg-X already present, skip.
            const m = /id=\"tasks-chat-msg-(\d+)\"/.exec(html);
            if (m && document.getElementById('tasks-chat-msg-' + m[1])) return;
            messagesEl.insertAdjacentHTML('beforeend', html);
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }

        async function fetchAfter(afterId) {
            const url = new URL(@json(route('tasks.chat.messages.index', $thread)), window.location.origin);
            if (afterId > 0) url.searchParams.set('after_id', String(afterId));
            url.searchParams.set('limit', '50');
            const r = await fetch(url.toString(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
            if (!r.ok) return;
            const data = await r.json();
            (data.items || []).forEach(it => appendHtml(it.html));
        }

        let loadingOlder = false;
        async function loadOlder() {
            if (loadingOlder) return;
            const beforeId = firstMessageId();
            if (!beforeId) return;
            loadingOlder = true;
            try {
                const url = new URL(@json(route('tasks.chat.messages.index', $thread)), window.location.origin);
                url.searchParams.set('before_id', String(beforeId));
                url.searchParams.set('limit', '30');
                const prevScroll = messagesEl.scrollHeight;
                const r = await fetch(url.toString(), { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' });
                if (!r.ok) return;
                const data = await r.json();
                const items = data.items || [];
                if (!items.length) return;
                const html = items.map(i => i.html).join('');
                // Prepend
                const wrap = document.createElement('div');
                wrap.innerHTML = html;
                const frag = document.createDocumentFragment();
                while (wrap.firstChild) frag.appendChild(wrap.firstChild);
                messagesEl.insertBefore(frag, messagesEl.firstChild);
                // Keep visual position stable
                messagesEl.scrollTop = messagesEl.scrollHeight - prevScroll;
            } finally {
                loadingOlder = false;
            }
        }

        // Mark read when at bottom
        let readTimer = null;
        function maybeMarkRead() {
            const nearBottom = (messagesEl.scrollTop + messagesEl.clientHeight) >= (messagesEl.scrollHeight - 30);
            if (!nearBottom) return;
            const lastId = lastMessageId();
            if (!lastId) return;
            if (readTimer) return;
            readTimer = setTimeout(async () => {
                readTimer = null;
                try {
                    await fetch(@json(route('tasks.chat.read', $thread)), {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': window.AIPT_TASKS.csrf, 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify({ last_read_message_id: lastId })
                    });
                } catch (e) {}
            }, 800);
        }

        messagesEl.addEventListener('scroll', () => {
            if (messagesEl.scrollTop <= 40) loadOlder();
            maybeMarkRead();
        });
        maybeMarkRead();

        const transport = @json(config('tasks.chat.transport', 'ws'));
        let echo = null;
        let sse = null;
        let pollTimer = null;

        function startPolling(ms) {
            if (pollTimer) return;
            pollTimer = setInterval(async () => {
                try {
                    await fetchAfter(lastMessageId());
                    maybeMarkRead();
                } catch (e) {}
            }, ms);
        }

        function stopPolling() {
            if (!pollTimer) return;
            clearInterval(pollTimer);
            pollTimer = null;
        }

        async function onNewMessages() {
            try {
                await fetchAfter(lastMessageId());
                maybeMarkRead();
            } catch (e) {}
        }

        function startSse() {
            if (!window.EventSource) {
                setOffline(true);
                startPolling(4000);
                return;
            }
            setOffline(false);
            const lastId = lastMessageId();
            const url = @json(route('tasks.chat.stream', $thread)) + '?last_id=' + encodeURIComponent(String(lastId));
            if (sse) {
                try { sse.close(); } catch (e) {}
            }
            sse = new EventSource(url, { withCredentials: true });
            sse.addEventListener('Tasks.ChatMessageCreated', onNewMessages);
            sse.addEventListener('error', () => {
                setOffline(true);
                try { sse.close(); } catch (e) {}
                sse = null;
                startPolling(4000);
                setTimeout(startSse, 3000);
            });
        }

        function bootEcho() {
            if (!window.Pusher || !window.Echo || broadcaster === 'log' || broadcaster === 'null') {
                startSse();
                return;
            }
            const EchoCtor = window.Echo;
            echo = new EchoCtor({
                broadcaster: 'pusher',
                key: @json((string) config('broadcasting.connections.pusher.key')),
                cluster: @json((string) config('broadcasting.connections.pusher.options.cluster')),
                wsHost: @json((string) (config('broadcasting.connections.pusher.options.host') ?: request()->getHost())),
                wsPort: {{ (int) (config('broadcasting.connections.pusher.options.port') ?: 6001) }},
                wssPort: {{ (int) (config('broadcasting.connections.pusher.options.port') ?: 6001) }},
                forceTLS: {{ (config('broadcasting.connections.pusher.options.scheme') === 'https') ? 'true' : 'false' }},
                enabledTransports: ['ws','wss'],
                authEndpoint: @json(url('/broadcasting/auth')),
                auth: { headers: { 'X-CSRF-TOKEN': window.AIPT_TASKS.csrf } },
            });

            const pusher = echo.connector?.pusher;
            if (pusher?.connection) {
                pusher.connection.bind('connected', () => {
                    setOffline(false);
                    stopPolling();
                });
                pusher.connection.bind('unavailable', () => {
                    setOffline(true);
                    startSse();
                });
                pusher.connection.bind('failed', () => {
                    setOffline(true);
                    startSse();
                });
                pusher.connection.bind('error', () => {
                    setOffline(true);
                    startPolling(5000);
                });
            }

            echo.private('tasks.thread.' + threadId)
                .listen('.Tasks.ChatMessageCreated', onNewMessages)
                .listenForWhisper('typing', function () {});

            const close = () => {
                try { echo.disconnect(); } catch (e) {}
                if (sse) {
                    try { sse.close(); } catch (e) {}
                }
                stopPolling();
            };
            window.addEventListener('pagehide', close, { once: true });
            window.addEventListener('beforeunload', close, { once: true });
        }

        if (transport === 'sse') {
            startSse();
        } else {
            bootEcho();
        }

        // Send message (AJAX) using server-rendered html
        (function () {
            if (!form || !body) return;
            if (form.dataset.ajaxBound === '1') return;
            form.dataset.ajaxBound = '1';

            function toast(icon, title) {
                if (typeof Swal === 'undefined') return;
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: icon,
                    title: title,
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true,
                });
            }

            form.addEventListener('submit', async (ev) => {
                ev.preventDefault();
                if (form.dataset.sending === '1') return;
                const fd = new FormData(form);
                const hasText = String(fd.get('body') || '').trim().length > 0;
                const hasFiles = (fileInp?.files?.length || 0) > 0;
                const hasVoice = (form.querySelector('input[type=\"file\"][name=\"voice_recordings[]\"]')?.files?.length || 0) > 0;
                if (!hasText && !hasFiles && !hasVoice) return;

                form.dataset.sending = '1';
                const submitBtn = form.querySelector('button[type=\"submit\"]');
                const originalBtnHtml = submitBtn ? submitBtn.innerHTML : null;
                if (submitBtn) { submitBtn.disabled = true; submitBtn.innerHTML = '<i class=\"fa-solid fa-spinner fa-spin\"></i> Sending'; }

                try {
                    const r = await fetch(form.action, {
                        method: 'POST',
                        body: fd,
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': window.AIPT_TASKS.csrf },
                        credentials: 'same-origin',
                    });
                    if (!r.ok) { form.submit(); return; }
                    const data = await r.json();
                    if (data && data.ok) {
                        if (data.html) appendHtml(data.html);
                        body.value = '';
                        if (fileInp) fileInp.value = '';
                        // Clear voice input if present
                        const v = form.querySelector('input[type=\"file\"][name=\"voice_recordings[]\"]');
                        if (v) v.value = '';
                        maybeMarkRead();
                        toast('success', 'Message sent');
                    } else {
                        toast('error', 'Send failed');
                    }
                } catch (e) {
                    toast('error', 'Send failed');
                    form.submit();
                    return;
                } finally {
                    form.dataset.sending = '0';
                    if (submitBtn) { submitBtn.disabled = false; submitBtn.innerHTML = originalBtnHtml; }
                }
            });

            // typing whisper
            let typingTimer = null;
            body.addEventListener('input', () => {
                if (!echo) return;
                try {
                    echo.private('tasks.thread.' + threadId).whisper('typing', { user_id: myUserId, t: Date.now() });
                } catch (e) {}
                if (typingTimer) clearTimeout(typingTimer);
                typingTimer = setTimeout(() => {}, 1500);
            });
        })();
    })();

    // Voice recording for chat
    (function () {
        const btn = document.getElementById('btn-record-chat');
        if (!btn) return;
        let mediaRecorder, chunks = [], stream;
        const status = document.getElementById('rec-status-chat');

        function pickMimeType() {
            if (typeof MediaRecorder === 'undefined' || !MediaRecorder.isTypeSupported) return null;
            const candidates = [
                'audio/webm;codecs=opus',
                'audio/webm',
                'video/webm;codecs=opus',
                'video/webm',
                'audio/ogg;codecs=opus',
                'audio/ogg',
            ];
            for (const t of candidates) {
                try { if (MediaRecorder.isTypeSupported(t)) return t; } catch (e) {}
            }
            return null;
        }

        btn.addEventListener('click', async () => {
            if (mediaRecorder && mediaRecorder.state === 'recording') {
                mediaRecorder.stop();
                stream.getTracks().forEach(t => t.stop());
                btn.innerHTML = '<i class="fa-solid fa-microphone"></i> Record';
                return;
            }
            try {
                if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    status.textContent = 'Recording not supported in this browser.';
                    return;
                }
                stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                const mimeType = pickMimeType();
                mediaRecorder = mimeType ? new MediaRecorder(stream, { mimeType }) : new MediaRecorder(stream);
                chunks = [];
                mediaRecorder.ondataavailable = e => { if (e.data.size > 0) chunks.push(e.data); };
                mediaRecorder.onstop = () => {
                    const rawType = (mimeType || (chunks[0] && chunks[0].type) || 'audio/webm');
                    const type = String(rawType).split(';')[0]; // strip codecs params
                    const ext = type.includes('ogg') ? 'ogg' : 'webm';
                    const blob = new Blob(chunks, { type });
                    const file = new File([blob], 'voice-' + Date.now() + '.' + ext, { type });
                    const form = document.getElementById('tk-chat-form');
                    const dt = new DataTransfer();
                    dt.items.add(file);
                    let input = form.querySelector('input[name="voice_recordings[]"]');
                    if (!input) {
                        input = document.createElement('input');
                        input.type = 'file';
                        input.multiple = true;
                        input.name = 'voice_recordings[]';
                        input.style.display = 'none';
                        form.appendChild(input);
                    }
                    input.files = dt.files;
                    status.textContent = 'Voice recorded · will send';
                };
                mediaRecorder.start();
                btn.innerHTML = '<i class="fa-solid fa-stop text-danger"></i> Stop';
                status.textContent = 'Recording…';
            } catch (e) {
                status.textContent = 'Mic unavailable or permission denied.';
            }
        });
    })();
</script>
@endpush
