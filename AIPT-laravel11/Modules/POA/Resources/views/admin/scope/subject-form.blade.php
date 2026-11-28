@extends('poa::layouts.master')
@section('title', 'Edit Subject Matter')
@section('content')
<div class="poa-hero d-flex justify-content-between"><h2 class="mb-0">Edit Subject: {{ $subject->label_en }}</h2>
    <a href="{{ route('poa.admin.subjects') }}" class="btn btn-light rounded-pill">Back</a></div>
<div class="poa-card p-4">
    <form method="POST" action="{{ route('poa.admin.subjects.update', $subject->id) }}">@csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-6"><label class="form-label fw-semibold">English label</label>
                <input type="text" name="label_en" class="form-control" value="{{ old('label_en', $subject->label_en) }}" required></div>
            <div class="col-md-6"><label class="form-label fw-semibold">Arabic label</label>
                <input type="text" name="label_ar" class="form-control" value="{{ old('label_ar', $subject->label_ar) }}" dir="rtl"></div>
            <div class="col-12">
                <label class="form-label fw-semibold">Related Actions <small class="text-muted">(many-to-many)</small></label>
                <div class="row g-2">
                    @foreach($actions as $action)
                    <div class="col-md-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="action_ids[]" value="{{ $action->id }}"
                                   id="act_{{ $action->id }}" {{ in_array($action->id, old('action_ids', $selectedActionIds)) ? 'checked' : '' }}>
                            <label class="form-check-label" for="act_{{ $action->id }}">{{ $action->label_en }}</label>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
            <div class="col-12"><div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $subject->is_active) ? 'checked' : '' }}>
                <label class="form-check-label" for="is_active">Active</label>
            </div></div>
        </div>
        <button type="submit" class="btn btn-poa rounded-pill mt-3">Save</button>
    </form>
</div>
@endsection
