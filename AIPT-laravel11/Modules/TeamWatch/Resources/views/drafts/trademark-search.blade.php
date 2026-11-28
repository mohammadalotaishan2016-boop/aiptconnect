<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Professional Trademark Search - TeamWatch</title>

    @include('teamwatch::layouts.headerscript')
    
    <style>
        /* Professional Search Styles */
        .search-hero {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 2rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
        }
        
        .search-hero h2 {
            color: #fff;
            margin-bottom: 0.5rem;
        }
        
        .search-hero p {
            color: rgba(255,255,255,0.8);
            margin-bottom: 0;
        }
        
        .search-input-group {
            position: relative;
        }
        
        .search-input-group .form-control {
            padding-left: 50px;
            height: 60px;
            font-size: 1.1rem;
            border-radius: 30px;
            border: none;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
        }
        
        .search-input-group .search-icon {
            position: absolute;
            left: 20px;
            top: 50%;
            transform: translateY(-50%);
            color: #667eea;
            font-size: 1.2rem;
            z-index: 10;
        }
        
        .search-input-group .btn-search {
            position: absolute;
            right: 5px;
            top: 5px;
            bottom: 5px;
            border-radius: 25px;
            padding: 0 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        
        .search-input-group .btn-search:hover {
            background: linear-gradient(135deg, #5a6fd6 0%, #6a4190 100%);
        }
        
        .filter-card {
            border: none;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            border-radius: 10px;
        }
        
        .filter-card .card-header {
            background: #f8f9fa;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }
        
        .filter-card .card-header:hover {
            background: #f1f3f5;
        }
        
        .filter-section {
            border-bottom: 1px solid #eee;
            padding-bottom: 1rem;
            margin-bottom: 1rem;
        }
        
        .filter-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        .filter-label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 0.5rem;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-card {
            border: none;
            border-radius: 10px;
            overflow: hidden;
            transition: transform 0.2s;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
        }
        
        .results-card {
            border: none;
            box-shadow: 0 2px 15px rgba(0,0,0,0.08);
            border-radius: 10px;
        }
        
        .results-card .card-header {
            background: #fff;
            border-bottom: 2px solid #667eea;
        }
        
        .trademark-row {
            transition: background-color 0.15s;
        }
        
        .trademark-row:hover {
            background-color: #f8f9fa;
        }
        
        .trademark-logo {
            width: 60px;
            height: 60px;
            object-fit: contain;
            border-radius: 8px;
            background: #f8f9fa;
            padding: 5px;
        }
        
        .trademark-logo-placeholder {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8f9fa;
            border-radius: 8px;
            color: #adb5bd;
        }
        
        .badge-class {
            background: #e9ecef;
            color: #495057;
            font-weight: 500;
            padding: 0.4em 0.8em;
        }
        
        .badge-country {
            background: #e3f2fd;
            color: #1976d2;
        }
        
        .badge-linked {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .badge-not-linked {
            background: #fafafa;
            color: #757575;
        }
        
        .search-mode-btn {
            border-radius: 20px;
            padding: 0.25rem 0.75rem;
            font-size: 0.8rem;
            margin-right: 0.25rem;
            margin-bottom: 0.25rem;
            transition: all 0.2s ease;
        }
        
        .search-mode-btn.active {
            background: #667eea !important;
            border-color: #667eea !important;
            color: #fff !important;
        }
        
        .search-mode-btn input[type="checkbox"] {
            display: none;
        }
        
        .btn-group-toggle .search-mode-btn:not(:first-child) {
            margin-left: 5px;
        }
        
        .btn-group-toggle {
            flex-wrap: wrap;
            justify-content: center;
        }
        
        @media (max-width: 768px) {
            .btn-group-toggle .search-mode-btn {
                margin-bottom: 5px;
            }
        }
        
        .relevance-bar {
            height: 4px;
            background: #e9ecef;
            border-radius: 2px;
            overflow: hidden;
        }
        
        .relevance-bar .bar {
            height: 100%;
            background: linear-gradient(90deg, #28a745, #667eea);
            border-radius: 2px;
        }
        
        .meta-info {
            font-size: 0.85rem;
            color: #6c757d;
        }
        
        .autocomplete-suggestions {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: #fff;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        
        .autocomplete-suggestions.show {
            display: block;
        }
        
        .suggestion-item {
            padding: 0.75rem 1.25rem;
            cursor: pointer;
            border-bottom: 1px solid #f1f3f5;
        }
        
        .suggestion-item:hover {
            background: #f8f9fa;
        }
        
        .suggestion-item:last-child {
            border-bottom: none;
        }
        
        .suggestion-type {
            font-size: 0.7rem;
            text-transform: uppercase;
            color: #6c757d;
        }
        
        .applied-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-bottom: 1rem;
        }
        
        .filter-tag {
            display: inline-flex;
            align-items: center;
            padding: 0.25rem 0.75rem;
            background: #e9ecef;
            border-radius: 20px;
            font-size: 0.85rem;
        }
        
        .filter-tag .remove-filter {
            margin-left: 0.5rem;
            cursor: pointer;
            color: #dc3545;
        }
        
        .filter-tag .remove-filter:hover {
            color: #bd2130;
        }
        
        @media (max-width: 768px) {
            .search-hero {
                padding: 1rem;
            }
            
            .search-input-group .form-control {
                height: 50px;
                font-size: 1rem;
            }
            
            .search-input-group .btn-search {
                padding: 0 15px;
            }
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

    <!-- Preloader -->
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
    </div>

    <!-- Navbar -->
    @include('teamwatch::layouts.navbar')

    <!-- Main Sidebar Container -->
    @include('teamwatch::layouts.sidebar')

    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Professional Trademark Search</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('tmw.index') }}">TeamWatch</a></li>
                            <li class="breadcrumb-item active">Trademark Search</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">

                @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle mr-2"></i>
                    {{ session('error') }}
                    <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                @endif

                <!-- Search Hero Section -->
                <div class="search-hero">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h2><i class="fas fa-search mr-2"></i>Find Trademarks</h2>
                            <p>Search across trademark names, references, clients, applicants, and more with intelligent matching.</p>
                        </div>
                        <div class="col-md-4 text-right">
                            <span class="badge badge-light px-3 py-2">
                                <i class="fas fa-database mr-1"></i>
                                {{ number_format($statistics['total_trademarks'] ?? 0) }} Trademarks
                            </span>
                        </div>
                    </div>
                    
                    <!-- Quick Search Form -->
                    <form id="quickSearchForm" action="{{ route('tmw.trademark.search') }}" method="GET" class="mt-4">
                        <div class="search-input-group">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" 
                                   class="form-control" 
                                   name="q" 
                                   id="quickSearch"
                                   placeholder="Search by trademark name, reference, client, applicant..."
                                   value="{{ request('q') }}"
                                   autocomplete="off">
                            <button type="submit" class="btn btn-primary btn-search">
                                <i class="fas fa-search mr-1"></i>Search
                            </button>
                            <!-- Autocomplete suggestions -->
                            <div class="autocomplete-suggestions" id="suggestions"></div>
                        </div>
                        
                        <!-- Search Mode Selection (Multiple) -->
                        @php
                            $activeModes = (array) request('search_mode', ['smart']);
                            if (empty($activeModes) || $activeModes === ['']) {
                                $activeModes = ['smart'];
                            }
                        @endphp
                        <div class="mt-3 text-center">
                            <span class="text-white-50 mr-2">Search Modes (select multiple):</span>
                            <div class="btn-group btn-group-toggle" data-toggle="buttons">
                                <label class="btn btn-sm search-mode-btn {{ in_array('smart', $activeModes) ? 'btn-light active' : 'btn-outline-light' }}">
                                    <input type="checkbox" name="search_mode[]" value="smart" {{ in_array('smart', $activeModes) ? 'checked' : '' }} autocomplete="off">
                                    <i class="fas fa-magic mr-1"></i>Smart
                                </label>
                                <label class="btn btn-sm search-mode-btn {{ in_array('exact', $activeModes) ? 'btn-light active' : 'btn-outline-light' }}">
                                    <input type="checkbox" name="search_mode[]" value="exact" {{ in_array('exact', $activeModes) ? 'checked' : '' }} autocomplete="off">
                                    <i class="fas fa-equals mr-1"></i>Exact
                                </label>
                                <label class="btn btn-sm search-mode-btn {{ in_array('phonetic', $activeModes) ? 'btn-light active' : 'btn-outline-light' }}">
                                    <input type="checkbox" name="search_mode[]" value="phonetic" {{ in_array('phonetic', $activeModes) ? 'checked' : '' }} autocomplete="off">
                                    <i class="fas fa-volume-up mr-1"></i>Phonetic
                                </label>
                                <label class="btn btn-sm search-mode-btn {{ in_array('partial', $activeModes) ? 'btn-light active' : 'btn-outline-light' }}">
                                    <input type="checkbox" name="search_mode[]" value="partial" {{ in_array('partial', $activeModes) ? 'checked' : '' }} autocomplete="off">
                                    <i class="fas fa-asterisk mr-1"></i>Partial
                                </label>
                                <label class="btn btn-sm search-mode-btn {{ in_array('starts_with', $activeModes) ? 'btn-light active' : 'btn-outline-light' }}">
                                    <input type="checkbox" name="search_mode[]" value="starts_with" {{ in_array('starts_with', $activeModes) ? 'checked' : '' }} autocomplete="off">
                                    <i class="fas fa-arrow-right mr-1"></i>Starts
                                </label>
                                <label class="btn btn-sm search-mode-btn {{ in_array('ends_with', $activeModes) ? 'btn-light active' : 'btn-outline-light' }}">
                                    <input type="checkbox" name="search_mode[]" value="ends_with" {{ in_array('ends_with', $activeModes) ? 'checked' : '' }} autocomplete="off">
                                    <i class="fas fa-arrow-left mr-1"></i>Ends
                                </label>
                            </div>
                            <div class="mt-2">
                                <small class="text-white-50">
                                    <i class="fas fa-info-circle mr-1"></i>
                                    Select multiple modes for broader search. "Smart" combines Exact + Partial + Phonetic.
                                </small>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="row">
                    <!-- Filters Sidebar -->
                    <div class="col-lg-3">
                        <!-- Advanced Filters Card -->
                        <div class="card filter-card">
                            <div class="card-header" data-toggle="collapse" data-target="#advancedFilters">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-sliders-h mr-2"></i>Advanced Filters
                                    <i class="fas fa-chevron-down float-right"></i>
                                </h5>
                            </div>
                            <div class="collapse show" id="advancedFilters">
                                <div class="card-body">
                                    <form id="advancedSearchForm" action="{{ route('tmw.trademark.search') }}" method="GET">
                                        <!-- Preserve quick search term -->
                                        <input type="hidden" name="q" value="{{ request('q') }}">
                                        @php $advModes = (array) request('search_mode', ['smart']); @endphp
                                        @foreach($advModes as $mode)
                                            <input type="hidden" name="search_mode[]" value="{{ $mode }}"  class="adv-search-mode">
                                        @endforeach
                                        
                                        <!-- Trademark Name -->
                                        <div class="filter-section">
                                            <label class="filter-label">Trademark Name</label>
                                            <input type="text" class="form-control form-control-sm" name="trademark_name" 
                                                   value="{{ request('trademark_name') }}" placeholder="Enter trademark name...">
                                        </div>
                                        
                                        <!-- References -->
                                        <div class="filter-section">
                                            <label class="filter-label">References</label>
                                            <input type="text" class="form-control form-control-sm mb-2" name="aiptref" 
                                                   value="{{ request('aiptref') }}" placeholder="AIPT Reference">
                                            <input type="text" class="form-control form-control-sm mb-2" name="clientref" 
                                                   value="{{ request('clientref') }}" placeholder="Client Reference">
                                            <input type="text" class="form-control form-control-sm mb-2" name="register_no" 
                                                   value="{{ request('register_no') }}" placeholder="Registration Number">
                                            <input type="text" class="form-control form-control-sm" name="filing_no" 
                                                   value="{{ request('filing_no') }}" placeholder="Filing Number">
                                        </div>
                                        
                                        <!-- Country -->
                                        <div class="filter-section">
                                            <label class="filter-label">Country</label>
                                            <select class="form-control form-control-sm select2" name="country_id[]" multiple data-placeholder="Select countries...">
                                                @if(isset($filters['countries']))
                                                    @foreach($filters['countries'] as $country)
                                                        <option value="{{ $country->id }}" {{ in_array($country->id, (array)request('country_id', [])) ? 'selected' : '' }}>
                                                            {{ $country->country_name }} ({{ $country->code }})
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </div>
                                        
                                        <!-- Nice Class -->
                                        <div class="filter-section">
                                            <label class="filter-label">Nice Classification</label>
                                            <select class="form-control form-control-sm select2" name="class" data-placeholder="Select class...">
                                                <option value="">All Classes</option>
                                                @if(isset($filters['classes']))
                                                    @foreach($filters['classes'] as $class)
                                                        <option value="{{ $class['value'] }}" {{ request('class') == $class['value'] ? 'selected' : '' }}>
                                                            Class {{ $class['value'] }} - {{ $class['description'] }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </div>
                                        
                                        <!-- Client -->
                                        <div class="filter-section">
                                            <label class="filter-label">Client</label>
                                            <select class="form-control form-control-sm select2" name="client_id" data-placeholder="Select client...">
                                                <option value="">All Clients</option>
                                                @if(isset($filters['clients']))
                                                    @foreach($filters['clients'] as $client)
                                                        <option value="{{ $client->id }}" {{ request('client_id') == $client->id ? 'selected' : '' }}>
                                                            {{ $client->client_name }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </div>
                                        
                                        <!-- Applicant -->
                                        <div class="filter-section">
                                            <label class="filter-label">Applicant</label>
                                            <select class="form-control form-control-sm select2" name="applicant_id" data-placeholder="Select applicant...">
                                                <option value="">All Applicants</option>
                                                @if(isset($filters['applicants']))
                                                    @foreach($filters['applicants'] as $applicant)
                                                        <option value="{{ $applicant->id }}" {{ request('applicant_id') == $applicant->id ? 'selected' : '' }}>
                                                            {{ $applicant->name }}
                                                        </option>
                                                    @endforeach
                                                @endif
                                            </select>
                                        </div>
                                        
                                        <!-- Filing Date Range -->
                                        <div class="filter-section">
                                            <label class="filter-label">Filing Date Range</label>
                                            <div class="row">
                                                <div class="col-6">
                                                    <input type="date" class="form-control form-control-sm" name="filing_date_from" 
                                                           value="{{ request('filing_date_from') }}" placeholder="From">
                                                </div>
                                                <div class="col-6">
                                                    <input type="date" class="form-control form-control-sm" name="filing_date_to" 
                                                           value="{{ request('filing_date_to') }}" placeholder="To">
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Additional Filters -->
                                        <div class="filter-section">
                                            <label class="filter-label">Additional Filters</label>
                                            <div class="custom-control custom-checkbox mb-2">
                                                <input type="checkbox" class="custom-control-input" id="hasLogo" name="has_logo" value="1" {{ request('has_logo') ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="hasLogo">Has Logo</label>
                                            </div>
                                            <div class="custom-control custom-checkbox">
                                                <input type="checkbox" class="custom-control-input" id="linkedToCase" name="linked_to_case" value="1" {{ request('linked_to_case') ? 'checked' : '' }}>
                                                <label class="custom-control-label" for="linkedToCase">Linked to Case</label>
                                            </div>
                                        </div>
                                        
                                        <!-- Action Buttons -->
                                        <div class="mt-3">
                                            <button type="submit" class="btn btn-primary btn-block">
                                                <i class="fas fa-search mr-1"></i>Apply Filters
                                            </button>
                                            <a href="{{ route('tmw.trademark.search') }}" class="btn btn-outline-secondary btn-block">
                                                <i class="fas fa-times mr-1"></i>Clear All
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Quick Stats Card -->
                        <div class="card filter-card mt-3">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-bar mr-2"></i>Quick Stats
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Total Trademarks</span>
                                    <strong>{{ number_format($statistics['total_trademarks'] ?? 0) }}</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">With Logo</span>
                                    <strong>{{ number_format($statistics['total_with_logo'] ?? 0) }}</strong>
                                </div>
                                <div class="d-flex justify-content-between mb-2">
                                    <span class="text-muted">Linked to Cases</span>
                                    <strong>{{ number_format($statistics['total_linked_to_cases'] ?? 0) }}</strong>
                                </div>
                                <div class="d-flex justify-content-between">
                                    <span class="text-muted">Countries</span>
                                    <strong>{{ number_format($statistics['countries_count'] ?? 0) }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Results Section -->
                    <div class="col-lg-9">
                        <!-- Applied Filters & Search Modes -->
                        @php
                            $hasActiveFilters = !empty($meta['filters_applied']);
                            $searchModes = (array) request('search_mode', ['smart']);
                            $hasSearchModes = request('q') && !empty($searchModes);
                        @endphp
                        
                        @if($hasActiveFilters || $hasSearchModes)
                        <div class="applied-filters">
                            @if($hasSearchModes)
                                <span class="text-muted mr-2">Search Modes:</span>
                                @foreach($searchModes as $mode)
                                    @if($mode)
                                    <span class="filter-tag" style="background: #e3f2fd; color: #1976d2;">
                                        <i class="fas fa-{{ $mode === 'phonetic' ? 'volume-up' : ($mode === 'exact' ? 'equals' : ($mode === 'partial' ? 'asterisk' : ($mode === 'starts_with' ? 'arrow-right' : ($mode === 'ends_with' ? 'arrow-left' : 'magic')))) }} mr-1"></i>
                                        {{ ucfirst(str_replace('_', ' ', $mode)) }}
                                    </span>
                                    @endif
                                @endforeach
                            @endif
                            
                            @if($hasActiveFilters)
                                <span class="text-muted mr-2 ml-3">Filters:</span>
                                @foreach($meta['filters_applied'] as $key => $value)
                                    <span class="filter-tag">
                                        {{ ucfirst(str_replace('_', ' ', $key)) }}: {{ is_array($value) ? implode(', ', $value) : $value }}
                                        <i class="fas fa-times remove-filter" data-filter="{{ $key }}"></i>
                                    </span>
                                @endforeach
                            @endif
                        </div>
                        @endif

                        <!-- Results Card -->
                        <div class="card results-card">
                            <div class="card-header">
                                <div class="row align-items-center">
                                    <div class="col-md-6">
                                        <h5 class="card-title mb-0">
                                            <i class="fas fa-list mr-2"></i>Search Results
                                            @if(isset($meta['total']))
                                                <span class="badge badge-primary ml-2">{{ number_format($meta['total']) }} found</span>
                                            @endif
                                            @if(isset($meta['execution_time_ms']))
                                                <small class="text-muted ml-2">({{ $meta['execution_time_ms'] }}ms)</small>
                                            @endif
                                        </h5>
                                    </div>
                                    <div class="col-md-6 text-right">
                                        <!-- Sort Options -->
                                        <div class="btn-group btn-group-sm mr-2">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-toggle="dropdown">
                                                <i class="fas fa-sort mr-1"></i>Sort by
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                <a class="dropdown-item {{ request('sort_by', 'relevance') == 'relevance' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['sort_by' => 'relevance']) }}">Relevance</a>
                                                <a class="dropdown-item {{ request('sort_by') == 'trademark_name' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['sort_by' => 'trademark_name', 'sort_dir' => 'asc']) }}">Trademark Name (A-Z)</a>
                                                <a class="dropdown-item {{ request('sort_by') == 'created_at' ? 'active' : '' }}" href="{{ request()->fullUrlWithQuery(['sort_by' => 'created_at', 'sort_dir' => 'desc']) }}">Newest First</a>
                                                <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['sort_by' => 'filing_date', 'sort_dir' => 'desc']) }}">Filing Date</a>
                                            </div>
                                        </div>
                                        
                                        <!-- Per Page -->
                                        <div class="btn-group btn-group-sm mr-2">
                                            <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-toggle="dropdown">
                                                {{ request('per_page', 25) }} per page
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['per_page' => 10]) }}">10</a>
                                                <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['per_page' => 25]) }}">25</a>
                                                <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['per_page' => 50]) }}">50</a>
                                                <a class="dropdown-item" href="{{ request()->fullUrlWithQuery(['per_page' => 100]) }}">100</a>
                                            </div>
                                        </div>
                                        
                                        <!-- Export Button -->
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-outline-success" id="exportBtn">
                                                <i class="fas fa-download mr-1"></i>Export
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body p-0">
                                @if(isset($results) && $results->count() > 0)
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th style="width: 80px;">Logo</th>
                                                    <th>Trademark</th>
                                                    <th>References</th>
                                                    <th>Class</th>
                                                    <th>Country</th>
                                                    <th>Client / Applicant</th>
                                                    <th>Status</th>
                                                    <th style="width: 120px;">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($results as $trademark)
                                                    <tr class="trademark-row">
                                                        <td>
                                                            @if($trademark->img_paths)
                                                                <img src="/public/TradeMarksLogo/{{ $trademark->img_paths }}" 
                                                                     class="trademark-logo" 
                                                                     alt="{{ $trademark->trademark_name }}"
                                                                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                                <div class="trademark-logo-placeholder" style="display: none;">
                                                                    <i class="fas fa-image"></i>
                                                                </div>
                                                            @else
                                                                <div class="trademark-logo-placeholder">
                                                                    <i class="fas fa-image"></i>
                                                                </div>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <strong class="d-block">{{ $trademark->trademark_name }}</strong>
                                                            @if(isset($trademark->relevance_score) && $trademark->relevance_score > 0)
                                                                <div class="relevance-bar mt-1" title="Relevance: {{ $trademark->relevance_score }}%">
                                                                    <div class="bar" style="width: {{ min($trademark->relevance_score, 100) }}%"></div>
                                                                </div>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="meta-info">
                                                                @if($trademark->aiptref)
                                                                    <div><strong>AIPT:</strong> {{ $trademark->aiptref }}</div>
                                                                @endif
                                                                @if($trademark->register_no)
                                                                    <div><strong>Reg:</strong> {{ $trademark->register_no }}</div>
                                                                @endif
                                                                @if($trademark->filing_no)
                                                                    <div><strong>Filing:</strong> {{ $trademark->filing_no }}</div>
                                                                @endif
                                                            </div>
                                                        </td>
                                                        <td>
                                                            @if($trademark->class)
                                                                <span class="badge badge-class">{{ $trademark->class }}</span>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            @if($trademark->country_name)
                                                                <span class="badge badge-country">
                                                                    {{ $trademark->country_code ?? '' }} {{ $trademark->country_name }}
                                                                </span>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="meta-info">
                                                                @if($trademark->client_name)
                                                                    <div><i class="fas fa-building mr-1 text-muted"></i>{{ Str::limit($trademark->client_name, 25) }}</div>
                                                                @endif
                                                                @if($trademark->applicant_name)
                                                                    <div><i class="fas fa-user mr-1 text-muted"></i>{{ Str::limit($trademark->applicant_name, 25) }}</div>
                                                                @endif
                                                            </div>
                                                        </td>
                                                        <td>
                                                            @if($trademark->is_linked_to_case)
                                                                <span class="badge badge-linked">
                                                                    <i class="fas fa-link mr-1"></i>Linked
                                                                </span>
                                                                @if($trademark->case_title)
                                                                    <small class="d-block text-muted mt-1" title="{{ $trademark->case_title }}">
                                                                        {{ Str::limit($trademark->case_title, 15) }}
                                                                    </small>
                                                                @endif
                                                            @else
                                                                <span class="badge badge-not-linked">Not Linked</span>
                                                            @endif
                                                        </td>
                                                        <td>
                                                            <div class="btn-group btn-group-sm">
                                                                <a href="{{ route('trademarkstkts.show', $trademark->id) }}" 
                                                                   class="btn btn-info" 
                                                                   title="View Details"
                                                                   target="_blank">
                                                                    <i class="fas fa-eye"></i>
                                                                </a>
                                                                <button type="button" 
                                                                        class="btn btn-success create-draft-btn" 
                                                                        data-id="{{ $trademark->id }}"
                                                                        data-name="{{ $trademark->trademark_name }}"
                                                                        title="Create Draft">
                                                                    <i class="fas fa-plus"></i>
                                                                </button>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    
                                    <!-- Pagination -->
                                    <div class="card-footer">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div class="text-muted">
                                                Showing {{ $results->firstItem() ?? 0 }} to {{ $results->lastItem() ?? 0 }} of {{ $results->total() }} results
                                            </div>
                                            <div>
                                                {{ $results->appends(request()->query())->links() }}
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <!-- No Results -->
                                    <div class="text-center py-5">
                                        <div class="text-muted">
                                            <i class="fas fa-search fa-4x mb-4"></i>
                                            <h4>No trademarks found</h4>
                                            <p class="mb-4">
                                                @if(request('q') || $meta['search_applied'] ?? false)
                                                    No trademarks match your search criteria.<br>
                                                    Try different keywords, check spelling, or use phonetic search.
                                                @else
                                                    Enter a search term or apply filters to find trademarks.
                                                @endif
                                            </p>
                                            <div class="mt-3">
                                                <a href="{{ route('tmw.trademark.search') }}" class="btn btn-primary">
                                                    <i class="fas fa-redo mr-1"></i>Reset Search
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card mt-3">
                    <div class="card-header">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-bolt mr-2"></i>Quick Actions
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <a href="{{ route('tmw.drafts.create') }}" class="btn btn-primary btn-block">
                                    <i class="fas fa-plus mr-2"></i>Create New Draft
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="{{ route('tmw.drafts.index') }}" class="btn btn-info btn-block">
                                    <i class="fas fa-list mr-2"></i>View All Drafts
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="{{ route('tmw.index') }}" class="btn btn-success btn-block">
                                    <i class="fas fa-tachometer-alt mr-2"></i>Dashboard
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="{{ route('tmw.drafts.exportOftFile') }}" class="btn btn-warning btn-block">
                                    <i class="fas fa-envelope mr-2"></i>Export Reports
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </section>
    </div>

    @include('teamwatch::layouts.footer')
