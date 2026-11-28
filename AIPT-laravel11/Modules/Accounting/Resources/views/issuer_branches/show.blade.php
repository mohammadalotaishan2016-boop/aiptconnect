@extends('accounting::layouts.app')

@section('title', 'Issuer Branch - ' . $issuer_branch->name)

@section('header-buttons')
    <div class="d-flex gap-2">
        <a href="{{ route('accounting.issuer_branches.edit', $issuer_branch) }}" class="btn btn-primary"><i class="fas fa-edit me-1"></i>Edit</a>
        <form action="{{ route('accounting.issuer_branches.destroy', $issuer_branch) }}" method="POST" onsubmit="return confirm('Delete this issuer branch?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger"><i class="fas fa-trash me-1"></i>Delete</button>
        </form>
    </div>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-header bg-light">
        <h5 class="mb-0"><i class="fas fa-building me-2"></i>{{ $issuer_branch->name }}</h5>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Name</dt>
            <dd class="col-sm-9">{{ $issuer_branch->name }}</dd>
            <dt class="col-sm-3">Code</dt>
            <dd class="col-sm-9">{{ $issuer_branch->code ?? '—' }}</dd>
            <dt class="col-sm-3">Description</dt>
            <dd class="col-sm-9">{{ $issuer_branch->description ?? '—' }}</dd>
            <dt class="col-sm-3">Invoices</dt>
            <dd class="col-sm-9"><span class="badge bg-secondary">{{ $issuer_branch->invoices_count }}</span></dd>
        </dl>
    </div>
</div>
@endsection
