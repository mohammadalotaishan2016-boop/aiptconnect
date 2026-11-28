@extends('patent::layouts.master')

@section('title', __('Payment Probability Analytics'))

@php
    $k = $analytics['kpis'];
    $charts = $analytics['charts'];
    $meta = $analytics['meta'];
    $fmt = fn ($n, $d = 0) => number_format((float) $n, $d);
    $money = fn ($n) => number_format((float) $n, 0);
    $probColor = function ($p) {
        if ($p >= 70) {
            return '#0f766e';
        }
        if ($p >= 45) {
            return '#b45309';
        }

        return '#b91c1c';
    };
@endphp

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=IBM+Plex+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    .pa-page {
        --pa-ink: #0f172a;
        --pa-muted: #64748b;
        --pa-line: #e2e8f0;
        --pa-surface: #ffffff;
        --pa-canvas: #f1f5f9;
        --pa-teal: #0d9488;
        --pa-teal-deep: #0f766e;
        --pa-amber: #d97706;
        --pa-rose: #e11d48;
        --pa-sky: #0284c7;
        font-family: "IBM Plex Sans", "DM Sans", system-ui, sans-serif;
        color: var(--pa-ink);
        background:
            radial-gradient(1200px 420px at 8% -10%, rgba(13, 148, 136, 0.12), transparent 55%),
            radial-gradient(900px 380px at 100% 0%, rgba(2, 132, 199, 0.10), transparent 50%),
            var(--pa-canvas);
        margin: -1.5rem;
        padding: 1.5rem 1.5rem 3rem;
        min-height: calc(100vh - 56px);
    }

    .pa-hero {
        display: grid;
        grid-template-columns: 1.4fr 1fr;
        gap: 1.25rem;
        margin-bottom: 1.25rem;
    }
    @media (max-width: 992px) {
        .pa-hero { grid-template-columns: 1fr; }
    }

    .pa-hero-main {
        background: linear-gradient(135deg, #0f172a 0%, #134e4a 55%, #0f766e 100%);
        color: #fff;
        border-radius: 22px;
        padding: 1.75rem 1.85rem;
        position: relative;
        overflow: hidden;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.22);
    }
    .pa-hero-main::after {
        content: "";
        position: absolute;
        inset: auto -40px -60px auto;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: rgba(255,255,255,0.08);
    }
    .pa-eyebrow {
        text-transform: uppercase;
        letter-spacing: 0.12em;
        font-size: 0.72rem;
        font-weight: 600;
        opacity: 0.75;
        margin-bottom: 0.55rem;
    }
    .pa-hero-main h1 {
        font-family: "DM Sans", sans-serif;
        font-size: clamp(1.6rem, 2.4vw, 2.15rem);
        font-weight: 700;
        margin: 0 0 0.45rem;
        letter-spacing: -0.02em;
    }
    .pa-hero-main p {
        margin: 0;
        max-width: 38rem;
        color: rgba(255,255,255,0.82);
        font-size: 0.95rem;
        line-height: 1.55;
    }
    .pa-hero-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 0.55rem;
        margin-top: 1.15rem;
        position: relative;
        z-index: 1;
    }
    .pa-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        border-radius: 999px;
        padding: 0.45rem 0.95rem;
        font-size: 0.82rem;
        font-weight: 600;
        text-decoration: none;
        border: 1px solid transparent;
        transition: transform .15s ease, background .15s ease;
    }
    .pa-btn:hover { transform: translateY(-1px); }
    .pa-btn-light {
        background: #fff;
        color: #0f172a;
    }
    .pa-btn-ghost {
        background: rgba(255,255,255,0.1);
        color: #fff;
        border-color: rgba(255,255,255,0.25);
    }

    .pa-hero-score {
        background: var(--pa-surface);
        border: 1px solid var(--pa-line);
        border-radius: 22px;
        padding: 1.35rem 1.5rem;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 0 10px 28px rgba(15, 23, 42, 0.06);
    }
    .pa-score-ring {
        --p: 0;
        width: 128px;
        height: 128px;
        border-radius: 50%;
        margin: 0.35rem auto 0.85rem;
        background: conic-gradient(var(--pa-teal) calc(var(--p) * 1%), #e2e8f0 0);
        display: grid;
        place-items: center;
        position: relative;
    }
    .pa-score-ring::before {
        content: "";
        position: absolute;
        inset: 12px;
        border-radius: 50%;
        background: #fff;
    }
    .pa-score-ring strong {
        position: relative;
        font-size: 1.85rem;
        font-weight: 700;
        letter-spacing: -0.03em;
    }
    .pa-score-meta {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.65rem;
    }
    .pa-score-meta div {
        background: #f8fafc;
        border-radius: 12px;
        padding: 0.65rem 0.75rem;
    }
    .pa-score-meta span {
        display: block;
        font-size: 0.7rem;
        color: var(--pa-muted);
        margin-bottom: 0.15rem;
    }
    .pa-score-meta b {
        font-size: 0.95rem;
        font-weight: 700;
    }

    .pa-filters {
        background: var(--pa-surface);
        border: 1px solid var(--pa-line);
        border-radius: 16px;
        padding: 0.9rem 1rem;
        margin-bottom: 1.25rem;
        box-shadow: 0 6px 18px rgba(15, 23, 42, 0.04);
    }
    .pa-filters .form-label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: var(--pa-muted);
        font-weight: 600;
        margin-bottom: 0.25rem;
    }
    .pa-filters .form-select,
    .pa-filters .form-control {
        border-radius: 10px;
        border-color: #cbd5e1;
        font-size: 0.88rem;
    }

    .pa-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 0.85rem;
        margin-bottom: 1.25rem;
    }
    @media (max-width: 1200px) {
        .pa-kpi-grid { grid-template-columns: repeat(3, 1fr); }
    }
    @media (max-width: 640px) {
        .pa-kpi-grid { grid-template-columns: repeat(2, 1fr); }
    }
    .pa-kpi {
        background: var(--pa-surface);
        border: 1px solid var(--pa-line);
        border-radius: 16px;
        padding: 1rem 1.05rem;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.04);
        min-height: 108px;
    }
    .pa-kpi .label {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--pa-muted);
        font-weight: 600;
        margin-bottom: 0.45rem;
    }
    .pa-kpi .value {
        font-size: 1.45rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        line-height: 1.15;
    }
    .pa-kpi .hint {
        margin-top: 0.35rem;
        font-size: 0.75rem;
        color: var(--pa-muted);
    }
    .pa-kpi.accent-teal .value { color: var(--pa-teal-deep); }
    .pa-kpi.accent-amber .value { color: var(--pa-amber); }
    .pa-kpi.accent-rose .value { color: var(--pa-rose); }
    .pa-kpi.accent-sky .value { color: var(--pa-sky); }

    .pa-grid-2 {
        display: grid;
        grid-template-columns: 1.15fr 0.85fr;
        gap: 1rem;
        margin-bottom: 1rem;
    }
    .pa-grid-3 {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 1rem;
        margin-bottom: 1rem;
    }
    @media (max-width: 1100px) {
        .pa-grid-2, .pa-grid-3 { grid-template-columns: 1fr; }
    }

    .pa-card {
        background: var(--pa-surface);
        border: 1px solid var(--pa-line);
        border-radius: 18px;
        overflow: hidden;
        box-shadow: 0 10px 24px rgba(15, 23, 42, 0.045);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    .pa-card-head {
        padding: 1rem 1.15rem 0.75rem;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 0.75rem;
        border-bottom: 1px solid #f1f5f9;
    }
    .pa-card-head h2 {
        margin: 0;
        font-size: 1rem;
        font-weight: 700;
        letter-spacing: -0.01em;
    }
    .pa-card-head p {
        margin: 0.2rem 0 0;
        font-size: 0.78rem;
        color: var(--pa-muted);
    }
    .pa-card-body {
        padding: 1rem 1.15rem 1.2rem;
        flex: 1;
    }
    .pa-chart-wrap {
        position: relative;
        height: 260px;
    }
    .pa-chart-wrap.sm { height: 220px; }

    .pa-insight {
        border-radius: 14px;
        padding: 0.85rem 0.95rem;
        margin-bottom: 0.65rem;
        border: 1px solid transparent;
    }
    .pa-insight:last-child { margin-bottom: 0; }
    .pa-insight strong {
        display: block;
        font-size: 0.86rem;
        margin-bottom: 0.2rem;
    }
    .pa-insight span {
        font-size: 0.8rem;
        line-height: 1.45;
        color: #334155;
    }
    .pa-insight.tone-success { background: #ecfdf5; border-color: #a7f3d0; }
    .pa-insight.tone-warning { background: #fffbeb; border-color: #fde68a; }
    .pa-insight.tone-danger { background: #fff1f2; border-color: #fecdd3; }
    .pa-insight.tone-info { background: #f0f9ff; border-color: #bae6fd; }

    .pa-factor {
        display: flex;
        gap: 0.75rem;
        align-items: flex-start;
        padding: 0.7rem 0;
        border-bottom: 1px solid #f1f5f9;
    }
    .pa-factor:last-child { border-bottom: 0; }
    .pa-factor-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        margin-top: 0.35rem;
        flex-shrink: 0;
    }
    .pa-factor h3 {
        margin: 0;
        font-size: 0.86rem;
        font-weight: 650;
    }
    .pa-factor p {
        margin: 0.15rem 0 0;
        font-size: 0.78rem;
        color: var(--pa-muted);
    }

    .pa-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.82rem;
    }
    .pa-table th {
        text-align: left;
        font-size: 0.68rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: var(--pa-muted);
        font-weight: 600;
        padding: 0.45rem 0.4rem;
        border-bottom: 1px solid var(--pa-line);
        white-space: nowrap;
    }
    .pa-table td {
        padding: 0.65rem 0.4rem;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .pa-table tr:last-child td { border-bottom: 0; }
    .pa-table a {
        color: var(--pa-teal-deep);
        font-weight: 600;
        text-decoration: none;
    }
    .pa-table a:hover { text-decoration: underline; }

    .pa-pill {
        display: inline-flex;
        align-items: center;
        border-radius: 999px;
        padding: 0.15rem 0.55rem;
        font-size: 0.72rem;
        font-weight: 650;
    }
    .pa-pill-high { background: #ffe4e6; color: #be123c; }
    .pa-pill-medium { background: #ffedd5; color: #c2410c; }
    .pa-pill-low { background: #d1fae5; color: #047857; }

    .pa-bar-row {
        display: grid;
        grid-template-columns: 110px 1fr 72px;
        gap: 0.55rem;
        align-items: center;
        margin-bottom: 0.55rem;
        font-size: 0.8rem;
    }
    .pa-bar-track {
        height: 8px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
    }
    .pa-bar-fill {
        height: 100%;
        border-radius: 999px;
        background: linear-gradient(90deg, #0d9488, #0284c7);
    }

    .pa-stat-strip {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.65rem;
    }
    @media (max-width: 768px) {
        .pa-stat-strip { grid-template-columns: 1fr 1fr; }
    }
    .pa-stat-strip > div {
        background: #f8fafc;
        border-radius: 12px;
        padding: 0.75rem;
        text-align: center;
    }
    .pa-stat-strip b {
        display: block;
        font-size: 1.1rem;
        font-weight: 700;
    }
    .pa-stat-strip span {
        font-size: 0.7rem;
        color: var(--pa-muted);
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }

    .pa-footer-note {
        margin-top: 1.25rem;
        font-size: 0.75rem;
        color: var(--pa-muted);
        text-align: center;
    }
</style>
@endpush

@section('content')
<div class="pa-page">
    <div class="pa-hero">
        <div class="pa-hero-main">
            <div class="pa-eyebrow">{{ __('Annual Fees · Collection Intelligence') }}</div>
            <h1>{{ __('Payment Probability Analytics') }}</h1>
            <p>
                {{ __('Live model of open renewals: who is likely to pay, how much cash you should plan for, where risk concentrates, and what to do next — without creating fees that do not exist yet.') }}
            </p>
            <div class="pa-hero-actions">
                <a href="{{ route('patent.annual-fees-management.index') }}" class="pa-btn pa-btn-light">
                    <i class="fas fa-list"></i> {{ __('All Fees') }}
                </a>
                <a href="{{ route('patent.annual-fees-management.dashboard') }}" class="pa-btn pa-btn-ghost">
                    <i class="fas fa-gauge-high"></i> {{ __('Dashboard') }}
                </a>
                <a href="{{ url()->current() }}?{{ http_build_query(request()->except('_token')) }}" class="pa-btn pa-btn-ghost">
                    <i class="fas fa-rotate"></i> {{ __('Refresh') }}
                </a>
            </div>
        </div>

        <div class="pa-hero-score">
            <div>
                <div class="pa-eyebrow" style="color: var(--pa-muted);">{{ __('Amount-weighted outlook') }}</div>
                <div class="pa-score-ring" id="paScoreRing" style="--p: {{ min(100, max(0, $k['weighted_probability'])) }};">
                    <strong style="color: {{ $probColor($k['weighted_probability']) }}">{{ $fmt($k['weighted_probability'], 1) }}%</strong>
                </div>
            </div>
            <div class="pa-score-meta">
                <div>
                    <span>{{ __('Simple average') }}</span>
                    <b>{{ $fmt($k['avg_probability'], 1) }}%</b>
                </div>
                <div>
                    <span>{{ __('Collection gap') }}</span>
                    <b style="color: var(--pa-rose);">{{ $fmt($k['collection_gap_pct'], 1) }}%</b>
                </div>
                <div>
                    <span>{{ __('Horizon') }}</span>
                    <b>{{ $meta['period_days'] }} {{ __('days') }}</b>
                </div>
                <div>
                    <span>{{ __('Generated') }}</span>
                    <b style="font-size:0.8rem;">{{ \Carbon\Carbon::parse($meta['generated_at'])->format('H:i') }}</b>
                </div>
            </div>
        </div>
    </div>

    <form method="GET" action="{{ route('patent.annual-fees-management.probability-analytics') }}" class="pa-filters">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">{{ __('Country') }}</label>
                <select name="country_id" class="form-select">
                    <option value="">{{ __('All countries') }}</option>
                    @foreach ($countries as $c)
                        <option value="{{ $c->id }}" @selected((string)($filters['country_id'] ?? '') === (string)$c->id)>
                            {{ $c->name }} ({{ $c->code }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Period') }}</label>
                <select name="period" class="form-select">
                    @foreach ($periodOptions as $val => $label)
                        <option value="{{ $val }}" @selected((int)$period === (int)$val)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Risk band') }}</label>
                <select name="risk_level" class="form-select">
                    <option value="">{{ __('All') }}</option>
                    <option value="high" @selected(($filters['risk_level'] ?? '') === 'high')>{{ __('High') }}</option>
                    <option value="medium" @selected(($filters['risk_level'] ?? '') === 'medium')>{{ __('Medium') }}</option>
                    <option value="low" @selected(($filters['risk_level'] ?? '') === 'low')>{{ __('Low') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Confirmation') }}</label>
                <select name="client_confirmation_status" class="form-select">
                    <option value="">{{ __('All') }}</option>
                    @foreach (['pending','sent','confirmed','declined','no_response','escalated'] as $st)
                        <option value="{{ $st }}" @selected(($filters['client_confirmation_status'] ?? '') === $st)>{{ __(ucfirst(str_replace('_',' ',$st))) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">{{ __('Status') }}</label>
                <select name="status" class="form-select">
                    <option value="">{{ __('Open (all)') }}</option>
                    <option value="pending" @selected(($filters['status'] ?? '') === 'pending')>{{ __('Pending') }}</option>
                    <option value="overdue" @selected(($filters['status'] ?? '') === 'overdue')>{{ __('Overdue') }}</option>
                    <option value="partially_paid" @selected(($filters['status'] ?? '') === 'partially_paid')>{{ __('Partially paid') }}</option>
                </select>
            </div>
            <div class="col-md-1 d-grid">
                <button type="submit" class="btn btn-dark rounded-pill">{{ __('Apply') }}</button>
            </div>
        </div>
    </form>

    <div class="pa-kpi-grid">
        <div class="pa-kpi accent-teal">
            <div class="label">{{ __('Open fees') }}</div>
            <div class="value">{{ $fmt($k['open_count']) }}</div>
            <div class="hint">{{ __('In selected horizon') }}</div>
        </div>
        <div class="pa-kpi">
            <div class="label">{{ __('Open amount') }}</div>
            <div class="value">{{ $money($k['open_amount']) }}</div>
            <div class="hint">{{ __('Sum of total due') }}</div>
        </div>
        <div class="pa-kpi accent-teal">
            <div class="label">{{ __('Expected collection') }}</div>
            <div class="value">{{ $money($k['expected_collection']) }}</div>
            <div class="hint">{{ __('Probability × amount') }}</div>
        </div>
        <div class="pa-kpi accent-rose">
            <div class="label">{{ __('At-risk amount') }}</div>
            <div class="value">{{ $money($k['at_risk_amount']) }}</div>
            <div class="hint">{{ __('Unlikely / uncertain') }}</div>
        </div>
        <div class="pa-kpi accent-amber">
            <div class="label">{{ __('Overdue') }}</div>
            <div class="value">{{ $fmt($k['overdue_count']) }}</div>
            <div class="hint">{{ $money($k['overdue_amount']) }} {{ __('exposed') }}</div>
        </div>
        <div class="pa-kpi accent-sky">
            <div class="label">{{ __('Due ≤ 30 days') }}</div>
            <div class="value">{{ $fmt($k['due_30_count']) }}</div>
            <div class="hint">{{ $fmt($k['due_7_count']) }} {{ __('within 7 days') }}</div>
        </div>
    </div>

    <div class="pa-grid-2">
        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('Executive insights') }}</h2>
                    <p>{{ __('Answers the questions leadership usually asks first') }}</p>
                </div>
            </div>
            <div class="pa-card-body">
                @forelse ($analytics['insights'] as $insight)
                    <div class="pa-insight tone-{{ $insight['tone'] }}">
                        <strong>{{ $insight['title'] }}</strong>
                        <span>{{ $insight['body'] }}</span>
                    </div>
                @empty
                    <p class="text-muted mb-0">{{ __('No insights for the current filters.') }}</p>
                @endforelse
            </div>
        </div>

        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('What drives the score') }}</h2>
                    <p>{{ __('Live factor snapshot for this portfolio slice') }}</p>
                </div>
            </div>
            <div class="pa-card-body">
                @foreach ($analytics['factor_impact'] as $factor)
                    @php
                        $dot = $factor['severity'] === 'positive' ? '#059669' : ($factor['severity'] === 'negative' ? '#e11d48' : '#94a3b8');
                    @endphp
                    <div class="pa-factor">
                        <span class="pa-factor-dot" style="background:{{ $dot }}"></span>
                        <div>
                            <h3>{{ $factor['name'] }}</h3>
                            <p>{{ $factor['detail'] }}</p>
                        </div>
                    </div>
                @endforeach

                <div class="pa-stat-strip mt-3">
                    <div>
                        <b>{{ $fmt($analytics['payment_discipline']['on_time_rate'] ?? 0, 1) }}%</b>
                        <span>{{ __('Hist. on-time') }}</span>
                    </div>
                    <div>
                        <b>{{ $fmt($analytics['payment_discipline']['total_paid']) }}</b>
                        <span>{{ __('Paid sample') }}</span>
                    </div>
                    <div>
                        <b>{{ $fmt($analytics['risk']['high']['count']) }}</b>
                        <span>{{ __('High risk') }}</span>
                    </div>
                    <div>
                        <b>{{ $fmt($analytics['risk']['low']['count']) }}</b>
                        <span>{{ __('Low risk') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="pa-grid-3">
        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('Risk distribution') }}</h2>
                    <p>{{ __('Count mix of high / medium / low') }}</p>
                </div>
            </div>
            <div class="pa-card-body">
                <div class="pa-chart-wrap sm"><canvas id="chartRisk"></canvas></div>
                <div class="mt-2 small text-muted">
                    {{ __('High') }}: {{ $money($analytics['risk']['high']['amount']) }} ·
                    {{ __('Medium') }}: {{ $money($analytics['risk']['medium']['amount']) }} ·
                    {{ __('Low') }}: {{ $money($analytics['risk']['low']['amount']) }}
                </div>
            </div>
        </div>
        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('Aging / urgency') }}</h2>
                    <p>{{ __('Where fees sit on the calendar') }}</p>
                </div>
            </div>
            <div class="pa-card-body">
                <div class="pa-chart-wrap sm"><canvas id="chartAging"></canvas></div>
            </div>
        </div>
        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('Confirmation funnel') }}</h2>
                    <p>{{ __('Client response readiness') }}</p>
                </div>
            </div>
            <div class="pa-card-body">
                <div class="pa-chart-wrap sm"><canvas id="chartConf"></canvas></div>
            </div>
        </div>
    </div>

    <div class="pa-grid-2">
        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('6-month cash outlook') }}</h2>
                    <p>{{ __('Due amount vs expected collection by month') }}</p>
                </div>
            </div>
            <div class="pa-card-body">
                <div class="pa-chart-wrap"><canvas id="chartCashflow"></canvas></div>
            </div>
        </div>
        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('12-month collections (paid)') }}</h2>
                    <p>{{ __('Historical cash actually received') }}</p>
                </div>
            </div>
            <div class="pa-card-body">
                <div class="pa-chart-wrap"><canvas id="chartTrend"></canvas></div>
            </div>
        </div>
    </div>

    <div class="pa-grid-2">
        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('Country performance') }}</h2>
                    <p>{{ __('Open exposure and average probability') }}</p>
                </div>
            </div>
            <div class="pa-card-body">
                <div class="pa-chart-wrap"><canvas id="chartCountry"></canvas></div>
                <div class="table-responsive mt-2">
                    <table class="pa-table">
                        <thead>
                            <tr>
                                <th>{{ __('Country') }}</th>
                                <th>{{ __('Fees') }}</th>
                                <th>{{ __('Amount') }}</th>
                                <th>{{ __('Expected') }}</th>
                                <th>{{ __('Prob.') }}</th>
                                <th>{{ __('High risk') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($analytics['by_country'] as $row)
                                <tr>
                                    <td><strong>{{ $row['name'] }}</strong> <span class="text-muted">{{ $row['code'] }}</span></td>
                                    <td>{{ $row['count'] }}</td>
                                    <td>{{ $money($row['amount']) }}</td>
                                    <td>{{ $money($row['expected']) }}</td>
                                    <td style="color:{{ $probColor($row['avg_probability']) }}; font-weight:700;">{{ $fmt($row['avg_probability'], 1) }}%</td>
                                    <td>{{ $row['high_risk'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-muted">{{ __('No country data') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('Fee year & amount bands') }}</h2>
                    <p>{{ __('Which annuity years and ticket sizes carry risk') }}</p>
                </div>
            </div>
            <div class="pa-card-body">
                <div class="pa-chart-wrap sm mb-3"><canvas id="chartFeeYear"></canvas></div>
                @php $maxBand = max(1, collect($analytics['by_amount_band'])->max('amount') ?: 1); @endphp
                @foreach ($analytics['by_amount_band'] as $band)
                    <div class="pa-bar-row">
                        <div>{{ $band['label'] }}</div>
                        <div class="pa-bar-track">
                            <div class="pa-bar-fill" style="width: {{ min(100, ($band['amount'] / $maxBand) * 100) }}%"></div>
                        </div>
                        <div class="text-end">
                            <strong>{{ $band['count'] }}</strong>
                            <div class="text-muted" style="font-size:0.68rem;">{{ $fmt($band['avg_probability'], 0) }}%</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="pa-grid-2">
        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('Most reliable clients (open fees)') }}</h2>
                    <p>{{ __('Highest average payment probability') }}</p>
                </div>
            </div>
            <div class="pa-card-body table-responsive">
                <table class="pa-table">
                    <thead>
                        <tr>
                            <th>{{ __('Client') }}</th>
                            <th>{{ __('Fees') }}</th>
                            <th>{{ __('Amount') }}</th>
                            <th>{{ __('Prob.') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($analytics['top_reliable_clients'] as $client)
                            <tr>
                                <td>{{ \Illuminate\Support\Str::limit($client['name'], 42) }}</td>
                                <td>{{ $client['count'] }}</td>
                                <td>{{ $money($client['amount']) }}</td>
                                <td style="color:{{ $probColor($client['avg_probability']) }}; font-weight:700;">{{ $fmt($client['avg_probability'], 1) }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">{{ __('No client data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('Clients needing attention') }}</h2>
                    <p>{{ __('Lowest average probability on open fees') }}</p>
                </div>
            </div>
            <div class="pa-card-body table-responsive">
                <table class="pa-table">
                    <thead>
                        <tr>
                            <th>{{ __('Client') }}</th>
                            <th>{{ __('Fees') }}</th>
                            <th>{{ __('High risk') }}</th>
                            <th>{{ __('Prob.') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($analytics['top_risk_clients'] as $client)
                            <tr>
                                <td>{{ \Illuminate\Support\Str::limit($client['name'], 42) }}</td>
                                <td>{{ $client['count'] }}</td>
                                <td>{{ $client['high_risk'] }}</td>
                                <td style="color:{{ $probColor($client['avg_probability']) }}; font-weight:700;">{{ $fmt($client['avg_probability'], 1) }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">{{ __('No client data') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if (!empty($analytics['by_currency']))
    <div class="pa-card mb-3">
        <div class="pa-card-head">
            <div>
                <h2>{{ __('Currency exposure') }}</h2>
                <p>{{ __('Open fees grouped by billing currency') }}</p>
            </div>
        </div>
        <div class="pa-card-body">
            <div class="row g-2">
                @foreach ($analytics['by_currency'] as $cur)
                    <div class="col-md-3">
                        <div class="p-3 rounded-3" style="background:#f8fafc; border:1px solid #e2e8f0;">
                            <div class="fw-bold">{{ $cur['currency'] }}</div>
                            <div class="small text-muted">{{ $cur['count'] }} {{ __('fees') }} · {{ $fmt($cur['avg_probability'], 1) }}%</div>
                            <div class="mt-1 fw-semibold">{{ $money($cur['amount']) }} <span class="text-muted fw-normal">→ {{ $money($cur['expected']) }}</span></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    @endif

    <div class="pa-grid-2">
        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('Priority watchlist') }}</h2>
                    <p>{{ __('Lowest probability / most urgent open fees') }}</p>
                </div>
            </div>
            <div class="pa-card-body table-responsive">
                <table class="pa-table">
                    <thead>
                        <tr>
                            <th>{{ __('Ref') }}</th>
                            <th>{{ __('Country') }}</th>
                            <th>{{ __('Due') }}</th>
                            <th>{{ __('Amount') }}</th>
                            <th>{{ __('Prob.') }}</th>
                            <th>{{ __('Risk') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($analytics['high_risk_list'] as $row)
                            <tr>
                                <td>
                                    <a href="{{ route('patent.annual-fees-management.show', $row['id']) }}">{{ $row['aipt_ref'] ?: ('#'.$row['id']) }}</a>
                                    <div class="text-muted" style="font-size:0.7rem;">Y{{ $row['fee_year'] }} · {{ $row['confirmation'] }}</div>
                                </td>
                                <td>{{ $row['country_name'] }}</td>
                                <td>
                                    {{ \Carbon\Carbon::parse($row['due_date'])->format('M d, Y') }}
                                    <div class="text-muted" style="font-size:0.7rem;">
                                        @if ($row['days_until'] < 0)
                                            {{ abs($row['days_until']) }}d overdue
                                        @else
                                            {{ $row['days_until'] }}d left
                                        @endif
                                    </div>
                                </td>
                                <td>{{ number_format($row['amount'], 2) }} {{ $row['currency'] }}</td>
                                <td style="color:{{ $probColor($row['probability']) }}; font-weight:700;">{{ $fmt($row['probability'], 1) }}%</td>
                                <td><span class="pa-pill pa-pill-{{ $row['risk_band'] }}">{{ __(ucfirst($row['risk_band'])) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted">{{ __('No open fees in this slice') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pa-card">
            <div class="pa-card-head">
                <div>
                    <h2>{{ __('Coming due soon') }}</h2>
                    <p>{{ __('Next dues still ahead of today') }}</p>
                </div>
            </div>
            <div class="pa-card-body table-responsive">
                <table class="pa-table">
                    <thead>
                        <tr>
                            <th>{{ __('Ref') }}</th>
                            <th>{{ __('Due') }}</th>
                            <th>{{ __('Amount') }}</th>
                            <th>{{ __('Prob.') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($analytics['upcoming_list'] as $row)
                            <tr>
                                <td>
                                    <a href="{{ route('patent.annual-fees-management.show', $row['id']) }}">{{ $row['aipt_ref'] ?: ('#'.$row['id']) }}</a>
                                    <div class="text-muted" style="font-size:0.7rem;">{{ $row['country_name'] }}</div>
                                </td>
                                <td>
                                    {{ \Carbon\Carbon::parse($row['due_date'])->format('M d, Y') }}
                                    <div class="text-muted" style="font-size:0.7rem;">{{ $row['days_until'] }}d</div>
                                </td>
                                <td>{{ number_format($row['amount'], 2) }} {{ $row['currency'] }}</td>
                                <td style="color:{{ $probColor($row['probability']) }}; font-weight:700;">{{ $fmt($row['probability'], 1) }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">{{ __('Nothing upcoming in this horizon') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <p class="pa-footer-note">
        {{ __('Scores blend confirmation status, time-to-due, overdue flags, amount size, and billing signals. Amount-weighted probability is the production figure for cash planning; simple average describes typical fee behavior.') }}
        · {{ __('Horizon ends') }} {{ $meta['horizon_end'] }}
    </p>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    const charts = @json($charts);
    const grid = '#e2e8f0';
    const ink = '#334155';

    Chart.defaults.font.family = "'IBM Plex Sans', system-ui, sans-serif";
    Chart.defaults.color = ink;

    const moneyTick = (v) => {
        if (Math.abs(v) >= 1000) return (v / 1000).toFixed(v % 1000 === 0 ? 0 : 1) + 'k';
        return v;
    };

    new Chart(document.getElementById('chartRisk'), {
        type: 'doughnut',
        data: {
            labels: charts.risk_labels,
            datasets: [{
                data: charts.risk_counts,
                backgroundColor: ['#e11d48', '#d97706', '#0d9488'],
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            cutout: '62%',
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } }
        }
    });

    new Chart(document.getElementById('chartAging'), {
        type: 'bar',
        data: {
            labels: charts.aging_labels,
            datasets: [{
                label: 'Amount',
                data: charts.aging_amounts,
                backgroundColor: '#0d9488',
                borderRadius: 6
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { maxRotation: 45, minRotation: 0, font: { size: 10 } }, grid: { display: false } },
                y: { ticks: { callback: moneyTick }, grid: { color: grid } }
            }
        }
    });

    new Chart(document.getElementById('chartConf'), {
        type: 'bar',
        data: {
            labels: charts.conf_labels,
            datasets: [{
                label: 'Fees',
                data: charts.conf_counts,
                backgroundColor: '#0284c7',
                borderRadius: 6
            }]
        },
        options: {
            indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { precision: 0 }, grid: { color: grid } },
                y: { grid: { display: false } }
            }
        }
    });

    new Chart(document.getElementById('chartCashflow'), {
        type: 'bar',
        data: {
            labels: charts.cashflow_labels,
            datasets: [
                { label: 'Due', data: charts.cashflow_due, backgroundColor: 'rgba(15,23,42,0.55)', borderRadius: 6 },
                { label: 'Expected', data: charts.cashflow_expected, backgroundColor: '#0d9488', borderRadius: 6 }
            ]
        },
        options: {
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } },
            scales: {
                x: { grid: { display: false } },
                y: { ticks: { callback: moneyTick }, grid: { color: grid } }
            }
        }
    });

    new Chart(document.getElementById('chartTrend'), {
        type: 'line',
        data: {
            labels: charts.trend_labels,
            datasets: [{
                label: 'Collected',
                data: charts.trend_amounts,
                borderColor: '#0284c7',
                backgroundColor: 'rgba(2,132,199,0.12)',
                fill: true,
                tension: 0.35,
                pointRadius: 3,
                pointBackgroundColor: '#0284c7'
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: 6, font: { size: 10 } }, grid: { display: false } },
                y: { ticks: { callback: moneyTick }, grid: { color: grid } }
            }
        }
    });

    new Chart(document.getElementById('chartCountry'), {
        type: 'bar',
        data: {
            labels: charts.country_labels,
            datasets: [
                { type: 'bar', label: 'Amount', data: charts.country_amounts, backgroundColor: 'rgba(13,148,136,0.75)', borderRadius: 6, yAxisID: 'y' },
                { type: 'line', label: 'Avg prob %', data: charts.country_probs, borderColor: '#b45309', backgroundColor: '#b45309', yAxisID: 'y1', tension: 0.3, pointRadius: 3 }
            ]
        },
        options: {
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, usePointStyle: true } } },
            scales: {
                y: { position: 'left', ticks: { callback: moneyTick }, grid: { color: grid } },
                y1: { position: 'right', min: 0, max: 100, grid: { drawOnChartArea: false }, ticks: { callback: (v) => v + '%' } },
                x: { grid: { display: false } }
            }
        }
    });

    new Chart(document.getElementById('chartFeeYear'), {
        type: 'bar',
        data: {
            labels: charts.fee_year_labels,
            datasets: [{
                label: 'Amount',
                data: charts.fee_year_amounts,
                backgroundColor: '#334155',
                borderRadius: 5
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false }, ticks: { font: { size: 10 } } },
                y: { ticks: { callback: moneyTick }, grid: { color: grid } }
            }
        }
    });
})();
</script>
@endpush
