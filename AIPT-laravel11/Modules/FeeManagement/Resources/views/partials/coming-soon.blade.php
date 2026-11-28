@extends('feemanagement::layouts.master')

@section('title', $title ?? 'Coming Soon')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1">{{ $title ?? 'Coming Soon' }}</h2>
            <p class="text-muted mb-0">This feature is under development</p>
        </div>
        <div>
            <a href="{{ $backRoute ?? route('feemanagement.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back
            </a>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-body text-center py-5">
        <i class="bi bi-hammer" style="font-size: 4rem; opacity: 0.3;"></i>
        <h4 class="mt-3">Feature Under Construction</h4>
        <p class="text-muted">This page is currently being developed. Please use the list view for now.</p>
        <a href="{{ $backRoute ?? route('feemanagement.index') }}" class="btn btn-primary mt-3">
            <i class="bi bi-arrow-left"></i> Go Back
        </a>
    </div>
</div>
@endsection
