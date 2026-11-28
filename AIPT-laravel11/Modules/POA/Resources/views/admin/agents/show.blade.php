@extends('poa::layouts.master')
@section('title', $agent->name_en)
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h2 class="mb-1">{{ $agent->name_en }}</h2>
        @if($agent->company_type_en)<span class="badge bg-secondary">{{ $agent->company_type_en }}</span>@endif
        <span class="badge bg-{{ $agent->is_active ? 'success' : 'secondary' }}">{{ $agent->is_active ? 'Active' : 'Inactive' }}</span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('poa.admin.agents.edit', $agent->id) }}" class="btn btn-light rounded-pill"><i class="bi bi-pencil"></i> Edit</a>
        <a href="{{ route('poa.admin.agents.index') }}" class="btn btn-outline-light rounded-pill">Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="poa-card p-4">
            <h6 class="mb-3">English</h6>
            <dl class="mb-0">
                <dt>Name</dt><dd>{{ $agent->name_en }}</dd>
                <dt>Company Type</dt><dd>{{ $agent->company_type_en ?? '—' }}</dd>
                <dt>Address</dt><dd>{{ $agent->address_en }}</dd>
                @if($agent->civil_record_no)<dt>Civil Record</dt><dd>{{ $agent->civil_record_no }}</dd>@endif
            </dl>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="poa-card p-4">
            <h6 class="mb-3">Arabic</h6>
            <dl class="mb-0" dir="rtl">
                <dt>الاسم</dt><dd>{{ $agent->name_ar ?? '—' }}</dd>
                <dt>نوع الشركة</dt><dd>{{ $agent->company_type_ar ?? '—' }}</dd>
                <dt>العنوان</dt><dd>{{ $agent->address_ar ?? '—' }}</dd>
            </dl>
        </div>
    </div>
    <div class="col-12">
        <div class="poa-card p-4">
            <dl class="row mb-0">
                <div class="col-md-3"><dt>Country</dt><dd>{{ $agent->country->country_name ?? '—' }}</dd></div>
                <div class="col-md-3"><dt>Sort Order</dt><dd>{{ $agent->sort_order }}</dd></div>
                <div class="col-md-3"><dt>Created</dt><dd>{{ $agent->created_at?->format('M d, Y') }}</dd></div>
                <div class="col-md-3"><dt>Updated</dt><dd>{{ $agent->updated_at?->format('M d, Y') }}</dd></div>
            </dl>
        </div>
    </div>
</div>
@endsection
