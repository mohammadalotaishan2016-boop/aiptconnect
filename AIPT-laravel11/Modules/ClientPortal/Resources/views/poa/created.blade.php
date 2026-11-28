@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.power_of_attorney'))

@section('styles')
@include('poa::pdf.partials.pdf-compact-styles', ['scope' => '.cp-poa-paper'])
<style>
    .cp-poa-paper {
        background: #fff;
        border: 1px solid var(--cp-border);
        border-radius: 12px;
        padding: 1.25rem;
    }
    .cp-poa-actions .form-select,
    .cp-poa-actions .form-check {
        font-size: .95rem;
    }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="card-custom mb-4">
        <div class="card-body p-4">
            <h2 class="fw-bold mb-3">{{ __('clientportal::portal.power_of_attorney') }}</h2>
            <p class="mb-2">{{ __('clientportal::portal.poa_created') }}</p>
            <p class="mb-1"><span class="text-muted">{{ __('clientportal::portal.reference') }}:</span> <strong>{{ $document->reference }}</strong></p>
            <p class="mb-1"><span class="text-muted">{{ __('clientportal::portal.applicant') }}:</span> {{ $document->applicant_name }}</p>
            <p class="mb-1"><span class="text-muted">{{ __('clientportal::portal.address') }}:</span> {{ $document->applicant_address }}</p>
            <p class="mb-1"><span class="text-muted">{{ __('clientportal::portal.legal_representative') }}:</span> {{ $document->representative_name }}</p>
            <p class="mb-1"><span class="text-muted">{{ __('clientportal::portal.representative_title') }}:</span> {{ $document->representative_title }}</p>
            <p class="mb-4"><span class="text-muted">{{ __('clientportal::portal.status') }}:</span> {{ ucfirst($document->status) }}</p>

            <form class="cp-poa-actions d-flex flex-wrap align-items-end gap-3 mb-3" method="GET" action="{{ route('client.poa.download', $document->reference) }}">
                @if($hasArabic)
                <div>
                    <label class="form-label fw-semibold mb-1" for="exportLanguage">{{ __('clientportal::portal.language') }}</label>
                    <select class="form-select" id="exportLanguage" name="language">
                        <option value="both" selected>{{ __('clientportal::portal.english_and_arabic') }}</option>
                        <option value="en">{{ __('clientportal::portal.english') }}</option>
                        <option value="ar">{{ __('clientportal::portal.arabic') }}</option>
                    </select>
                </div>
                @endif
                @if($document->signature)
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" name="signature_mode" id="exportEsign" value="esign">
                    <label class="form-check-label" for="exportEsign">{{ __('clientportal::portal.include_signature') }}</label>
                </div>
                @endif
                <button type="submit" class="btn btn-gradient">
                    <i class="fas fa-file-pdf me-2"></i>{{ __('clientportal::portal.download_pdf') }}
                </button>
            </form>

            <div class="d-flex flex-wrap gap-2">
                @if($canSign)
                <a href="{{ route('client.poa.sign', $document->reference) }}" class="btn btn-success">
                    <i class="fas fa-pen me-2"></i>{{ __('clientportal::portal.sign') }}
                </a>
                @elseif($document->isSigned())
                <span class="btn btn-outline-success disabled">
                    <i class="fas fa-check me-2"></i>{{ __('clientportal::portal.signed') }}
                </span>
                @endif
                <a href="{{ route('client.poa.create') }}" class="btn btn-outline-primary">{{ __('clientportal::portal.create_another') }}</a>
                <a href="{{ route('client.dashboard') }}" class="btn btn-outline-secondary">{{ __('clientportal::portal.back_dashboard') }}</a>
            </div>
        </div>
    </div>

    <div class="cp-poa-paper">
        {!! $documentSheet !!}
    </div>
</div>
@endsection
