@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.my_patents'))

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
                                <i class="fas fa-lightbulb me-2" style="background: var(--success-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i>
                                {{ __('clientportal::portal.my_patents') }}
                            </h2>
                            <p class="text-muted mb-0">{{ __('clientportal::portal.view_manage_patents') }}</p>
                        </div>
                        <div>
                            <span class="badge badge-custom badge-gradient-success fs-5 px-4 py-2">
                                {{ __('clientportal::portal.count_patents', ['count' => $patents->total()]) }}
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
                    <form method="GET" action="{{ route('client.patents.index') }}" class="row g-3">
                        <div class="col-md-4">
                            <div class="input-group">
                                <span class="input-group-text"><i class="fas fa-search"></i></span>
                                <input type="text" name="search" class="form-control" 
                                       placeholder="{{ __('clientportal::portal.search_patents') }}" 
                                       value="{{ request('search') }}">
                            </div>
                        </div>
                        <div class="col-md-2">
                            <select name="status" class="form-select">
                                <option value="all">{{ __('clientportal::portal.all_status') }}</option>
                                <option value="Active" {{ request('status') == 'Active' ? 'selected' : '' }}>{{ __('clientportal::portal.active') }}</option>
                                <option value="Under filing" {{ request('status') == 'Under filing' ? 'selected' : '' }}>{{ __('clientportal::portal.under_filing') }}</option>
                                <option value="Closed" {{ request('status') == 'Closed' ? 'selected' : '' }}>{{ __('clientportal::portal.closed') }}</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="per_page" class="form-select">
                                <option value="15" {{ request('per_page', 15) == 15 ? 'selected' : '' }}>{{ __('clientportal::portal.per_page', ['count' => 15]) }}</option>
                                <option value="30" {{ request('per_page') == 30 ? 'selected' : '' }}>{{ __('clientportal::portal.per_page', ['count' => 30]) }}</option>
                                <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>{{ __('clientportal::portal.per_page', ['count' => 50]) }}</option>
                                <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>{{ __('clientportal::portal.per_page', ['count' => 100]) }}</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-gradient w-100">
                                <i class="fas fa-filter me-2"></i>{{ __('clientportal::portal.apply_filters') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Patents List -->
    <div class="row">
        <div class="col-12">
            @if($patents->count() > 0)
                <div class="table-responsive">
                    <div class="card-custom">
                        <table class="table table-custom mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('clientportal::portal.record_title') }}</th>
                                    <th>{{ __('clientportal::portal.aipt_ref') }}</th>
                                    <th>{{ __('clientportal::portal.pct_info') }}</th>
                                    <th>{{ __('clientportal::portal.status') }}</th>
                                    <th>{{ __('clientportal::portal.created') }}</th>
                                    <th>{{ __('clientportal::portal.row_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($patents as $patent)
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="rounded me-3 d-flex align-items-center justify-content-center text-white" 
                                                     style="width: 40px; height: 40px; background: var(--success-gradient);">
                                                    <i class="fas fa-lightbulb"></i>
                                                </div>
                                                <div>
                                                    <div class="fw-semibold">{{ \Str::limit($patent->application_title, 40) }}</div>
                                                    <small class="text-muted">{{ \Modules\ClientPortal\Support\PortalLabels::empty($patent->client_ref) }}</small>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-custom badge-gradient-primary">
                                                {{ \Modules\ClientPortal\Support\PortalLabels::empty($patent->aipt_ref) }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="small">
                                                <div><strong>{{ __('clientportal::portal.number_short') }}:</strong> {{ \Modules\ClientPortal\Support\PortalLabels::empty($patent->pct_no) }}</div>
                                                <div><strong>{{ __('clientportal::portal.date') }}:</strong> {{ $patent->pct_date ? \Carbon\Carbon::parse($patent->pct_date)->format('M d, Y') : __('clientportal::portal.na') }}</div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge badge-custom badge-gradient-{{ $patent->application_status == 'Active' ? 'success' : 'secondary' }}">
                                                {{ \Modules\ClientPortal\Support\PortalLabels::choice($patent->application_status) }}
                                            </span>
                                        </td>
                                        <td>
                                            <small class="text-muted">{{ $patent->created_at->format('M d, Y') }}</small>
                                        </td>
                                        <td>
                                            <a href="{{ route('client.patents.show', $patent->id) }}" 
                                               class="btn btn-sm btn-gradient">
                                                <i class="fas fa-eye"></i> {{ __('clientportal::portal.view') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if($patents->hasPages())
                            <div class="card-body border-top pt-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <small class="text-muted">
                                    {{ __('clientportal::portal.showing_range', ['from' => $patents->firstItem() ?? 0, 'to' => $patents->lastItem() ?? 0, 'total' => $patents->total()]) }}
                                </small>
                                {{ $patents->withQueryString()->links() }}
                            </div>
                        @endif
                    </div>
                </div>
            @else
                <div class="card-custom">
                    <div class="card-body empty-state">
                        <i class="fas fa-lightbulb"></i>
                        <h4 class="h6 fw-semibold mb-1">{{ __('clientportal::portal.no_patents') }}</h4>
                        <p class="mb-0">
                            @if(request('search') || request('status') != 'all')
                                {{ __('clientportal::portal.adjust_filters') }}
                            @else
                                {{ __('clientportal::portal.no_patents_yet') }}
                            @endif
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

