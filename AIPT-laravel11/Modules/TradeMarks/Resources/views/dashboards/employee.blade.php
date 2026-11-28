@extends('trademarks::layouts.master')

@section('content')
<!-- SweetAlert2 -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

<!-- Flag Icons CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/gh/lipis/flag-icons@6.14.0/css/flag-icons.min.css">

@php
function getCountryCode($countryName) {
    $countryMap = [
        // Middle East
        'Saudi Arabia' => 'sa', 'United Arab Emirates' => 'ae', 'UAE' => 'ae',
        'Kuwait' => 'kw', 'Bahrain' => 'bh', 'Qatar' => 'qa', 'Oman' => 'om',
        'Jordan' => 'jo', 'Lebanon' => 'lb', 'Iraq' => 'iq', 'Yemen' => 'ye',
        'Palestine' => 'ps', 'Syria' => 'sy', 'Israel' => 'il',
        // Africa
        'Egypt' => 'eg', 'Morocco' => 'ma', 'Algeria' => 'dz', 'Tunisia' => 'tn',
        'Libya' => 'ly', 'Sudan' => 'sd', 'South Africa' => 'za', 'Nigeria' => 'ng',
        'Kenya' => 'ke', 'Ethiopia' => 'et', 'Ghana' => 'gh', 'Tanzania' => 'tz',
        // Europe
        'United Kingdom' => 'gb', 'UK' => 'gb', 'France' => 'fr', 'Germany' => 'de',
        'Italy' => 'it', 'Spain' => 'es', 'Netherlands' => 'nl', 'Belgium' => 'be',
        'Switzerland' => 'ch', 'Austria' => 'at', 'Sweden' => 'se', 'Norway' => 'no',
        'Denmark' => 'dk', 'Finland' => 'fi', 'Poland' => 'pl', 'Greece' => 'gr',
        'Portugal' => 'pt', 'Ireland' => 'ie', 'Czech Republic' => 'cz', 'Hungary' => 'hu',
        'Romania' => 'ro', 'Bulgaria' => 'bg', 'Croatia' => 'hr', 'Serbia' => 'rs',
        // Asia
        'China' => 'cn', 'Japan' => 'jp', 'South Korea' => 'kr', 'Korea' => 'kr',
        'India' => 'in', 'Indonesia' => 'id', 'Malaysia' => 'my', 'Singapore' => 'sg',
        'Thailand' => 'th', 'Vietnam' => 'vn', 'Philippines' => 'ph', 'Pakistan' => 'pk',
        'Bangladesh' => 'bd', 'Sri Lanka' => 'lk', 'Myanmar' => 'mm', 'Cambodia' => 'kh',
        'Turkey' => 'tr', 'Iran' => 'ir', 'Afghanistan' => 'af', 'Kazakhstan' => 'kz',
        // Americas
        'United States' => 'us', 'USA' => 'us', 'US' => 'us', 'Canada' => 'ca',
        'Mexico' => 'mx', 'Brazil' => 'br', 'Argentina' => 'ar', 'Chile' => 'cl',
        'Colombia' => 'co', 'Peru' => 'pe', 'Venezuela' => 've', 'Ecuador' => 'ec',
        // Oceania
        'Australia' => 'au', 'New Zealand' => 'nz', 'Fiji' => 'fj',
        // Other
        'Russia' => 'ru', 'Ukraine' => 'ua', 'Belarus' => 'by',
    ];
    
    $countryName = trim($countryName);
    return strtolower($countryMap[$countryName] ?? 'xx'); // 'xx' for unknown countries
}
@endphp

