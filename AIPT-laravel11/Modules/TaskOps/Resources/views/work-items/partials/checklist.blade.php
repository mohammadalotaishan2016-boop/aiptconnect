{{-- Expects $workItem with checklistItems loaded. --}}
@php
    $clItems = $workItem->checklistItems;
    $clTotal = $clItems->count();
    $clDone = $clItems->filter(fn ($c) => $c->done_at !== null)->count();
    $clPct = $clTotal > 0 ? (int) round(100 * $clDone / $clTotal) : 0;
@endphp
<div class="taskops-checklist-card taskops-card mb-3 overflow-hidden">
    <div class="d-flex flex-wrap justify-content-between align-items-center px-3 py-3 border-bottom border-secondary">
        <div class="d-flex align-items-center flex-wrap">
            <h5 class="mb-0 mr-2">Checklist</h5>
            @if($clTotal > 0)
                <span class="taskops-pill ops-checklist-count">{{ $clDone }} / {{ $clTotal }} done</span>
            @endif
        </div>
        @if($clTotal > 0)
            <span class="small text-ops-muted">{{ $clPct }}%</span>
        @endif
    </div>
    @if($clTotal > 0)
        <div class="px-3 pt-0 pb-2">
            <div class="progress taskops-checklist-progress">
                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $clPct }}%;" aria-valuenow="{{ $clPct }}" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
        </div>
    @endif

    @forelse($clItems as $c)
        <div class="taskops-checklist-row d-flex align-items-stretch border-bottom border-secondary @if($loop->last) border-bottom-0 @endif">
            <div class="taskops-checklist-num text-ops-muted small align-self-start pt-3 pl-3 pr-2 flex-shrink-0">
                {{ $loop->iteration }}.
            </div>
            <div class="flex-grow-1 min-w-0 py-2 pr-3">
                @can('toggleChecklist', $workItem)
                    <form method="post" action="{{ route('taskops.work-items.checklist.toggle', [$workItem, $c]) }}" class="mb-0">
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="taskops-checklist-toggle btn btn-link text-left text-light p-2 w-100 rounded-lg">
                            <span class="d-flex align-items-start">
                                <span class="taskops-checklist-icon flex-shrink-0 mr-2 mt-1">
                                    @if($c->done_at)
                                        <i class="fas fa-check-circle text-success"></i>
                                    @else
                                        <i class="far fa-circle text-ops-muted"></i>
                                    @endif
                                </span>
                                <span class="taskops-checklist-label @if($c->done_at) text-ops-muted taskops-checklist-done @endif">{{ $c->label }}</span>
                            </span>
                        </button>
                    </form>
                @else
                    <div class="p-2 d-flex align-items-start">
                        <span class="mr-2 mt-1">
                            @if($c->done_at)
                                <i class="fas fa-check-circle text-success"></i>
                            @else
                                <i class="far fa-circle text-ops-muted"></i>
                            @endif
                        </span>
                        <span class="@if($c->done_at) text-ops-muted taskops-checklist-done @endif">{{ $c->label }}</span>
                    </div>
                @endcan
            </div>
        </div>
    @empty
        <div class="px-3 py-4 text-center text-ops-muted small">No checklist lines yet.</div>
    @endforelse
</div>

@push('styles')
<style>
    .taskops-checklist-progress { height: 6px; background: rgba(255,255,255,0.08); border-radius: 4px; }
    .taskops-checklist-card .ops-checklist-count { font-size: 0.7rem; background: rgba(62, 224, 200, 0.12); color: var(--ops-accent); }
    .taskops-checklist-row { transition: background 0.15s ease; }
    .taskops-checklist-row:hover { background: rgba(255,255,255,0.03); }
    .taskops-checklist-toggle { text-decoration: none !important; border: none; box-shadow: none; }
    .taskops-checklist-toggle:hover { background: rgba(62, 224, 200, 0.06) !important; color: var(--ops-text) !important; }
    .taskops-checklist-toggle:focus { outline: none; box-shadow: 0 0 0 2px rgba(62, 224, 200, 0.25); }
    .taskops-checklist-label { word-break: break-word; line-height: 1.45; }
    .taskops-checklist-toggle .taskops-checklist-label { cursor: pointer; }
    .taskops-checklist-done { text-decoration: line-through; opacity: 0.88; }
</style>
@endpush
