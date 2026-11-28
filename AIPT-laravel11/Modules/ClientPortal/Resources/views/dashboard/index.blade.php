@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.dashboard'))

@section('content')
<div class="container-fluid">
    <!-- Welcome Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card-custom cp-animate-in cp-delay-1">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                        <div>
                            <h1 class="h4 fw-bold mb-2">{{ __('clientportal::portal.welcome_name', ['name' => $client->company_name ?? $client->contact_person]) }}</h1>
                            <p class="text-muted mb-0">{{ __('clientportal::portal.portfolio_overview') }}</p>
                        </div>
                        <div class="text-end">
                            <p class="mb-0 small text-muted">{{ __('clientportal::portal.last_sign_in') }}</p>
                            <p class="mb-0 fw-semibold">{{ $client->last_login_at?->format('M d, Y H:i') ?? __('clientportal::portal.first_visit') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row g-0 mb-4 cp-stats">
        <div class="col-lg-3 col-md-6">
            <div class="stat-card primary cp-animate-in cp-delay-1">
                <div class="stat-icon">
                    <i class="fas fa-trademark"></i>
                </div>
                <h3>{{ $stats['total_trademarks'] }}</h3>
                <p>{{ __('clientportal::portal.total_trademarks') }}</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card success cp-animate-in cp-delay-2">
                <div class="stat-icon">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <h3>{{ $stats['total_patents'] }}</h3>
                <p>{{ __('clientportal::portal.total_patents') }}</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card warning cp-animate-in cp-delay-3">
                <div class="stat-icon">
                    <i class="fas fa-gavel"></i>
                </div>
                <h3>{{ $stats['total_cases'] }}</h3>
                <p>{{ __('clientportal::portal.litigation_cases') }}</p>
            </div>
        </div>
        <div class="col-lg-3 col-md-6">
            <div class="stat-card danger cp-animate-in cp-delay-4">
                <div class="stat-icon">
                    <i class="fas fa-bell"></i>
                </div>
                <h3>{{ $stats['unread_notifications'] }}</h3>
                <p>{{ __('clientportal::portal.unread_notifications') }}</p>
            </div>
        </div>
    </div>

    <!-- Recent Items -->
    <div class="row g-4">
        <!-- Recent Trademarks -->
        @if($recentTrademarks->count() > 0)
        <div class="col-lg-4">
            <div class="card-custom cp-animate-in cp-delay-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-trademark text-primary me-2"></i>{{ __('clientportal::portal.recent_trademarks') }}
                    </h5>
                </div>
                <div class="card-body">
                    @foreach($recentTrademarks as $trademark)
                        <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                            @if($trademark->logo_url)
                                <img src="{{ $trademark->logo_url }}"
                                     class="rounded me-3" width="50" height="50" style="object-fit: contain;" alt=""
                                     onerror="this.onerror=null;this.style.display='none';var p=this.nextElementSibling;p.classList.remove('d-none');p.classList.add('d-flex');">
                            @endif
                            <div class="rounded me-3 align-items-center justify-content-center text-white {{ $trademark->logo_url ? 'd-none' : 'd-flex' }}"
                                 style="width: 50px; height: 50px; background: var(--primary-gradient);">
                                <i class="fas fa-trademark"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1">{{ $trademark->trademark_name }}</h6>
                                <small class="text-muted">{{ $trademark->aiptref }}</small>
                            </div>
                            <a href="{{ route('client.trademarks.show', $trademark->id) }}" class="btn btn-sm btn-gradient">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    @endforeach
                    <a href="{{ route('client.trademarks.index') }}" class="btn btn-outline-primary w-100">
                        {{ __('clientportal::portal.view_all_trademarks') }} <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>
        </div>
        @endif

        <!-- Recent Patents -->
        @if($recentPatents->count() > 0)
        <div class="col-lg-4">
            <div class="card-custom cp-animate-in cp-delay-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-lightbulb text-success me-2"></i>{{ __('clientportal::portal.recent_patents') }}
                    </h5>
                </div>
                <div class="card-body">
                    @foreach($recentPatents as $patent)
                        <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                            <div class="rounded me-3 d-flex align-items-center justify-content-center text-white" 
                                 style="width: 50px; height: 50px; background: var(--success-gradient);">
                                <i class="fas fa-lightbulb"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1">{{ Str::limit($patent->title, 30) }}</h6>
                                <small class="text-muted">{{ $patent->aiptref }}</small>
                            </div>
                            <a href="{{ route('client.patents.show', $patent->id) }}" class="btn btn-sm btn-gradient">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    @endforeach
                    <a href="{{ route('client.patents.index') }}" class="btn btn-outline-success w-100">
                        {{ __('clientportal::portal.view_all_patents') }} <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>
        </div>
        @endif

        <!-- Recent Cases -->
        @if($recentCases->count() > 0)
        <div class="col-lg-4">
            <div class="card-custom cp-animate-in cp-delay-5">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-gavel text-warning me-2"></i>{{ __('clientportal::portal.recent_cases') }}
                    </h5>
                </div>
                <div class="card-body">
                    @foreach($recentCases as $case)
                        <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                            <div class="rounded me-3 d-flex align-items-center justify-content-center text-white" 
                                 style="width: 50px; height: 50px; background: var(--warning-gradient);">
                                <i class="fas fa-gavel"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1">{{ Str::limit($case->title, 30) }}</h6>
                                <small class="text-muted">{{ $case->case_number }}</small>
                            </div>
                            <a href="{{ route('client.cases.show', $case->id) }}" class="btn btn-sm btn-gradient">
                                <i class="fas fa-eye"></i>
                            </a>
                        </div>
                    @endforeach
                    <a href="{{ route('client.cases.index') }}" class="btn btn-outline-warning w-100">
                        {{ __('clientportal::portal.view_all_cases') }} <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>
        </div>
        @endif

        <!-- Recent Statements -->
        @if(isset($recentStatements) && $recentStatements->count() > 0)
        <div class="col-lg-4">
            <div class="card-custom cp-animate-in cp-delay-5">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-file-invoice-dollar text-primary me-2"></i>{{ __('clientportal::portal.recent_statements') }}
                    </h5>
                </div>
                <div class="card-body">
                    @foreach($recentStatements as $statement)
                        <div class="d-flex align-items-center mb-3 pb-3 border-bottom">
                            <div class="rounded me-3 d-flex align-items-center justify-content-center text-white"
                                 style="width: 50px; height: 50px; background: var(--primary-gradient);">
                                <i class="fas fa-file-pdf"></i>
                            </div>
                            <div class="flex-grow-1">
                                <h6 class="mb-1">{{ __('clientportal::portal.statement_number', ['id' => $statement->id]) }}</h6>
                                <small class="text-muted">
                                    {{ $statement->period_start?->format('Y-m-d') ?? '—' }}
                                </small>
                            </div>
                            <a href="{{ route('client.accounting.statements.export-atb-pdf', $statement->id) }}"
                               class="btn btn-sm btn-gradient" title="Download ATB PDF">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    @endforeach
                    <a href="{{ route('client.accounting.statements.index') }}" class="btn btn-outline-primary w-100">
                        {{ __('clientportal::portal.view_all_statements') }} <i class="fas fa-arrow-right ms-2"></i>
                    </a>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
// Load charts if needed
$(document).ready(function() {
    console.log('Dashboard loaded successfully');
    
    // You can add Chart.js charts here for visual analytics
    // Example: loadActivityChart();
});
</script>
@endsection

