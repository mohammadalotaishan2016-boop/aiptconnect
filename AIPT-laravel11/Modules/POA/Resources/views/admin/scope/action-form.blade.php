@extends('poa::layouts.master')
@section('title', $action->exists ? 'Edit Action' : 'Add Action')
@section('content')
@php $isNew = ! $action->exists; @endphp
<div class="poa-hero d-flex justify-content-between"><h2 class="mb-0">{{ $isNew ? 'Add Action' : 'Edit Action: '.$action->label_en }}</h2>
    <a href="{{ route('poa.admin.actions') }}" class="btn btn-light rounded-pill">Back</a></div>
<div class="poa-card p-4">
    <form method="POST" action="{{ $isNew ? route('poa.admin.actions.store') : route('poa.admin.actions.update', $action->id) }}">
        @csrf
        @unless($isNew) @method('PUT') @endunless
        <div class="row g-3">
            @if($isNew)
            <div class="col-md-4">
                <label class="form-label fw-semibold">Code</label>
                <input type="text" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code') }}" placeholder="registration">
                <div class="form-text">Leave blank to build it from the English label.</div>
                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-2">
                <label class="form-label fw-semibold">Order</label>
                <input type="number" name="sort_order" class="form-control" value="{{ old('sort_order', $action->sort_order) }}" min="0">
            </div>
            @endif
            <div class="col-md-6"><label class="form-label fw-semibold">English label</label>
                <input type="text" name="label_en" class="form-control @error('label_en') is-invalid @enderror" value="{{ old('label_en', $action->label_en) }}" required>
                @error('label_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6"><label class="form-label fw-semibold">Arabic label</label>
                <input type="text" name="label_ar" class="form-control" value="{{ old('label_ar', $action->label_ar) }}" dir="rtl"></div>
            <div class="col-12">
                <label class="form-label fw-semibold">Related Subject Matters <small class="text-muted">(many-to-many)</small></label>
                <div class="row g-2">
                    @foreach($subjects as $subject)
                    <div class="col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="subject_matter_ids[]" value="{{ $subject->id }}"
                                   id="sub_{{ $subject->id }}" {{ in_array($subject->id, old('subject_matter_ids', $selectedSubjectIds)) ? 'checked' : '' }}>
                            <label class="form-check-label" for="sub_{{ $subject->id }}">{{ $subject->label_en }}</label>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="col-12"><div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $action->is_active) ? 'checked' : '' }}>
                <label class="form-check-label" for="is_active">Active</label>
            </div></div>
        </div>
        <button type="submit" class="btn btn-poa rounded-pill mt-3">{{ $isNew ? 'Add action' : 'Save' }}</button>
    </form>
</div>
@endsection