<style>
    .employee-dashboard {
        background: linear-gradient(180deg, #f8f9fa 0%, #ffffff 100%);
        min-height: 100vh;
        padding: 2rem 0;
    }

    .welcome-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 3rem 2rem;
        border-radius: 25px;
        margin-bottom: 2rem;
        box-shadow: 0 10px 40px rgba(102, 126, 234, 0.3);
    }

    .welcome-text {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }

    .role-badge {
        background: rgba(255,255,255,0.2);
        padding: 0.5rem 1rem;
        border-radius: 20px;
        display: inline-block;
        font-weight: 600;
    }

    .stats-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .stat-card {
        background: white;
        padding: 2rem;
        border-radius: 20px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        transition: transform 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
        color: white;
        margin-bottom: 1rem;
    }

    .stat-card:nth-child(1) .stat-icon { background: linear-gradient(135deg, #667eea, #764ba2); }
    .stat-card:nth-child(2) .stat-icon { background: linear-gradient(135deg, #4facfe, #00f2fe); }
    .stat-card:nth-child(3) .stat-icon { background: linear-gradient(135deg, #fa709a, #fee140); }
    .stat-card:nth-child(4) .stat-icon { background: linear-gradient(135deg, #43e97b, #38f9d7); }

    .stat-value {
        font-size: 2.5rem;
        font-weight: 800;
        color: #2c3e50;
        margin-bottom: 0.3rem;
    }

    .stat-label {
        color: #6c757d;
        font-weight: 600;
    }

    .main-card {
        background: white;
        border-radius: 20px;
        padding: 2rem;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        margin-bottom: 2rem;
    }

    .card-header-custom {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1.5rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #f0f0f0;
    }

    .card-title {
        font-size: 1.5rem;
        font-weight: 800;
        color: #2c3e50;
        display: flex;
        align-items: center;
        gap: 0.7rem;
    }

    .trademark-item {
        padding: 1.5rem;
        border: 2px solid #e9ecef;
        border-radius: 15px;
        margin-bottom: 1rem;
        transition: all 0.3s ease;
    }

    .trademark-item:hover {
        border-color: #667eea;
        transform: translateX(5px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.15);
    }

    .tm-name {
        font-size: 1.2rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 0.5rem;
    }

    .tm-meta {
        display: flex;
        gap: 1rem;
        flex-wrap: wrap;
        font-size: 0.9rem;
        color: #6c757d;
    }

    .tm-badge {
        padding: 0.3rem 0.8rem;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.85rem;
    }

    .quick-action-btn {
        padding: 0.6rem 1.5rem;
        border-radius: 20px;
        border: none;
        font-weight: 700;
        transition: all 0.3s ease;
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-view {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
    }

    .btn-hr {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        color: white;
    }

    .quick-action-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        color: white;
    }

    .time-widget {
        background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        color: white;
        padding: 2rem;
        border-radius: 20px;
        text-align: center;
        box-shadow: 0 5px 20px rgba(240, 147, 251, 0.3);
    }

    .time-value {
        font-size: 3rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
        color: #6c757d;
    }

    .empty-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.3;
    }

    /* Deadline-specific styles */
    .deadline-card {
        border-left: 4px solid #dc3545;
        box-shadow: 0 0 10px rgba(220, 53, 69, 0.1);
    }

    .deadline-badge {
        padding: 8px 12px;
        border-radius: 8px;
        font-weight: 600;
        font-size: 0.85rem;
        display: inline-block;
        min-width: 100px;
        text-align: center;
    }

    .deadline-critical {
        background: linear-gradient(135deg, #dc3545 0%, #c82333 100%);
        color: white;
        box-shadow: 0 2px 6px rgba(220, 53, 69, 0.4);
        animation: pulse-critical 2s infinite;
    }

    .deadline-warning {
        background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        color: white;
        box-shadow: 0 2px 6px rgba(231, 76, 60, 0.4);
    }

    .deadline-ok {
        background: linear-gradient(135deg, #f39c12 0%, #d68910 100%);
        color: white;
        box-shadow: 0 2px 6px rgba(243, 156, 18, 0.4);
    }

    @keyframes pulse-critical {
        0%, 100% {
            transform: scale(1);
            box-shadow: 0 2px 6px rgba(220, 53, 69, 0.4);
        }
        50% {
            transform: scale(1.05);
            box-shadow: 0 4px 12px rgba(220, 53, 69, 0.6);
        }
    }

    .overdue-info {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 5px;
    }

    .overdue-days {
        font-size: 1.2rem;
        font-weight: bold;
        line-height: 1;
    }

    .overdue-label {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        opacity: 0.9;
    }

    .deadline-info-box {
        background: #fff5f5;
        padding: 10px 12px;
        border-radius: 8px;
        border-left: 3px solid #dc3545;
    }

    .deadline-info-box .deadline-date {
        font-size: 0.9rem;
        color: #495057;
        font-weight: 600;
    }

    .deadline-info-box .deadline-time-ago {
        font-size: 0.75rem;
        color: #6c757d;
        margin-top: 3px;
    }

    .urgency-indicator {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        margin-right: 6px;
        animation: blink 1.5s infinite;
    }

    @keyframes blink {
        0%, 100% { opacity: 1; }
        50% { opacity: 0.3; }
    }

    .urgency-critical {
        background-color: #dc3545;
    }

    .urgency-warning {
        background-color: #e74c3c;
    }

    .urgency-ok {
        background-color: #f39c12;
    }

    .deadline-row-critical {
        background: linear-gradient(90deg, rgba(220, 53, 69, 0.18) 0%, rgba(220, 53, 69, 0.08) 100%) !important;
        border-left: 5px solid #dc3545;
        transition: all 0.3s ease;
        animation: row-pulse 3s infinite;
    }

    @keyframes row-pulse {
        0%, 100% {
            border-left-color: #dc3545;
            background: linear-gradient(90deg, rgba(220, 53, 69, 0.18) 0%, rgba(220, 53, 69, 0.08) 100%);
        }
        50% {
            border-left-color: #ff1a1a;
            background: linear-gradient(90deg, rgba(220, 53, 69, 0.25) 0%, rgba(220, 53, 69, 0.12) 100%);
        }
    }

    .deadline-row-critical:hover {
        background: linear-gradient(90deg, rgba(220, 53, 69, 0.30) 0%, rgba(220, 53, 69, 0.15) 100%) !important;
        box-shadow: 0 4px 12px rgba(220, 53, 69, 0.4);
        transform: translateX(2px);
    }

    .deadline-row-warning {
        background: linear-gradient(90deg, rgba(220, 53, 69, 0.12) 0%, rgba(220, 53, 69, 0.05) 100%) !important;
        border-left: 5px solid #dc3545;
        transition: all 0.3s ease;
    }

    .deadline-row-warning:hover {
        background: linear-gradient(90deg, rgba(220, 53, 69, 0.20) 0%, rgba(220, 53, 69, 0.10) 100%) !important;
        box-shadow: 0 3px 10px rgba(220, 53, 69, 0.35);
        transform: translateX(2px);
    }

    .deadline-row-ok {
        background: linear-gradient(90deg, rgba(220, 53, 69, 0.08) 0%, rgba(220, 53, 69, 0.03) 100%) !important;
        border-left: 4px solid #dc3545;
        transition: all 0.3s ease;
    }

    .deadline-row-ok:hover {
        background: linear-gradient(90deg, rgba(220, 53, 69, 0.15) 0%, rgba(220, 53, 69, 0.06) 100%) !important;
        box-shadow: 0 3px 10px rgba(220, 53, 69, 0.3);
        transform: translateX(2px);
    }

    .trademark-logo {
        max-width: 80px;
        max-height: 80px;
        object-fit: contain;
        border-radius: 8px;
        border: 1px solid #dee2e6;
        padding: 5px;
        background: white;
    }

    .status-badge {
        padding: 0.4rem 0.8rem;
        border-radius: 8px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-block;
    }

    .country-flag {
        display: inline-block;
        width: 24px;
        height: 18px;
        border-radius: 3px;
        margin-right: 8px;
        vertical-align: middle;
        box-shadow: 0 1px 3px rgba(0,0,0,0.2);
        border: 1px solid rgba(0,0,0,0.1);
    }

    .country-cell {
        white-space: nowrap;
    }

    .country-name {
        vertical-align: middle;
        font-weight: 500;
    }
</style>

<div class="employee-dashboard">
    <div class="container-fluid">
        <!-- Welcome Hero -->
        <div class="welcome-hero">
            <h1 class="welcome-text">
                👋 Welcome back, {{ auth()->user()->name }}!
            </h1>
            <p style="font-size: 1.2rem; opacity: 0.95; margin-bottom: 1rem;">
                TradeMarks Department - Employee Dashboard
            </p>
            <span class="role-badge">
                <i class="fas fa-user-tie"></i> {{ auth()->user()->getRoleNames()->first() ?? 'Employee' }}
            </span>
        </div>

        <!-- Quick Stats -->
        <div class="stats-row">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-trademark"></i></div>
                <div class="stat-value">{{ $myTrademarks }}</div>
                <div class="stat-label">My Trademarks</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-tasks"></i></div>
                <div class="stat-value">{{ $pendingTasks }}</div>
                <div class="stat-label">Pending Tasks</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-clock"></i></div>
                <div class="stat-value">{{ $todayHours }}h</div>
                <div class="stat-label">Today's Hours</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calendar-week"></i></div>
                <div class="stat-value">{{ $weekHours }}h</div>
                <div class="stat-label">This Week</div>
            </div>
        </div>

        <!-- Passed Deadline Trademarks -->
        @if(count($excceded_deadlinesArr) > 0)
        <div class="main-card deadline-card">
            <div class="card-header-custom">
                <h3 class="card-title">
                    <i class="fas fa-exclamation-triangle"></i> Passed Deadline Trademarks
                </h3>
                <span class="badge badge-danger" style="font-size: 1rem; padding: 0.5rem 1rem;">
                    {{ count($excceded_deadlinesArr) }} Items
                </span>
            </div>
            
            <div class="table-responsive">
                <table id="deadlinesTable" class="table table-hover table-striped mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th style="width: 120px;"><i class="fas fa-hashtag"></i> Reference</th>
                            <th><i class="fas fa-trademark"></i> Trademark</th>
                            <th style="width: 100px;" class="text-center"><i class="far fa-image"></i> Logo</th>
                            <th style="width: 140px;"><i class="fas fa-globe"></i> Country</th>
                            <th style="width: 150px;"><i class="fas fa-info-circle"></i> Status</th>
                            <th style="width: 200px;"><i class="far fa-calendar-alt"></i> Deadline Information</th>
                            <th style="width: 140px;" class="text-center"><i class="fas fa-exclamation-triangle"></i> Overdue Status</th>
                            <th style="width: 200px;" class="text-center"><i class="fas fa-cog"></i> Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($excceded_deadlinesArr as $index => $deadline)
                        @php
                            $today = \Carbon\Carbon::today();
                            $deadlineDate = \Carbon\Carbon::parse($deadline['notification']);
                            $daysOverdue = abs((int) $today->diffInDays($deadlineDate, true));
                            $rowClass = $daysOverdue < 5 ? 'deadline-row-critical' : ($daysOverdue < 10 ? 'deadline-row-warning' : 'deadline-row-ok');
                            $badgeClass = $daysOverdue < 5 ? 'deadline-critical' : ($daysOverdue < 10 ? 'deadline-warning' : 'deadline-ok');
                            $urgencyClass = $daysOverdue < 5 ? 'urgency-critical' : ($daysOverdue < 10 ? 'urgency-warning' : 'urgency-ok');
                            $urgencyText = $daysOverdue < 5 ? 'URGENT' : ($daysOverdue < 10 ? 'HIGH PRIORITY' : 'OVERDUE');
                        @endphp
                        <tr id="deadline-row-{{ $index }}" class="{{ $rowClass }}">
                            <td><strong>{{ $deadline['info']->aiptref }}</strong></td>
                            <td>
                                <div class="font-weight-bold">{{ $deadline['info']->trademark_name }}</div>
                            </td>
                            <td class="text-center">
                                @if($deadline['info']->img_paths)
                                    <img src="/public/TradeMarksLogo/{{ $deadline['info']->img_paths }}" 
                                         class="trademark-logo" 
                                         alt="Logo">
                                @else
                                    <div class="trademark-logo d-flex align-items-center justify-content-center">
                                        <i class="fas fa-image text-muted"></i>
                                    </div>
                                @endif
                            </td>
                            <td class="country-cell">
                                @if(isset($deadline['info']->country_name))
                                    @php
                                        $countryCode = getCountryCode($deadline['info']->country_name);
                                    @endphp
                                    @if($countryCode !== 'xx')
                                        <span class="fi fi-{{ $countryCode }} country-flag" title="{{ $deadline['info']->country_name }}"></span>
                                    @else
                                        <i class="fas fa-globe" style="margin-right: 8px;"></i>
                                    @endif
                                    <span class="country-name">{{ $deadline['info']->country_name }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                <?php $methode = DB::table('methodes')->where('methodes.id','=',$deadline['info']->methode_id)->select('_methode_name','color')->first();?>
                                @if($methode)
                                    <span class="status-badge" style="background-color: {{ $methode->color }}20; color: {{ $methode->color }}; border: 1px solid {{ $methode->color }};">
                                        {{ $methode->_methode_name }}
                                    </span>
                                @endif
                            </td>
                            <td class="deadline-info-cell">
                                <div class="deadline-info-box">
                                    <div class="d-flex align-items-center">
                                        <span class="urgency-indicator {{ $urgencyClass }}"></span>
                                        <div>
                                            <div class="deadline-date">
                                                <i class="far fa-calendar-times"></i>
                                                {{ \Carbon\Carbon::parse($deadline['notification'])->format('M d, Y') }}
                                            </div>
                                            <div class="deadline-time-ago">
                                                <i class="fas fa-history"></i>
                                                {{ \Carbon\Carbon::parse($deadline['notification'])->diffForHumans() }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center overdue-cell">
                                <div class="deadline-badge {{ $badgeClass }}">
                                    <div class="overdue-info">
                                        <div class="overdue-days">{{ $daysOverdue }}</div>
                                        <div class="overdue-label">{{ $daysOverdue == 1 ? 'DAY' : 'DAYS' }}</div>
                                        <div class="overdue-label" style="font-size: 0.65rem; margin-top: 2px;">
                                            {{ $urgencyText }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center action-buttons">
                                <a href="{{ route('trademarkstkts.show', $deadline['info']->id) }}" 
                                   class="btn btn-sm btn-info"
                                   title="View Details">
                                    <i class="fas fa-eye"></i> View
                                </a>
                                <button type="button" 
                                        class="btn btn-sm btn-success btn-mark-done" 
                                        data-deadline-index="{{ $index }}"
                                        data-trademark-id="{{ $deadline['info']->id }}"
                                        title="Mark as Done">
                                    <i class="fas fa-check"></i> Mark Done
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        <div class="row">
            <!-- My Trademarks -->
            <div class="col-lg-8">
                <div class="main-card">
                    <div class="card-header-custom">
                        <h3 class="card-title">
                            <i class="fas fa-briefcase"></i>
                            My Assigned Trademarks
                        </h3>
                        <a href="{{ route('trademarkstkts.index') }}" class="quick-action-btn btn-view">
                            <i class="fas fa-list"></i> View My Trademarks
                        </a>
                    </div>

                    @if($recentTrademarks->count() > 0)
                        @foreach($recentTrademarks as $tm)
                            <div class="trademark-item">
                                <div class="tm-name">
                                    <i class="fas fa-tag"></i> {{ $tm->trademark_name }}
                                </div>
                                <div class="tm-meta">
                                    <span><i class="fas fa-fingerprint"></i> {{ $tm->aiptref }}</span>
                                    <span><i class="fas fa-globe"></i> {{ $tm->country_name ?? 'N/A' }}</span>
                                    <span><i class="fas fa-building"></i> {{ $tm->client_name ?? 'N/A' }}</span>
                                    <span class="tm-badge" style="background: {{ $tm->color ?? '#667eea' }}; color: white;">
                                        {{ $tm->_methode_name ?? 'N/A' }}
                                    </span>
                                </div>
                                <div class="mt-2">
                                    <a href="{{ route('trademarkstkts.show', $tm->id) }}" class="quick-action-btn btn-view" style="font-size: 0.85rem; padding: 0.4rem 1rem;">
                                        <i class="fas fa-eye"></i> View Details
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    @else
                        <div class="empty-state">
                            <div class="empty-icon"><i class="fas fa-inbox"></i></div>
                            <p>No trademarks assigned to you yet</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Time Tracking & Quick Actions -->
            <div class="col-lg-4">
                <!-- Time Widget -->
                <div class="time-widget mb-3">
                    <div class="time-value">{{ $monthHours }}h</div>
                    <div>Hours This Month</div>
                    <small style="opacity: 0.9;">
                        <i class="fas fa-calendar"></i> {{ now()->format('F Y') }}
                    </small>
                </div>

                <!-- Quick Actions -->
                <div class="main-card">
                    <h4 class="card-title mb-3">
                        <i class="fas fa-bolt"></i> Quick Actions
                    </h4>
                    
                    <div class="d-grid gap-2">
                        <a href="{{ route('trademarkstkts.create') }}" class="quick-action-btn btn-view">
                            <i class="fas fa-plus"></i> Add New Trademark
                        </a>
                        <a href="{{ route('trademarkstkts.report') }}" class="quick-action-btn btn-view">
                            <i class="fas fa-search"></i> Advanced Search
                        </a>
                        <a href="{{ route('requirments.select') }}" class="quick-action-btn btn-view">
                            <i class="fas fa-clipboard-check"></i> Requirements
                        </a>
                        <a href="{{ route('poa.select') }}" class="quick-action-btn btn-view">
                            <i class="fas fa-file-contract"></i> Generate POA
                        </a>
                        @if(auth()->user()->hasRole('HR Manager') || auth()->user()->can('access-hr-module'))
                            <a href="/hr" class="quick-action-btn btn-hr">
                                <i class="fas fa-users"></i> HR Module
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Activity Summary -->
                <div class="main-card mt-3">
                    <h4 class="card-title mb-3">
                        <i class="fas fa-chart-line"></i> My Activity
                    </h4>
                    
                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span><i class="fas fa-calendar-day"></i> Today</span>
                            <strong>{{ $todayActivities }}</strong>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar" style="width: {{ min(($todayActivities / 10) * 100, 100) }}%; background: linear-gradient(90deg, #667eea, #764ba2);"></div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span><i class="fas fa-calendar-week"></i> This Week</span>
                            <strong>{{ $weekActivities }}</strong>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar" style="width: {{ min(($weekActivities / 50) * 100, 100) }}%; background: linear-gradient(90deg, #4facfe, #00f2fe);"></div>
                        </div>
                    </div>

                    <div>
                        <div class="d-flex justify-content-between mb-1">
                            <span><i class="fas fa-calendar-alt"></i> This Month</span>
                            <strong>{{ $monthActivities }}</strong>
                        </div>
                        <div class="progress" style="height: 8px;">
                            <div class="progress-bar" style="width: {{ min(($monthActivities / 200) * 100, 100) }}%; background: linear-gradient(90deg, #fa709a, #fee140);"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Activity Feed -->
        <div class="main-card">
            <div class="card-header-custom">
                <h3 class="card-title">
                    <i class="fas fa-history"></i>
                    Recent Activity
                </h3>
            </div>

            @if($recentActivity->count() > 0)
                <div class="list-group list-group-flush">
                    @foreach($recentActivity as $activity)
                        <div class="list-group-item border-0 px-0">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="mb-1">
                                        <i class="fas fa-circle text-primary" style="font-size: 0.5rem;"></i>
                                        {{ $activity->type ?? 'Activity' }}
                                    </h6>
                                    <p class="mb-1 text-muted">{{ $activity->comment }}</p>
                                    <small class="text-muted">
                                        <i class="fas fa-clock"></i> {{ \Carbon\Carbon::parse($activity->created_at)->diffForHumans() }}
                                    </small>
                                </div>
                                @if($activity->related_TKT)
                                    <a href="{{ route('trademarkstkts.show', $activity->related_TKT) }}" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    <div class="empty-icon"><i class="fas fa-history"></i></div>
                    <p>No recent activity</p>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    // Mark Deadline as Done
    $('.btn-mark-done').on('click', function() {
        const $button = $(this);
        const deadlineIndex = $button.data('deadline-index');
        const trademarkId = $button.data('trademark-id');
        const $row = $button.closest('tr');

        Swal.fire({
            title: 'Mark Deadline as Done?',
            text: "This will mark this deadline as completed. This action can be undone later if needed.",
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d',
            confirmButtonText: '<i class="fas fa-check"></i> Yes, Mark as Done',
            cancelButtonText: '<i class="fas fa-times"></i> Cancel',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            preConfirm: () => {
                return $.ajax({
                    url: '{{ route("home.markDeadlineDone") }}',
                    method: 'POST',
                    data: {
                        _token: $('meta[name="csrf-token"]').attr('content'),
                        trademark_id: trademarkId
                    }
                }).then(response => {
                    return response;
                }).catch(error => {
                    Swal.showValidationMessage(
                        `Request failed: ${error.responseJSON?.message || error.statusText}`
                    );
                });
            }
        }).then((result) => {
            if (result.isConfirmed) {
                // Success - Remove row with animation
                $row.fadeOut(400, function() {
                    $row.remove();
                    
                    // Check if table is empty
                    const remainingRows = $('#deadlinesTable tbody tr').length;
                    if (remainingRows === 0) {
                        $('.deadline-card').fadeOut(400, function() {
                            $(this).remove();
                        });
                    }
                });
                
                // Show success message
                Swal.fire({
                    icon: 'success',
                    title: 'Success!',
                    text: result.value.message,
                    timer: 2000,
                    showConfirmButton: false
                });
            }
        });
    });
});
</script>
@endpush

