@extends('tasks::layouts.app')

@section('title', $workspace->name . ' · Board')

@section('topbar')
    <div class="d-flex align-items-center gap-2">
        <h5 class="mb-0">{{ $workspace->name }}</h5>
        <span class="text-muted">·</span>
        <span class="text-muted">Board</span>
    </div>
    <div class="ms-auto d-flex gap-2 align-items-center">
        <form method="get" class="d-flex gap-2 align-items-center">
            <input type="search" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" style="width: 200px;" placeholder="Search…">
            <select name="priority" class="form-select form-select-sm">
                <option value="">All priorities</option>
                @foreach(['low','normal','high','urgent','critical'] as $p)
                    <option value="{{ $p }}" @selected(($filters['priority'] ?? '') === $p)>{{ ucfirst($p) }}</option>
                @endforeach
            </select>
            <select name="assignee" class="form-select form-select-sm">
                <option value="">All assignees</option>
                @foreach($members as $m)
                    <option value="{{ $m->id }}" @selected((int) ($filters['assignee'] ?? 0) === $m->id)>{{ $m->name }}</option>
                @endforeach
            </select>
            <select name="department" class="form-select form-select-sm">
                <option value="">All depts</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" @selected((int) ($filters['department'] ?? 0) === (int) $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
            <select name="swimlane" class="form-select form-select-sm">
                <option value="" @selected($swimlane === '')>No swimlanes</option>
                <option value="user" @selected($swimlane === 'user')>By user</option>
                <option value="department" @selected($swimlane === 'department')>By department</option>
                <option value="priority" @selected($swimlane === 'priority')>By priority</option>
            </select>
            <button class="btn-tk-ghost btn-sm">Apply</button>
        </form>
        <a href="{{ route('tasks.create', $workspace) }}" class="btn-tk btn-sm"><i class="fa-solid fa-plus"></i> Task</a>
    </div>
@endsection

@section('content')
    <div class="tk-board" id="tk-board"
         data-move-url="{{ route('tasks.board.move', $workspace) }}"
         data-task-base-url="{{ url('tasks/' . $workspace->id . '/tasks') }}">
        @foreach($columns as $col)
            @php $tasks = $tasksByStatus[$col->key] ?? collect(); @endphp
            <div class="tk-board-col" data-status-key="{{ $col->key }}">
                <div class="tk-col-header">
                    <span class="tk-col-color" style="background: {{ $col->color }}"></span>
                    <span class="tk-col-name">{{ $col->label }}</span>
                    <span class="tk-col-count" data-col-count>{{ $tasks->count() }}@if($col->wip_limit) / {{ $col->wip_limit }}@endif</span>
                </div>
                <div class="tk-col-body" data-col-body>
                    @foreach($tasks as $task)
                        @include('tasks::partials.task-card', ['workspace' => $workspace, 'task' => $task])
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
    (function () {
        const board = document.getElementById('tk-board');
        if (!board) return;
        const moveUrl = board.dataset.moveUrl;

        document.querySelectorAll('[data-col-body]').forEach(col => {
            new Sortable(col, {
                group: 'tk-board',
                animation: 150,
                ghostClass: 'sortable-ghost',
                chosenClass: 'sortable-chosen',
                onEnd: async (evt) => {
                    const card = evt.item;
                    const taskId = card.dataset.taskId;
                    const targetCol = evt.to.closest('.tk-board-col');
                    const statusKey = targetCol.dataset.statusKey;
                    const position = Array.from(evt.to.children).indexOf(card);

                    // Optimistic counts
                    document.querySelectorAll('.tk-board-col').forEach(c => {
                        const cnt = c.querySelectorAll('.tk-task-card').length;
                        const sp  = c.querySelector('[data-col-count]');
                        if (sp) sp.firstChild.nodeValue = cnt;
                    });

                    try {
                        const r = await fetch(moveUrl, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': window.AIPT_TASKS.csrf,
                                'X-Requested-With': 'XMLHttpRequest',
                            },
                            body: JSON.stringify({ task_id: taskId, status_key: statusKey, position })
                        });
                        if (!r.ok) throw new Error('move failed');
                    } catch (e) {
                        console.warn(e);
                        alert('Failed to save move. Please refresh.');
                    }
                }
            });
        });
    })();
</script>
@endpush
