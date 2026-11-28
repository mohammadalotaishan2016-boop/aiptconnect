@extends('accounting::layouts.app')

@section('title', 'Issuer Branches')

@section('header-buttons')
    <a href="{{ route('accounting.issuer_branches.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Issuer Branch
    </a>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0"><i class="fas fa-building me-2"></i>Issuer Branches</h5>
        <small class="text-muted">Branches used as issuer on invoices.</small>
    </div>
    <div class="card-body">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        @if($branches->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Description</th>
                            <th class="text-end">Invoices</th>
                            <th width="140">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($branches as $branch)
                            <tr>
                                <td><strong>{{ $branch->name }}</strong></td>
                                <td>{{ $branch->code ?? '—' }}</td>
                                <td>{{ Str::limit($branch->description, 40) ?: '—' }}</td>
                                <td class="text-end">
                                    <span class="badge bg-secondary">{{ $branch->invoices_count }}</span>
                                </td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('accounting.issuer_branches.show', $branch) }}" class="btn btn-outline-primary" title="View"><i class="fas fa-eye"></i></a>
                                        <a href="{{ route('accounting.issuer_branches.edit', $branch) }}" class="btn btn-outline-warning" title="Edit"><i class="fas fa-edit"></i></a>
                                        <form action="{{ route('accounting.issuer_branches.destroy', $branch) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this issuer branch? Invoices will keep the link until you change them.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-center mt-3">
                {{ $branches->links() }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-building fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No issuer branches yet</h5>
                <p class="text-muted">Create branches to assign as issuer on invoices.</p>
                <a href="{{ route('accounting.issuer_branches.create') }}" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add First Branch</a>
            </div>
        @endif
    </div>
</div>
@endsection
