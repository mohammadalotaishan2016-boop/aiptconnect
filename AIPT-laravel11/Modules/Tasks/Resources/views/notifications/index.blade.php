@extends('tasks::layouts.app')

@section('title', 'Notifications')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-3">
        <h2 class="mb-0"><i class="fa-regular fa-bell me-2"></i> Notifications @if($unread > 0)<span class="badge bg-danger">{{ $unread }} new</span>@endif</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('tasks.notifications.prefs') }}" class="btn-tk-ghost"><i class="fa-solid fa-sliders me-1"></i> Preferences</a>
            <form method="post" action="{{ route('tasks.notifications.read-all') }}">
                @csrf
                <button class="btn-tk btn-sm">Mark all read</button>
            </form>
        </div>
    </div>

    <div class="tk-card">
        @forelse($items as $n)
            @php $d = $n->data ?? []; @endphp
            <div class="d-flex gap-3 p-3 border-bottom" style="border-color: var(--tk-border);">
                <div class="tk-avatar" style="{{ ! $n->read_at ? 'background:#ef4444;' : '' }}">
                    <i class="fa-solid {{ str_contains($n->type, 'Chat') ? 'fa-comments' : (str_contains($n->type, 'Spawn') ? 'fa-bolt' : 'fa-bell') }}"></i>
                </div>
                <div class="flex-grow-1">
                    <div class="d-flex justify-content-between">
                        <strong>{{ $d['actor_name'] ?? 'System' }}</strong>
                        <span class="text-muted small">{{ $n->created_at->diffForHumans() }}</span>
                    </div>
                    <div>{{ $d['message'] ?? class_basename($n->type) }}</div>
                    @if(! empty($d['preview']))<div class="text-muted small mt-1">{{ $d['preview'] }}</div>@endif
                    <div class="mt-2 d-flex gap-2">
                        @if(! empty($d['url']))
                            <a href="{{ $d['url'] }}" class="btn-tk-ghost btn-sm">Open</a>
                        @endif
                        @if(! $n->read_at)
                            <button class="btn-tk-ghost btn-sm" onclick="fetch('{{ route('tasks.notifications.read', $n->id) }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': window.AIPT_TASKS.csrf } }).then(()=>this.closest('div.d-flex').style.opacity = 0.6)">Mark read</button>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="text-center text-muted py-5">You're all caught up.</div>
        @endforelse
    </div>

    <div class="mt-3">{{ $items->links() }}</div>
@endsection
