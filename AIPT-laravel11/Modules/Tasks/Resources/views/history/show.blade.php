@extends('tasks::layouts.app')

@section('title', 'History · ' . $task->reference)

@section('content')
    <div class="d-flex align-items-center mb-3">
        <a href="{{ route('tasks.show', [$workspace, $task]) }}" class="text-muted me-3"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="mb-0">{{ $task->reference }} · History</h2>
    </div>

    <div class="tk-card tk-card-padded">
        @forelse($history as $h)
            <div class="tk-history-item">
                <div class="tk-history-icon"><i class="fa-solid fa-clock-rotate-left"></i></div>
                <div class="flex-grow-1">
                    <div><strong>{{ $h->actor?->name ?? 'System' }}</strong> {{ $h->describe() }}</div>
                    <div class="text-muted small">{{ $h->created_at?->format('Y-m-d H:i:s') }} · {{ $h->action }}{{ $h->field ? ' · ' . $h->field : '' }}</div>
                </div>
            </div>
        @empty
            <div class="text-muted text-center py-4">No history.</div>
        @endforelse
    </div>

    <div class="mt-3">{{ $history->links() }}</div>
@endsection
