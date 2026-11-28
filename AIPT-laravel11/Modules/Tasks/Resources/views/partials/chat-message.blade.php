@php $mine = (int) $m->user_id === (int) auth()->id(); @endphp
<div class="tk-chat-msg {{ $mine ? 'mine' : '' }}" id="tasks-chat-msg-{{ (int) $m->id }}">
    <span class="tk-avatar" style="{{ $mine ? 'background: var(--tk-accent-2);' : '' }}">{{ strtoupper(mb_substr($m->user?->name ?? '?', 0, 1)) }}</span>
    <div class="bubble">
        <div class="small fw-bold mb-1">{{ $m->user?->name ?? 'User' }} <span class="text-muted ms-1" style="font-weight: normal;">{{ $m->created_at?->diffForHumans() }}</span></div>
        @if($m->body)<div style="white-space: pre-wrap;">{{ $m->body }}</div>@endif
        @foreach($m->attachments as $a)
            <div class="mt-2">
                @if($a->isAudio())
                    <audio controls preload="none" src="{{ route('tasks.chat.attachments.download', [$thread, $m, $a]) }}"></audio>
                @elseif($a->isImage())
                    <a href="{{ route('tasks.chat.attachments.download', [$thread, $m, $a]) }}" target="_blank">
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk($a->disk)->url($a->path) }}" alt="" style="max-width: 220px; border-radius: 8px;">
                    </a>
                @else
                    <a href="{{ route('tasks.chat.attachments.download', [$thread, $m, $a]) }}" class="tk-chip"><i class="fa-solid fa-paperclip"></i> {{ $a->original_name }}</a>
                @endif
            </div>
        @endforeach
    </div>
</div>
