@extends('poa::layouts.master')
@section('title', 'POA Templates')
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h2 class="mb-0"><i class="bi bi-file-code"></i> POA Templates</h2>
    @canany(['poa-template-create', 'poa-admin-manage'])
    <a href="{{ route('poa.admin.templates.create') }}" class="btn btn-light rounded-pill"><i class="bi bi-plus-lg"></i> New Template</a>
    @endcanany
</div>

<div class="poa-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Country</th>
                    <th>Layout</th>
                    <th>Clauses</th>
                    <th>Default</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($templates as $t)
                <tr>
                    <td><strong>{{ $t->template_name }}</strong></td>
                    <td><span class="badge bg-primary">{{ $t->type->name_en ?? '—' }}</span></td>
                    <td>{{ $t->country->country_name ?? 'All countries' }}</td>
                    <td><code>{{ $t->layout }}</code></td>
                    <td>{{ $t->clauses_count }}</td>
                    <td>@if($t->is_default)<span class="badge bg-success">Default</span>@else—@endif</td>
                    <td><span class="badge bg-{{ $t->is_active ? 'success' : 'secondary' }}">{{ $t->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-nowrap">
                        @can('poa-document-create')
                        <a href="{{ route('poa.wizard.create', ['type_id' => $t->type_id, 'template_id' => $t->id, 'country_id' => $t->country_id]) }}"
                           class="btn btn-sm btn-poa-accent rounded-pill" title="Use in wizard">
                            <i class="bi bi-magic"></i> Use
                        </a>
                        @endcan
                        <a href="{{ route('poa.admin.templates.show', $t->id) }}" class="btn btn-sm btn-outline-primary rounded-pill">View</a>
                        @canany(['poa-template-edit', 'poa-admin-manage'])
                        <a href="{{ route('poa.admin.templates.edit', $t->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill">Edit</a>
                        @endcanany
                        @canany(['poa-template-delete', 'poa-admin-manage'])
                        <form action="{{ route('poa.admin.templates.destroy', $t->id) }}" method="POST" class="d-inline js-swal-delete" data-swal-text="Delete this template?">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Delete</button>
                        </form>
                        @endcanany
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">No templates yet. <a href="{{ route('poa.admin.templates.create') }}">Create one</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($templates->hasPages())<div class="p-3">{{ $templates->links() }}</div>@endif
</div>
@endsection