</div>

@include('teamwatch::layouts.footerscript')

<script>
$(document).ready(function() {
    // Initialize Select2 for all select elements
    $('.select2').select2({
        theme: 'bootstrap4',
        allowClear: true,
        width: '100%'
    });

    // Search Mode Multi-Selection
    $('.search-mode-btn').on('click', function() {
        // Toggle active state
        $(this).toggleClass('btn-light active btn-outline-light');
        
        // Update hidden fields in advanced form
        updateAdvancedFormModes();
    });

    function updateAdvancedFormModes() {
        // Remove existing mode hidden fields
        $('#advancedSearchForm .adv-search-mode').remove();
        
        // Add selected modes
        $('input[name="search_mode[]"]:checked').each(function() {
            $('#advancedSearchForm').append(
                '<input type="hidden" name="search_mode[]" value="' + $(this).val() + '" class="adv-search-mode">'
            );
        });
        
        // If no modes selected, default to smart
        if ($('input[name="search_mode[]"]:checked').length === 0) {
            $('#advancedSearchForm').append(
                '<input type="hidden" name="search_mode[]" value="smart" class="adv-search-mode">'
            );
        }
    }

    // Initialize on page load
    updateAdvancedFormModes();

    // Autocomplete Suggestions
    let suggestionTimeout;
    $('#quickSearch').on('input', function() {
        clearTimeout(suggestionTimeout);
        const term = $(this).val();
        
        if (term.length < 2) {
            $('#suggestions').removeClass('show').empty();
            return;
        }
        
        suggestionTimeout = setTimeout(function() {
            $.get('{{ route("tmw.trademark.suggestions") }}', { term: term })
                .done(function(response) {
                    if (response.success && response.suggestions.length > 0) {
                        let html = '';
                        response.suggestions.forEach(function(item) {
                            html += `<div class="suggestion-item" data-value="${item.value}">
                                <span class="suggestion-type">${item.type}</span>
                                <div>${item.value}</div>
                            </div>`;
                        });
                        $('#suggestions').html(html).addClass('show');
                    } else {
                        $('#suggestions').removeClass('show').empty();
                    }
                });
        }, 300);
    });

    // Handle suggestion click
    $(document).on('click', '.suggestion-item', function() {
        $('#quickSearch').val($(this).data('value'));
        $('#suggestions').removeClass('show').empty();
        $('#quickSearchForm').submit();
    });

    // Hide suggestions on click outside
    $(document).on('click', function(e) {
        if (!$(e.target).closest('.search-input-group').length) {
            $('#suggestions').removeClass('show');
        }
    });

    // Create Draft Button
    $('.create-draft-btn').on('click', function() {
        const id = $(this).data('id');
        const name = $(this).data('name');
        
        if (confirm(`Create a draft for "${name}"?`)) {
            window.location.href = "{{ route('tmw.drafts.autofiled') }}?id=" + id;
        }
    });

    // Export Button
    $('#exportBtn').on('click', function() {
        const currentUrl = new URL(window.location.href);
        currentUrl.pathname = "{{ route('tmw.trademark.export') }}";
        currentUrl.searchParams.set('format', 'csv');
        window.location.href = currentUrl.toString();
    });

    // Remove Filter Tag
    $(document).on('click', '.remove-filter', function() {
        const filterKey = $(this).data('filter');
        const currentUrl = new URL(window.location.href);
        currentUrl.searchParams.delete(filterKey);
        window.location.href = currentUrl.toString();
    });

    // Search Form Loading State
    $('#quickSearchForm, #advancedSearchForm').on('submit', function() {
        $(this).find('button[type="submit"]').html('<i class="fas fa-spinner fa-spin mr-1"></i>Searching...');
        $(this).find('button[type="submit"]').prop('disabled', true);
    });

    // Highlight search terms in results
    @if(request('q'))
        highlightSearchTerms('{{ addslashes(request("q")) }}');
    @endif
});

function highlightSearchTerms(term) {
    if (!term) return;
    
    const regex = new RegExp('(' + term.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
    
    // Only highlight the Trademark column (2nd column)
    $('.trademark-row td:nth-child(2)').each(function() {
        const $td = $(this);
        const $strong = $td.find('strong');
        if ($strong.length > 0) {
            const text = $strong.text();
            if (text.toLowerCase().includes(term.toLowerCase())) {
                $strong.html(text.replace(regex, '<mark class="bg-warning px-1">$1</mark>'));
            }
        }
    }); 
}
</script>

</body>
</html>
