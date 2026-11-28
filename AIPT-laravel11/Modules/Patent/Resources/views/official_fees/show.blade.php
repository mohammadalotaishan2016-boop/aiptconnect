@extends('patent::layouts.master')

@section('title', __('View Official Fee Rule'))

@section('content')
<div class="container-fluid mt-4">
    <div class="card shadow">
        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-eye me-2"></i>{{ __('Official Fee Rule Details') }}
            </h4>
            <div>
                <a href="{{ route('patent.official-fees.edit', $rule->id) }}" class="btn btn-light btn-sm me-2">
                    <i class="fas fa-edit me-1"></i>{{ __('Edit') }}
                </a>
                <a href="{{ route('patent.official-fees.index') }}" class="btn btn-light btn-sm">
                    <i class="fas fa-arrow-left me-1"></i>{{ __('Back to List') }}
                </a>
            </div>
        </div>

        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('Country') }}</label>
                    <p class="form-control-plaintext">
                        <span class="badge bg-info">{{ $rule->country->name ?? 'N/A' }}</span>
                    </p>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('Applicant Type') }}</label>
                    <p class="form-control-plaintext">
                        <span class="badge {{ $rule->applicant_type == 'corporate' ? 'bg-primary' : 'bg-success' }}">
                            {{ ucfirst($rule->applicant_type) }}
                        </span>
                    </p>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">{{ __('Fee Year') }}</label>
                    <p class="form-control-plaintext">
                        <strong>Year {{ $rule->fee_year }}</strong>
                    </p>
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-bold">{{ __('Due Date Calculation') }}</label>
                    <p class="form-control-plaintext mb-1">{{ $rule->due_date_summary }}</p>
                    @php $cfg = $rule->due_date_config; @endphp
                    <ul class="small text-muted mb-0">
                        <li>{{ __('Base') }}: {{ $dueBaseOptions[$cfg['base_date']] ?? $cfg['base_date'] }}</li>
                        <li>{{ __('Formula') }}: {{ $dueFormulaOptions[$cfg['years_formula']] ?? $cfg['years_formula'] }}</li>
                        <li>{{ __('Day rule') }}: {{ $dueDayRuleOptions[$cfg['day_rule']] ?? $cfg['day_rule'] }}</li>
                        @if(!empty($cfg['force_month']))
                            <li>{{ __('Forced month') }}: {{ $cfg['force_month'] }}</li>
                        @endif
                        @if(!empty($cfg['grace_period']['enabled']))
                            <li>{{ __('Grace') }}: {{ $cfg['grace_period']['amount'] }} {{ $cfg['grace_period']['unit'] }}</li>
                        @endif
                    </ul>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-bold">{{ __('Currency') }}</label>
                    <p class="form-control-plaintext">
                        <strong>{{ $rule->currency }}</strong>
                    </p>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('Official Fee Amount') }}</label>
                    <p class="form-control-plaintext">
                        <strong class="text-primary" style="font-size: 1.2em;">
                            {{ number_format($rule->official_fee, 2) }} {{ $rule->currency }}
                        </strong>
                    </p>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('Status') }}</label>
                    <p class="form-control-plaintext">
                        <span class="badge {{ $rule->status == 'active' ? 'bg-success' : 'bg-secondary' }}">
                            {{ ucfirst($rule->status) }}
                        </span>
                    </p>
                </div>

                @if($rule->notes)
                <div class="col-md-12">
                    <label class="form-label fw-bold">{{ __('Notes') }}</label>
                    <p class="form-control-plaintext">{{ $rule->notes }}</p>
                </div>
                @endif

                <div class="col-md-12">
                    <label class="form-label fw-bold">{{ __('Late Payment Penalties') }}</label>
                    @if($rule->hasPenaltyRules())
                        <p class="mb-1">
                            <span class="badge bg-warning text-dark">{{ __('Enabled') }}</span>
                        </p>
                        <ul class="list-group list-group-flush border rounded">
                            @foreach($rule->penalty_config['tiers'] as $tier)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <span>
                                        {{ $rule->penalty_config['period_unit'] === 'days' ? 'Days' : 'Months' }}
                                        {{ $tier['from'] }}@if($tier['to'])–{{ $tier['to'] }}@else+@endif
                                        @if($tier['label']) — {{ $tier['label'] }}@endif
                                    </span>
                                    <span class="badge bg-secondary">
                                        @if($tier['type'] === 'multiplier')
                                            {{ $tier['value'] }}× base
                                        @elseif($tier['type'] === 'surcharge_percent')
                                            +{{ $tier['value'] }}%
                                        @elseif($tier['type'] === 'fixed_surcharge')
                                            +{{ number_format($tier['value'], 2) }}
                                        @else
                                            Total {{ number_format($tier['value'], 2) }}
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                        <small class="text-muted d-block mt-2">{{ $rule->penalty_summary }}</small>
                    @else
                        <p class="form-control-plaintext text-muted">{{ __('No penalty rules configured') }}</p>
                    @endif
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('Created By') }}</label>
                    <p class="form-control-plaintext">{{ $rule->creator->name ?? 'N/A' }}</p>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('Updated By') }}</label>
                    <p class="form-control-plaintext">{{ $rule->updater->name ?? 'N/A' }}</p>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('Created At') }}</label>
                    <p class="form-control-plaintext">{{ $rule->created_at->format('Y-m-d H:i:s') }}</p>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-bold">{{ __('Updated At') }}</label>
                    <p class="form-control-plaintext">{{ $rule->updated_at->format('Y-m-d H:i:s') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

