@extends('poa::layouts.master')

@section('title', 'POA Documents')

@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center">
    <h2 class="mb-0"><i class="bi bi-folder2-open"></i> POA Documents</h2>
    @can('poa-document-create')
    <a href="{{ route('poa.wizard.create') }}" class="btn btn-light rounded-pill"><i class="bi bi-plus"></i> New POA</a>
    @endcan
</div>

<div class="poa-card p-0 overflow-hidden">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Reference</th>
                    <th>Type</th>
                    <th>Applicant</th>
                    <th>Countries</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse($documents as $doc)
                <tr class="animate__animated animate__fadeIn">
                    <td><code>{{ $doc->reference }}</code></td>
                    <td><span class="badge bg-primary">{{ $doc->type->name_en ?? '-' }}</span></td>
                    <td>{{ Str::limit($doc->applicant_name, 30) }}</td>
                    <td>{{ $doc->countries->pluck('country_name')->take(2)->join(', ') }}{{ $doc->countries->count() > 2 ? '...' : '' }}</td>
                    <td>
                        @php $colors = ['draft'=>'secondary','generated'=>'info','signed'=>'success','cancelled'=>'danger']; @endphp
                        <span class="badge bg-{{ $colors[$doc->status] ?? 'secondary' }}">{{ ucfirst($doc->status) }}</span>
                    </td>
                    <td>{{ $doc->created_at->format('M d, Y') }}</td>
                    <td class="text-end text-nowrap">
                        @canany(['poa-document-view', 'poa-document-view-all'])
                        <a href="{{ route('poa.documents.show', $doc->reference) }}" class="btn btn-sm btn-outline-primary rounded-pill">View</a>
                        @endcanany
                        @can('delete', $doc)
                        <form action="{{ route('poa.documents.destroy', $doc->reference) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete {{ $doc->reference }}?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-pill">Delete</button>
                        </form>
                        @endcan
                    </td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-5 text-muted">No documents yet.@can('poa-document-create') <a href="{{ route('poa.wizard.create') }}">Create your first POA</a>@endcan</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($documents->hasPages())
    <div class="p-3">{{ $documents->links() }}</div>
    @endif
</div>
@endsection
