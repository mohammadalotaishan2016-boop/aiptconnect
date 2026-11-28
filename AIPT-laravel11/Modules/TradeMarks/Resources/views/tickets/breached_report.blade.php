@extends('trademarks::layouts.master')

@section('content')
<style>
    :root {
        --danger-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
        --urgent-gradient: linear-gradient(135deg, #ff6b6b 0%, #ee5a6f 100%);
        --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        --dark-gradient: linear-gradient(135deg, #434343 0%, #000000 100%);
    }

    .deadline-wrapper {
        background: linear-gradient(180deg, #fff5f5 0%, #ffe5e5 100%);
        min-height: 100vh;
        padding: 2rem 0;
    }

    .alert-hero {
        background: var(--urgent-gradient);
        color: white;
        padding: 4rem 2rem;
        border-radius: 25px;
        margin-bottom: 3rem;
        box-shadow: 0 10px 40px rgba(250, 112, 154, 0.4);
        position: relative;
        overflow: hidden;
        animation: pulse-border 2s ease-in-out infinite;
    }

    @keyframes pulse-border {
        0%, 100% { box-shadow: 0 10px 40px rgba(250, 112, 154, 0.4); }
        50% { box-shadow: 0 10px 50px rgba(250, 112, 154, 0.6), 0 0 30px rgba(255, 107, 107, 0.5); }
    }

    .alert-hero::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -10%;
        width: 600px;
        height: 600px;
        background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
        border-radius: 50%;
        animation: warning-pulse 4s ease-in-out infinite;
    }

    @keyframes warning-pulse {
        0%, 100% { transform: scale(1); opacity: 0.3; }
        50% { transform: scale(1.2); opacity: 0.6; }
    }

    .hero-content {
        position: relative;
        z-index: 1;
        text-align: center;
    }

    .warning-icon {
        font-size: 5rem;
        animation: shake 3s ease-in-out infinite;
        display: inline-block;
        margin-bottom: 1rem;
    }

    @keyframes shake {
        0%, 100% { transform: rotate(0deg); }
        10%, 30%, 50%, 70%, 90% { transform: rotate(-10deg); }
        20%, 40%, 60%, 80% { transform: rotate(10deg); }
    }

    .hero-title {
        font-size: 3rem;
        font-weight: 900;
        margin-bottom: 1rem;
        text-shadow: 0 4px 15px rgba(0,0,0,0.3);
        animation: slideDown 0.6s ease-out;
    }

    .urgent-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1.5rem;
        margin-bottom: 3rem;
    }

    .urgent-stat-box {
        background: white;
        padding: 2rem;
        border-radius: 20px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        border-top: 5px solid #ff6b6b;
        text-align: center;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        position: relative;
        overflow: hidden;
    }

    .urgent-stat-box::after {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(255, 107, 107, 0.1), transparent);
        animation: shimmer 3s infinite;
    }

    @keyframes shimmer {
        0% { left: -100%; }
        100% { left: 100%; }
    }

    .urgent-stat-box:hover {
        transform: translateY(-10px) scale(1.03);
        box-shadow: 0 15px 40px rgba(255, 107, 107, 0.3);
    }

    .stat-icon-urgent {
        width: 80px;
        height: 80px;
        margin: 0 auto 1rem;
        background: var(--urgent-gradient);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2.5rem;
        color: white;
        box-shadow: 0 8px 20px rgba(255, 107, 107, 0.4);
        animation: float 3s ease-in-out infinite;
    }

    .stat-value-urgent {
        font-size: 2.5rem;
        font-weight: 900;
        background: var(--urgent-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin-bottom: 0.5rem;
    }

    .urgent-alert {
        background: var(--urgent-gradient);
        color: white;
        padding: 1.5rem 2rem;
        border-radius: 20px;
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        gap: 1.5rem;
        box-shadow: 0 8px 30px rgba(250, 112, 154, 0.4);
        animation: slideIn 0.6s ease-out;
        border: 3px solid rgba(255,255,255,0.3);
    }

    .alert-icon-urgent {
        font-size: 3rem;
        animation: bounce 2s ease-in-out infinite;
    }

    .search-container-deadline {
        background: white;
        border-radius: 25px;
        padding: 3rem;
        box-shadow: 0 10px 40px rgba(250, 112, 154, 0.15);
        margin-bottom: 2rem;
        border: 3px solid #ffe5e5;
    }

    .deadline-section-header {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 2rem;
        padding-bottom: 1.5rem;
        border-bottom: 3px solid #ffe5e5;
        position: relative;
    }

    .deadline-section-header::after {
        content: '';
        position: absolute;
        bottom: -3px;
        left: 0;
        width: 100px;
        height: 3px;
        background: var(--urgent-gradient);
        border-radius: 3px;
        animation: expand 2s ease-in-out infinite;
    }

    @keyframes expand {
        0%, 100% { width: 100px; }
        50% { width: 150px; }
    }

    .deadline-section-icon {
        width: 60px;
        height: 60px;
        background: var(--urgent-gradient);
        border-radius: 18px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.8rem;
        box-shadow: 0 8px 20px rgba(250, 112, 154, 0.4);
        animation: pulse-scale 2s ease-in-out infinite;
    }

    @keyframes pulse-scale {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }

    .deadline-section-title {
        font-size: 2rem;
        font-weight: 900;
        background: var(--urgent-gradient);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        margin: 0;
    }

    .filters-grid-deadline {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .filter-card-deadline {
        background: linear-gradient(145deg, #ffffff 0%, #fff5f5 100%);
        padding: 1.8rem;
        border-radius: 20px;
        border: 3px solid #ffe5e5;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        position: relative;
        overflow: hidden;
    }

    .filter-card-deadline::before {
        content: '';
        position: absolute;
        top: -2px;
        left: -2px;
        right: -2px;
        bottom: -2px;
        background: var(--urgent-gradient);
        border-radius: 20px;
        opacity: 0;
        transition: opacity 0.4s ease;
        z-index: -1;
    }

    .filter-card-deadline:hover {
        transform: translateY(-10px) scale(1.03);
        border-color: transparent;
        box-shadow: 0 15px 40px rgba(250, 112, 154, 0.3);
    }

    .filter-card-deadline:hover::before {
        opacity: 1;
    }

    .filter-card-deadline.active {
        border-color: #ff6b6b;
        background: linear-gradient(145deg, rgba(255, 107, 107, 0.05) 0%, rgba(238, 90, 111, 0.05) 100%);
        box-shadow: 0 10px 30px rgba(255, 107, 107, 0.2);
    }

    .filter-label-deadline {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1.2rem;
        font-weight: 800;
        color: #2c3e50;
        font-size: 1.15rem;
    }

    .filter-icon-deadline {
        width: 45px;
        height: 45px;
        background: var(--urgent-gradient);
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.3rem;
        box-shadow: 0 5px 15px rgba(250, 112, 154, 0.4);
    }

    .date-section-deadline {
        background: linear-gradient(145deg, #fff5f5 0%, #ffe5e5 100%);
        padding: 3rem;
        border-radius: 25px;
        margin-bottom: 2rem;
        border: 3px solid #ffcccc;
        position: relative;
        overflow: hidden;
    }

    .date-section-deadline::before {
        content: '⚠️';
        position: absolute;
        top: 20px;
        right: 20px;
        font-size: 6rem;
        opacity: 0.1;
        animation: rotate 20s linear infinite;
    }

    @keyframes rotate {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    .deadline-date-card {
        background: white;
        padding: 2.5rem;
        border-radius: 20px;
        border: 3px solid #ffe5e5;
        transition: all 0.4s ease;
        position: relative;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    }

    .deadline-date-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 6px;
        height: 100%;
        background: var(--urgent-gradient);
        transform: scaleY(0);
        transition: transform 0.4s ease;
        border-radius: 20px 0 0 20px;
    }

    .deadline-date-card:hover {
        transform: translateX(10px);
        border-color: #ff6b6b;
        box-shadow: 0 10px 35px rgba(255, 107, 107, 0.25);
    }

    .deadline-date-card:hover::before {
        transform: scaleY(1);
    }

    .deadline-date-card.active {
        border-color: #ff6b6b;
        background: linear-gradient(145deg, rgba(255, 107, 107, 0.03) 0%, white 100%);
    }

    .date-title-deadline {
        display: flex;
        align-items: center;
        gap: 1rem;
        font-weight: 800;
        color: #2c3e50;
        margin-bottom: 1.5rem;
        font-size: 1.3rem;
    }

    .date-title-deadline i {
        width: 40px;
        height: 40px;
        background: var(--urgent-gradient);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.2rem;
        box-shadow: 0 5px 15px rgba(250, 112, 154, 0.3);
    }

    .date-inputs-deadline {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1.5rem;
    }

    .date-input-group-deadline label {
        font-weight: 700;
        color: #ff6b6b;
        font-size: 1rem;
        margin-bottom: 0.8rem;
        display: block;
    }

    .date-input-group-deadline input {
        width: 100%;
        padding: 1rem;
        border: 3px solid #ffe5e5;
        border-radius: 15px;
        transition: all 0.3s ease;
        font-size: 1.05rem;
        font-weight: 600;
    }

    .date-input-group-deadline input:focus {
        border-color: #ff6b6b;
        box-shadow: 0 0 0 4px rgba(255, 107, 107, 0.15);
        outline: none;
        transform: scale(1.02);
    }

    .action-bar-deadline {
        display: flex;
        justify-content: center;
        gap: 2rem;
        margin-top: 3rem;
        flex-wrap: wrap;
    }

    .action-button-deadline {
        padding: 1.5rem 4rem;
        border-radius: 50px;
        border: none;
        font-weight: 900;
        font-size: 1.2rem;
        cursor: pointer;
        transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        box-shadow: 0 8px 25px rgba(0,0,0,0.2);
        display: flex;
        align-items: center;
        gap: 1rem;
        text-transform: uppercase;
        letter-spacing: 1px;
    }

    .btn-search-deadline {
        background: var(--urgent-gradient);
        color: white;
    }

    .btn-reset-deadline {
        background: var(--dark-gradient);
        color: white;
    }

    .action-button-deadline:hover {
        transform: translateY(-8px) scale(1.08);
        box-shadow: 0 15px 40px rgba(0,0,0,0.3);
    }

    @media (max-width: 768px) {
        .hero-title { font-size: 2rem; }
        .filters-grid-deadline { grid-template-columns: 1fr; }
        .date-inputs-deadline { grid-template-columns: 1fr; }
        .urgent-stats { grid-template-columns: 1fr; }
    }
</style>

<div class="deadline-wrapper">
    <div class="container-fluid">
        <!-- Alert Hero -->
        <div class="alert-hero">
            <div class="hero-content">
                <div class="warning-icon">⚠️</div>
                <h1 class="hero-title">
                    BREACHED DEADLINES ALERT
                </h1>
                <p style="font-size: 1.3rem; opacity: 0.95; font-weight: 600;">
                    Search and monitor trademarks with deadline violations
                </p>
            </div>
        </div>

        <!-- Urgent Stats -->
        <div class="urgent-stats">
            <div class="urgent-stat-box">
                <div class="stat-icon-urgent"><i class="fas fa-exclamation-triangle"></i></div>
                <div class="stat-value-urgent">URGENT</div>
                <div class="stat-label">Priority Level</div>
            </div>
            <div class="urgent-stat-box">
                <div class="stat-icon-urgent"><i class="fas fa-clock"></i></div>
                <div class="stat-value-urgent">6</div>
                <div class="stat-label">Filter Options</div>
            </div>
            <div class="urgent-stat-box">
                <div class="stat-icon-urgent"><i class="fas fa-calendar-times"></i></div>
                <div class="stat-value-urgent">LIVE</div>
                <div class="stat-label">Real-Time Search</div>
            </div>
            <div class="urgent-stat-box">
                <div class="stat-icon-urgent"><i class="fas fa-search"></i></div>
                <div class="stat-value-urgent">FAST</div>
                <div class="stat-label">Quick Results</div>
            </div>
        </div>

        <!-- Urgent Alert -->
        <div class="urgent-alert">
            <div class="alert-icon-urgent"><i class="fas fa-bell"></i></div>
            <div>
                <strong style="font-size: 1.3rem;">⚡ CRITICAL NOTICE:</strong>
                <p style="margin: 0.5rem 0 0 0; font-size: 1.1rem;">
                    This page displays trademarks that have passed their deadlines. 
                    Use filters to narrow down and take immediate action.
                </p>
            </div>
        </div>

        <form action="{{ route('trademarkstkts.brachedtrademarkstkts') }}" method="POST" id="deadlineSearchForm">
            @csrf
            
            <!-- Filters Section -->
            <div class="search-container-deadline">
                <div class="deadline-section-header">
                    <div class="deadline-section-icon"><i class="fas fa-filter"></i></div>
                    <h2 class="deadline-section-title">FILTER OPTIONS</h2>
                </div>

                <div class="filters-grid-deadline">
                    <!-- Status -->
                    <div class="filter-card-deadline" data-filter="methodes">
                        <div class="filter-label-deadline">
                            <div class="filter-icon-deadline"><i class="fas fa-flag"></i></div>
                            Status
                        </div>
                        <select class="select2" name="methodes" style="width: 100%;">
                            <option value="0">All Status</option>
                            @foreach ($methodes as $methode)
                                <option value="{{ $methode->id }}">{{ $methode->_methode_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Associates -->
                    <div class="filter-card-deadline" data-filter="associates">
                        <div class="filter-label-deadline">
                            <div class="filter-icon-deadline"><i class="fas fa-handshake"></i></div>
                            Associates
                        </div>
                        <select class="select2" name="associates" style="width: 100%;">
                            <option value="0">All Associates</option>
                            @foreach ($associates as $associate)
                                <option value="{{ $associate->id }}">{{ $associate->associate_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Countries -->
                    <div class="filter-card-deadline" data-filter="countries">
                        <div class="filter-label-deadline">
                            <div class="filter-icon-deadline"><i class="fas fa-globe"></i></div>
                            Countries
                        </div>
                        <select class="select2" name="countries" style="width: 100%;">
                            <option value="0">All Countries</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}">{{ $country->country_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Clients -->
                    <div class="filter-card-deadline" data-filter="clients">
                        <div class="filter-label-deadline">
                            <div class="filter-icon-deadline"><i class="fas fa-building"></i></div>
                            Clients
                        </div>
                        <select class="select2" name="clients" style="width: 100%;">
                            <option value="0">All Clients</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->client_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Users -->
                    <div class="filter-card-deadline" data-filter="users">
                        <div class="filter-label-deadline">
                            <div class="filter-icon-deadline"><i class="fas fa-user"></i></div>
                            Users
                        </div>
                        <select class="select2" name="users" style="width: 100%;">
                            <option value="0">All Users</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">{{ $user->username }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Applicants -->
                    <div class="filter-card-deadline" data-filter="applicant">
                        <div class="filter-label-deadline">
                            <div class="filter-icon-deadline"><i class="fas fa-user-tie"></i></div>
                            Applicants
                        </div>
                        <select class="select2" name="applicant" style="width: 100%;">
                            <option value="0">All Applicants</option>
                            @foreach ($applicants as $applicant)
                                <option value="{{ $applicant->id }}">{{ $applicant->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Date Range Section -->
            <div class="date-section-deadline">
                <div class="deadline-section-header">
                    <div class="deadline-section-icon"><i class="fas fa-calendar-alt"></i></div>
                    <h2 class="deadline-section-title">DEADLINE DATE RANGE</h2>
                </div>

                <div class="deadline-date-card" data-date="deadline">
                    <div class="date-title-deadline">
                        <i class="fas fa-calendar-times"></i>
                        Filter by Deadline Dates
                    </div>
                    <div class="date-inputs-deadline">
                        <div class="date-input-group-deadline">
                            <label><i class="fas fa-arrow-right"></i> From Date</label>
                            <input type="date" class="form-control" name="starts_at" placeholder="Start date">
                        </div>
                        <div class="date-input-group-deadline">
                            <label><i class="fas fa-arrow-right"></i> To Date</label>
                            <input type="date" class="form-control" name="ends_at" placeholder="End date">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="action-bar-deadline">
                <button type="submit" class="action-button-deadline btn-search-deadline">
                    <i class="fas fa-search"></i>
                    SEARCH BREACHED DEADLINES
                </button>
                <button type="button" class="action-button-deadline btn-reset-deadline" onclick="resetDeadlineFilters()">
                    <i class="fas fa-redo-alt"></i>
                    RESET ALL FILTERS
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Scripts -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
$(document).ready(function() {
    // Initialize Select2
    $('.select2').select2({
        width: '100%',
        placeholder: 'Select...',
        allowClear: true
    });

    // Handle select changes
    $('select').on('change', function() {
        const val = $(this).val();
        const card = $(this).closest('.filter-card-deadline');
        
        if (val && val != '0') {
            card.addClass('active');
        } else {
            card.removeClass('active');
        }
    });

    // Handle date changes
    $('input[type="date"]').on('change', function() {
        const card = $(this).closest('.deadline-date-card');
        const hasValue = card.find('input[type="date"]').filter(function() {
            return $(this).val() !== '';
        }).length > 0;

        if (hasValue) {
            card.addClass('active');
        } else {
            card.removeClass('active');
        }
    });

    // Form submission
    $('#deadlineSearchForm').on('submit', function(e) {
        const hasFilter = $('select').filter(function() {
            return $(this).val() != '0' && $(this).val() != '';
        }).length > 0;

        const hasDate = $('input[type="date"]').filter(function() {
            return $(this).val() !== '';
        }).length > 0;

        if (!hasFilter && !hasDate) {
            e.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'No Search Criteria',
                text: 'Please select at least one filter or date range to search for breached deadlines.',
                confirmButtonColor: '#ff6b6b',
                iconColor: '#ff6b6b'
            });
            return false;
        }
    });
});

// Reset function
function resetDeadlineFilters() {
    // Reset selects
    $('.select2').val('0').trigger('change');
    $('.filter-card-deadline').removeClass('active');
    
    // Reset dates
    $('input[type="date"]').val('');
    $('.deadline-date-card').removeClass('active');
    
    Swal.fire({
        icon: 'success',
        title: 'Filters Reset',
        text: 'All filters have been cleared.',
        timer: 1500,
        showConfirmButton: false,
        iconColor: '#ff6b6b'
    });
}
</script>
@endsection
