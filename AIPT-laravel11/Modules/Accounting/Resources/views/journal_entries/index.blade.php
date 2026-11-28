@extends('accounting::layouts.app')
@section('title', 'Journal Entries')
@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="mb-0">Journal Entries</h1>
        <a href="{{ route('accounting.journal_entries.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-1"></i> New entry
        </a>
    </div>
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <select name="issuer_branch_id" class="form-select" onchange="this.form.submit()">
                <option value="">All branches</option>
                @foreach($branches as $b)
                    <option value="{{ $b->id }}" {{ request('issuer_branch_id') == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                @endforeach
            </select>
        </div>
    </form>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Reference</th>
                        <th>Description</th>
                        <th>Branch</th>
                        <th class="text-end">Lines</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>{{ $entry->entry_date?->format('Y-m-d') }}</td>
                            <td>{{ $entry->reference ?? '—' }}</td>
                            <td>{{ \Illuminate\Support\Str::limit($entry->description ?? '—', 60) }}</td>
                            <td>{{ $entry->issuerBranch?->name ?? '—' }}</td>
                            <td class="text-end">{{ $entry->lines->count() }}</td>
                            <td><span class="badge bg-success">{{ $entry->status }}</span></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No journal entries yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($entries->hasPages())
            <div class="card-body">{{ $entries->links() }}</div>
        @endif
    </div>
</div>
@endsection
