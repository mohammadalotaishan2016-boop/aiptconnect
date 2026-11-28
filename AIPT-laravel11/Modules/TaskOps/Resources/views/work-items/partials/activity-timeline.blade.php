@php
    use Modules\TaskOps\Support\TaskOpsActivityPresenter;
@endphp
<div class="taskops-card p-0 mb-3 overflow-hidden taskops-activity-card">
    <div class="px-3 py-3 border-bottom border-secondary">
        <h5 class="mb-0">Activity</h5>
        <p class="text-ops-muted small mb-0 mt-1">Who did what, with field-level detail when available.</p>
    </div>
    <div class="taskops-activity-timeline px-2 py-3">
        @forelse($workItem->activities as $act)
            @php
                $detailLines = TaskOpsActivityPresenter::detailLines($act, $activityAssigneeNames ?? collect());
            @endphp
            <div class="taskops-activity-row d-flex mb-4 pb-1">
                <div class="taskops-activity-gutter flex-shrink-0 text-center mr-3">
                    <span class="taskops-activity-icon-circle {{ TaskOpsActivityPresenter::accentClass($act->action) }}">
                        <i class="fas {{ TaskOpsActivityPresenter::icon($act->action) }}"></i>
                    </span>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex flex-wrap justify-content-between align-items-baseline mb-1">
                        <span class="font-weight-bold text-light">{{ TaskOpsActivityPresenter::actionTitle($act->action) }}</span>
                        <span class="small text-ops-muted text-nowrap ml-2" title="{{ $act->created_at->toIso8601String() }}">
                            {{ $act->created_at->format('Y-m-d H:i') }}
                            <span class="text-ops-muted">·</span>
                            {{ $act->created_at->diffForHumans() }}
                        </span>
                    </div>
                    <div class="small text-ops-muted mb-1">
                        <i class="fas fa-user me-1"></i>{{ $act->performer->name ?? 'System' }}
                    </div>
                    @if($act->description)
                        <div class="text-light mb-2">{{ $act->description }}</div>
                    @endif
                    @if(count($detailLines) > 0)
                        <dl class="taskops-activity-details row mb-0 small">
                            @foreach($detailLines as $row)
                                <dt class="col-sm-3 col-lg-2 text-ops-muted pr-2 mb-1">{{ $row['label'] }}</dt>
                                <dd class="col-sm-9 col-lg-10 mb-1 text-break">{{ $row['text'] }}</dd>
                            @endforeach
                        </dl>
                    @endif
                </div>
            </div>
        @empty
            <div class="px-3 py-4 text-center text-ops-muted small">No activity recorded yet.</div>
        @endforelse
    </div>
</div>

@push('styles')
<style>
    .taskops-activity-timeline { max-width: 100%; }
    .taskops-activity-icon-circle {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.25rem;
        height: 2.25rem;
        border-radius: 50%;
        font-size: 0.85rem;
    }
    .taskops-act-created { background: rgba(62, 224, 200, 0.15); color: var(--ops-accent); }
    .taskops-act-updated { background: rgba(139, 156, 179, 0.2); color: #c5d0e0; }
    .taskops-act-status { background: rgba(244, 162, 97, 0.2); color: #ffd6a5; }
    .taskops-act-assigned { background: rgba(100, 149, 237, 0.2); color: #b8d0ff; }
    .taskops-act-comment { background: rgba(62, 224, 200, 0.12); color: #9ee5d8; }
    .taskops-act-review { background: rgba(240, 200, 120, 0.15); color: #f5e0a8; }
    .taskops-act-default { background: rgba(255,255,255,0.06); color: var(--ops-muted); }
    .taskops-activity-details dt { font-weight: 500; }
    .taskops-activity-details dd { margin-bottom: 0.35rem; }
</style>
@endpush
