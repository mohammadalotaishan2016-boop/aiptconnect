@extends('poa::layouts.master')
@section('title', 'Actions')
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h2 class="mb-0"><i class="bi bi-list-check"></i> POA Actions</h2>
    @canany(['poa-action-create', 'poa-admin-manage'])
    <a href="{{ route('poa.admin.actions.create') }}" class="btn btn-light rounded-pill"><i class="bi bi-plus-lg"></i> Add action</a>
    @endcanany
</div>
<div class="poa-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>English</th>
                    <th>Arabic</th>
                    <th>Subject Matters</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($actions as $a)
                <tr>
                    <td><code>{{ $a->code }}</code></td>
                    <td>{{ $a->label_en }}</td>
                    <td>{{ $a->label_ar }}</td>
                    <td><span class="badge bg-info">{{ $a->subject_matters_count }} linked</span></td>
                    <td><span class="badge bg-{{ $a->is_active ? 'success' : 'secondary' }}">{{ $a->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-end text-nowrap">
                        @canany(['poa-action-edit', 'poa-admin-manage'])
                        <a href="{{ route('poa.admin.actions.edit', $a->id) }}" class="btn btn-sm btn-outline-primary rounded-pill">Edit links</a>
                        @endcanany
                        @canany(['poa-action-delete', 'poa-admin-manage'])
                        <form action="{{ route('poa.admin.actions.destroy', $a->id) }}" method="POST" class="d-inline js-swal-delete" data-swal-text="Delete {{ $a->label_en }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Delete</button>
                        </form>
                        @endcanany
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="text-center py-4 text-muted">No actions yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $actions->links() }}</div>
</div>
@endsection
