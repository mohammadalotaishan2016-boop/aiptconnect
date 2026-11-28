@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.my_trademarks'))

@section('content')
<div class="container-fluid animate__animated animate__fadeIn">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="fw-bold mb-2">
                                <i class="fas fa-trademark me-2" style="background: var(--primary-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i>
                                {{ __('clientportal::portal.my_trademarks') }}
                            </h2>
                            <p class="text-muted mb-0">{{ __('clientportal::portal.view_manage_trademarks') }}</p>
                        </div>
                        <div>
                            <span class="badge badge-custom badge-gradient-primary fs-5 px-4 py-2">
                                {{ __('clientportal::portal.count_trademarks', ['count' => $trademarks->total()]) }}
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-body p-3">
                    <form method="GET" action="{{ route('client.trademarks.index') }}" class="row g-3 align-items-end">
                        <div class="col-lg-4 col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" id="tmSearch" name="search" class="form-control"
                                       placeholder="{{ __('clientportal::portal.search_trademarks') }}"
                                       value="{{ request('search') }}">
                            </div>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small mb-1" for="tmStatus">{{ __('clientportal::portal.status') }}</label>
                            <select id="tmStatus" name="status" class="form-select">
                                <option value="all">{{ __('clientportal::portal.all_status') }}</option>
                                @foreach($statuses as $status)
                                    <option value="{{ $status->id }}" {{ (string) request('status') === (string) $status->id ? 'selected' : '' }}>
                                        {{ $status->_methode_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small mb-1" for="tmProcedure">{{ __('clientportal::portal.procedure') }}</label>
                            <select id="tmProcedure" name="procedure" class="form-select">
                                <option value="all">{{ __('clientportal::portal.all_procedures') }}</option>
                                @foreach($procedures as $procedure)
                                    <option value="{{ $procedure->id }}" {{ (string) request('procedure') === (string) $procedure->id ? 'selected' : '' }}>
                                        {{ $procedure->procedure_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small mb-1" for="tmCountry">{{ __('clientportal::portal.country') }}</label>
                            <select id="tmCountry" name="country" class="form-select">
                                <option value="all">{{ __('clientportal::portal.all_countries') }}</option>
                                @foreach($countries as $country)
                                    <option value="{{ $country->id }}" {{ (string) request('country') === (string) $country->id ? 'selected' : '' }}>
                                        {{ $country->country_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <label class="form-label small mb-1" for="tmPerPage">{{ __('clientportal::portal.page_size') }}</label>
                            <select id="tmPerPage" name="per_page" class="form-select">
                                <option value="15" {{ request('per_page', 15) == 15 ? 'selected' : '' }}>{{ __('clientportal::portal.per_page', ['count' => 15]) }}</option>
                                <option value="30" {{ request('per_page') == 30 ? 'selected' : '' }}>{{ __('clientportal::portal.per_page', ['count' => 30]) }}</option>
                                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>{{ __('clientportal::portal.per_page', ['count' => 50]) }}</option>
                            </select>
                        </div>
                        <div class="col-lg-4 col-md-6">
                            <button type="submit" class="btn btn-gradient w-100">
                                <i class="fas fa-filter me-2"></i>{{ __('clientportal::portal.apply_filters') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Trademarks List -->
    <div class="row">
        <div class="col-12">
            @if($trademarks->count() > 0)
                <div class="row g-4">
                    @foreach($trademarks as $trademark)
                        <div class="col-lg-4 col-md-6">
                            <div class="card-custom h-100 animate__animated animate__fadeInUp">
                                <div class="card-body p-4">
                                    <!-- Trademark Image -->
                                    <div class="text-center mb-3">
                                        @if($trademark->logo_url)
                                            <img src="{{ $trademark->logo_url }}"
                                                 class="rounded" style="max-height: 150px; max-width: 100%; object-fit: contain;"
                                                 alt="{{ $trademark->trademark_name }}"
                                                 onerror="this.onerror=null;this.style.display='none';var p=this.nextElementSibling;p.classList.remove('d-none');p.classList.add('d-flex');">
                                        @endif
                                        <div class="rounded align-items-center justify-content-center text-white mx-auto {{ $trademark->logo_url ? 'd-none' : 'd-flex' }}"
                                             style="width: 150px; height: 150px; background: var(--primary-gradient);">
                                            <i class="fas fa-trademark fa-4x"></i>
                                        </div>
                                    </div>

                                    <!-- Trademark Details -->
                                    <h5 class="fw-bold mb-3 text-center">{{ $trademark->trademark_name }}</h5>
                                    
                                    <div class="mb-2">
                                        <small class="text-muted"><i class="fas fa-barcode me-2"></i>{{ __('clientportal::portal.aipt_ref') }}:</small>
                                        <span class="fw-semibold d-block">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->aiptref) }}</span>
                                    </div>

                                    <div class="mb-2">
                                        <small class="text-muted"><i class="fas fa-file-alt me-2"></i>{{ __('clientportal::portal.filing_no') }}:</small>
                                        <span class="fw-semibold d-block">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->filing_no) }}</span>
                                    </div>

                                    <div class="mb-2">
                                        <small class="text-muted"><i class="fas fa-calendar me-2"></i>{{ __('clientportal::portal.filing_date') }}:</small>
                                        <span class="fw-semibold d-block">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->filing_date) }}</span>
                                    </div>

                                    @if($trademark->renewal_date)
                                        <div class="mb-3">
                                            <small class="text-muted"><i class="fas fa-sync me-2"></i>{{ __('clientportal::portal.renewal_date') }}:</small>
                                            <span class="fw-semibold d-block text-warning">{{ $trademark->renewal_date }}</span>
                                        </div>
                                    @endif

                                    <div class="mb-3">
                                        <small class="text-muted"><i class="fas fa-tag me-2"></i>{{ __('clientportal::portal.class') }}:</small>
                                        <span class="badge badge-custom badge-gradient-primary">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->class) }}</span>
                                    </div>

                                    <!-- View Details Button -->
                                    <a href="{{ route('client.trademarks.show', $trademark->id) }}" 
                                       class="btn btn-gradient w-100">
                                        <i class="fas fa-eye me-2"></i>{{ __('clientportal::portal.view_details') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div class="card-custom mt-4">
                    <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <small class="text-muted">
                            {{ __('clientportal::portal.showing_range', ['from' => $trademarks->firstItem() ?? 0, 'to' => $trademarks->lastItem() ?? 0, 'total' => $trademarks->total()]) }}
                        </small>
                        @if($trademarks->hasPages())
                            {{ $trademarks->withQueryString()->links() }}
                        @endif
                    </div>
                </div>
            @else
                <div class="card-custom">
                    <div class="card-body empty-state">
                        <i class="fas fa-inbox"></i>
                        <h4 class="h6 fw-semibold mb-1">{{ __('clientportal::portal.no_trademarks') }}</h4>
                        <p class="mb-0">
                            @if(request()->filled('search') || (request('status') && request('status') !== 'all') || (request('procedure') && request('procedure') !== 'all') || (request('country') && request('country') !== 'all'))
                                {{ __('clientportal::portal.adjust_filters') }}
                            @else
                                {{ __('clientportal::portal.no_trademarks_yet') }}
                            @endif
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

