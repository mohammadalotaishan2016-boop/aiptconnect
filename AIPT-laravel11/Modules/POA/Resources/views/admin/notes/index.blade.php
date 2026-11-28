@extends('poa::layouts.master')
@section('title', 'Country Notes')
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h2 class="mb-0"><i class="bi bi-sticky"></i> Country Notes</h2>
    @canany(['poa-note-create', 'poa-admin-manage'])
    <a href="{{ route('poa.admin.notes.create') }}" class="btn btn-light rounded-pill"><i class="bi bi-plus-lg"></i> New Note</a>
    @endcanany
</div>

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
                <a href="{{ route('poa.admin.notes.index') }}" class="btn btn-outline-secondary rounded-pill ms-1">Clear</a>
            @endif
        </div>
    </form>
</div>

<div class="poa-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Country</th>
                    <th>Title</th>
                    <th>Note</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($notes as $note)
                <tr>
                    <td>{{ $note->sort_order }}</td>
                    <td><strong>{{ $note->country->country_name ?? '—' }}</strong></td>
                    <td>{{ $note->title_en ?: '—' }}</td>
                    <td class="small">{{ \Illuminate\Support\Str::limit(trim(html_entity_decode(strip_tags($note->body_en))), 80) }}</td>
                    <td><span class="badge bg-{{ $note->is_active ? 'success' : 'secondary' }}">{{ $note->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-nowrap">
                        <a href="{{ route('poa.admin.notes.show', $note->id) }}" class="btn btn-sm btn-outline-primary rounded-pill">View</a>
                        @canany(['poa-note-edit', 'poa-admin-manage'])
                        <a href="{{ route('poa.admin.notes.edit', $note->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill">Edit</a>
                        @endcanany
                        @canany(['poa-note-delete', 'poa-admin-manage'])
                        <form action="{{ route('poa.admin.notes.destroy', $note->id) }}" method="POST" class="d-inline js-swal-delete" data-swal-text="Delete this note?">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Delete</button>
                        </form>
                        @endcanany
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4 text-muted">No notes yet. <a href="{{ route('poa.admin.notes.create') }}">Add one</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($notes->hasPages())<div class="p-3">{{ $notes->links() }}</div>@endif
</div>
@endsection
