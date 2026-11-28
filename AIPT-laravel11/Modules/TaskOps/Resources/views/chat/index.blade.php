@extends('taskops::layouts.master')

@section('title', 'Chat')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h1 class="h3 font-weight-bold mb-1">Chat</h1>
        <p class="text-ops-muted small mb-0">Direct messages and group chats.</p>
    </div>
    <div class="d-flex gap-2">
        <a class="btn btn-sm btn-primary" href="{{ route('taskops.chat.create') }}"><i class="fas fa-plus-circle me-1"></i> New chat</a>
    </div>
</div>

<div class="card taskops-card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('taskops.chat.index') }}" class="form-inline">
            <div class="input-group input-group-sm" style="max-width:520px;">
                <input name="q" value="{{ $q }}" class="form-control" placeholder="Search group title…">
                <div class="input-group-append">
                    <button class="btn btn-outline-info">Search</button>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="card taskops-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-sm table-dark mb-0">
                <thead>
                    <tr class="text-ops-muted small">
                        <th class="pl-4">Thread</th>
                        <th>Last</th>
                        <th class="text-right pr-3">Open</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($threads as $t)
                        @php
                            $parts = $participants[$t->id] ?? collect();
                            $title = $t->type === 'group'
                                ? ($t->title ?: 'Group #'.$t->id)
                                : ($parts->pluck('user.name')->filter()->reject(fn($n)=>$n===auth()->user()->name)->first() ?: 'DM');
                            $lastId = $lastMessages[$t->id] ?? null;
                            $lastRow = $lastId ? ($lastMessageRows[$lastId] ?? null) : null;
                        @endphp
                        <tr>
                            <td class="pl-4">
                                <strong>{{ $title }}</strong>
                                <div class="text-ops-muted small">
                                    {{ $t->type }} • {{ $parts->count() }} participant(s)
                                </div>
                            </td>
                            <td class="text-ops-muted small">
                                @if($lastRow)
                                    {{ $lastRow->user?->name }} · {{ $lastRow->created_at->format('Y-m-d H:i') }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="text-right pr-3">
                                <a class="btn btn-xs btn-info" href="{{ route('taskops.chat.show', $t) }}">Open</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="pl-4 py-4 text-ops-muted">No chats yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $threads->links() }}</div>
    </div>
</div>
@endsection

