@extends('poa::layouts.master')
@section('title', 'POA by country')
@section('content')
<div class="poa-hero">
    <h2 class="mb-1"><i class="bi bi-globe2"></i> POA by country</h2>
    <p class="mb-0 opacity-75">Choose the client and the countries. Each country follows the POA type set for it.</p>
</div>

<div class="poa-card p-4">
    <form method="POST" action="{{ route('poa.batches.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Source</label>
                <select name="source_module" id="sourceModule" class="form-select" required>
                    @foreach($modules as $mod)
                        <option value="{{ $mod['code'] }}" @selected(old('source_module') === $mod['code'])>{{ $mod['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Find client</label>
                <input type="search" id="applicantSearch" class="form-control" placeholder="Search an existing applicant">
                <input type="hidden" name="applicant_id" id="applicantId" value="{{ old('applicant_id') }}">
                <div id="applicantResults" class="list-group mt-1"></div>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Client name (EN) <span class="text-danger">*</span></label>
                <input type="text" name="applicant_name" id="applicantName" class="form-control @error('applicant_name') is-invalid @enderror" value="{{ old('applicant_name') }}" required>
                @error('applicant_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">اسم العميل</label>
                <input type="text" name="applicant_name_ar" id="applicantNameAr" class="form-control" dir="rtl" value="{{ old('applicant_name_ar') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Address (EN) <span class="text-danger">*</span></label>
                <textarea name="applicant_address" id="applicantAddress" class="form-control @error('applicant_address') is-invalid @enderror" rows="2" required>{{ old('applicant_address') }}</textarea>
                @error('applicant_address')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">العنوان</label>
                <textarea name="applicant_address_ar" id="applicantAddressAr" class="form-control" dir="rtl" rows="2">{{ old('applicant_address_ar') }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Legal representative</label>
                <input type="text" name="representative_name" class="form-control" value="{{ old('representative_name') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Position</label>
                <input type="text" name="representative_title" class="form-control" value="{{ old('representative_title') }}">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Countries <span class="text-danger">*</span></label>
                <select name="country_ids[]" class="form-select select2 @error('country_ids') is-invalid @enderror" multiple data-placeholder="Select one or more countries" required>
                    @foreach($countries as $country)
                        <option value="{{ $country->id }}" @selected(in_array($country->id, old('country_ids', [])))>{{ $country->country_name }}</option>
                    @endforeach
                </select>
                @error('country_ids')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="mt-4">
            <button type="submit" class="btn btn-poa rounded-pill px-4">Build the set</button>
        </div>
    </form>
</div>
@endsection
@section('scripts')
<script>
$(function () {
    const url = @json(route('poa.wizard.applicants', [], false));
    let timer;
    $('#applicantSearch').on('input', function () {
        clearTimeout(timer);
        const search = $(this).val();
        timer = setTimeout(function () {
            $.get(url, { module: $('#sourceModule').val(), search: search }).done(function (res) {
                const $list = $('#applicantResults').empty();
                (res.results || []).forEach(function (row) {
                    const $btn = $('<button type="button" class="list-group-item list-group-item-action"></button>').text(row.text || row.name);
                    $btn.on('click', function () {
                        $('#applicantId').val(row.id);
                        $('#applicantName').val(row.name_en || row.name || '');
                        $('#applicantNameAr').val(row.name_ar || '');
                        $('#applicantAddress').val(row.address_en || '');
                        $('#applicantAddressAr').val(row.address_ar || '');
                        $('#applicantSearch').val(row.text || row.name || '');
                        $list.empty();
                    });
                    $list.append($btn);
                });
            });
        }, 250);
    });
});
</script>
@endsection
