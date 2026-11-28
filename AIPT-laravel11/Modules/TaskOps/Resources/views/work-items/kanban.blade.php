@extends('taskops::layouts.master')

@section('title', 'Board')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start mb-3">
    <div class="mb-2">
        <h1 class="h3 font-weight-bold mb-0">Board</h1>
        <p class="text-ops-muted small mb-0">Drag cards to change status. Filter by ERP work domain.</p>
    </div>
    <form method="get" action="{{ route('taskops.kanban') }}" class="taskops-card p-2 d-flex align-items-center">
        <label class="small text-ops-muted mb-0 mr-2">Domain</label>
        <select name="domain" class="form-control form-control-sm bg-dark text-light border-secondary" style="min-width: 200px;" onchange="this.form.submit()">
            <option value="all" @selected(($selectedDomain ?? 'all')==='all')>All</option>
            @foreach($workDomains ?? [] as $key => $label)
                <option value="{{ $key }}" @selected(($selectedDomain ?? '')===$key)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</div>
<div class="row flex-nowrap overflow-auto pb-3" id="kanban-root">
    @foreach($statuses as $status)
        @php
            $colItems = $columns[$status] ?? collect();
            $colCount = $colItems->count();
            $wipLimit = (int) ($kanbanWipSoftLimit ?? 25);
            $overWip = $colCount > $wipLimit;
        @endphp
        <div class="col-lg-2 col-md-4 col-sm-6 mb-3" style="min-width: 240px;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-ops-muted small font-weight-bold text-uppercase">{{ str_replace('_',' ', $status) }}</span>
                <span class="badge {{ $overWip ? 'badge-warning text-dark' : 'badge-secondary' }}" title="Soft WIP hint (not enforced)">{{ $colCount }}/{{ $wipLimit }}</span>
            </div>
            <div class="kanban-column" data-status="{{ $status }}">
                @foreach($colItems as $item)
                    @php
                        $ageDays = $item->updated_at ? (int) $item->updated_at->diffInDays(now(), true) : 0;
                        $ageClass = $ageDays >= 7 ? 'kanban-age-stale' : ($ageDays >= 3 ? 'kanban-age-warm' : 'kanban-age-fresh');
                    @endphp
                    <div class="card taskops-card kanban-card mb-2 {{ $ageClass }}" data-id="{{ $item->id }}">
                        <div class="card-body p-2">
                            <a href="{{ route('taskops.work-items.show', $item) }}" class="text-ops-accent small font-weight-bold">{{ $item->reference }}</a>
                            <div class="text-light small mt-1">{{ \Illuminate\Support\Str::limit($item->title, 80) }}</div>
                            <div class="mt-1 d-flex flex-wrap align-items-center">
                                @include('taskops::work-items.partials.domain-badges', ['workItem' => $item])
                                <span class="taskops-pill ops-priority-{{ $item->priority }} ml-1">{{ $item->priority }}</span>
                                <span class="ml-1">@include('taskops::work-items.partials.sla-badge', ['workItem' => $item, 'class' => 'small'])</span>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>
@endsection

@push('styles')
<style>
    .kanban-age-fresh { border-left-color: var(--ops-accent) !important; }
    .kanban-age-warm { border-left-color: var(--ops-warn) !important; }
    .kanban-age-stale { border-left-color: var(--ops-danger) !important; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.2/Sortable.min.js"></script>
<script>
(function() {
    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
    const cols = document.querySelectorAll('.kanban-column');
    cols.forEach(function(col) {
        new Sortable(col, {
            group: 'taskops',
            animation: 150,
            onAdd: function(evt) {
                if (evt.from === evt.to) return;
                const card = evt.item;
                const id = card.getAttribute('data-id');
                const newStatus = col.getAttribute('data-status');
                fetch('{{ url('/task-ops/work-items') }}/' + id + '/transition', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': token,
                        'Accept': 'application/json',
                    },
                    body: JSON.stringify({ status: newStatus })
                }).then(function(r) {
                    if (!r.ok) {
                        alert('Could not move card. Check permissions or allowed transitions.');
                        location.reload();
                    }
                }).catch(function() { location.reload(); });
            }
        });
    });
})();
</script>
@endpush
