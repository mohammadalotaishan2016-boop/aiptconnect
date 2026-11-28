@extends('poa::layouts.master')
@section('title', $template->exists ? 'Edit Template' : 'New Template')
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center">
    <h2 class="mb-0"><i class="bi bi-file-earmark-plus"></i> {{ $template->exists ? 'Edit Template' : 'New Template' }}</h2>
    <a href="{{ route('poa.admin.templates.index') }}" class="btn btn-light rounded-pill">Back to list</a>
</div>

<div class="poa-card p-4">
    <form method="POST" action="{{ $template->exists ? route('poa.admin.templates.update', $template->id) : route('poa.admin.templates.store') }}">
        @csrf
        @if($template->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Template Name <span class="text-danger">*</span></label>
                <input type="text" name="template_name" class="form-control @error('template_name') is-invalid @enderror"
                       value="{{ old('template_name', $template->template_name) }}" required>
                @error('template_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">POA Type <span class="text-danger">*</span></label>
                <select name="type_id" class="form-select select2 @error('type_id') is-invalid @enderror" data-placeholder="Select a type" required>
                    @foreach($types as $type)
                        <option value="{{ $type->id }}" {{ old('type_id', $template->type_id) == $type->id ? 'selected' : '' }}>{{ $type->name_en }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Country</label>
                <select name="country_id" class="form-select select2" data-placeholder="All countries" data-allow-clear="true">
                    <option value="">All countries</option>
                    @foreach($countries as $c)
                        <option value="{{ $c->id }}" {{ old('country_id', $template->country_id) == $c->id ? 'selected' : '' }}>{{ $c->country_name }}</option>
                    @endforeach
                </select>
                <small class="text-muted">Leave empty for a generic template, or pick a country for legalized POAs</small>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Layout <span class="text-danger">*</span></label>
                <select name="layout" class="form-select select2" data-placeholder="Select a layout" required>
                    <option value="single_column" {{ old('layout', $template->layout) === 'single_column' ? 'selected' : '' }}>Single column (English)</option>
                    <option value="bilingual_table" {{ old('layout', $template->layout) === 'bilingual_table' ? 'selected' : '' }}>Bilingual table (EN | AR)</option>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Header (English)</label>
                <input type="text" name="header_en" class="form-control" value="{{ old('header_en', $template->header_en ?? 'Power of Attorney (POA)') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Header (Arabic)</label>
                <input type="text" name="header_ar" class="form-control" value="{{ old('header_ar', $template->header_ar) }}" dir="rtl">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Description</label>
                <textarea name="description" class="form-control" rows="2">{{ old('description', $template->description) }}</textarea>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Clauses <small class="text-muted">(order matters)</small></label>
                <div class="border rounded p-3" style="max-height:320px;overflow-y:auto">
                    @foreach($clauses as $clause)
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="clause_ids[]" value="{{ $clause->id }}"
                               id="clause_{{ $clause->id }}"
                               {{ in_array($clause->id, old('clause_ids', $selectedClauseIds)) ? 'checked' : '' }}>
                        <label class="form-check-label" for="clause_{{ $clause->id }}">
                            <code>{{ $clause->clause_key }}</code> — {{ Str::limit(strip_tags($clause->content_en), 70) }}
                        </label>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Default Actions <small class="text-muted">(many-to-many)</small></label>
                <div class="border rounded p-3" style="max-height:200px;overflow-y:auto">
                    @foreach($allActions as $action)
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" name="action_ids[]" value="{{ $action->id }}"
                               id="tpl_act_{{ $action->id }}" {{ in_array($action->id, old('action_ids', $selectedActionIds ?? [])) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="tpl_act_{{ $action->id }}">{{ $action->label_en }}</label>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Default Subject Matters <small class="text-muted">(many-to-many)</small></label>
                <div class="border rounded p-3" style="max-height:200px;overflow-y:auto">
                    @foreach($allSubjects as $subject)
                    <div class="form-check mb-1">
                        <input class="form-check-input" type="checkbox" name="subject_ids[]" value="{{ $subject->id }}"
                               id="tpl_sub_{{ $subject->id }}" {{ in_array($subject->id, old('subject_ids', $selectedSubjectIds ?? [])) ? 'checked' : '' }}>
                        <label class="form-check-label small" for="tpl_sub_{{ $subject->id }}">{{ $subject->label_en }}</label>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                           {{ old('is_active', $template->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="is_default"
                           {{ old('is_default', $template->is_default) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_default">Default for type/country</label>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="requires_signature" value="1" id="requires_signature"
                           {{ old('requires_signature', $template->requires_signature) ? 'checked' : '' }}>
                    <label class="form-check-label" for="requires_signature">Requires signature</label>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-poa rounded-pill px-4"><i class="bi bi-check-lg"></i> Save Template</button>
            <a href="{{ route('poa.admin.templates.index') }}" class="btn btn-outline-secondary rounded-pill px-4 ms-2">Cancel</a>
        </div>
    </form>
</div>
@endsection
