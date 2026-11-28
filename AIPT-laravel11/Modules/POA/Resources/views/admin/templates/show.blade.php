@extends('poa::layouts.master')
@section('title', $template->template_name)
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h2 class="mb-1">{{ $template->template_name }}</h2>
        <span class="badge bg-primary">{{ $template->type->name_en ?? '—' }}</span>
        @if($template->is_default)<span class="badge bg-success">Default</span>@endif
        <span class="badge bg-{{ $template->is_active ? 'success' : 'secondary' }}">{{ $template->is_active ? 'Active' : 'Inactive' }}</span>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('poa.wizard.create', ['type_id' => $template->type_id, 'template_id' => $template->id, 'country_id' => $template->country_id]) }}"
           class="btn btn-poa-accent rounded-pill"><i class="bi bi-magic"></i> Use Template</a>
        <a href="{{ route('poa.admin.templates.edit', $template->id) }}" class="btn btn-light rounded-pill"><i class="bi bi-pencil"></i> Edit</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="poa-card p-4">
            <h6>Details</h6>
            <dl class="small mb-0">
                <dt>Country</dt><dd>{{ $template->country->country_name ?? 'All countries' }}</dd>
                <dt>Layout</dt><dd><code>{{ $template->layout }}</code></dd>
                <dt>Header EN</dt><dd>{{ $template->header_en ?? '—' }}</dd>
                <dt>Header AR</dt><dd dir="rtl">{{ $template->header_ar ?? '—' }}</dd>
                <dt>Description</dt><dd>{{ $template->description ?? '—' }}</dd>
                <dt>Created by</dt><dd>{{ $template->creator->name ?? '—' }}</dd>
                <dt>Created</dt><dd>{{ $template->created_at?->format('M d, Y H:i') }}</dd>
            </dl>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="poa-card p-4">
            <h6 class="mb-3">Linked Clauses ({{ $template->clauses->count() }})</h6>
            @forelse($template->clauses as $i => $clause)
            <div class="border rounded p-3 mb-2">
                <div class="d-flex justify-content-between mb-1">
                    <strong><span class="badge bg-secondary me-1">{{ $i + 1 }}</span> {{ $clause->clause_key }}</strong>
                </div>
                <p class="small mb-0 text-muted">{{ Str::limit($clause->content_en, 200) }}</p>
            </div>
            @empty
            <p class="text-muted">No clauses linked.</p>
            @endforelse
        </div>
        <div class="poa-card p-4 mt-4">
            <h6 class="mb-2">Default Actions ({{ $template->actions->count() }})</h6>
            <p class="small text-muted mb-2">{{ $template->actions->pluck('label_en')->join(', ') ?: 'None' }}</p>
            <h6 class="mb-2">Default Subject Matters ({{ $template->subjectMatters->count() }})</h6>
            <p class="small text-muted mb-0">{{ $template->subjectMatters->pluck('label_en')->join(', ') ?: 'None' }}</p>
        </div>
    </div>
</div>
@endsection
