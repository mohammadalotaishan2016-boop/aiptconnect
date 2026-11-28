{{-- Annual / casual / comp-off balance summary. Expects $leaveBalance from LeaveController::getLeaveBalance(). --}}
@php
    $annual = $leaveBalance['annual'];
    $comp = $leaveBalance['compensatory'];
    $tierLabels = [
        'first_year' => 'First year of work',
        'standard' => 'After the first year / insured a full year before joining',
        'senior' => '10 years of service / age 50+',
    ];
@endphp
<div class="card bg-light mb-3">
    <div class="card-body">
        <h6 class="card-title">
            <i class="fas fa-info-circle"></i>
            Leave Balance {{ $annual['year'] }}
            <small class="text-muted">— {{ $annual['monthly_rate'] }} day(s)/month ({{ $tierLabels[$annual['tier']] ?? $annual['tier'] }})</small>
        </h6>
        <div class="row text-center">
            <div class="col-6 col-md-3 mb-2">
                <h4 class="text-success mb-0">{{ $annual['available'] }}</h4>
                <small class="text-muted">Annual days available</small>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <h4 class="text-primary mb-0">{{ $annual['entitlement'] }} <small class="fs-6 text-muted">+ {{ $annual['carried_over'] }}</small></h4>
                <small class="text-muted">This year + carried over</small>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <h4 class="text-warning mb-0">{{ $annual['used'] }} <small class="fs-6 text-muted">/ {{ $annual['pending'] }} pending</small></h4>
                <small class="text-muted">Used / pending</small>
            </div>
            <div class="col-6 col-md-3 mb-2">
                <h4 class="text-info mb-0">{{ $annual['casual_available'] ?? '-' }}</h4>
                <small class="text-muted">Casual days left (of {{ $annual['casual_cap'] ?? '-' }}, from annual)</small>
            </div>
        </div>
        @if($annual['expiring_at_year_end'] > 0)
            <div class="small text-danger mt-1">
                <i class="fas fa-hourglass-half"></i>
                {{ $annual['expiring_at_year_end'] }} carried-over day(s) expire on Dec 31, {{ $annual['year'] }}.
            </div>
        @endif
        @if($comp['granted'] > 0)
            <div class="small text-muted mt-1">
                <i class="fas fa-exchange-alt"></i>
                Compensatory (comp-off): {{ $comp['available'] }} of {{ $comp['granted'] }} day(s) available.
            </div>
        @endif
    </div>
</div>
