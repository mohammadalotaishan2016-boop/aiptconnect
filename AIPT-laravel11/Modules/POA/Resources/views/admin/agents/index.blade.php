@extends('poa::layouts.master')
@section('title', 'POA Agents')
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h2 class="mb-0"><i class="bi bi-people"></i> POA Agents</h2>
    @canany(['poa-agent-create', 'poa-admin-manage'])
    <a href="{{ route('poa.admin.agents.create') }}" class="btn btn-light rounded-pill"><i class="bi bi-plus-lg"></i> New Agent</a>
    @endcanany
</div>

<div class="poa-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Country</th>
                    <th>Address</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($agents as $agent)
                <tr>
                    <td>{{ $agent->sort_order }}</td>
                    <td>
                        <strong>{{ $agent->name_en }}</strong>
                        @if($agent->civil_record_no)<br><small class="text-muted">CR: {{ $agent->civil_record_no }}</small>@endif
                    </td>
                    <td>{{ $agent->company_type_en ?? '—' }}</td>
                    <td>{{ $agent->country->country_name ?? '—' }}</td>
                    <td class="small">{{ Str::limit($agent->address_en, 50) }}</td>
                    <td><span class="badge bg-{{ $agent->is_active ? 'success' : 'secondary' }}">{{ $agent->is_active ? 'Active' : 'Inactive' }}</span></td>
                    <td class="text-nowrap">
                        <a href="{{ route('poa.admin.agents.show', $agent->id) }}" class="btn btn-sm btn-outline-primary rounded-pill">View</a>
                        @canany(['poa-agent-edit', 'poa-admin-manage'])
                        <a href="{{ route('poa.admin.agents.edit', $agent->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill">Edit</a>
                        @endcanany
                        @canany(['poa-agent-delete', 'poa-admin-manage'])
                        <form action="{{ route('poa.admin.agents.destroy', $agent->id) }}" method="POST" class="d-inline js-swal-delete" data-swal-text="Delete this agent?">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Delete</button>
                        </form>
                        @endcanany
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">No agents yet. <a href="{{ route('poa.admin.agents.create') }}">Add one</a></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($agents->hasPages())<div class="p-3">{{ $agents->links() }}</div>@endif
</div>
@endsection
