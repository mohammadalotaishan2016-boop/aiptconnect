@extends('poa::layouts.master')
@section('title', $note->title_en ?: 'Country Note')
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h2 class="mb-1">{{ $note->title_en ?: 'Country Note' }}</h2>
        <span class="badge bg-primary">{{ $note->country->country_name ?? '—' }}</span>
        <span class="badge bg-{{ $note->is_active ? 'success' : 'secondary' }}">{{ $note->is_active ? 'Active' : 'Inactive' }}</span>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('poa.admin.notes.edit', $note->id) }}" class="btn btn-light rounded-pill"><i class="bi bi-pencil"></i> Edit</a>
        <a href="{{ route('poa.admin.notes.index') }}" class="btn btn-outline-light rounded-pill">Back</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="poa-card p-4">
            <h6 class="mb-3">English</h6>
            <dl class="mb-0">
                <dt>Title</dt><dd>{{ $note->title_en ?: '—' }}</dd>
                <dt>Note</dt><dd class="poa-notes-body">{!! $note->renderedBody('body_en') !!}</dd>
            </dl>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="poa-card p-4">
            <h6 class="mb-3">Arabic</h6>
            <dl class="mb-0" dir="rtl">
                <dt>العنوان</dt><dd>{{ $note->title_ar ?: '—' }}</dd>
                <dt>الملاحظة</dt><dd class="poa-notes-body">{!! trim((string) $note->body_ar) !== '' ? $note->renderedBody('body_ar') : '—' !!}</dd>
            </dl>
        </div>
    </div>
    <div class="col-12">
        <div class="poa-card p-4">
            <dl class="row mb-0">
                <div class="col-md-4"><dt>Sort Order</dt><dd>{{ $note->sort_order }}</dd></div>
                <div class="col-md-4"><dt>Created</dt><dd>{{ $note->created_at?->format('M d, Y') }}</dd></div>
                <div class="col-md-4"><dt>Updated</dt><dd>{{ $note->updated_at?->format('M d, Y') }}</dd></div>
            </dl>
        </div>
    </div>
</div>
@endsection
