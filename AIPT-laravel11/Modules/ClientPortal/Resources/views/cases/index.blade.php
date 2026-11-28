@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.my_cases'))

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
                                <i class="fas fa-gavel me-2" style="background: var(--warning-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i>
                                {{ __('clientportal::portal.my_cases') }}
                            </h2>
                            <p class="text-muted mb-0">{{ __('clientportal::portal.view_track_cases') }}</p>
                        </div>
                        <div>
                            <span class="badge badge-custom badge-gradient-warning fs-5 px-4 py-2">
                                {{ __('clientportal::portal.count_cases', ['count' => $cases->count()]) }}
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
                    <form method="GET" action="{{ route('client.cases.index') }}" class="row g-3">
                        <div class="col-md-6">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" name="search" class="form-control" 
                                       placeholder="{{ __('clientportal::portal.search_cases') }}" 
                                       value="{{ request('search') }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="all">{{ __('clientportal::portal.all_status') }}</option>
                                <option value="open" {{ request('status') == 'open' ? 'selected' : '' }}>{{ __('clientportal::portal.open') }}</option>
                                <option value="closed" {{ request('status') == 'closed' ? 'selected' : '' }}>{{ __('clientportal::portal.closed') }}</option>
                                <option value="settled" {{ request('status') == 'settled' ? 'selected' : '' }}>{{ __('clientportal::portal.settled') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-gradient w-100">
                                <i class="fas fa-filter me-2"></i>{{ __('clientportal::portal.apply_filters') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Cases List -->
    <div class="row">
        <div class="col-12">
            @if($cases->count() > 0)
                <div class="row g-4">
                    @foreach($cases as $case)
                        <div class="col-lg-6">
                            <div class="card-custom h-100">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-start mb-3">
                                        <div class="rounded me-3 d-flex align-items-center justify-content-center text-white" 
                                             style="width: 60px; height: 60px; background: var(--warning-gradient);">
                                            <i class="fas fa-gavel fa-2x"></i>
                                        </div>
                                        <div class="flex-grow-1">
                                            <h5 class="fw-bold mb-2">{{ $case->title }}</h5>
                                            <div class="mb-2">
                                                <span class="badge badge-custom badge-gradient-primary me-2">
                                                    {{ \Modules\ClientPortal\Support\PortalLabels::empty($case->aiptref) }}
                                                </span>
                                                <span class="badge badge-custom badge-gradient-{{ $case->status == 'open' ? 'success' : 'secondary' }}">
                                                    {{ \Modules\ClientPortal\Support\PortalLabels::choice($case->status) }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row mb-3">
                                        <div class="col-6">
                                            <small class="text-muted d-block"><i class="fas fa-hashtag me-1"></i>{{ __('clientportal::portal.case_number') }}</small>
                                            <span class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($case->case_number) }}</span>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted d-block"><i class="fas fa-calendar me-1"></i>{{ __('clientportal::portal.filing_date') }}</small>
                                            <span class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($case->filing_date) }}</span>
                                        </div>
                                    </div>

                                    @if($case->next_procedure_date)
                                        <div class="alert alert-warning mb-3">
                                            <i class="fas fa-clock me-2"></i>
                                            <strong>{{ __('clientportal::portal.next_procedure') }}:</strong> {{ \Carbon\Carbon::parse($case->next_procedure_date)->format('M d, Y') }}
                                        </div>
                                    @endif

                                    <a href="{{ route('client.cases.show', $case->id) }}" class="btn btn-gradient w-100">
                                        <i class="fas fa-eye me-2"></i>{{ __('clientportal::portal.view_full_details') }}
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="card-custom">
                    <div class="card-body empty-state">
                        <i class="fas fa-gavel"></i>
                        <h4 class="h6 fw-semibold mb-1">{{ __('clientportal::portal.no_cases') }}</h4>
                        <p class="mb-0">{{ __('clientportal::portal.no_cases_yet') }}</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

