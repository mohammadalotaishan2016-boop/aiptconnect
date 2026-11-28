@extends('taskops::layouts.master')

@section('title', 'My work')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start mb-4">
    <div class="mb-2">
        <h1 class="h3 font-weight-bold">My work</h1>
        <p class="text-ops-muted mb-0">Items assigned to you (open).</p>
    </div>
    <form method="get" action="{{ route('taskops.my-work') }}" class="taskops-card p-2 d-flex align-items-center">
        <label class="small text-ops-muted mb-0 mr-2">Domain</label>
        <select name="domain" class="form-control form-control-sm bg-dark text-light border-secondary" style="min-width: 200px;" onchange="this.form.submit()">
            <option value="all" @selected(request('domain','all')==='all' || request('domain')==='')>All</option>
            @foreach($workDomains ?? [] as $key => $label)
                <option value="{{ $key }}" @selected(request('domain')===$key)>{{ $label }}</option>
            @endforeach
        </select>
    </form>
</div>
<div class="row">
    @forelse($items as $item)
        <div class="col-lg-6 mb-3">
            <div class="card taskops-card kanban-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start flex-wrap">
                        <a href="{{ route('taskops.work-items.show', $item) }}" class="text-ops-accent font-weight-bold">{{ $item->reference }}</a>
                        <div class="d-flex align-items-center flex-wrap">
                            @include('taskops::work-items.partials.sla-badge', ['workItem' => $item, 'class' => 'mr-1'])
                            <span class="taskops-pill ops-priority-{{ $item->priority }}">{{ $item->priority }}</span>
                        </div>
                    </div>
                    <h5 class="mt-2 mb-1">{{ $item->title }}</h5>
                    <div class="small text-ops-muted">
                        @include('taskops::work-items.partials.domain-badges', ['workItem' => $item])
                        · {{ str_replace('_',' ', $item->status) }}
                        @if($item->due_at)
                            · Due {{ $item->due_at->format('M j') }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12"><p class="text-ops-muted">No open assignments. You’re all caught up.</p></div>
    @endforelse
</div>
<div class="mt-2">{{ $items->links() }}</div>
@endsection
