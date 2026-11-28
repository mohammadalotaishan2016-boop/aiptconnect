@extends('poa::layouts.master')
@section('title', 'Draft POA')
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h2 class="mb-0"><i class="bi bi-file-earmark-richtext"></i> Draft POA</h2>
        <p class="mb-0 opacity-75">مسودة توكيل — Word wording for each country</p>
    </div>
    @canany(['poa-template-create', 'poa-admin-manage'])
    <a href="{{ route('poa.admin.drafts.create') }}" class="btn btn-light rounded-pill"><i class="bi bi-plus-lg"></i> New draft</a>
    @endcanany
</div>

@if(session('success'))
<div class="alert alert-success">{{ session('success') }}</div>
@endif

<div class="poa-card p-3 mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-4">
            <label class="form-label fw-semibold mb-1">Country</label>
            <select name="country_id" class="form-select select2" data-placeholder="All countries" data-allow-clear="true">
                <option value="">All countries</option>
                @foreach($countries as $country)
                    <option value="{{ $country->id }}" @selected((string) $countryId === (string) $country->id)>{{ $country->country_name }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <button type="submit" class="btn btn-poa rounded-pill">Filter</button>
            @if($countryId)
                <a href="{{ route('poa.admin.drafts.index') }}" class="btn btn-outline-secondary rounded-pill ms-1">Clear</a>
            @endif
        </div>
    </form>
</div>

<div class="poa-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Countries</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($drafts as $draft)
                <tr>
                    <td>
                        <a href="{{ route('poa.admin.drafts.show', $draft->id) }}" class="fw-semibold text-decoration-none">{{ $draft->title }}</a>
                    </td>
                    <td>{{ $draft->countries->pluck('country_name')->implode(', ') ?: '—' }}</td>
                    <td>{{ $draft->is_active ? 'Active' : 'Inactive' }}</td>
                    <td class="text-end text-nowrap">
                        @canany(['poa-template-edit', 'poa-admin-manage'])
                        <a href="{{ route('poa.admin.drafts.edit', $draft->id) }}" class="btn btn-sm btn-outline-primary rounded-pill">Edit like Word</a>
                        @endcanany
                        @canany(['poa-template-delete', 'poa-admin-manage'])
                        <form action="{{ route('poa.admin.drafts.destroy', $draft->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this draft?')">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger rounded-pill">Delete</button>
                        </form>
                        @endcanany
                    </td>
                </tr>
                @empty
                <tr><td colspan="4" class="text-center text-muted py-4">No draft POA wording yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $drafts->links() }}</div>
@endsection
