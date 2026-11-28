@extends('poa::layouts.master')
@section('title', $draft->exists ? 'Edit Draft POA' : 'New Draft POA')
@section('styles')
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
@endsection
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center flex-wrap gap-2">
    <div>
        <h2 class="mb-0"><i class="bi bi-pencil-square"></i> {{ $draft->exists ? 'Edit Draft POA' : 'New Draft POA' }}</h2>
        <p class="mb-0 opacity-75">مسودة توكيل — edit the wording like Word, then choose the countries</p>
    </div>
    <a href="{{ route('poa.admin.drafts.index') }}" class="btn btn-light rounded-pill">Back</a>
</div>

<div class="poa-card p-4">
    <form method="POST" action="{{ $draft->exists ? route('poa.admin.drafts.update', $draft->id) : route('poa.admin.drafts.store') }}">
        @csrf
        @if($draft->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $draft->title) }}" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check form-switch mb-2">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ old('is_active', $draft->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Active</label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Countries <span class="text-danger">*</span></label>
                <select name="country_ids[]" class="form-select select2 @error('country_ids') is-invalid @enderror" multiple data-placeholder="Select countries" required>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}" @selected(in_array($country->id, old('country_ids', $selectedCountryIds)))>{{ $country->country_name }}</option>
                    @endforeach
                </select>
                <small class="text-muted">A country can belong to one draft. Saving moves it off any other draft.</small>
                @error('country_ids')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">English wording <span class="text-danger">*</span></label>
                <textarea name="body_en" id="body_en" class="form-control">{{ old('body_en', $draft->body_en) }}</textarea>
                @error('body_en')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Arabic wording</label>
                <textarea name="body_ar" id="body_ar" class="form-control">{{ old('body_ar', $draft->body_ar) }}</textarea>
            </div>
            <div class="col-12">
                <div class="alert alert-light border small mb-0">
                    Placeholders filled for the client:
                    <code>@{{applicant_name}}</code>
                    <code>@{{applicant_name_ar}}</code>
                    <code>@{{applicant_address}}</code>
                    <code>@{{applicant_address_ar}}</code>
                    <code>@{{country}}</code>
                    <code>@{{representative_name}}</code>
                    <code>@{{representative_title}}</code>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-poa rounded-pill px-4"><i class="bi bi-check-lg"></i> Save</button>
            <a href="{{ route('poa.admin.drafts.index') }}" class="btn btn-outline-secondary rounded-pill px-4 ms-2">Cancel</a>
        </div>
    </form>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.js"></script>
<script>
$(function () {
    var wordToolbar = [
        ['style', ['style']],
        ['font', ['bold', 'italic', 'underline', 'strikethrough', 'clear']],
        ['fontname', ['fontname']],
        ['fontsize', ['fontsize']],
        ['color', ['color']],
        ['para', ['ul', 'ol', 'paragraph']],
        ['height', ['height']],
        ['table', ['table']],
        ['insert', ['link', 'picture', 'hr']],
        ['view', ['fullscreen', 'codeview', 'help']]
    ];
    function editor(selector, dir) {
        $(selector).summernote({
            height: 360,
            toolbar: wordToolbar,
            fontNames: ['Times New Roman', 'Arial', 'Courier New', 'Georgia', 'Tahoma', 'Verdana'],
            fontSizes: ['8', '9', '10', '11', '12', '14', '16', '18', '24', '36'],
            placeholder: 'Edit like Word…',
            callbacks: {
                onInit: function () {
                    $(selector).next('.note-editor').find('.note-editable').attr('dir', dir).css({
                        'font-family': "'Times New Roman', Times, serif",
                        'font-size': '12pt',
                        'background': '#fff',
                        'text-align': dir === 'rtl' ? 'right' : 'left'
                    });
                }
            }
        });
    }
    editor('#body_en', 'ltr');
    editor('#body_ar', 'rtl');
});
</script>
@endsection
