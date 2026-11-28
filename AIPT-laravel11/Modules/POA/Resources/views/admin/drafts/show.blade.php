@extends('poa::layouts.master')
@section('title', $draft->title)
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h2 class="mb-0">{{ $draft->title }}</h2>
        <p class="mb-0 opacity-75">{{ $draft->countries->pluck('country_name')->implode(', ') }}</p>
    </div>
    <div class="d-flex gap-2">
        @canany(['poa-template-edit', 'poa-admin-manage'])
        <a href="{{ route('poa.admin.drafts.edit', $draft->id) }}" class="btn btn-light rounded-pill"><i class="bi bi-pencil-square"></i> Edit like Word</a>
        @endcanany
        <a href="{{ route('poa.admin.drafts.index') }}" class="btn btn-outline-light rounded-pill">Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="poa-card p-4">
            <h6>English</h6>
            <div class="border rounded p-3 bg-white" style="font-family:'Times New Roman',Times,serif;font-size:12pt">{!! $draft->body_en !!}</div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="poa-card p-4">
            <h6>العربية</h6>
            <div class="border rounded p-3 bg-white" dir="rtl" style="font-family:'Times New Roman',Times,serif;font-size:12pt;text-align:right">{!! $draft->body_ar !!}</div>
        </div>
    </div>
</div>
@endsection
