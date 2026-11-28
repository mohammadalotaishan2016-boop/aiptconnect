@extends('poa::layouts.master')
@section('title', $note->exists ? 'Edit Note' : 'New Note')
@section('content')
<div class="poa-hero d-flex justify-content-between align-items-center">
    <h2 class="mb-0"><i class="bi bi-sticky"></i> {{ $note->exists ? 'Edit Note' : 'New Note' }}</h2>
    <a href="{{ route('poa.admin.notes.index') }}" class="btn btn-light rounded-pill">Back to list</a>
</div>

<div class="poa-card p-4">
    <form method="POST" action="{{ $note->exists ? route('poa.admin.notes.update', $note->id) : route('poa.admin.notes.store') }}">
        @csrf
        @if($note->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Country <span class="text-danger">*</span></label>
                <select name="country_id" class="form-select select2 @error('country_id') is-invalid @enderror" data-placeholder="Select a country" required>
                    <option value="">Select a country</option>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}" @selected(old('country_id', $note->country_id) == $country->id)>
                            {{ $country->country_name }}
                        </option>
                    @endforeach
                </select>
                @error('country_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Sort Order</label>
                <input type="number" name="sort_order" class="form-control" min="0"
                       value="{{ old('sort_order', $note->sort_order ?? 0) }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Title (English)</label>
                <input type="text" name="title_en" class="form-control @error('title_en') is-invalid @enderror"
                       value="{{ old('title_en', $note->title_en) }}">
                @error('title_en')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Title (Arabic)</label>
                <input type="text" name="title_ar" class="form-control" dir="rtl"
                       value="{{ old('title_ar', $note->title_ar) }}">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Note (English) <span class="text-danger">*</span></label>
                <textarea name="body_en" id="body_en" class="form-control poa-word-editor @error('body_en') is-invalid @enderror">{{ old('body_en', $note->body_en) }}</textarea>
                @error('body_en')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Note (Arabic)</label>
                <textarea name="body_ar" id="body_ar" class="form-control poa-word-editor" dir="rtl">{{ old('body_ar', $note->body_ar) }}</textarea>
            </div>
            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                           {{ old('is_active', $note->is_active ?? true) ? 'checked' : '' }}>
                    <label class="form-check-label" for="is_active">Active (printed when this country is selected)</label>
                </div>
            </div>
        </div>

        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-poa rounded-pill px-4"><i class="bi bi-check-lg"></i> Save Note</button>
            <a href="{{ route('poa.admin.notes.index') }}" class="btn btn-outline-secondary rounded-pill px-4 ms-2">Cancel</a>
        </div>
    </form>
</div>
@endsection

@section('styles')
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.20/dist/summernote-lite.min.css" rel="stylesheet">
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
    var wordOptions = {
        height: 360,
        toolbar: wordToolbar,
        fontNames: ['Times New Roman', 'Arial', 'Courier New', 'Georgia', 'Tahoma', 'Verdana'],
        fontSizes: ['8', '9', '10', '11', '12', '14', '16', '18', '24', '36'],
        placeholder: 'Edit the note like Word…'
    };

    $('#body_en').summernote($.extend({}, wordOptions, {
        callbacks: {
            onInit: function () {
                $('#body_en').next('.note-editor').find('.note-editable').css({
                    'font-family': "'Times New Roman', Times, serif",
                    'font-size': '12pt',
                    'background': '#fff'
                });
            }
        }
    }));

    $('#body_ar').summernote($.extend({}, wordOptions, {
        callbacks: {
            onInit: function () {
                $('#body_ar').next('.note-editor').find('.note-editable').attr('dir', 'rtl').css({
                    'font-family': "'Times New Roman', Times, serif",
                    'font-size': '12pt',
                    'background': '#fff',
                    'text-align': 'right'
                });
            }
        }
    }));

    $('#body_en').closest('form').on('submit', function (event) {
        var html = $('#body_en').summernote('code');
        var text = $('<div>').html(html).text().replace(/\u00a0/g, '').trim();
        if (!text) {
            event.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Note is required',
                text: 'Write the English note before saving.',
                confirmButtonColor: '#667eea'
            });
        }
    });
});
</script>
@endsection
