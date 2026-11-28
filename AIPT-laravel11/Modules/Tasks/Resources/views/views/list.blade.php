@extends('tasks::layouts.app')

@section('title', $workspace->name . ' · List')

@section('topbar')
    <div class="d-flex align-items-center gap-2">
        <h5 class="mb-0">{{ $workspace->name }}</h5><span class="text-muted">· List</span>
    </div>
    <div class="ms-auto d-flex gap-2 align-items-center">
        <form method="get" class="d-flex gap-2">
            <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search…">
            <select name="priority" class="form-select form-select-sm">
                <option value="">All priorities</option>
                @foreach(['low','normal','high','urgent','critical'] as $p)
                    <option value="{{ $p }}" @selected(request('priority') === $p)>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
            <select name="status_key" class="form-select form-select-sm">
                <option value="">All statuses</option>
                @foreach($statuses as $s)
                    <option value="{{ $s->key }}" @selected(request('status_key') === $s->key)>{{ $s->label }}</option>
                @endforeach
            </select>
            <select name="sort" class="form-select form-select-sm">
                @foreach([
                    '-created_at' => 'Newest', 'created_at' => 'Oldest',
                    'due_at' => 'Due asc', '-due_at' => 'Due desc',
                    'priority' => 'Priority asc', '-priority' => 'Priority desc',
                ] as $val => $lbl)
                    <option value="{{ $val }}" @selected(request('sort', '-created_at') === $val)>{{ $lbl }}</option>
                @endforeach
            </select>
            <label class="form-check d-inline-flex align-items-center gap-1 ms-2 text-muted small">
                <input type="checkbox" name="overdue" value="1" @checked(request('overdue')) class="form-check-input m-0"> Overdue
            </label>
            <button class="btn-tk-ghost btn-sm">Apply</button>
        </form>
        <a href="{{ route('tasks.create', $workspace) }}" class="btn-tk btn-sm"><i class="fa-solid fa-plus"></i> Task</a>
    </div>
@endsection

@section('content')
    <div class="tk-card">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 110px;">Ref</th>
                    <th>Title</th>
                    <th style="width: 130px;">Status</th>
                    <th style="width: 100px;">Priority</th>
                    <th style="width: 160px;">Assignee</th>
                    <th style="width: 130px;">Due</th>
                    <th style="width: 110px;">Created</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tasks as $task)
                    @php
                        $col = $statuses->firstWhere('key', $task->status_key);
                        $color = $col?->color ?: '#6c757d';
                    @endphp
                    <tr>
                        <td><a href="{{ route('tasks.show', [$workspace, $task]) }}" class="fw-bold">{{ $task->reference }}</a></td>
                        <td>
                            <a href="{{ route('tasks.show', [$workspace, $task]) }}" class="text-decoration-none" style="color: var(--tk-text);">{{ $task->title }}</a>
                            @if($task->tags && count($task->tags) > 0)
                                <div class="mt-1">
                                    @foreach($task->tags as $tag)
                                        <span class="tk-chip tk-chip-solid" style="background: {{ $tag->color }};">{{ $tag->name }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td><span class="tk-chip tk-chip-solid" style="background: {{ $color }}">{{ $col?->label ?? $task->status_key }}</span></td>
                        <td><span class="tk-pri-{{ $task->priority }}"><i class="fa-solid fa-flag"></i> {{ ucfirst($task->priority) }}</span></td>
                        <td>{{ $task->primaryAssignee?->name ?: '—' }}</td>
                        <td>
                            @if($task->due_at)
                                <span class="{{ $task->due_at->isPast() && ! $task->completed_at ? 'text-danger fw-bold' : '' }}">
                                    {{ $task->due_at->format('M j, Y') }}
                                </span>
                            @else <span class="text-muted">—</span> @endif
                        </td>
                        <td class="text-muted small">{{ $task->created_at->diffForHumans() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-muted">No tasks match the current filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-3">
        {{ $tasks->links() }}
    </div>
@endsection
