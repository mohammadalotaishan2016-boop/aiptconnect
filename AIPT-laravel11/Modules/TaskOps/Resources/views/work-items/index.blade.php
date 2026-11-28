@extends('taskops::layouts.master')

@section('title', 'All work items')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 font-weight-bold mb-0">All work items</h1>
        <p class="text-ops-muted small mb-0">Filter and triage the queue.</p>
    </div>
    @can('taskops-work-item-create')
        <a href="{{ route('taskops.work-items.create', request()->filled('domain') && request('domain') !== 'all' ? ['domain' => request('domain')] : []) }}" class="btn btn-sm btn-light font-weight-bold">+ New</a>
    @endcan
</div>
<form method="get" class="taskops-card p-3 mb-3">
    <div class="form-row align-items-end">
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Domain</label>
            <select name="domain" class="form-control form-control-sm bg-dark text-light border-secondary">
                <option value="all" @selected(request('domain','all')==='all' || request('domain')==='')>All</option>
                @foreach($workDomains ?? [] as $key => $label)
                    <option value="{{ $key }}" @selected(request('domain')===$key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Status</label>
            <select name="status" class="form-control form-control-sm bg-dark text-light border-secondary">
                <option value="">Any</option>
                @foreach(config('taskops.statuses', []) as $s)
                    <option value="{{ $s }}" @selected(request('status')==$s)>{{ str_replace('_',' ', $s) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Priority</label>
            <select name="priority" class="form-control form-control-sm bg-dark text-light border-secondary">
                <option value="">Any</option>
                @foreach(config('taskops.priorities', []) as $p)
                    <option value="{{ $p }}" @selected(request('priority')==$p)>{{ $p }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Unassigned</label>
            <div class="form-check mt-2">
                <input type="checkbox" name="unassigned" value="1" class="form-check-input" @checked(request('unassigned'))>
            </div>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Overdue</label>
            <div class="form-check mt-2">
                <input type="checkbox" name="overdue" value="1" class="form-check-input" @checked(request('overdue'))>
            </div>
        </div>
        <div class="col-md-2 mb-2">
            <label class="small text-ops-muted">Due today</label>
            <div class="form-check mt-2">
                <input type="checkbox" name="due_today" value="1" class="form-check-input" @checked(request('due_today'))>
            </div>
        </div>
        <div class="col-md-3 mb-2">
            <label class="small text-ops-muted">Search</label>
            <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm bg-dark text-light border-secondary" placeholder="Title / ref">
        </div>
        <div class="col-md-1 mb-2">
            <button type="submit" class="btn btn-sm btn-outline-light btn-block">Go</button>
        </div>
    </div>
</form>
<div class="card taskops-card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 text-light">
                <thead>
                    <tr class="text-ops-muted small">
                        <th class="pl-4">Ref</th>
                        <th>Domain</th>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Priority</th>
                        <th>Assignee</th>
                        <th>Due</th>
                        <th>SLA</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td class="pl-4"><a href="{{ route('taskops.work-items.show', $item) }}" class="text-ops-accent">{{ $item->reference }}</a></td>
                            <td class="small">@include('taskops::work-items.partials.domain-badges', ['workItem' => $item])</td>
                            <td>{{ \Illuminate\Support\Str::limit($item->title, 60) }}</td>
                            <td><span class="ops-status-{{ $item->status }}">{{ str_replace('_',' ', $item->status) }}</span></td>
                            <td><span class="taskops-pill ops-priority-{{ $item->priority }}">{{ $item->priority }}</span></td>
                            <td>{{ $item->assignee->name ?? '—' }}</td>
                            <td class="small">{{ $item->due_at?->format('Y-m-d') ?? '—' }}</td>
                            <td>@include('taskops::work-items.partials.sla-badge', ['workItem' => $item])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="p-3">{{ $items->links() }}</div>
    </div>
</div>
@endsection
