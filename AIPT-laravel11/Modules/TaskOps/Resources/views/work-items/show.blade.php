@extends('taskops::layouts.master')

@section('title', $workItem->reference)

@section('content')
<div class="row">
    <div class="col-lg-8 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-start mb-2">
            <div>
                <div class="text-ops-muted small">{{ $workItem->reference }}</div>
                <h1 class="h3 font-weight-bold">{{ $workItem->title }}</h1>
            </div>
            @if($workItem->taskTemplate)
                <div class="small text-ops-muted mb-1">Template: <strong>{{ $workItem->taskTemplate->name }}</strong></div>
            @endif
            @if($workItem->recurring_series_id && $workItem->recurringSeries)
                <div class="small mb-1"><span class="badge badge-info">Recurring instance</span>
                    <span class="text-ops-muted">({{ $workItem->recurringSeries->frequency }}, scheduled runs)</span>
                </div>
            @endif
            <div class="d-flex flex-wrap align-items-center justify-content-end">
                @include('taskops::work-items.partials.domain-badges', ['workItem' => $workItem])
                @include('taskops::work-items.partials.sla-badge', ['workItem' => $workItem, 'class' => 'ml-1'])
                <span class="taskops-pill ops-priority-{{ $workItem->priority }} ml-1">{{ $workItem->priority }}</span>
                <span class="ml-2 ops-status-{{ $workItem->status }}">{{ str_replace('_',' ', $workItem->status) }}</span>
            </div>
        </div>

        @php
            $auditTrail = $workItem->activities->take(4);
        @endphp
        @if($auditTrail->isNotEmpty())
            <div class="taskops-card p-3 mb-3 border-left border-info" style="border-left-width:4px!important;">
                <div class="small text-ops-muted mb-2 font-weight-bold">Recent audit trail</div>
                <ul class="mb-0 pl-3 small text-light">
                    @foreach($auditTrail as $act)
                        <li class="mb-1">
                            <span class="text-ops-muted">{{ $act->created_at->format('Y-m-d H:i') }}</span>
                            · {{ $act->performer->name ?? 'System' }}
                            · {{ \Modules\TaskOps\Support\TaskOpsActivityPresenter::actionTitle($act->action) }}
                            @if($act->description)
                                — {{ \Illuminate\Support\Str::limit($act->description, 120) }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if($workItem->description)
            <div class="taskops-card p-3 mb-3 text-light">{!! nl2br(e($workItem->description)) !!}</div>
        @endif

        @include('taskops::work-items.partials.work-domains-card')

        @include('taskops::work-items.partials.time-tracker')

        <div class="taskops-card p-3 mb-3">
            <h5 class="mb-3">Linked subject</h5>
            @if($subjectLink['url'])
                <a href="{{ $subjectLink['url'] }}" class="text-ops-accent" target="_blank" rel="noopener">{{ $subjectLink['label'] }} <i class="fas fa-external-link-alt small"></i></a>
            @else
                <span class="text-ops-muted">{{ $subjectLink['label'] }}</span>
            @endif
        </div>

        @include('taskops::work-items.partials.task-chat')

        @include('taskops::work-items.partials.checklist')

        @include('taskops::work-items.partials.activity-timeline')

    </div>
    <div class="col-lg-4">
        <div class="taskops-card p-3 mb-3">
            <div class="small text-ops-muted">Assignee</div>
            <div class="mb-2">{{ $workItem->assignee->name ?? 'Unassigned' }}</div>
            <div class="small text-ops-muted">Creator</div>
            <div class="mb-2">{{ $workItem->creator->name ?? '—' }}</div>
            <div class="small text-ops-muted">Due</div>
            <div>{{ $workItem->due_at?->format('Y-m-d H:i') ?? '—' }}</div>
        </div>

        @can('assign', $workItem)
        <div class="taskops-card p-3 mb-3">
            <h6>Assign</h6>
            <form method="post" action="{{ route('taskops.work-items.assign', $workItem) }}">
                @csrf
                <select name="assignee_id" class="form-control form-control-sm bg-dark text-light border-secondary mb-2">
                    <option value="">—</option>
                    @foreach(\App\Models\User::orderBy('name')->limit(500)->get() as $u)
                        <option value="{{ $u->id }}" @selected($workItem->assignee_id==$u->id)>{{ $u->name }}</option>
                    @endforeach
                </select>
                <label class="small text-ops-muted">Handoff note (optional)</label>
                <textarea name="handoff_note" class="form-control form-control-sm bg-dark text-light border-secondary mb-2" rows="2" maxlength="500" placeholder="Context for the next owner…">{{ old('handoff_note') }}</textarea>
                <button type="submit" class="btn btn-sm btn-outline-light btn-block">Save</button>
            </form>
        </div>
        @endcan

        @can('transition', $workItem)
        <div class="taskops-card p-3 mb-3">
            <h6>Change status</h6>
            <form method="post" action="{{ route('taskops.work-items.transition', $workItem) }}">
                @csrf
                <select name="status" class="form-control form-control-sm bg-dark text-light border-secondary mb-2">
                    @php
                        $allowed = \Modules\TaskOps\Services\TaskOpsService::allowedTransitions()[$workItem->status] ?? [];
                    @endphp
                    @foreach($allowed as $s)
                        <option value="{{ $s }}">{{ str_replace('_',' ', $s) }}</option>
                    @endforeach
                </select>
                <input type="text" name="note" class="form-control form-control-sm bg-dark text-light border-secondary mb-2" placeholder="Note (optional)">
                <button type="submit" class="btn btn-sm btn-outline-light btn-block">Apply</button>
            </form>
        </div>
        @endcan

        @can('review', $workItem)
        <div class="taskops-card p-3 mb-3">
            <h6>Manager review</h6>
            <form method="post" action="{{ route('taskops.work-items.reviews.store', $workItem) }}">
                @csrf
                <label class="small text-ops-muted">Score (1–5)</label>
                <input type="number" name="score" min="1" max="5" class="form-control form-control-sm bg-dark text-light border-secondary mb-2">
                <textarea name="comment" class="form-control form-control-sm bg-dark text-light border-secondary mb-2" rows="2" placeholder="Comment"></textarea>
                <button type="submit" class="btn btn-sm btn-outline-light btn-block">Submit review</button>
            </form>
            @foreach($workItem->reviews as $rev)
                <div class="small mt-2 text-ops-muted">{{ $rev->reviewer->name }} · {{ $rev->created_at->format('Y-m-d') }}</div>
                <div>Score: {{ $rev->score ?? '—' }}</div>
                <div>{{ $rev->comment }}</div>
            @endforeach
        </div>
        @endcan

        <div class="d-flex flex-column">
            @can('update', $workItem)
                <a href="{{ route('taskops.work-items.edit', $workItem) }}" class="btn btn-outline-light mb-2">Edit details</a>
            @endcan
            @can('delete', $workItem)
                <form method="post" action="{{ route('taskops.work-items.destroy', $workItem) }}" onsubmit="return confirm('Delete this work item?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-danger btn-sm btn-block">Delete</button>
                </form>
            @endcan
        </div>
    </div>
</div>
@endsection
