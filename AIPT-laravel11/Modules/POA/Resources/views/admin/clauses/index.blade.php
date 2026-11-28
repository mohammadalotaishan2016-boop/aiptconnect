@extends('poa::layouts.master')
@section('title', 'Clauses')
@section('content')

<div class="poa-hero d-flex justify-content-between align-items-center">
    <h2 class="mb-0"><i class="bi bi-journal-text"></i> POA Clauses</h2>
    @canany(['poa-clause-create', 'poa-admin-manage'])
    <a href="{{ route('poa.admin.clauses.create') }}" class="btn btn-light btn-sm">
        <i class="bi bi-plus-lg"></i> Add Clause
    </a>
    @endcanany
</div>

<div class="poa-card p-3 mb-3">
    <form method="GET" action="{{ route('poa.admin.clauses.index') }}" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Key or content...">
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Type</label>
            <select name="type_id" class="form-select form-select-sm select2" data-allow-clear="true">
                <option value="">All</option>
                @foreach($types ?? [] as $type)
                    <option value="{{ $type->id }}" @selected(request('type_id') == $type->id)>{{ $type->name_en }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small mb-1">Country</label>
            <select name="country_id" class="form-select form-select-sm select2" data-allow-clear="true">
                <option value="">All</option>
                @foreach($countries ?? [] as $country)
                    <option value="{{ $country->id }}" @selected(request('country_id') == $country->id)>{{ $country->country_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small mb-1">Status</label>
            <select name="is_active" class="form-select form-select-sm select2" data-allow-clear="true">
                <option value="">All</option>
                <option value="1" @selected(request('is_active') === '1')>Active</option>
                <option value="0" @selected(request('is_active') === '0')>Inactive</option>
            </select>
        </div>
        <div class="col-md-1">
            <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="bi bi-search"></i>
            </button>
        </div>
    </form>
</div>

@if(session('success'))
    <div class="alert alert-success py-2">{{ session('success') }}</div>
@endif

<div class="poa-card p-0">
    <table class="table mb-0 align-middle">
        <thead>
            <tr>
                <th>Key</th>
                <th>Type</th>
                <th>Country</th>
                <th>Preview (EN)</th>
                <th>Sort Order</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($clauses as $c)
            <tr>
                <td><code>{{ $c->clause_key }}</code></td>
                <td>{{ $c->type->name_en ?? 'All' }}</td>
                <td>{{ $c->country->country_name ?? 'All' }}</td>
                <td class="small">{{ Str::limit(strip_tags($c->content_en), 80) }}</td>
                <td><code>{{ $c->sort_order }}</code></td>


                <td>
                    <span class="badge {{ $c->is_active ? 'bg-success' : 'bg-secondary' }}">
                        {{ $c->is_active ? 'Active' : 'Inactive' }}
                    </span>
                </td>
                <td class="text-end">
                    <a href="{{ route('poa.admin.clauses.show', $c) }}" class="btn btn-sm btn-outline-secondary" title="View">
                        <i class="bi bi-eye"></i>
                    </a>
                    @canany(['poa-clause-edit', 'poa-admin-manage'])
                    <a href="{{ route('poa.admin.clauses.edit', $c) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <form action="{{ route('poa.admin.clauses.toggle-active', $c) }}" method="POST" class="d-inline">
                        @csrf @method('PATCH')
                        <button type="submit" class="btn btn-sm btn-outline-warning" title="Toggle status">
                            <i class="bi bi-toggle2-{{ $c->is_active ? 'on' : 'off' }}"></i>
                        </button>
                    </form>
                    @endcanany
                    @canany(['poa-clause-delete', 'poa-admin-manage'])
                    <form action="{{ route('poa.admin.clauses.destroy', $c) }}" method="POST" class="d-inline js-swal-delete" data-swal-text="Delete this clause?">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                    @endcanany
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6" class="text-center text-muted py-4">No clauses found.</td>
            </tr>
            @endforelse
        </tbody>
    </table>
    <div class="p-3">{{ $clauses->links() }}</div>
</div>
@endsection