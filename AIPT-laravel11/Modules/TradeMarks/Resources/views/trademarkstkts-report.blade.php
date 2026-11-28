@extends('trademarks::layouts.master')

@section('content')
<style>
    .report-page {
        background: linear-gradient(180deg, #f8f9fa 0%, #ffffff 100%);
        min-height: 100vh;
        padding: 2rem 0;
    }

    .hero-banner {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 3.5rem 2rem;
        border-radius: 25px;
        margin-bottom: 2.5rem;
        box-shadow: 0 10px 40px rgba(102, 126, 234, 0.25);
        position: relative;
        overflow: hidden;
    }

    .hero-banner::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -20%;
        width: 600px;
        height: 600px;
        background: radial-gradient(circle, rgba(255,255,255,0.1), transparent);
        border-radius: 50%;
    }

    .hero-content {
        position: relative;
        z-index: 1;
        text-align: center;
    }

    .hero-icon {
        font-size: 4rem;
        margin-bottom: 1rem;
        opacity: 0.9;
    }

    .hero-title {
        font-size: 2.8rem;
        font-weight: 900;
        margin-bottom: 0.8rem;
        text-shadow: 0 2px 10px rgba(0,0,0,0.2);
    }

    .hero-subtitle {
        font-size: 1.2rem;
        opacity: 0.95;
        font-weight: 500;
    }

    .quick-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2.5rem;
    }

    .stat-card {
        background: white;
        padding: 2rem;
        border-radius: 18px;
        box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        text-align: center;
        transition: transform 0.3s ease, box-shadow 0.3s ease;
        border-top: 4px solid transparent;
    }

    .stat-card:nth-child(1) { border-top-color: #667eea; }
    .stat-card:nth-child(2) { border-top-color: #f093fb; }
    .stat-card:nth-child(3) { border-top-color: #4facfe; }
    .stat-card:nth-child(4) { border-top-color: #fa709a; }

    .stat-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 12px 35px rgba(0,0,0,0.15);
    }

    .stat-icon {
        width: 60px;
        height: 60px;
        margin: 0 auto 1rem;
        border-radius: 16px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.8rem;
        color: white;
    }

    .stat-card:nth-child(1) .stat-icon { background: linear-gradient(135deg, #667eea, #764ba2); }
    .stat-card:nth-child(2) .stat-icon { background: linear-gradient(135deg, #f093fb, #f5576c); }
    .stat-card:nth-child(3) .stat-icon { background: linear-gradient(135deg, #4facfe, #00f2fe); }
    .stat-card:nth-child(4) .stat-icon { background: linear-gradient(135deg, #fa709a, #fee140); }

    .stat-number {
        font-size: 2rem;
        font-weight: 800;
        color: #2c3e50;
        margin-bottom: 0.3rem;
    }

    .stat-label {
        color: #6c757d;
        font-weight: 600;
        font-size: 0.95rem;
    }

    .main-card {
        background: white;
        border-radius: 22px;
        padding: 2.5rem;
        box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }

    .section-divider {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 2rem;
        padding-bottom: 1rem;
        border-bottom: 2px solid #e9ecef;
    }

    .section-badge {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 0.8rem 1.2rem;
        border-radius: 12px;
        font-weight: 700;
        font-size: 1rem;
        display: flex;
        align-items: center;
        gap: 0.6rem;
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
    }

    .section-heading {
        font-size: 1.6rem;
        font-weight: 800;
        color: #2c3e50;
        margin: 0;
    }

    .filters-container {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }

    .filter-item {
        background: linear-gradient(145deg, #ffffff, #f8f9fa);
        padding: 1.5rem;
        border-radius: 16px;
        border: 2px solid #e9ecef;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .filter-item:hover {
        border-color: #667eea;
        transform: translateY(-4px);
        box-shadow: 0 8px 20px rgba(102, 126, 234, 0.15);
    }

    .filter-item.selected {
        border-color: #667eea;
        background: linear-gradient(145deg, rgba(102, 126, 234, 0.05), rgba(118, 75, 162, 0.05));
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.12);
    }

    .filter-header {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        margin-bottom: 1rem;
        font-weight: 700;
        color: #2c3e50;
        font-size: 1.05rem;
    }

    .filter-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.1rem;
    }

    .filter-item:nth-child(3n+1) .filter-icon-box { background: linear-gradient(135deg, #667eea, #764ba2); }
    .filter-item:nth-child(3n+2) .filter-icon-box { background: linear-gradient(135deg, #f093fb, #f5576c); }
    .filter-item:nth-child(3n) .filter-icon-box { background: linear-gradient(135deg, #4facfe, #00f2fe); }

    .date-range-section {
        background: linear-gradient(145deg, #f8f9fa, #e9ecef);
        padding: 2.5rem;
        border-radius: 22px;
        margin-bottom: 2rem;
        border: 2px solid #dee2e6;
    }

    .date-cards-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 1.5rem;
        margin-top: 1.5rem;
    }

    .date-range-card {
        background: white;
        padding: 2rem;
        border-radius: 16px;
        border: 2px solid #e9ecef;
        transition: all 0.25s ease;
    }

    .date-range-card:hover {
        border-color: #667eea;
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.12);
    }

    .date-range-card.has-value {
        border-color: #667eea;
        background: rgba(102, 126, 234, 0.03);
    }

    .date-card-title {
        display: flex;
        align-items: center;
        gap: 0.7rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 1.2rem;
        font-size: 1.1rem;
    }

    .date-card-title i {
        color: #667eea;
        font-size: 1.3rem;
    }

    .date-row {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
    }

    .date-field label {
        font-weight: 600;
        color: #495057;
        font-size: 0.85rem;
        margin-bottom: 0.4rem;
        display: block;
    }

    .date-field input {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid #dee2e6;
        border-radius: 10px;
        font-size: 0.95rem;
        transition: border-color 0.2s ease;
    }

    .date-field input:focus {
        border-color: #667eea;
        outline: none;
        box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
    }

    .search-panel {
        background: white;
        padding: 2.5rem;
        border-radius: 22px;
        box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        margin-bottom: 2rem;
    }

    .type-selector {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }

    .type-btn {
        padding: 1.3rem;
        border: 2px solid #dee2e6;
        border-radius: 14px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        background: white;
    }

    .type-btn:hover {
        border-color: #667eea;
        transform: translateY(-3px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
    }

    .type-btn.active {
        border-color: #667eea;
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        box-shadow: 0 6px 18px rgba(102, 126, 234, 0.3);
    }

    .type-btn input {
        display: none;
    }

    .type-btn-icon {
        font-size: 2rem;
        margin-bottom: 0.6rem;
    }

    .type-btn-text {
        font-weight: 700;
        font-size: 0.95rem;
    }

    .search-wrapper {
        position: relative;
        margin-top: 1.5rem;
    }

    .search-field {
        width: 100%;
        padding: 1.3rem 5.5rem 1.3rem 1.8rem;
        border: 3px solid #667eea;
        border-radius: 50px;
        font-size: 1.15rem;
        font-weight: 500;
        transition: box-shadow 0.2s ease;
    }

    .search-field:focus {
        outline: none;
        box-shadow: 0 6px 25px rgba(102, 126, 234, 0.2);
    }

    .search-submit {
        position: absolute;
        right: 7px;
        top: 50%;
        transform: translateY(-50%);
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        border: none;
        border-radius: 40px;
        padding: 0.95rem 2.2rem;
        font-weight: 800;
        font-size: 1rem;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 4px 15px rgba(102, 126, 234, 0.35);
    }

    .search-submit:hover {
        transform: translateY(-50%) scale(1.05);
        box-shadow: 0 6px 20px rgba(102, 126, 234, 0.45);
    }

    .actions-row {
        display: flex;
        justify-content: center;
        gap: 1.5rem;
        margin-top: 2.5rem;
        flex-wrap: wrap;
    }

    .action-btn {
        padding: 1.1rem 2.8rem;
        border-radius: 50px;
        border: none;
        font-weight: 800;
        font-size: 1.05rem;
        cursor: pointer;
        transition: all 0.25s ease;
        display: flex;
        align-items: center;
        gap: 0.7rem;
        box-shadow: 0 5px 18px rgba(0,0,0,0.15);
    }

    .btn-search {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
    }

    .btn-search:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
    }

    .btn-clear {
        background: linear-gradient(135deg, #6c757d, #5a6268);
        color: white;
    }

    .btn-clear:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 25px rgba(108, 117, 125, 0.3);
    }

    .tip-banner {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        color: white;
        padding: 1.3rem 1.8rem;
        border-radius: 16px;
        margin-bottom: 2rem;
        display: flex;
        align-items: center;
        gap: 1.2rem;
        box-shadow: 0 5px 20px rgba(79, 172, 254, 0.25);
    }

    .tip-icon {
        font-size: 2.2rem;
        flex-shrink: 0;
    }

    .tip-content {
        font-size: 1.05rem;
        line-height: 1.5;
    }

    .tip-content strong {
        font-weight: 800;
    }

    @media (max-width: 768px) {
        .hero-title { font-size: 2rem; }
        .filters-container, .date-cards-grid, .type-selector { grid-template-columns: 1fr; }
        .date-row { grid-template-columns: 1fr; }
    }
</style>

<div class="report-page">
    <div class="container-fluid">
        <!-- Hero Banner -->
        <div class="hero-banner">
            <div class="hero-content">
                <div class="hero-icon">🔍</div>
                <h1 class="hero-title">
                    Advanced Search Engine
                </h1>
                <p class="hero-subtitle">
                    Powerful multi-criteria trademark search with intelligent filtering
                </p>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="quick-stats">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-filter"></i></div>
                <div class="stat-number">7</div>
                <div class="stat-label">Filter Options</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-calendar"></i></div>
                <div class="stat-number">3</div>
                <div class="stat-label">Date Ranges</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-search"></i></div>
                <div class="stat-number">4</div>
                <div class="stat-label">Search Types</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-bolt"></i></div>
                <div class="stat-number">⚡</div>
                <div class="stat-label">Fast Results</div>
            </div>
        </div>

        <!-- Tip Banner -->
        <div class="tip-banner">
            <div class="tip-icon">💡</div>
            <div class="tip-content">
                <strong>Pro Tip:</strong> Combine multiple filters for precise results. 
                Select at least one filter or enter a search term to begin your advanced search.
            </div>
        </div>

        <form action="{{ route('trademarkstkts.report') }}" method="GET" id="searchForm">
            <!-- Filters Section -->
            <div class="main-card">
                <div class="section-divider">
                    <div class="section-badge">
                        <i class="fas fa-sliders-h"></i>
                        FILTERS
                    </div>
                    <h2 class="section-heading">Quick Filters</h2>
                </div>

                <div class="filters-container">
                    <!-- Procedures -->
                    <div class="filter-item" data-filter="procedures">
                        <div class="filter-header">
                            <div class="filter-icon-box"><i class="fas fa-tasks"></i></div>
                            Procedures
                        </div>
                        <select class="select2" name="procedures">
                            <option value="0">All Procedures</option>
                            @foreach ($procedures as $procedure)
                                <option value="{{ $procedure->id }}">{{ $procedure->procedure_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Status -->
                    <div class="filter-item" data-filter="methodes">
                        <div class="filter-header">
                            <div class="filter-icon-box"><i class="fas fa-flag"></i></div>
                            Status
                        </div>
                        <select class="select2" name="methodes">
                            <option value="0">All Status</option>
                            @foreach ($methodes as $methode)
                                <option value="{{ $methode->id }}">{{ $methode->_methode_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Associates -->
                    <div class="filter-item" data-filter="associates">
                        <div class="filter-header">
                            <div class="filter-icon-box"><i class="fas fa-handshake"></i></div>
                            Associates
                        </div>
                        <select class="select2" name="associates">
                            <option value="0">All Associates</option>
                            @foreach ($associates as $associate)
                                <option value="{{ $associate->id }}">{{ $associate->associate_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Countries -->
                    <div class="filter-item" data-filter="countries">
                        <div class="filter-header">
                            <div class="filter-icon-box"><i class="fas fa-globe"></i></div>
                            Countries
                        </div>
                        <select class="select2" name="countries">
                            <option value="0">All Countries</option>
                            @foreach ($countries as $country)
                                <option value="{{ $country->id }}">{{ $country->country_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Clients -->
                    <div class="filter-item" data-filter="clients">
                        <div class="filter-header">
                            <div class="filter-icon-box"><i class="fas fa-building"></i></div>
                            Clients
                        </div>
                        <select class="select2" name="clients">
                            <option value="0">All Clients</option>
                            @foreach ($clients as $client)
                                <option value="{{ $client->id }}">{{ $client->client_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Users -->
                    <div class="filter-item" data-filter="users">
                        <div class="filter-header">
                            <div class="filter-icon-box"><i class="fas fa-user"></i></div>
                            Users
                        </div>
                        <select class="select2" name="users">
                            <option value="0">All Users</option>
                            @foreach ($users as $user)
                                <option value="{{ $user->id }}">{{ $user->username }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Applicants -->
                    <div class="filter-item" data-filter="applicant">
                        <div class="filter-header">
                            <div class="filter-icon-box"><i class="fas fa-user-tie"></i></div>
                            Applicants
                        </div>
                        <select class="select2" name="applicant">
                            <option value="0">All Applicants</option>
                            @foreach ($applicants as $applicant)
                                <option value="{{ $applicant->id }}">{{ $applicant->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Approval Status -->
                    <div class="filter-item" data-filter="approval_status">
                        <div class="filter-header">
                            <div class="filter-icon-box"><i class="fas fa-check-circle"></i></div>
                            Approval Status
                        </div>
                        <select class="select2" name="approval_status">
                            <option value="">All Approval Status</option>
                            <option value="pending">Pending</option>
                            <option value="approved">Approved</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                    
                    @include('trademarks::partials.actions-timeline-filter', ['mode' => 'checkbox'])
                </div>
            </div>

            <!-- Date Ranges -->
            <div class="date-range-section">
                <div class="section-divider">
                    <div class="section-badge">
                        <i class="fas fa-calendar-alt"></i>
                        DATES
                    </div>
                    <h2 class="section-heading">Date Range Filters</h2>
                </div>

                <div class="date-cards-grid">
                    <!-- Filing Date -->
                    <div class="date-range-card" data-range="filing">
                        <div class="date-card-title">
                            <i class="fas fa-file-invoice"></i>
                            Filing Date Range
                        </div>
                        <div class="date-row">
                            <div class="date-field">
                                <label>From Date</label>
                                <input type="date" name="starts_at" class="date-input" value="{{ request('starts_at') }}">
                            </div>
                            <div class="date-field">
                                <label>To Date</label>
                                <input type="date" name="ends_at" class="date-input" value="{{ request('ends_at') }}">
                            </div>
                        </div>
                    </div>

                    <!-- Creation Date -->
                    <div class="date-range-card" data-range="creation">
                        <div class="date-card-title">
                            <i class="fas fa-plus-circle"></i>
                            Creation Date Range
                        </div>
                        <div class="date-row">
                            <div class="date-field">
                                <label>From Date</label>
                                <input type="date" name="starts_create_at" class="date-input" value="{{ request('starts_create_at') }}">
                            </div>
                            <div class="date-field">
                                <label>To Date</label>
                                <input type="date" name="ends_create_at" class="date-input" value="{{ request('ends_create_at') }}">
                            </div>
                        </div>
                    </div>

                    <!-- Renewal Date -->
                    <div class="date-range-card" data-range="renewal">
                        <div class="date-card-title">
                            <i class="fas fa-sync-alt"></i>
                            Renewal Date Range
                        </div>
                        <div class="date-row">
                            <div class="date-field">
                                <label>From Date</label>
                                <input type="date" name="starts_renewal" class="date-input" value="{{ request('starts_renewal') }}">
                            </div>
                            <div class="date-field">
                                <label>To Date</label>
                                <input type="date" name="ends_renewal" class="date-input" value="{{ request('ends_renewal') }}">
                            </div>
                        </div>
                    </div>
                    
                    @include('trademarks::partials.actions-timeline-filter', ['mode' => 'date_range'])
                </div>
            </div>

            @include('trademarks::partials.report-columns-selector')

            <!-- Search Section -->
            <div class="search-panel">
                <div class="section-divider">
                    <div class="section-badge">
                        <i class="fas fa-search"></i>
                        SEARCH
                    </div>
                    <h2 class="section-heading">Search Criteria</h2>
                </div>

                <!-- Type Selector -->
                <div class="type-selector">
                    <label class="type-btn">
                        <input type="radio" name="type" value="1">
                        <div class="type-btn-icon">🏷️</div>
                        <div class="type-btn-text">TM Name</div>
                    </label>
                    <label class="type-btn">
                        <input type="radio" name="type" value="2">
                        <div class="type-btn-icon">📊</div>
                        <div class="type-btn-text">AIPT Ref</div>
                    </label>
                    <label class="type-btn">
                        <input type="radio" name="type" value="3">
                        <div class="type-btn-icon">📄</div>
                        <div class="type-btn-text">Filing No</div>
                    </label>
                    <label class="type-btn">
                        <input type="radio" name="type" value="4">
                        <div class="type-btn-icon">®️</div>
                        <div class="type-btn-text">Register No</div>
                    </label>
                </div>

                <!-- Search Box -->
                <div class="search-wrapper">
                    <input type="search" 
                           class="search-field" 
                           name="search" 
                           placeholder="Type your search keywords here..."
                           id="searchInput">
                    <button type="submit" class="search-submit">
                        <i class="fas fa-search"></i> SEARCH
                    </button>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="actions-row">
                <button type="submit" class="action-btn btn-search">
                    <i class="fas fa-rocket"></i>
                    Execute Search
                </button>
                <button type="button" class="action-btn btn-clear" onclick="clearAllFilters()">
                    <i class="fas fa-redo"></i>
                    Reset All
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Optimized Scripts -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
// Fast initialization
$(document).ready(function() {
    // Minimal Select2 config for speed
    $('.select2').select2({
        width: '100%',
        minimumResultsForSearch: 10,
        placeholder: 'Select...'
    });

    // Efficient event handling with delegation
    $(document).on('change', 'select', function() {
        $(this).closest('.filter-item').toggleClass('selected', $(this).val() != '0');
    });

    $(document).on('change', '.date-input', function() {
        const card = $(this).closest('.date-range-card');
        const hasValue = card.find('.date-input').filter(function() { 
            return this.value; 
        }).length > 0;
        card.toggleClass('has-value', hasValue);
    });

    // Type button selection
    $('.type-btn').on('click', function() {
        $('.type-btn').removeClass('active');
        $(this).addClass('active');
        $(this).find('input').prop('checked', true);
    });

    // Simple validation
    $('#searchForm').on('submit', function(e) {
        const hasInput = $('#searchInput').val().trim();
        const hasFilter = $('select').filter(function() { 
            return $(this).val() != '0' && $(this).val() != ''; 
        }).length > 0;
        const hasDate = $('.date-input').filter(function() { 
            return this.value; 
        }).length > 0;
        const hasColumns = $('.column-checkbox:checked').length > 0;

        if (!hasInput && !hasFilter && !hasDate) {
            e.preventDefault();
            alert('⚠️ Please select at least one filter, date range, or enter a search term.');
            return;
        }

        if (!hasColumns) {
            e.preventDefault();
            alert('⚠️ Please select at least one column to display.');
            return;
        }

        const selected = [];
        $('#sortableColumns .column-item').each(function() {
            const cb = $(this).find('.column-checkbox');
            if (cb.is(':checked')) selected.push(cb.val());
        });

        $(this).find('input[name="selected_columns"]').remove();
        $('<input>').attr({
            type: 'hidden',
            name: 'selected_columns',
            value: selected.join(',')
        }).appendTo(this);
    });

    if ($('#sortableColumns').length && $.fn.sortable) {
        $('#sortableColumns').sortable({
            handle: '.drag-handle',
            placeholder: 'sortable-placeholder',
        });
    }

    $('#selectAllColumns').on('click', function() {
        $('.column-checkbox').prop('checked', true);
    });
    $('#deselectAllColumns').on('click', function() {
        $('.column-checkbox').prop('checked', false);
    });
});

// Fast reset
function clearAllFilters() {
    $('.select2').val('0').trigger('change');
    $('.filter-item').removeClass('selected');
    $('.date-input').val('');
    $('.date-range-card').removeClass('has-value');
    $('#searchInput').val('');
    $('.type-btn').removeClass('active');
    $('input[type="radio"]').prop('checked', false);
}
</script>
@endsection
