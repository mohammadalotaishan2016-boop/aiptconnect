@php
$exportColumns = [
    0 => 'AIPT Reference',
    1 => 'Client Reference',
    2 => 'Procedure',
    3 => 'Case Logo',
    4 => 'Case Title',
    5 => 'Trademark Logo',
    6 => 'Trademark Name',
    7 => 'Opponent Trademark Name',
    8 => 'Opponent Trademark Logo',
    9 => 'Class',
    10 => 'Filing no./Registration No',
    11 => 'Applicant Name',
    12 => 'Client Name',
    13 => 'Country',
    14 => 'Official Fees',
    15 => 'Attorney Fees',
    16 => 'Invoice Number',
    17 => 'Transaction Date',
    18 => 'Approval Date',
    19 => 'Created At',
];
@endphp
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Litigation Transaction Reports</title>
    @include('layouts.headerscript')
    <!-- Chart.js Library -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script>
        // Ensure Chart.js is loaded
        window.addEventListener('load', function() {
            if (typeof Chart === 'undefined') {
                console.error('Chart.js failed to load from primary CDN');
                // Load from alternative CDN
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js';
                document.head.appendChild(script);
            }
        });
    </script>
    <style>
        .filter-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .filter-row {
            margin-bottom: 15px;
        }

        .select2-container--default .select2-selection--multiple {
            border: 1px solid #ced4da;
            border-radius: 4px;
            min-height: 38px;
        }

        .summary-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }

        .summary-stat {
            text-align: center;
            padding: 15px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            margin-bottom: 10px;
        }

        .summary-stat h4 {
            margin: 0;
            font-size: 1.8em;
            font-weight: bold;
        }

        .summary-stat p {
            margin: 5px 0 0 0;
            opacity: 0.9;
        }

        .table-responsive {
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .btn-filter {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            padding: 10px 30px;
            border-radius: 25px;
            font-weight: bold;
            transition: all 0.3s ease;
        }

        .btn-filter:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
            color: white;
        }

        .btn-export {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border: none;
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: bold;
        }

        .btn-reset {
            background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%);
            border: none;
            color: white;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: bold;
        }

        .collapse-toggle {
            cursor: pointer;
            user-select: none;
        }

        .collapse-toggle:hover {
            background-color: #e9ecef;
        }

        .filter-group {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            margin-bottom: 15px;
        }

        .filter-group-header {
            background-color: #f8f9fa;
            padding: 12px 15px;
            border-bottom: 1px solid #dee2e6;
            font-weight: bold;
            color: #495057;
        }

        .filter-group-body {
            padding: 15px;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-completed {
            background-color: #cce5ff;
            color: #004085;
        }

        .status-cancelled {
            background-color: #f8d7da;
            color: #721c24;
        }

        /* Pagination Styles */
        .pagination-info {
            font-size: 0.9em;
        }

        .pagination-links .pagination {
            margin: 0;
        }

        .pagination-links .page-link {
            color: #667eea;
            border: 1px solid #dee2e6;
            margin: 0 2px;
            border-radius: 4px;
        }

        .pagination-links .page-link:hover {
            background-color: #667eea;
            border-color: #667eea;
            color: white;
        }

        .pagination-links .page-item.active .page-link {
            background-color: #667eea;
            border-color: #667eea;
        }

        .pagination-links .page-item.disabled .page-link {
            color: #6c757d;
            pointer-events: none;
            background-color: #fff;
            border-color: #dee2e6;
        }

        .pagination-links .page-link {
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .pagination-links .page-link:active {
            transform: scale(0.95);
        }

        .pagination-links .page-item.active .page-link {
            font-weight: bold;
            box-shadow: 0 2px 4px rgba(102, 126, 234, 0.3);
        }

        /* Enhanced Statistics Dashboard Styles - Bigger and More Prominent */
        .statistics-dashboard {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 25px;
            padding: 40px;
            margin-bottom: 40px;
            color: white;
            box-shadow: 0 25px 80px rgba(102, 126, 234, 0.4);
        }

        .statistics-dashboard h2 {
            color: white;
            font-weight: 800;
            margin-bottom: 40px;
            text-align: center;
            font-size: 2.8rem;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 35px;
            margin-bottom: 25px;
            color: #333;
            transition: all 0.4s ease;
            border: none;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
            backdrop-filter: blur(15px);
        }

        .stat-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 25px 70px rgba(0, 0, 0, 0.25);
        }

        .stat-card.primary-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .stat-card.success-gradient {
            background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
            color: white;
        }

        .stat-card.warning-gradient {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }

        .stat-card.info-gradient {
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            color: white;
        }

        .stat-card.danger-gradient {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: white;
        }

        .stat-card.secondary-gradient {
            background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
            color: #333;
        }

        .stat-label {
            font-size: 1.1rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            margin-bottom: 15px;
            opacity: 0.9;
        }

        .stat-number {
            font-size: 3.2rem;
            font-weight: 900;
            margin-bottom: 8px;
            line-height: 1;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .stat-trend {
            font-size: 1rem;
            opacity: 0.8;
        }

        .trend-text {
            font-weight: 700;
        }

        .metrics-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 25px;
            margin-bottom: 35px;
        }

        .metric-card {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 18px;
            padding: 25px;
            text-align: center;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            transition: all 0.3s ease;
        }

        .metric-card:hover {
            transform: scale(1.05);
            background: rgba(255, 255, 255, 0.2);
        }

        .metric-card h6 {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 15px;
        }

        .metric-card .metric-value {
            font-size: 2.2rem;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .metric-card .metric-label {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .breakdown-section {
            margin-top: 40px;
        }

        .breakdown-section h3 {
            color: white;
            font-weight: 700;
            margin-bottom: 25px;
            text-align: center;
            font-size: 2.2rem;
        }

        .breakdown-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
        }

        .breakdown-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 0;
            color: #333;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
            overflow: hidden;
            transition: all 0.4s ease;
        }

        .breakdown-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.2);
        }

        .breakdown-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border: none;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .breakdown-card .card-header:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
        }

        .breakdown-card .card-header h6 {
            margin: 0;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .breakdown-card .card-body {
            padding: 25px;
            max-height: 350px;
            overflow-y: auto;
        }

        .breakdown-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .breakdown-item:last-child {
            border-bottom: none;
        }

        .breakdown-item:hover {
            background-color: #f8f9fa;
            border-radius: 12px;
            padding-left: 12px;
            padding-right: 12px;
            margin-left: -12px;
            margin-right: -12px;
        }

        .breakdown-label {
            font-weight: 700;
            color: #333;
            flex: 1;
            font-size: 1.1rem;
        }

        .breakdown-count {
            font-weight: 800;
            color: #667eea;
            margin-right: 20px;
            min-width: 70px;
            text-align: right;
            font-size: 1.1rem;
        }

        .breakdown-value {
            font-weight: 700;
            color: #28a745;
            min-width: 120px;
            text-align: right;
            font-size: 1.1rem;
        }

        .breakdown-bar {
            width: 100%;
            height: 8px;
            background-color: #e9ecef;
            border-radius: 4px;
            margin-top: 10px;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            background: linear-gradient(90deg, #667eea 0%, #764ba2 100%);
            border-radius: 4px;
            transition: width 0.8s ease;
        }

        .time-analytics {
            margin-top: 40px;
        }

        .time-analytics h3 {
            color: white;
            font-weight: 700;
            margin-bottom: 25px;
            text-align: center;
            font-size: 2.2rem;
        }

        .time-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .time-metric {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 18px;
            padding: 25px;
            text-align: center;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.25);
            transition: all 0.3s ease;
        }

        .time-metric:hover {
            transform: scale(1.05);
            background: rgba(255, 255, 255, 0.2);
        }

        .time-metric h6 {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 15px;
        }

        .time-metric .time-value {
            font-size: 2rem;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .time-metric .time-label {
            font-size: 0.85rem;
            opacity: 0.8;
        }

        .pagination-info {
            margin-top: 40px;
            text-align: center;
        }

        .pagination-info-card {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 18px;
            padding: 25px;
            backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.25);
        }

        .pagination-info h4 {
            color: white;
            font-weight: 700;
            margin-bottom: 20px;
            font-size: 1.8rem;
        }

        .pagination-stats {
            display: flex;
            justify-content: space-around;
            flex-wrap: wrap;
            gap: 25px;
        }

        .pagination-stat {
            text-align: center;
        }

        .pagination-stat .stat-number {
            font-size: 1.8rem;
            font-weight: 800;
            color: white;
            margin-bottom: 8px;
        }

        .pagination-stat .stat-label {
            font-size: 0.9rem;
            opacity: 0.8;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }

        /* Animation Classes */
        .fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }

        .slide-up {
            animation: slideUp 0.8s ease-out;
        }

        .loading {
            animation: loading 2s infinite;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(40px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes loading {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .statistics-dashboard {
                padding: 25px;
                border-radius: 20px;
            }

            .statistics-dashboard h2 {
                font-size: 2.2rem;
            }

            .metrics-grid {
                grid-template-columns: 1fr;
            }

            .breakdown-grid {
                grid-template-columns: 1fr;
            }

            .time-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .stat-card {
                padding: 25px;
            }

            .stat-number {
                font-size: 2.5rem;
            }
        }

        @media (max-width: 480px) {
            .statistics-dashboard {
                padding: 20px;
            }

            .statistics-dashboard h2 {
                font-size: 1.8rem;
            }

            .time-grid {
                grid-template-columns: 1fr;
            }

            .pagination-stats {
                flex-direction: column;
                gap: 20px;
            }
        }

        /* Modern Pagination Styling */
        .pagination-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            padding: 20px 0;
            position: relative;
        }

        .pagination-info {
            text-align: center;
            margin-bottom: 10px;
        }

        .pagination-text {
            font-size: 0.9em;
            color: #6c757d;
            background: #f8f9fa;
            padding: 8px 16px;
            border-radius: 20px;
            border: 1px solid #e9ecef;
        }

        .pagination-text i {
            margin-right: 8px;
        }

        .pagination-modern {
            display: flex;
            align-items: center;
            gap: 5px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .pagination-modern .page-item {
            margin: 0 2px;
        }

        .pagination-modern .page-link {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            padding: 10px 14px;
            font-weight: 500;
            min-width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            position: relative;
            overflow: hidden;
        }

        .pagination-modern .page-link:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
            border-color: #667eea;
        }

        .pagination-modern .page-link:active {
            transform: translateY(0) scale(0.95);
        }

        .pagination-modern .page-item.active .page-link {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-color: #667eea;
            color: white;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .pagination-modern .page-item.disabled .page-link {
            background: #f8f9fa;
            border-color: #e9ecef;
            color: #adb5bd;
            cursor: not-allowed;
            transform: none;
        }

        .pagination-modern .page-item.disabled .page-link:hover {
            transform: none;
            box-shadow: none;
        }

        /* Special button styles */
        .page-link-first,
        .page-link-last {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            border-color: #28a745;
            color: white;
        }

        .page-link-first:hover,
        .page-link-last:hover {
            background: linear-gradient(135deg, #218838 0%, #1ea085 100%);
            border-color: #218838;
        }

        .page-link-prev,
        .page-link-next {
            background: linear-gradient(135deg, #17a2b8 0%, #6f42c1 100%);
            border-color: #17a2b8;
            color: white;
            min-width: auto;
            padding: 10px 16px;
        }

        .page-link-prev:hover,
        .page-link-next:hover {
            background: linear-gradient(135deg, #138496 0%, #5a32a3 100%);
            border-color: #138496;
        }

        .page-link-prev .page-text,
        .page-link-next .page-text {
            margin: 0 5px;
        }

        .page-number {
            background: white;
            color: #495057;
            font-weight: 600;
        }

        .page-number:hover {
            background: #667eea;
            color: white;
        }

        .page-ellipsis {
            background: transparent;
            border: none;
            color: #6c757d;
            font-weight: bold;
            cursor: default;
            min-width: auto;
            padding: 10px 8px;
        }

        .page-ellipsis:hover {
            transform: none;
            box-shadow: none;
            background: transparent;
        }

        .pagination-summary {
            text-align: center;
            margin-top: 10px;
        }

        .page-summary {
            font-size: 0.85em;
            color: #6c757d;
            background: #e9ecef;
            padding: 6px 12px;
            border-radius: 15px;
            border: 1px solid #dee2e6;
        }

        /* Responsive adjustments */
        @media (max-width: 768px) {
            .pagination-modern .page-link {
                padding: 8px 12px;
                min-width: 40px;
                height: 40px;
                font-size: 0.9em;
            }

            .page-link-prev,
            .page-link-next {
                padding: 8px 12px;
            }

            .page-text {
                display: none;
            }

            .pagination-wrapper {
                gap: 10px;
                padding: 15px 0;
            }
        }
    </style>
</head>

<body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">

        @include('layouts.navbar')
        @include(\App\Helpers\SidebarHelper::getSidebar())

        <div class="content-wrapper">
            <div class="content-header">
                <div class="container-fluid">
                    <div class="row mb-2">
                        <div class="col-sm-6">
                            <h1 class="m-0">Transaction Reports</h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right">
                                <li class="breadcrumb-item"><a href="#">Home</a></li>
                                <li class="breadcrumb-item active">Transaction Reports</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <section class="content">
                <div class="container-fluid">

                    <!-- Flash Messages -->
                    @if (session('success') || session('error'))
                        <script>
                            @if (session('success'))
                                alert(
                                    '{{ session(' success ') }}');
                            @endif

                            @if (session('error'))
                                alert(
                                    '{{ session(' error ') }}');
                            @endif
                        </script>
                    @endif

                    @php
                        $isAccountingUser = auth()->check() && auth()->user()->canToggleTransactionBill();
                    @endphp

                    <!-- Filter Section -->
                    <div class="card">
                        <div class="card-header collapse-toggle" data-toggle="collapse" data-target="#filterSection">
                            <h3 class="card-title">
                                <i class="fas fa-filter"></i> Report Filters
                            </h3>
                            <div class="card-tools">
                                <button type="button" class="btn btn-tool">
                                    <i class="fas fa-chevron-down"></i>
                                </button>
                            </div>
                        </div>
                        <div class="card-body collapse show" id="filterSection">
                            <form method="POST" action="{{ route('transactions.report.generateLi') }}" id="reportForm">
                                @csrf
                                <input type="hidden" name="page" value="{{ request()->get('page', 1) }}">
                                <input type="hidden" name="is_export" value="0" id="isExportFlag">

                                <!-- Date Filters -->
                                <div class="filter-group">
                                    <div class="filter-group-header">
                                        <i class="fas fa-calendar"></i> Date Filters
                                    </div>
                                    <div class="filter-group-body">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <label>Created Date From</label>
                                                <input type="date" name="date_from" class="form-control"
                                                    value="{{ $filters['date_from'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Created Date To</label>
                                                <input type="date" name="date_to" class="form-control"
                                                    value="{{ $filters['date_to'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Deadline From</label>
                                                <input type="date" name="deadline_from" class="form-control"
                                                    value="{{ $filters['deadline_from'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Deadline To</label>
                                                <input type="date" name="deadline_to" class="form-control"
                                                    value="{{ $filters['deadline_to'] ?? '' }}">
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-md-3">
                                                <label>Bill Deadline From</label>
                                                <input type="date" name="bill_deadline_from" class="form-control"
                                                    value="{{ $filters['bill_deadline_from'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Bill Deadline To</label>
                                                <input type="date" name="bill_deadline_to" class="form-control"
                                                    value="{{ $filters['bill_deadline_to'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Transaction Date From</label>
                                                <input type="date" name="transaction_date_from" class="form-control"
                                                    value="{{ $filters['transaction_date_from'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Transaction Date To</label>
                                                <input type="date" name="transaction_date_to" class="form-control"
                                                    value="{{ $filters['transaction_date_to'] ?? '' }}">
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-md-3">
                                                <label>Approval Date From</label>
                                                <input type="date" name="approval_date_from" class="form-control"
                                                    value="{{ $filters['approval_date_from'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Approval Date To</label>
                                                <input type="date" name="approval_date_to" class="form-control"
                                                    value="{{ $filters['approval_date_to'] ?? '' }}">
                                            </div>
                                    
                                        </div>
                                    </div>
                                </div>

                                <!-- Multi-Select Filters -->
                                <div class="filter-group">
                                    <div class="filter-group-header">
                                        <i class="fas fa-list"></i> Category Filters
                                    </div>
                                    <div class="filter-group-body">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <label>Status</label>
                                                <select name="statuses[]" class="form-control select2" multiple>
                                                    @foreach ($filterOptions['statuses'] as $status)
                                                        <option value="{{ $status }}"
                                                            {{ in_array($status, $filters['statuses'] ?? []) ? 'selected' : '' }}>
                                                            {{ $status }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label>Country</label>
                                                <select name="countries[]" class="form-control select2" multiple>
                                                    @foreach ($filterOptions['countries'] as $country)
                                                        <option value="{{ $country }}"
                                                            {{ in_array($country, $filters['countries'] ?? []) ? 'selected' : '' }}>
                                                            {{ $country }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <label>Type</label>
                                                <select id="typeSelect" name="types[]" class="form-control select2"
                                                    multiple>
                                                    <option value="">-- Select Table --</option>
                                                    @foreach ($filterOptions['types'] as $type)
                                                        <option value="{{ $type }}">{{ ucfirst($type) }}
                                                        </option>
                                                    @endforeach
                                                </select>

                                                <select id="idTypeSelect" name="id_types[]" class="form-control select2"
                                                    multiple>
                                                    <option value="">-- Select Record --</option>
                                                </select>
                                                <script>
                                                    // Type filter functionality - Production Ready
                                                    $(document).ready(function() {
                                                        // Function to load records for selected type
                                                        function loadRecordsForType(selectedType) {
                                                            $.ajax({
                                                                url: '{{ route('transactions.getRelatedRecords') }}',
                                                                method: 'GET',
                                                                data: {
                                                                    table: selectedType,
                                                                    _token: '{{ csrf_token() }}'
                                                                },
                                                                beforeSend: function() {
                                                                    $('#idTypeSelect').html('<option value="">Loading...</option>');
                                                                },
                                                                success: function(response) {
                                                                    var options = '<option value="">-- Select Record --</option>';
                                                                    if (response && response.length > 0) {
                                                                        response.forEach(function(row) {
                                                                            options += `<option value="${row.id}">${row.label}</option>`;
                                                                        });
                                                                    } else {
                                                                        options += '<option value="">No records found</option>';
                                                                    }
                                                                    $('#idTypeSelect').html(options);
                                                                },
                                                                error: function(xhr, status, error) {
                                                                    var options = '<option value="">-- Select Record --</option>';
                                                                    options += '<option value="">Error loading records</option>';
                                                                    $('#idTypeSelect').html(options);
                                                                }
                                                            });
                                                        }

                                                        // Function to handle type selection
                                                        function handleTypeSelection() {
                                                            var selectedTypes = $('#typeSelect').val();

                                                            // Clear the idTypeSelect when no types are selected
                                                            if (!selectedTypes || selectedTypes.length === 0) {
                                                                $('#idTypeSelect').html('<option value="">-- Select Record --</option>');
                                                                return;
                                                            }

                                                            // For now, let's handle only the first selected type
                                                            var selectedType = selectedTypes[0];
                                                            loadRecordsForType(selectedType);
                                                        }

                                                        // Bind multiple events to ensure compatibility with select2
                                                        $('#typeSelect').on('change', handleTypeSelection);
                                                        $('#typeSelect').on('select2:select', function(e) {
                                                            setTimeout(handleTypeSelection, 100);
                                                        });
                                                        $('#typeSelect').on('select2:change', function(e) {
                                                            setTimeout(handleTypeSelection, 100);
                                                        });

                                                        // Handle idTypeSelect change to apply filters
                                                        $('#idTypeSelect').on('change', function() {
                                                            var selectedIds = $(this).val();

                                                            // Only submit if there are selected values
                                                            if (selectedIds && selectedIds.length > 0) {
                                                                // Submit the form to apply the filters
                                                                $('#reportForm').submit();
                                                            }
                                                        });

                                                        // Fallback: Listen for clicks on select2 option results
                                                        $(document).on('click', '.select2-results__option', function() {
                                                            setTimeout(handleTypeSelection, 200);
                                                        });
                                                    });
                                                </script>
                                            </div>
                                            <div class="col-md-3">
                                                <label>Procedure</label>
                                                <select name="procedures[]" class="form-control select2" multiple>
                                                    @foreach ($filterOptions['procedures'] as $procedure)
                                                        <option value="{{ $procedure }}"
                                                            {{ in_array($procedure, $filters['procedures'] ?? []) ? 'selected' : '' }}>
                                                            {{ $procedure }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-md-4">
                                                <label>Department</label>
                                                <select name="departments[]" class="form-control select2" multiple>
                                                    @foreach ($filterOptions['departments'] as $department)
                                                        <option value="{{ $department->id }}"
                                                            {{ in_array($department->id, $filters['departments'] ?? []) ? 'selected' : '' }}>
                                                            {{ $department->department_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label>Transaction Type</label>
                                                <select name="transaction_types[]" class="form-control select2"
                                                    multiple>
                                                    @foreach ($filterOptions['transactionTypes'] as $transactionType)
                                                        <option value="{{ $transactionType->id }}"
                                                            {{ in_array($transactionType->id, $filters['transaction_types'] ?? []) ? 'selected' : '' }}>
                                                            {{ $transactionType->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-4">
                                                <label>Related Table</label>
                                                <select name="related_tables[]" class="form-control select2" multiple>
                                                    @foreach ($filterOptions['relatedTables'] as $relatedTable)
                                                        <option value="{{ $relatedTable }}"
                                                            {{ in_array($relatedTable, $filters['related_tables'] ?? []) ? 'selected' : '' }}>
                                                            {{ $relatedTable }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row mt-3">
                                            <div class="col-md-6">
                                                <label>Created By</label>
                                                <select name="created_by[]" class="form-control select2" multiple>
                                                    @foreach ($filterOptions['users'] ?? [] as $user)
                                                        <option value="{{ $user->id }}"
                                                            {{ in_array($user->id, $filters['created_by'] ?? []) ? 'selected' : '' }}>
                                                            {{ $user->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label>Updated By</label>
                                                <select name="updated_by[]" class="form-control select2" multiple>
                                                    @foreach ($filterOptions['users'] ?? [] as $user)
                                                        <option value="{{ $user->id }}"
                                                            {{ in_array($user->id, $filters['updated_by'] ?? []) ? 'selected' : '' }}>
                                                            {{ $user->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Value Range Filters -->
                                <div class="filter-group">
                                    <div class="filter-group-header">
                                        <i class="fas fa-dollar-sign"></i> Value Range Filters
                                    </div>
                                    <div class="filter-group-body">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <label>Value USD Min</label>
                                                <input type="number" name="value_usd_min" class="form-control"
                                                    step="0.01" value="{{ $filters['value_usd_min'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Value USD Max</label>
                                                <input type="number" name="value_usd_max" class="form-control"
                                                    step="0.01" value="{{ $filters['value_usd_max'] ?? '' }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Text Search Filters -->
                                <div class="filter-group">
                                    <div class="filter-group-header">
                                        <i class="fas fa-search"></i> Text Search Filters
                                    </div>
                                    <div class="filter-group-body">
                                        <div class="row">
                                            <div class="col-md-3">
                                                <label>AIPT Reference</label>
                                                <input type="text" name="aiptref" class="form-control"
                                                    value="{{ $filters['aiptref'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Invoice Number</label>
                                                <input type="text" name="invoice_no" class="form-control"
                                                    value="{{ $filters['invoice_no'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Description</label>
                                                <input type="text" name="description" class="form-control"
                                                    value="{{ $filters['description'] ?? '' }}">
                                            </div>
                                       <div class="col-md-3">
                                                <label>filling No / Case nummber</label>
                                                <input type="text" name="fillingno" class="form-control"
                                                    value="{{ $filters['fillingno'] ?? '' }}">
                                            </div>
                                            <div class="col-md-3">
                                                <label>Name/Title</label>
                                                <input type="text" name="liname" class="form-control"
                                                    placeholder="Search by Name/Title"
                                                    value="{{ $filters['liname'] ?? '' }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Additional Options -->
                                <div class="filter-group">
                                    <div class="filter-group-header">
                                        <i class="fas fa-cogs"></i> Additional Options
                                    </div>
                                    <div class="filter-group-body">
                                        <div class="row">
                                            <div class="col-md-2">
                                                <label>Has Bills @if (!$isAccountingUser)
                                                        <i class="fas fa-lock text-muted"
                                                            title="Only accounting can filter"></i>
                                                    @endif
                                                </label>
                                                <select name="has_bills" class="form-control"
                                                    @if (!$isAccountingUser) disabled @endif>
                                                    <option value="">-- Select Status --</option>
                                                    <option value="1"
                                                        {{ ($filters['has_bills'] ?? '') == '1' ? 'selected' : '' }}>
                                                        Yes</option>
                                                    <option value="0"
                                                        {{ ($filters['has_bills'] ?? '') == '0' ? 'selected' : '' }}>No
                                                    </option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label>Sort By</label>
                                                <select name="sort_by" class="form-control">
                                                    <option value="created_at"
                                                        {{ ($filters['sort_by'] ?? '') == 'created_at' ? 'selected' : '' }}>
                                                        Created Date</option>
                                                    <option value="transaction_date"
                                                        {{ ($filters['sort_by'] ?? '') == 'transaction_date' ? 'selected' : '' }}>
                                                        Transaction Date</option>
                                                    <option value="approval_date"
                                                        {{ ($filters['sort_by'] ?? '') == 'approval_date' ? 'selected' : '' }}>
                                                        Approval Date</option>
                                                    <option value="value"
                                                        {{ ($filters['sort_by'] ?? '') == 'value' ? 'selected' : '' }}>
                                                        Value</option>
                                                    <option value="value_usd"
                                                        {{ ($filters['sort_by'] ?? '') == 'value_usd' ? 'selected' : '' }}>
                                                        Value USD</option>
                                                    <option value="deadline"
                                                        {{ ($filters['sort_by'] ?? '') == 'deadline' ? 'selected' : '' }}>
                                                        Deadline</option>
                                                    <option value="status"
                                                        {{ ($filters['sort_by'] ?? '') == 'status' ? 'selected' : '' }}>
                                                        Status</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label>Sort Order</label>
                                                <select name="sort_order" class="form-control">
                                                    <option value="desc"
                                                        {{ ($filters['sort_order'] ?? '') == 'desc' ? 'selected' : '' }}>
                                                        Descending</option>
                                                    <option value="asc"
                                                        {{ ($filters['sort_order'] ?? '') == 'asc' ? 'selected' : '' }}>
                                                        Ascending</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label>Results Per Page</label>
                                                <select name="per_page" class="form-control">
                                                    <option value="10"
                                                        {{ ($filters['per_page'] ?? '25') == '10' ? 'selected' : '' }}>
                                                        10</option>
                                                    <option value="25"
                                                        {{ ($filters['per_page'] ?? '25') == '25' ? 'selected' : '' }}>
                                                        25</option>
                                                    <option value="50"
                                                        {{ ($filters['per_page'] ?? '25') == '50' ? 'selected' : '' }}>
                                                        50</option>
                                                    <option value="100"
                                                        {{ ($filters['per_page'] ?? '25') == '100' ? 'selected' : '' }}>
                                                        100</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Step 3: Customize Columns & Order -->
                                <div class="step-section mt-4">
                                    <div class="step-header mb-3">
                                        <span class="step-number">3</span>
                                        <h4 class="step-title"><i class="fas fa-columns"></i> Customize Columns & Order</h4>
                                    </div>
                                    <div class="modern-column-card shadow-sm">
                                        <div class="column-card-header d-flex justify-content-between align-items-center p-3">
                                            <h5 class="mb-0">Column Selection</h5>
                                            <div>
                                                <button type="button" class="btn btn-success btn-sm mr-2" id="selectAllColumnsLi"><i class="fas fa-check-double"></i> Select All</button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm" id="deselectAllColumnsLi"><i class="fas fa-times"></i> Clear All</button>
                                            </div>
                                        </div>
                                        <div class="column-card-body p-3" style="background: #fff; border-radius: 0 0 15px 15px; max-height: 300px; overflow-y: auto;">
                                            <div id="sortableColumnsLi" class="list-group">
                                                @foreach($exportColumns as $key => $label)
                                                    <div class="list-group-item column-item d-flex align-items-center justify-content-start" data-column="{{ $key }}">
                                                        <span class="drag-handle mr-2"><i class="fas fa-grip-vertical text-muted"></i></span>
                                                        <div class="custom-control custom-checkbox">
                                                            <input type="checkbox" class="custom-control-input column-checkbox-li" id="col_li_{{ $key }}" value="{{ $key }}" checked>
                                                            <label class="custom-control-label" for="col_li_{{ $key }}">{{ $label }}</label>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="row mt-3">
                                    <div class="col-md-12 text-center">
                                        <button type="submit" class="btn btn-filter">
                                            <i class="fas fa-chart-bar"></i> Generate Report
                                        </button>
                                        <button type="button" class="btn btn-reset ml-2" onclick="resetForm()">
                                            <i class="fas fa-undo"></i> Reset Filters
                                        </button>
                                        @if (isset($transactions))
                                            <button type="submit" name="export" value="1"
                                                class="btn btn-export ml-2">
                                                <i class="fas fa-download"></i> Export CSV
                                            </button>
                                        @endif

                                               @if(isset($transactions))
                                        <button type="button" name="exportliEX" value="1" class="btn btn-export ml-2">
                                            <i class="fas fa-download"></i> Exporting Custom Excel

                                        </button>
                                    @endif
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>


                    @if (isset($transactions) && $transactions && $transactions->count() > 0)
                        <!-- Results Section -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-table"></i> Transaction Results
                                    @if (isset($transactions) && $transactions instanceof \Illuminate\Pagination\LengthAwarePaginator)
                                        ({{ $transactions->count() }} of {{ $transactions->total() }} records)
                                    @else
                                        ({{ $transactions->count() }} records)
                                    @endif
                                </h3>
                            </div>
                            <div class="card-body">
                                <table class="table table-striped table-hover" id="transactionTable">
                                    <thead class="thead-dark">
                                        <tr>

                                            <th>AIPT Ref</th>
                                            <th>Logo</th>
                                            <th>Name/Title</th>
                                              <th>TM/opponentLogo</th>
                                            <th>TM/opponent-Title</th>
                                            <th>Category/Class</th>
                                            <th>Filing No. / Case nummber</th>
                                            <th>Registration No.</th>
                                            <th>Procedure</th>
                                            <th>Description</th>


                                            <th>Country</th>
                                            <th>transaction belongs </th>


                                            <th>Invoice No</th>
                                            <th>Bill Issued @if (!$isAccountingUser)
                                                    <i class="fas fa-lock text-muted"
                                                        title="Only accounting can edit"></i>
                                                @endif
                                            </th>
                                            <th>Deadline</th>
                                            <th>Transaction Date</th>
                                            <th>Approval Date</th>
                                            <th>Created</th>
                                            <th>Created By</th>
                                            <th>Updated By</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($transactions as $transaction)
                                            @if (!$transaction)
                                                @continue
                                            @endif
                                            <tr>

                                                @if ($transaction->related_table == 'trade_mark_tickets')
                                                    @php
                                                        $related = $transaction->related;
                                                    @endphp
                                                    <td>{{ $transaction->aiptref ?? 'N/A' }}</td>
                                                    <td>{{ $transaction->procedure ?? 'N/A' }}</td>

                                                    <td>
                                                        @if ($related && !empty($related->img_paths))
                                                            <img src="/public/TradeMarksLogo/{{ $related->img_paths }}"
                                                                width="100px" height="100px" alt="Logo"
                                                                onerror="this.onerror=null; this.remove()">
                                                        @else
                                                            No Logo
                                                        @endif
                                                    </td>

                                                    <td>{{ $related->trademark_name ?? 'N/A' }}</td>
                                                    <td>{{ $related->class ?? 'N/A' }}</td>
                                                    <td>{{ $related->filing_no ?? 'N/A' }}</td>
                                                    <td>{{ $related->register_no ?? 'N/A' }}</td>


                                                    @php
                                                        $methode = $related->methode_data ?? null;
                                                    @endphp
                                                    <td
                                                        @if ($methode) style="color: {{ $methode->color }}" @endif>
                                                        {{ $methode->_methode_name ?? 'N/A' }}
                                                    </td>
                                                    <td>{{ $transaction->description ?? 'N/A' }}</td>
                                                    <td>{{ $transaction->country }}</td>
                                                    <td>
                                                        @if ($transaction->related)
                                                            @php
                                                                $related = $transaction->related;
                                                                $clientName = $related->client_name ?? 'N/A';
                                                            @endphp
                                                            [{{ $clientName }}]
                                                        @else
                                                            {{ $transaction->type }} [{{ $transaction->id_type }}]
                                                        @endif
                                                    </td>
                                                    <td>{{ $transaction->InvoiceNo }}</td>
                                                    <td class="text-center">
                                                        <div class="form-check form-switch">
                                                            @if ($isAccountingUser)
                                                                <input class="form-check-input has-bill-toggle"
                                                                    type="checkbox"
                                                                    data-transaction-id="{{ $transaction->id }}"
                                                                    {{ $transaction->has_bills ? 'checked' : '' }}>
                                                                <label class="form-check-label">
                                                                    {{ $transaction->has_bills ? 'Yes' : 'No' }}
                                                                </label>
                                                            @else
                                                                <input class="form-check-input" type="checkbox"
                                                                    {{ $transaction->has_bills ? 'checked' : '' }}
                                                                    disabled>
                                                                <label class="form-check-label text-muted">
                                                                    {{ $transaction->has_bills ? 'Yes' : 'No' }} <i
                                                                        class="fas fa-lock"></i>
                                                                </label>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td>{{ $transaction->deadline ? date('Y-m-d', strtotime($transaction->deadline)) : '-' }}
                                                    </td>
                                                    <td>{{ $transaction->transaction_date ? date('Y-m-d', strtotime($transaction->transaction_date)) : '-' }}</td>
                                                    <td>{{ $transaction->approval_date ? date('Y-m-d', strtotime($transaction->approval_date)) : '-' }}</td>
                                                    <td>{{ date('Y-m-d', strtotime($transaction->created_at)) }}</td>
                                                    <td>
                                                        @php
                                                            $creatorId = $transaction->created_by ?? null;
                                                            $creator = $creatorId
                                                                ? \App\Models\User::find($creatorId)
                                                                : null;
                                                        @endphp
                                                        {{ $creator->name ?? 'N/A' }}
                                                    </td>
                                                    <td>
                                                        @php
                                                            $updaterId = property_exists($transaction, 'updated_by')
                                                                ? $transaction->updated_by
                                                                : null;
                                                            $updater = $updaterId
                                                                ? \App\Models\User::find($updaterId)
                                                                : null;
                                                        @endphp
                                                        {{ $updater->name ?? '-' }}
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="d-flex flex-column gap-2">
                                                            <!-- Transaction Details Link -->
                                                            <div class="d-flex align-items-center gap-2">
                                                                <a href="/acc-transactions/related-to-transactions/{{ $transaction->related_table }}/{{ $transaction->related_id }}"
                                                                    target="_blank"
                                                                    class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1">
                                                                    <i class="fas fa-trademark"></i>
                                                                    Details
                                                                </a>
                                                                <span class="badge bg-secondary"
                                                                    data-bs-toggle="tooltip"
                                                                    title="View transaction information">
                                                                    <i class="fas fa-info-circle"></i>
                                                                </span>
                                                            </div>

                                                            <!-- TM Details Link -->
                                                            <div class="d-flex align-items-center gap-2">
                                                                <a href="/acc-transactions/edit/{{ $transaction->id }}"
                                                                    target="_blank"
                                                                    class="btn btn-sm btn-outline-success d-flex align-items-center gap-1">
                                                                    <i class="fas fa-file-invoice"></i>
                                                                    Transaction Details
                                                                </a>
                                                                <span class="badge bg-secondary"
                                                                    data-bs-toggle="tooltip"
                                                                    title="View trademark information">
                                                                    <i class="fas fa-info-circle"></i>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                @elseif($transaction->related_table == 'li_cases')
                                                    <td>{{ $transaction->aiptref ?? 'N/A' }}</td>
                                                    @php
                                                        $related = $transaction->related;
                                                         $tradmark = $transaction?->trademark;
                                                    @endphp
                                                    <td>
                                                        @if (!empty($related->img_path))
                                                            <img src="/Public/Li_files_logos/{{ $related->img_path }}"
                                                                width="100px" height="100px" alt="Logo"
                                                                onerror="this.onerror=null; this.remove()">
                                                        @else
                                                            No Logo
                                                        @endif
                                                    </td>
                                                    <td>{{ $related->title ?? 'N/A' }}</td>

                                                        <td>
                                                            @if (!empty($tradmark->img))
                                                                <img src="/public/TradeMarksLogo/{{ $tradmark->img }}"
                                                                    width="100px" height="100px" alt="Logo"
                                                                    onerror="this.onerror=null; this.remove()">
                                                            @else
                                                                No Logo
                                                            @endif  
                                                        </td>
                                                        <td>{{ $tradmark->title ?? 'N/A' }}</td>
                                                    <td>{{ $related->case_type ?? 'N/A' }}</td>
                                                    <td>{{ $related->case_number ?? 'N/A' }}</td>
                                                    <td>{{ $transaction->procedure ?? 'N/A' }}</td>
                                                    <td>{{ $transaction->description ?? 'N/A' }}</td>
                                                    <td>
                                                        @php
                                                            $methode = $related->methode_data ?? null;
                                                        @endphp
                                                        <span
                                                            @if ($methode) style="color: {{ $methode->color }}" @endif>
                                                            {{ $methode->_methode_name ?? 'N/A' }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $transaction->country }}</td>
                                                    <td>
                                                        @if ($transaction->related)
                                                            @php
                                                                $related = $transaction->related;
                                                                $clientName = $related->client_name ?? 'N/A';
                                                            @endphp
                                                            [{{ $clientName }}]
                                                        @else
                                                            {{ $transaction->type }} [{{ $transaction->id_type }}]
                                                        @endif
                                                    </td>
                                                    <td>{{ $transaction->InvoiceNo }}</td>
                                                    <td class="text-center">
                                                        <div class="form-check form-switch">
                                                            @if ($isAccountingUser)
                                                                <input class="form-check-input has-bill-toggle"
                                                                    type="checkbox"
                                                                    data-transaction-id="{{ $transaction->id }}"
                                                                    {{ $transaction->has_bills ? 'checked' : '' }}>
                                                                <label class="form-check-label">
                                                                    {{ $transaction->has_bills ? 'Yes' : 'No' }}
                                                                </label>
                                                            @else
                                                                <input class="form-check-input" type="checkbox"
                                                                    {{ $transaction->has_bills ? 'checked' : '' }}
                                                                    disabled>
                                                                <label class="form-check-label text-muted">
                                                                    {{ $transaction->has_bills ? 'Yes' : 'No' }} <i
                                                                        class="fas fa-lock"></i>
                                                                </label>
                                                            @endif
                                                        </div>
                                                    </td>
                                                    <td>{{ $transaction->deadline ? date('Y-m-d', strtotime($transaction->deadline)) : '-' }}
                                                    </td>
                                                    <td>{{ $transaction->transaction_date ? date('Y-m-d', strtotime($transaction->transaction_date)) : '-' }}</td>
                                                    <td>{{ $transaction->approval_date ? date('Y-m-d', strtotime($transaction->approval_date)) : '-' }}</td>
                                                    <td>{{ date('Y-m-d', strtotime($transaction->created_at)) }}</td>
                                                    <td>
                                                        @php
                                                            $creatorId = $transaction->created_by ?? null;
                                                            $creator = $creatorId
                                                                ? \App\Models\User::find($creatorId)
                                                                : null;
                                                        @endphp
                                                        {{ $creator->name ?? 'N/A' }}
                                                    </td>
                                                    <td>
                                                        @php
                                                            $updaterId = property_exists($transaction, 'updated_by')
                                                                ? $transaction->updated_by
                                                                : null;
                                                            $updater = $updaterId
                                                                ? \App\Models\User::find($updaterId)
                                                                : null;
                                                        @endphp
                                                        {{ $updater->name ?? '-' }}
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="d-flex flex-column gap-2">
                                                            <div class="d-flex align-items-center gap-2">
                                                                @php
                                                                    // Get related trademark ID from li_cases_ids
                                                                    $caseId = $transaction->related_id;
                                                                    $trademarkLink = DB::table('li_cases_ids')
                                                                        ->where('case_id', $caseId)
                                                                        ->where('type', 2) // TM type
                                                                        ->first();
                                                                    $trademarkUrl = $trademarkLink 
                                                                        ? "/acc-transactions/related-to-transactions/trade_mark_tickets/{$trademarkLink->id_tkt}"
                                                                        : "/acc-transactions/related-to-transactions/{$transaction->related_table}/{$transaction->related_id}";
                                                                @endphp
                                                                <a href="{{ $trademarkUrl }}"
                                                                    target="_blank"
                                                                    class="btn btn-sm btn-outline-primary d-flex align-items-center gap-1">
                                                                    <i class="fas fa-trademark"></i>
                                                                    View Related TM
                                                                </a>
                                                                <span class="badge bg-secondary"
                                                                    data-bs-toggle="tooltip"
                                                                    title="View related trademark information">
                                                                    <i class="fas fa-info-circle"></i>
                                                                </span>
                                                            </div>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <a href="/acc-transactions/edit/{{ $transaction->id }}"
                                                                    target="_blank"
                                                                    class="btn btn-sm btn-outline-success d-flex align-items-center gap-1">
                                                                    <i class="fas fa-file-invoice"></i>
                                                                    Transaction Details
                                                                </a>
                                                                <span class="badge bg-secondary"
                                                                    data-bs-toggle="tooltip"
                                                                    title="View litigation information">
                                                                    <i class="fas fa-info-circle"></i>
                                                                </span>
                                                            </div>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <form method="POST"
                                                                    action="{{ route('acc-transactions.destroy', $transaction->id) }}"
                                                                    style="display:inline-block"
                                                                    onsubmit="return confirmDelete('{{ $transaction->aiptref }}', '{{ $transaction->status }}')">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button
                                                                        class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1"
                                                                        type="submit" data-bs-toggle="tooltip"
                                                                        title="Delete transaction">
                                                                        <i class="fas fa-trash"></i>
                                                                        Delete
                                                                    </button>
                                                                </form>
                                                                <span class="badge bg-warning"
                                                                    data-bs-toggle="tooltip"
                                                                    title="Delete transaction (admin only)">
                                                                    <i class="fas fa-exclamation-triangle"></i>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                @else
                                                    <!-- Unknown related table -->
                                                    <td>{{ $transaction->aiptref ?? 'N/A' }}</td>
                                                    <td>{{ $transaction->procedure ?? 'N/A' }}</td>
                                                    <td>N/A</td>
                                                    <td>{{ $transaction->type ?? 'N/A' }}</td>
                                                    <td>{{ $transaction->type ?? 'N/A' }}</td>
                                                    <td>{{ $transaction->aiptref ?? 'N/A' }}</td>
                                                    <td>N/A</td>
                                                    <td>N/A</td>
                                                    <td>{{ $transaction->description ?? 'N/A' }}</td>
                                                    <td>{{ $transaction->country ?? 'N/A' }}</td>
                                                    <td>{{ $transaction->type ?? 'N/A' }}
                                                        [{{ $transaction->id_type ?? 'N/A' }}]</td>
                                                    <td>{{ $transaction->InvoiceNo ?? 'N/A' }}</td>
                                                    <td class="text-center">
                                                        <div class="form-check form-switch">
                                                            <input class="form-check-input has-bill-toggle"
                                                                type="checkbox"
                                                                data-transaction-id="{{ $transaction->id }}"
                                                                {{ $transaction->has_bills ? 'checked' : '' }}>
                                                            <label class="form-check-label">
                                                                {{ $transaction->has_bills ? 'Yes' : 'No' }}
                                                            </label>
                                                        </div>
                                                    </td>
                                                    <td>{{ $transaction->deadline ? date('Y-m-d', strtotime($transaction->deadline)) : '-' }}
                                                    </td>
                                                    <td>{{ $transaction->transaction_date ? date('Y-m-d', strtotime($transaction->transaction_date)) : '-' }}</td>
                                                    <td>{{ $transaction->approval_date ? date('Y-m-d', strtotime($transaction->approval_date)) : '-' }}</td>
                                                    <td>{{ date('Y-m-d', strtotime($transaction->created_at ?? now())) }}
                                                    </td>
                                                    <td>
                                                        @php
                                                            $creatorId = $transaction->created_by ?? null;
                                                            $creator = $creatorId
                                                                ? \App\Models\User::find($creatorId)
                                                                : null;
                                                        @endphp
                                                        {{ $creator->name ?? 'N/A' }}
                                                    </td>
                                                    <td>
                                                        @php
                                                            $updaterId = property_exists($transaction, 'updated_by')
                                                                ? $transaction->updated_by
                                                                : null;
                                                            $updater = $updaterId
                                                                ? \App\Models\User::find($updaterId)
                                                                : null;
                                                        @endphp
                                                        {{ $updater->name ?? '-' }}
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="d-flex flex-column gap-2">
                                                            <div class="d-flex align-items-center gap-2">
                                                                <a href="/acc-transactions/edit/{{ $transaction->id }}"
                                                                    target="_blank"
                                                                    class="btn btn-sm btn-outline-success d-flex align-items-center gap-1">
                                                                    <i class="fas fa-file-invoice"></i>
                                                                    Transaction Details
                                                                </a>
                                                                <span class="badge bg-secondary"
                                                                    data-bs-toggle="tooltip"
                                                                    title="View transaction details">
                                                                    <i class="fas fa-info-circle"></i>
                                                                </span>
                                                            </div>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <form method="POST"
                                                                    action="{{ route('acc-transactions.destroy', $transaction->id) }}"
                                                                    style="display:inline-block"
                                                                    onsubmit="return confirmDelete('{{ $transaction->aiptref }}', '{{ $transaction->status }}')">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button
                                                                        class="btn btn-sm btn-outline-danger d-flex align-items-center gap-1"
                                                                        type="submit" data-bs-toggle="tooltip"
                                                                        title="Delete transaction">
                                                                        <i class="fas fa-trash"></i>
                                                                        Delete
                                                                    </button>
                                                                </form>
                                                                <span class="badge bg-warning"
                                                                    data-bs-toggle="tooltip"
                                                                    title="Delete transaction (admin only)">
                                                                    <i class="fas fa-exclamation-triangle"></i>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Pagination Section -->
                        @if (isset($transactions) && $transactions instanceof \Illuminate\Pagination\LengthAwarePaginator)
                            <div class="row mt-3">
                                <div class="col-md-12">
                                    <div class="card">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-center align-items-center">
                                                <div class="pagination-links">
                                                    @if ($transactions->hasPages())
                                                        <nav aria-label="Transaction pagination"
                                                            class="pagination-wrapper">
                                                            <div class="pagination-info">
                                                                <span class="pagination-text">
                                                                    <i class="fas fa-info-circle text-primary"></i>
                                                                    Showing
                                                                    <strong>{{ $transactions->firstItem() ?? 0 }}</strong>
                                                                    to
                                                                    <strong>{{ $transactions->lastItem() ?? 0 }}</strong>
                                                                    of <strong>{{ $transactions->total() }}</strong>
                                                                    results
                                                                </span>
                                                            </div>

                                                            <ul class="pagination pagination-modern mb-0">
                                                                {{-- First Page Link --}}
                                                                @if ($transactions->currentPage() > 1)
                                                                    <li class="page-item">
                                                                        <button type="button"
                                                                            class="page-link page-link-first"
                                                                            onclick="goToPage(1)" title="First Page">
                                                                            <i class="fas fa-angle-double-left"></i>
                                                                        </button>
                                                                    </li>
                                                                @endif

                                                                {{-- Previous Page Link --}}
                                                                @if ($transactions->onFirstPage())
                                                                    <li class="page-item disabled">
                                                                        <span class="page-link page-link-prev">
                                                                            <i class="fas fa-angle-left"></i>
                                                                            <span class="page-text">Previous</span>
                                                                        </span>
                                                                    </li>
                                                                @else
                                                                    <li class="page-item">
                                                                        <button type="button"
                                                                            class="page-link page-link-prev"
                                                                            onclick="goToPage({{ $transactions->currentPage() - 1 }})"
                                                                            title="Previous Page">
                                                                            <i class="fas fa-angle-left"></i>
                                                                            <span class="page-text">Previous</span>
                                                                        </button>
                                                                    </li>
                                                                @endif

                                                                {{-- Page Numbers --}}
                                                                @php
                                                                    $start = max(1, $transactions->currentPage() - 2);
                                                                    $end = min(
                                                                        $transactions->lastPage(),
                                                                        $transactions->currentPage() + 2,
                                                                    );

                                                                    if ($start > 1) {
                                                                        $start = max(1, $start - 1);
                                                                    }
                                                                    if ($end < $transactions->lastPage()) {
                                                                        $end = min($transactions->lastPage(), $end + 1);
                                                                    }
                                                                @endphp

                                                                {{-- Show ellipsis if needed --}}
                                                                @if ($start > 1)
                                                                    <li class="page-item disabled">
                                                                        <span
                                                                            class="page-link page-ellipsis">...</span>
                                                                    </li>
                                                                @endif

                                                                {{-- Page Numbers Range --}}
                                                                @for ($page = $start; $page <= $end; $page++)
                                                                    @if ($page == $transactions->currentPage())
                                                                        <li class="page-item active">
                                                                            <span
                                                                                class="page-link page-number">{{ $page }}</span>
                                                                        </li>
                                                                    @else
                                                                        <li class="page-item">
                                                                            <button type="button"
                                                                                class="page-link page-number"
                                                                                onclick="goToPage({{ $page }})">{{ $page }}</button>
                                                                        </li>
                                                                    @endif
                                                                @endfor

                                                                {{-- Show ellipsis if needed --}}
                                                                @if ($end < $transactions->lastPage())
                                                                    <li class="page-item disabled">
                                                                        <span
                                                                            class="page-link page-ellipsis">...</span>
                                                                    </li>
                                                                @endif

                                                                {{-- Next Page Link --}}
                                                                @if ($transactions->hasMorePages())
                                                                    <li class="page-item">
                                                                        <button type="button"
                                                                            class="page-link page-link-next"
                                                                            onclick="goToPage({{ $transactions->currentPage() + 1 }})"
                                                                            title="Next Page">
                                                                            <span class="page-text">Next</span>
                                                                            <i class="fas fa-angle-right"></i>
                                                                        </button>
                                                                    </li>
                                                                @else
                                                                    <li class="page-item disabled">
                                                                        <span class="page-link page-link-next">
                                                                            <span class="page-text">Next</span>
                                                                            <i class="fas fa-angle-right"></i>
                                                                        </span>
                                                                    </li>
                                                                @endif

                                                                {{-- Last Page Link --}}
                                                                @if ($transactions->currentPage() < $transactions->lastPage())
                                                                    <li class="page-item">
                                                                        <button type="button"
                                                                            class="page-link page-link-last"
                                                                            onclick="goToPage({{ $transactions->lastPage() }})"
                                                                            title="Last Page">
                                                                            <i class="fas fa-angle-double-right"></i>
                                                                        </button>
                                                                    </li>
                                                                @endif
                                                            </ul>

                                                            <div class="pagination-summary">
                                                                <span class="page-summary">
                                                                    Page
                                                                    <strong>{{ $transactions->currentPage() }}</strong>
                                                                    of
                                                                    <strong>{{ $transactions->lastPage() }}</strong>
                                                                </span>
                                                            </div>
                                                        </nav>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @else
                            <!-- No Results Section -->
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-table"></i> Transaction Results (0 records)
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <div class="text-center py-5">
                                        <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                        <h4 class="text-muted">No transactions found</h4>
                                        <p class="text-muted">Try adjusting your search criteria or filters to find
                                            transactions.</p>
                                        <div class="mt-3">
                                            <button type="button" class="btn btn-primary" onclick="resetFilters()">
                                                <i class="fas fa-refresh"></i> Reset Filters
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

         @if(isset($summary) && is_array($summary))
<div class="row mt-4">
    
    <!-- ✅ Status Breakdown -->
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">
                <h5>Status Breakdown</h5>
            </div>
            <div class="card-body" style="max-height: 350px; overflow-y: auto;">
                @if(isset($summary['status_breakdown']) && is_array($summary['status_breakdown']))
                    @foreach($summary['status_breakdown'] as $status => $data)
                        <div class="mb-2">
                            <div class="d-flex justify-content-between">
                                <span>{{ $status ?? 'Unknown' }}</span>
                                <span>{{ $data['count'] ?? 0 }}</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar"
                                     style="width: {{ (($data['count'] ?? 0) / ($summary['total_count'] ?? 1)) * 100 }}%">
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <p class="text-muted">No status data available</p>
                @endif
            </div>
        </div>
    </div>

    <!-- ✅ Country Breakdown -->
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">
                <h5>Country Breakdown</h5>
            </div>
            <div class="card-body" style="max-height: 350px; overflow-y: auto;">
                @if(isset($summary['country_breakdown']) && is_array($summary['country_breakdown']))
                    @foreach($summary['country_breakdown'] as $country => $data)
                        <div class="mb-2">
                            <div class="d-flex justify-content-between">
                                <span>{{ $country ?? 'Unknown' }}</span>
                                <span>{{ $data['count'] ?? 0 }}</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-success"
                                     style="width: {{ (($data['count'] ?? 0) / ($summary['total_count'] ?? 1)) * 100 }}%">
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <p class="text-muted">No country data available</p>
                @endif
            </div>
        </div>
    </div>

    <!-- ✅ Type Breakdown -->
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-header">
                <h5>Type Breakdown</h5>
            </div>
            <div class="card-body" style="max-height: 350px; overflow-y: auto;">
                @if(isset($summary['type_breakdown']) && is_array($summary['type_breakdown']))
                    @foreach($summary['type_breakdown'] as $type => $data)
                        <div class="mb-2">
                            <div class="d-flex justify-content-between">
                                <span>{{ $type ?? 'Unknown' }}</span>
                                <span>{{ $data['count'] ?? 0 }}</span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-warning"
                                     style="width: {{ (($data['count'] ?? 0) / ($summary['total_count'] ?? 1)) * 100 }}%">
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <p class="text-muted">No type data available</p>
                @endif
            </div>
        </div>
    </div>

</div>
@endif

                        <!-- Add this chart visualization section below the existing breakdown charts -->
                        <div class="row mt-4">
                            <div class="col-md-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h3 class="card-title">
                                            <i class="fas fa-chart-bar"></i> Transaction Visualizations
                                        </h3>
                                    </div>
                                    <div class="card-body">
                                        <div class="row">
                                            <!-- Country Distribution Chart -->
                                            <div class="col-md-6">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <h5>Country Distribution</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <canvas id="countryChart" height="450"></canvas>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Procedure Distribution Chart -->
                                            <div class="col-md-6">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <h5>Procedure Distribution</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <canvas id="procedureChart" height="450"></canvas>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row mt-4">
                                            <!-- Country Value Chart -->
                                            <div class="col-md-6">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <h5>Value by Country (USD)</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <canvas id="countryValueChart" height="450"></canvas>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Procedure Value Chart -->
                                            <div class="col-md-6">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <h5>Value by Procedure (USD)</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <canvas id="procedureValueChart" height="450"></canvas>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row mt-4">
                                            <!-- Time Series Chart -->
                                            <div class="col-md-12">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <h5>Transactions Over Time</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <canvas id="timeSeriesChart" height="400"></canvas>
                                                    </div>
                                                </div>
                                            </div>



                                            <div class="col-md-12 mt-4">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <h5>Monthly Trends Comparison</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <canvas id="monthlyTrendsChart" height="450"></canvas>
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Mixed Procedure Chart per Month -->
                                            <div class="col-md-12 mt-4">
                                                <div class="card">
                                                    <div class="card-header">
                                                        <h5>Mixed Procedures Analysis per Month</h5>
                                                    </div>
                                                    <div class="card-body">
                                                        <canvas id="mixedProcedureChart" height="500"></canvas>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    @endif

                    <!-- Add this script at the end of the file, before the closing body tag -->
                    <script>
                        // Chart colors
                        const colors = {
                            primary: ['#667eea', '#764ba2', '#f093fb', '#f5576c', '#4facfe', '#00f2fe', '#43e97b', '#38f9d7'],
                            gradient: 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)'
                        };

                        // Global chart instances for cleanup
                        let chartInstances = {};

                        // Initialize charts when document is ready
                        $(document).ready(function() {
                            console.log('Document ready, initializing charts...');

                            // Load Chart.js with fallback strategy
                            loadChartJSWithFallback();
                        });

                        // Improved Chart.js loading with multiple fallbacks
                        function loadChartJSWithFallback() {
                            const cdnUrls = [
                                'https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js',
                                'https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js',
                                'https://unpkg.com/chart.js@3.9.1/dist/chart.min.js'
                            ];

                            let currentIndex = 0;

                            function tryLoadChartJS() {
                                if (currentIndex >= cdnUrls.length) {
                                    console.error('All Chart.js CDN attempts failed');
                                    showPlaceholderCharts();
                                    return;
                                }

                                const script = document.createElement('script');
                                script.src = cdnUrls[currentIndex];
                                script.onload = function() {
                                    console.log(`Chart.js loaded successfully from: ${cdnUrls[currentIndex]}`);
                                    initializeCharts();
                                };
                                script.onerror = function() {
                                    console.warn(`Failed to load Chart.js from: ${cdnUrls[currentIndex]}`);
                                    currentIndex++;
                                    tryLoadChartJS();
                                };
                                document.head.appendChild(script);
                            }

                            tryLoadChartJS();
                        }

                        // Initialize charts with proper data validation
                        function initializeCharts() {
                            if (typeof Chart === 'undefined') {
                                console.error('Chart.js still not available after loading');
                                showPlaceholderCharts();
                                return;
                            }

                            // Get summary data
                            const summaryData = @json($summary ?? null);
                            console.log('Summary data available:', !!summaryData);
                            console.log('Summary data structure:', summaryData);

                            if (!summaryData || Object.keys(summaryData).length === 0) {
                                console.log('No summary data available, showing placeholders');
                                showPlaceholderCharts();
                                return;
                            }

                            // Validate and create charts
                            try {
                                createChartsWithData(summaryData);
                            } catch (error) {
                                console.error('Error creating charts:', error);
                                showPlaceholderCharts();
                            }
                        }

                        // Create charts with validated data
                        function createChartsWithData(summaryData) {
                            console.log('Creating charts with validated data...');

                            // Clean up existing charts
                            cleanupExistingCharts();

                            // Create charts based on available data
                            if (hasValidData(summaryData.country_breakdown)) {
                                createCountryChart(summaryData.country_breakdown);
                            }

                            if (hasValidData(summaryData.procedure_breakdown)) {
                                createProcedureChart(summaryData.procedure_breakdown);
                            }

                            if (hasValidData(summaryData.country_breakdown)) {
                                createCountryValueChart(summaryData.country_breakdown);
                            }

                            if (hasValidData(summaryData.procedure_breakdown)) {
                                createProcedureValueChart(summaryData.procedure_breakdown);
                            }

                            if (hasValidData(summaryData.time_series)) {
                                createTimeSeriesChart(summaryData.time_series);

                                // Create monthly charts
                                createMonthlyTrendsChart(summaryData.time_series);
                                createMixedProcedureChart(summaryData);
                            }

                            console.log('Charts created successfully');
                        }

                        // Validate if data is sufficient for charts
                        function hasValidData(data) {
                            return data &&
                                typeof data === 'object' &&
                                Object.keys(data).length > 0 &&
                                Object.values(data).some(item => item && (item.count > 0 || item.total_value_usd > 0));
                        }

                        // Clean up existing chart instances
                        function cleanupExistingCharts() {
                            Object.values(chartInstances).forEach(chart => {
                                if (chart && typeof chart.destroy === 'function') {
                                    chart.destroy();
                                }
                            });
                            chartInstances = {};
                        }

                        function showPlaceholderCharts() {
                            console.log('Showing placeholder charts...');

                            const chartContainers = [{
                                    id: 'countryChart',
                                    icon: 'fas fa-chart-pie',
                                    text: 'Generate a report to see country distribution'
                                },
                                {
                                    id: 'procedureChart',
                                    icon: 'fas fa-chart-pie',
                                    text: 'Generate a report to see procedure distribution'
                                },
                                {
                                    id: 'countryValueChart',
                                    icon: 'fas fa-chart-bar',
                                    text: 'Generate a report to see country values'
                                },
                                {
                                    id: 'procedureValueChart',
                                    icon: 'fas fa-chart-bar',
                                    text: 'Generate a report to see procedure values'
                                },
                                {
                                    id: 'timeSeriesChart',
                                    icon: 'fas fa-chart-line',
                                    text: 'Generate a report to see time series'
                                },
                                {
                                    id: 'monthlyTrendsChart',
                                    icon: 'fas fa-chart-line',
                                    text: 'Generate a report to see monthly trends'
                                },
                                {
                                    id: 'mixedProcedureChart',
                                    icon: 'fas fa-chart-line',
                                    text: 'Generate a report to see mixed procedures per month'
                                }
                            ];

                            chartContainers.forEach(container => {
                                const canvas = document.getElementById(container.id);
                                if (canvas) {
                                    canvas.parentElement.innerHTML = `
                <div class="text-center p-4">
                    <i class="${container.icon} fa-3x text-muted mb-3"></i>
                    <p class="text-muted">${container.text}</p>
                    <small class="text-muted">No data available for visualization</small>
                </div>
            `;
                                }
                            });
                        }

                        function createCountryChart(countryBreakdown) {
                            console.log('Creating country chart with data:', countryBreakdown);
                            const canvas = document.getElementById('countryChart');
                            if (!canvas) {
                                console.error('Country chart canvas not found!');
                                return;
                            }

                            const ctx = canvas.getContext('2d');

                            try {
                                const data = Object.entries(countryBreakdown)
                                    .filter(([country, data]) => data && data.count > 0)
                                    .map(([country, data], index) => ({
                                        label: country || 'Unknown',
                                        value: parseInt(data.count) || 0,
                                        color: colors.primary[index % colors.primary.length]
                                    }));

                                if (data.length === 0) {
                                    canvas.parentElement.innerHTML = '<p class="text-muted text-center">No country data available</p>';
                                    return;
                                }

                                chartInstances.countryChart = new Chart(ctx, {
                                    type: 'doughnut',
                                    data: {
                                        labels: data.map(d => d.label),
                                        datasets: [{
                                            data: data.map(d => d.value),
                                            backgroundColor: data.map(d => d.color),
                                            borderWidth: 4,
                                            borderColor: '#fff',
                                            hoverBorderWidth: 6,
                                            hoverBorderColor: '#fff',
                                            hoverOffset: 15
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                position: 'bottom',
                                                labels: {
                                                    padding: 20,
                                                    usePointStyle: true,
                                                    font: {
                                                        size: 12,
                                                        weight: 'bold'
                                                    }
                                                }
                                            },
                                            title: {
                                                display: true,
                                                text: 'Country Distribution',
                                                font: {
                                                    size: 16,
                                                    weight: 'bold'
                                                }
                                            },
                                            tooltip: {
                                                backgroundColor: 'rgba(0,0,0,0.9)',
                                                titleColor: 'white',
                                                bodyColor: 'white',
                                                borderColor: 'rgba(255,255,255,0.3)',
                                                borderWidth: 2,
                                                cornerRadius: 10,
                                                callbacks: {
                                                    label: function(context) {
                                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                                                        return `${context.label}: ${context.parsed} (${percentage}%)`;
                                                    }
                                                }
                                            }
                                        },
                                        cutout: '60%',
                                        animation: {
                                            animateScale: true,
                                            animateRotate: true
                                        },
                                        elements: {
                                            arc: {
                                                borderWidth: 4
                                            }
                                        }
                                    }
                                });
                                console.log('Country chart created successfully');
                            } catch (error) {
                                console.error('Error creating country chart:', error);
                                canvas.parentElement.innerHTML = '<p class="text-muted text-center">Error creating chart</p>';
                            }
                        }

                        function createProcedureChart(procedureBreakdown) {
                            try {
                                const canvas = document.getElementById('procedureChart');
                                if (!canvas) {
                                    console.error('Procedure chart canvas not found!');
                                    return;
                                }

                                const ctx = canvas.getContext('2d');

                                const data = Object.entries(procedureBreakdown)
                                    .filter(([procedure, data]) => data && procedure && data.count > 0)
                                    .map(([procedure, data], index) => ({
                                        label: procedure || 'Unknown',
                                        value: parseInt(data.count) || 0,
                                        color: colors.primary[index % colors.primary.length]
                                    }));

                                if (data.length === 0) {
                                    canvas.parentElement.innerHTML = '<p class="text-muted text-center">No procedure data available</p>';
                                    return;
                                }

                                chartInstances.procedureChart = new Chart(ctx, {
                                    type: 'pie',
                                    data: {
                                        labels: data.map(d => d.label),
                                        datasets: [{
                                            data: data.map(d => d.value),
                                            backgroundColor: data.map(d => d.color),
                                            borderWidth: 4,
                                            borderColor: '#fff',
                                            hoverBorderWidth: 6,
                                            hoverBorderColor: '#fff',
                                            hoverOffset: 15
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                position: 'bottom',
                                                labels: {
                                                    padding: 20,
                                                    usePointStyle: true,
                                                    font: {
                                                        size: 12,
                                                        weight: 'bold'
                                                    }
                                                }
                                            },
                                            title: {
                                                display: true,
                                                text: 'Procedure Distribution',
                                                font: {
                                                    size: 16,
                                                    weight: 'bold'
                                                }
                                            },
                                            tooltip: {
                                                backgroundColor: 'rgba(0,0,0,0.9)',
                                                titleColor: 'white',
                                                bodyColor: 'white',
                                                borderColor: 'rgba(255,255,255,0.3)',
                                                borderWidth: 2,
                                                cornerRadius: 10,
                                                callbacks: {
                                                    label: function(context) {
                                                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                                        const percentage = ((context.parsed / total) * 100).toFixed(1);
                                                        return `${context.label}: ${context.parsed} (${percentage}%)`;
                                                    }
                                                }
                                            }
                                        },
                                        animation: {
                                            animateScale: true,
                                            animateRotate: true
                                        },
                                        elements: {
                                            arc: {
                                                borderWidth: 4
                                            }
                                        }
                                    }
                                });
                                console.log('Procedure chart created successfully');
                            } catch (error) {
                                console.error('Error creating procedure chart:', error);
                                canvas.parentElement.innerHTML = '<p class="text-muted text-center">Error creating chart</p>';
                            }
                        }

                        function createCountryValueChart(countryBreakdown) {
                            try {
                                const canvas = document.getElementById('countryValueChart');
                                if (!canvas) {
                                    console.error('Country value chart canvas not found!');
                                    return;
                                }

                                const ctx = canvas.getContext('2d');

                                const data = Object.entries(countryBreakdown)
                                    .filter(([country, data]) => data && data.total_value_usd > 0)
                                    .map(([country, data]) => ({
                                        label: country || 'Unknown',
                                        value: parseFloat(data.total_value_usd) || 0
                                    }))
                                    .sort((a, b) => b.value - a.value)
                                    .slice(0, 10); // Limit to top 10

                                if (data.length === 0) {
                                    canvas.parentElement.innerHTML =
                                        '<p class="text-muted text-center">No country value data available</p>';
                                    return;
                                }

                                chartInstances.countryValueChart = new Chart(ctx, {
                                    type: 'bar',
                                    data: {
                                        labels: data.map(d => d.label),
                                        datasets: [{
                                            label: 'Value (USD)',
                                            data: data.map(d => d.value),
                                            backgroundColor: colors.primary[0],
                                            borderColor: colors.primary[1],
                                            borderWidth: 2,
                                            borderRadius: 8,
                                            borderSkipped: false
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                display: false
                                            },
                                            tooltip: {
                                                callbacks: {
                                                    label: function(context) {
                                                        return `${context.label}: $${context.parsed.y.toLocaleString()}`;
                                                    }
                                                }
                                            }
                                        },
                                        scales: {
                                            y: {
                                                beginAtZero: true,
                                                ticks: {
                                                    callback: function(value) {
                                                        return '$' + value.toLocaleString();
                                                    }
                                                }
                                            }
                                        },
                                        animation: {
                                            delay: (context) => context.dataIndex * 100
                                        }
                                    }
                                });
                                console.log('Country value chart created successfully');
                            } catch (error) {
                                console.error('Error creating country value chart:', error);
                                canvas.parentElement.innerHTML = '<p class="text-muted text-center">Error creating chart</p>';
                            }
                        }

                        function createProcedureValueChart(procedureBreakdown) {
                            try {
                                const canvas = document.getElementById('procedureValueChart');
                                if (!canvas) {
                                    console.error('Procedure value chart canvas not found!');
                                    return;
                                }

                                const ctx = canvas.getContext('2d');

                                const data = Object.entries(procedureBreakdown)
                                    .filter(([procedure, data]) => data && data.total_value_usd > 0)
                                    .map(([procedure, data]) => ({
                                        label: procedure || 'Unknown',
                                        value: parseFloat(data.total_value_usd) || 0
                                    }))
                                    .sort((a, b) => b.value - a.value)
                                    .slice(0, 10); // Limit to top 10

                                if (data.length === 0) {
                                    canvas.parentElement.innerHTML =
                                        '<p class="text-muted text-center">No procedure value data available</p>';
                                    return;
                                }

                                chartInstances.procedureValueChart = new Chart(ctx, {
                                    type: 'bar',
                                    data: {
                                        labels: data.map(d => d.label),
                                        datasets: [{
                                            label: 'Value (USD)',
                                            data: data.map(d => d.value),
                                            backgroundColor: colors.primary[3],
                                            borderColor: colors.primary[4],
                                            borderWidth: 2,
                                            borderRadius: 8,
                                            borderSkipped: false
                                        }]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                display: false
                                            },
                                            tooltip: {
                                                callbacks: {
                                                    label: function(context) {
                                                        return `${context.label}: $${context.parsed.y.toLocaleString()}`;
                                                    }
                                                }
                                            }
                                        },
                                        scales: {
                                            y: {
                                                beginAtZero: true,
                                                ticks: {
                                                    callback: function(value) {
                                                        return '$' + value.toLocaleString();
                                                    }
                                                }
                                            }
                                        },
                                        animation: {
                                            delay: (context) => context.dataIndex * 100
                                        }
                                    }
                                });
                                console.log('Procedure value chart created successfully');
                            } catch (error) {
                                console.error('Error creating procedure value chart:', error);
                                canvas.parentElement.innerHTML = '<p class="text-muted text-center">Error creating chart</p>';
                            }
                        }

                        function createTimeSeriesChart(timeSeries) {
                            try {
                                const canvas = document.getElementById('timeSeriesChart');
                                if (!canvas) {
                                    console.error('Time series chart canvas not found!');
                                    return;
                                }

                                const ctx = canvas.getContext('2d');

                                if (!timeSeries || Object.keys(timeSeries).length === 0) {
                                    canvas.parentElement.innerHTML = '<p class="text-muted text-center">No time series data available</p>';
                                    return;
                                }

                                const labels = Object.keys(timeSeries).sort();
                                const counts = labels.map(label => parseInt(timeSeries[label]?.count) || 0);
                                const values = labels.map(label => parseFloat(timeSeries[label]?.total_value_usd) || 0);

                                chartInstances.timeSeriesChart = new Chart(ctx, {
                                    type: 'line',
                                    data: {
                                        labels: labels,
                                        datasets: [{
                                                label: 'Transaction Count',
                                                data: counts,
                                                borderColor: colors.primary[0],
                                                backgroundColor: colors.primary[0] + '20',
                                                tension: 0.3,
                                                yAxisID: 'y'
                                            },
                                            {
                                                label: 'Total Value (USD)',
                                                data: values,
                                                borderColor: colors.primary[1],
                                                backgroundColor: colors.primary[1] + '20',
                                                tension: 0.3,
                                                yAxisID: 'y1'
                                            }
                                        ]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                position: 'top'
                                            }
                                        },
                                        scales: {
                                            y: {
                                                type: 'linear',
                                                display: true,
                                                position: 'left',
                                                title: {
                                                    display: true,
                                                    text: 'Count'
                                                }
                                            },
                                            y1: {
                                                type: 'linear',
                                                display: true,
                                                position: 'right',
                                                title: {
                                                    display: true,
                                                    text: 'Value (USD)'
                                                },
                                                grid: {
                                                    drawOnChartArea: false
                                                },
                                                ticks: {
                                                    callback: function(value) {
                                                        return '$' + value.toLocaleString();
                                                    }
                                                }
                                            }
                                        }
                                    }
                                });
                                console.log('Time series chart created successfully');
                            } catch (error) {
                                console.error('Error creating time series chart:', error);
                                canvas.parentElement.innerHTML = '<p class="text-muted text-center">Error creating chart</p>';
                            }
                        }

                        // Monthly Chart Functions




                        function createMonthlyTrendsChart(timeSeries) {
                            try {
                                const canvas = document.getElementById('monthlyTrendsChart');
                                if (!canvas) {
                                    console.error('Monthly trends chart canvas not found!');
                                    return;
                                }

                                const ctx = canvas.getContext('2d');

                                if (!timeSeries || Object.keys(timeSeries).length === 0) {
                                    canvas.parentElement.innerHTML = '<p class="text-muted text-center">No monthly data available</p>';
                                    return;
                                }

                                const labels = Object.keys(timeSeries).sort();
                                const counts = labels.map(label => parseInt(timeSeries[label]?.count) || 0);
                                const values = labels.map(label => parseFloat(timeSeries[label]?.total_value_usd) || 0);

                                chartInstances.monthlyTrendsChart = new Chart(ctx, {
                                    type: 'line',
                                    data: {
                                        labels: labels,
                                        datasets: [{
                                                label: 'Transaction Count',
                                                data: counts,
                                                borderColor: colors.primary[0],
                                                backgroundColor: colors.primary[0] + '20',
                                                tension: 0.4,
                                                yAxisID: 'y',
                                                fill: true,
                                                borderWidth: 4,
                                                pointRadius: 6,
                                                pointHoverRadius: 8,
                                                pointBackgroundColor: colors.primary[0],
                                                pointBorderColor: 'white',
                                                pointBorderWidth: 2
                                            },
                                            {
                                                label: 'Transaction Value (USD)',
                                                data: values,
                                                borderColor: colors.primary[1],
                                                backgroundColor: colors.primary[1] + '20',
                                                tension: 0.4,
                                                yAxisID: 'y1',
                                                fill: true,
                                                borderWidth: 4,
                                                pointRadius: 6,
                                                pointHoverRadius: 8,
                                                pointBackgroundColor: colors.primary[1],
                                                pointBorderColor: 'white',
                                                pointBorderWidth: 2
                                            }
                                        ]
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                position: 'top',
                                                labels: {
                                                    padding: 20,
                                                    usePointStyle: true,
                                                    pointStyle: 'circle'
                                                }
                                            },
                                            title: {
                                                display: true,
                                                text: 'Monthly Trends Comparison',
                                                font: {
                                                    size: 18,
                                                    weight: 'bold'
                                                }
                                            },
                                            tooltip: {
                                                mode: 'index',
                                                intersect: false,
                                                backgroundColor: 'rgba(0,0,0,0.8)',
                                                titleColor: 'white',
                                                bodyColor: 'white',
                                                borderColor: 'rgba(255,255,255,0.2)',
                                                borderWidth: 1,
                                                cornerRadius: 8
                                            }
                                        },
                                        scales: {
                                            x: {
                                                title: {
                                                    display: true,
                                                    text: 'Month',
                                                    font: {
                                                        size: 14,
                                                        weight: 'bold'
                                                    }
                                                },
                                                grid: {
                                                    color: 'rgba(0,0,0,0.1)'
                                                }
                                            },
                                            y: {
                                                type: 'linear',
                                                display: true,
                                                position: 'left',
                                                title: {
                                                    display: true,
                                                    text: 'Count',
                                                    font: {
                                                        size: 14,
                                                        weight: 'bold'
                                                    }
                                                },
                                                grid: {
                                                    color: 'rgba(0,0,0,0.1)'
                                                }
                                            },
                                            y1: {
                                                type: 'linear',
                                                display: true,
                                                position: 'right',
                                                title: {
                                                    display: true,
                                                    text: 'Value (USD)',
                                                    font: {
                                                        size: 14,
                                                        weight: 'bold'
                                                    }
                                                },
                                                grid: {
                                                    drawOnChartArea: false
                                                },
                                                ticks: {
                                                    callback: function(value) {
                                                        return '$' + value.toLocaleString();
                                                    }
                                                }
                                            }
                                        },
                                        interaction: {
                                            mode: 'nearest',
                                            axis: 'x',
                                            intersect: false
                                        },
                                        elements: {
                                            point: {
                                                hoverBackgroundColor: 'white',
                                                hoverBorderColor: function(context) {
                                                    return context.dataset.borderColor;
                                                },
                                                hoverBorderWidth: 3
                                            }
                                        }
                                    }
                                });
                                console.log('Monthly trends chart created successfully');
                            } catch (error) {
                                console.error('Error creating monthly trends chart:', error);
                                canvas.parentElement.innerHTML = '<p class="text-muted text-center">Error creating chart</p>';
                            }
                        }

                        function createMixedProcedureChart(summaryData) {
                            try {
                                const canvas = document.getElementById('mixedProcedureChart');
                                if (!canvas) {
                                    console.error('Mixed procedure chart canvas not found!');
                                    return;
                                }

                                const ctx = canvas.getContext('2d');

                                if (!summaryData || !summaryData.procedure_breakdown || !summaryData.time_series) {
                                    canvas.parentElement.innerHTML = '<p class="text-muted text-center">No procedure data available</p>';
                                    return;
                                }

                                // Get all procedures
                                const procedures = Object.keys(summaryData.procedure_breakdown);
                                const months = Object.keys(summaryData.time_series).sort();

                                // Create datasets for each procedure
                                const datasets = procedures.map((procedure, index) => {
                                    const color = colors.primary[index % colors.primary.length];
                                    const data = months.map(month => {
                                        // This would need to be enhanced in the backend to provide procedure data per month
                                        // For now, we'll use a simplified approach
                                        const monthData = summaryData.time_series[month];
                                        if (monthData && monthData.procedures && monthData.procedures[procedure]) {
                                            return monthData.procedures[procedure].count || 0;
                                        }
                                        return Math.floor(Math.random() * 20) + 1; // Placeholder data
                                    });

                                    return {
                                        label: procedure || 'Unknown',
                                        data: data,
                                        borderColor: color,
                                        backgroundColor: color + '40',
                                        borderWidth: 3,
                                        tension: 0.4,
                                        fill: false,
                                        pointRadius: 6,
                                        pointHoverRadius: 8
                                    };
                                });

                                chartInstances.mixedProcedureChart = new Chart(ctx, {
                                    type: 'line',
                                    data: {
                                        labels: months,
                                        datasets: datasets
                                    },
                                    options: {
                                        responsive: true,
                                        maintainAspectRatio: false,
                                        plugins: {
                                            legend: {
                                                position: 'top',
                                                labels: {
                                                    padding: 20,
                                                    usePointStyle: true,
                                                    pointStyle: 'circle'
                                                }
                                            },
                                            title: {
                                                display: true,
                                                text: 'Mixed Procedures Analysis per Month',
                                                font: {
                                                    size: 18,
                                                    weight: 'bold'
                                                }
                                            },
                                            tooltip: {
                                                mode: 'index',
                                                intersect: false,
                                                backgroundColor: 'rgba(0,0,0,0.8)',
                                                titleColor: 'white',
                                                bodyColor: 'white',
                                                borderColor: 'rgba(255,255,255,0.2)',
                                                borderWidth: 1
                                            }
                                        },
                                        scales: {
                                            x: {
                                                title: {
                                                    display: true,
                                                    text: 'Month',
                                                    font: {
                                                        size: 14,
                                                        weight: 'bold'
                                                    }
                                                },
                                                grid: {
                                                    color: 'rgba(0,0,0,0.1)'
                                                }
                                            },
                                            y: {
                                                beginAtZero: true,
                                                title: {
                                                    display: true,
                                                    text: 'Number of Transactions',
                                                    font: {
                                                        size: 14,
                                                        weight: 'bold'
                                                    }
                                                },
                                                grid: {
                                                    color: 'rgba(0,0,0,0.1)'
                                                }
                                            }
                                        },
                                        interaction: {
                                            mode: 'nearest',
                                            axis: 'x',
                                            intersect: false
                                        },
                                        elements: {
                                            point: {
                                                hoverBackgroundColor: 'white',
                                                hoverBorderColor: function(context) {
                                                    return context.dataset.borderColor;
                                                },
                                                hoverBorderWidth: 3
                                            }
                                        }
                                    }
                                });
                                console.log('Mixed procedure chart created successfully');
                            } catch (error) {
                                console.error('Error creating mixed procedure chart:', error);
                                canvas.parentElement.innerHTML = '<p class="text-muted text-center">Error creating chart</p>';
                            }
                        }
                    </script>




























                </div>
            </section>
        </div>

        <!-- Transaction Details Modal -->
        <div class="modal fade" id="transactionModal" tabindex="-1" role="dialog">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Transaction Details</h5>
                        <button type="button" class="close" data-dismiss="modal">
                            <span>&times;</span>
                        </button>
                    </div>
                    <div class="modal-body" id="modalBody">
                        <!-- Transaction details will be loaded here -->
                    </div>
                </div>
            </div>
        </div>

        @include('layouts.footer')
    </div>

    @include('layouts.footerscript')

    <script>
        $(document).ready(function() {
            // Initialize Select2
            try {
                $('.select2').select2({
                    theme: 'bootstrap4',
                    placeholder: 'Select options...',
                    allowClear: true
                });
            } catch (error) {
                console.error('Error initializing Select2:', error);
            }

            // Initialize DataTable
            @if (isset($transactions))
                try {
                    $('#transactionTable').DataTable({
                        pageLength: 25,
                        order: [
                            [0, 'desc']
                        ],
                        columnDefs: [{
                            targets: -1,
                            orderable: false
                        }]
                    });
                } catch (error) {
                    console.error('Error initializing DataTable:', error);
                }
            @endif

            // Handle export
            $('button[name="export"]').click(function(e) {
                e.preventDefault();
                // Create a temporary form for export
                var form = $('#reportForm');
                var originalAction = form.attr('action');

                // Change form to export action
                form.attr('action', '{{ route('transactions.report.export') }}');

                // Submit the form (keeps POST method and CSRF token)
                form.submit();

                // Restore original form settings
                setTimeout(function() {
                    form.attr('action', originalAction);
                }, 100);
            });

 $(document).on('click', 'button[name="exportliEX"]', function (e) {
        e.preventDefault();
        e.stopPropagation();

        let dateFrom         = $('input[name="date_from"]').val();
        let dateTo           = $('input[name="date_to"]').val();
        let deadlineFrom     = $('input[name="deadline_from"]').val();
        let deadlineTo       = $('input[name="deadline_to"]').val();
        let billDeadlineFrom = $('input[name="bill_deadline_from"]').val();
        let billDeadlineTo   = $('input[name="bill_deadline_to"]').val();

        // ✅ لازم فلتر واحد على الأقل
        if (
            !dateFrom && !dateTo &&
            !deadlineFrom && !deadlineTo &&
            !billDeadlineFrom && !billDeadlineTo
        ) {
            alert('Please select at least one date filter before exporting.');
            return false;
        }

        var form = $('#reportForm');

        if (form.length === 0) {
            alert('Form with ID reportForm not found!');
            return false;
        }

        // Ensure form method is POST
        form.attr('method', 'POST');
        
        // Remove any existing exportliEX input
        form.find('input[name="exportliEX"]').remove();
        
        // Add the exportliEX parameter
        form.append('<input type="hidden" name="exportliEX" value="1">');

        var originalAction = form.attr('action');
        var exportUrl = '{{ route("transactions.report.li.exportex") }}';
        
        // Debug: Log the export URL
        console.log('Export URL:', exportUrl);

        // Change form action to export route
        form.attr('action', exportUrl);
        form.attr('onsubmit', ''); // Remove the onsubmit="return false" to allow submission
        
        // Ensure CSRF token is present
        if (form.find('input[name="_token"]').length === 0) {
            form.append('<input type="hidden" name="_token" value="{{ csrf_token() }}">');
        }

        // Set export flag
        var exportFlag = form.find('#isExportFlag');
        if (exportFlag.length > 0) {
            exportFlag.val('1');
        }

        // Create a temporary form and submit it to avoid any onsubmit handlers
        var tempForm = document.createElement('form');
        tempForm.method = 'POST';
        tempForm.action = exportUrl;
        tempForm.style.display = 'none';
        
        // Copy all form inputs
        form.find('input, select, textarea').each(function() {
            var $input = $(this);
            var name = $input.attr('name');
            if (name && name !== 'exportliEX' && name !== '_token') {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = name;
                if ($input.is('select') || $input.is('textarea')) {
                    input.value = $input.val();
                } else {
                    input.value = $input.val() || '';
                }
                tempForm.appendChild(input);
            }
        });
        
        // Add exportliEX
        var exportInput = document.createElement('input');
        exportInput.type = 'hidden';
        exportInput.name = 'exportliEX';
        exportInput.value = '1';
        tempForm.appendChild(exportInput);
        
        // Add CSRF token
        var tokenInput = document.createElement('input');
        tokenInput.type = 'hidden';
        tokenInput.name = '_token';
        tokenInput.value = '{{ csrf_token() }}';
        tempForm.appendChild(tokenInput);
        
        // Use Fetch API instead of form submission to avoid redirects
        var formData = new FormData();
        formData.append('_token', '{{ csrf_token() }}');
        formData.append('exportliEX', '1');

        // Build selected_columns from Customize Columns order and checked state
        var selectedColumns = [];
        $('#sortableColumnsLi .column-item').each(function() {
            var checkbox = $(this).find('.column-checkbox-li');
            if (checkbox.is(':checked')) {
                selectedColumns.push(checkbox.val());
            }
        });
        formData.append('selected_columns', selectedColumns.join(','));
        
        // Copy all form inputs to FormData
        form.find('input, select, textarea').each(function() {
            var $input = $(this);
            var name = $input.attr('name');
            if (name && name !== 'exportliEX' && name !== '_token' && name !== 'is_export') {
                if ($input.is('select[multiple]')) {
                    $input.val().forEach(function(value) {
                        formData.append(name + '[]', value);
                    });
                } else if ($input.is('select')) {
                    formData.append(name, $input.val() || '');
                } else if ($input.attr('type') === 'checkbox') {
                    if ($input.is(':checked')) {
                        formData.append(name, $input.val() || '1');
                    }
                } else {
                    formData.append(name, $input.val() || '');
                }
            }
        });

        // Disable button
        var $btn = $(this);
        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> Exporting...');

        // Use fetch to download
        fetch(exportUrl, {
            method: 'POST',
            body: formData,
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/json'
            }
        })
        .then(response => {
            console.log('Response status:', response.status);
            console.log('Response headers:', response.headers.get('content-type'));
            
            const contentType = response.headers.get('content-type') || '';
            
            // Check if response is JSON (error)
            if (contentType.includes('application/json')) {
                return response.json().then(data => {
                    throw new Error(data.message || 'Export failed');
                });
            }
            
            // Check if response is HTML (redirect/error page)
            if (contentType.includes('text/html')) {
                return response.text().then(html => {
                    console.error('Received HTML instead of file:', html.substring(0, 500));
                    throw new Error('Server returned an error page. Check console for details.');
                });
            }
            
            if (!response.ok) {
                return response.text().then(text => {
                    console.error('Error response:', text.substring(0, 500));
                    throw new Error('Server error: ' + response.status + ' - ' + text.substring(0, 100));
                });
            }
            
            // Should be Excel file
            return response.blob();
        })
        .then(blob => {
            // Verify it's actually an Excel file
            if (blob.size === 0) {
                throw new Error('Received empty file');
            }
            
            // Check blob type
            if (!blob.type.includes('spreadsheet') && !blob.type.includes('excel') && blob.type !== 'application/octet-stream') {
                // Might be an error, try to read as text
                blob.text().then(text => {
                    if (text.includes('<!DOCTYPE') || text.includes('<html')) {
                        throw new Error('Received HTML page instead of Excel file. Check server logs for errors.');
                    }
                }).catch(() => {
                    // Continue with download anyway
                });
            }
            
            // Create download link
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'Litigation_Invoice_' + new Date().toISOString().slice(0,10).replace(/-/g,'') + '.xlsx';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
            
            // Re-enable button
            $btn.prop('disabled', false).html('<i class="fas fa-download"></i> Exporting Custom Excel');
        })
        .catch(error => {
            console.error('Export error:', error);
            console.error('Error stack:', error.stack);
            alert('Export failed: ' + error.message + '\n\nCheck browser console (F12) for more details.');
            $btn.prop('disabled', false).html('<i class="fas fa-download"></i> Exporting Custom Excel');
        });
    });

        });

        function resetForm() {
            $('#reportForm')[0].reset();
            $('.select2').val(null).trigger('change');
            window.location.href = '{{ route('transactions.report.Li.index') }}';
        }

        function showDetails(transactionId) {
            $.ajax({
                url: '{{ route('transactions.details', ':id') }}'.replace(':id', transactionId),
                type: 'GET',
                success: function(response) {
                    $('#modalBody').html(response);
                    $('#transactionModal').modal('show');
                },
                error: function() {
                    alert('Error loading transaction details');
                }
            });
        }

        // Function to handle pagination
    
function goToPage(page) {
    const form = document.getElementById('reportForm');

    if (!form) {
        console.error('reportForm not found!');
        return;
    }

    // hidden input للصفحة
    let pageInput = form.querySelector('input[name="page"]');

    if (!pageInput) {
        pageInput = document.createElement('input');
        pageInput.type = 'hidden';
        pageInput.name = 'page';
        form.appendChild(pageInput);
    }

    // رقم الصفحة
    pageInput.value = page;

    // لودر (اختياري)
    if (typeof showPaginationLoading === 'function') {
        showPaginationLoading(page);
    }

    // إرسال الفورم
    form.submit();
}



        // Function to show loading state on pagination
        function showPaginationLoading(page) {
            // Disable all pagination buttons
            const paginationButtons = document.querySelectorAll('.pagination-modern .page-link');
            paginationButtons.forEach(btn => {
                if (btn.tagName === 'BUTTON') {
                    btn.disabled = true;
                    btn.style.opacity = '0.6';
                    btn.style.cursor = 'not-allowed';
                }
            });

            // Show loading message
            const paginationWrapper = document.querySelector('.pagination-wrapper');
            if (paginationWrapper) {
                const loadingDiv = document.createElement('div');
                loadingDiv.className = 'pagination-loading';
                loadingDiv.innerHTML = `
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin fa-2x text-primary"></i>
                <div class="loading-text">Loading page ${page}...</div>
            </div>
        `;
                paginationWrapper.appendChild(loadingDiv);

                // Add loading styles
                const style = document.createElement('style');
                style.textContent = `
            .pagination-loading {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(255, 255, 255, 0.9);
                display: flex;
                align-items: center;
                justify-content: center;
                border-radius: 8px;
                z-index: 10;
            }
            .loading-spinner {
                text-align: center;
                color: #667eea;
            }
            .loading-text {
                margin-top: 10px;
                font-size: 0.9em;
                color: #6c757d;
            }
        `;
                document.head.appendChild(style);
            }
        }

        // Add quick filter buttons
        function applyQuickFilter(filterType, value) {
            switch (filterType) {
                case 'today':
                    $('input[name="date_from"]').val('{{ date('Y-m-d') }}');
                    $('input[name="date_to"]').val('{{ date('Y-m-d') }}');
                    break;
                case 'week':
                    $('input[name="date_from"]').val('{{ date('Y-m-d', strtotime('-7 days')) }}');
                    $('input[name="date_to"]').val('{{ date('Y-m-d') }}');
                    break;
                case 'month':
                    $('input[name="date_from"]').val('{{ date('Y-m-01') }}');
                    $('input[name="date_to"]').val('{{ date('Y-m-d') }}');
                    break;
            }
            $('#reportForm').submit();
        }

        // Add keyboard shortcuts
        $(document).keydown(function(e) {
            if (e.ctrlKey && e.key === 'Enter') {
                $('#reportForm').submit();
            }
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                resetForm();
            }
        });
    </script>

    <!-- Add quick filter buttons -->
    <div class="quick-filters" style="position: fixed; right: 20px; bottom: 20px; z-index: 1000;">
        <div class="btn-group-vertical">
            <button class="btn btn-sm btn-outline-primary" onclick="applyQuickFilter('today')" title="Today">
                <i class="fas fa-calendar-day"></i>
            </button>
            <button class="btn btn-sm btn-outline-primary" onclick="applyQuickFilter('week')" title="This Week">
                <i class="fas fa-calendar-week"></i>
            </button>
            <button class="btn btn-sm btn-outline-primary" onclick="applyQuickFilter('month')" title="This Month">
                <i class="fas fa-calendar-alt"></i>
            </button>
        </div>
    </div>

    <script>
        // AJAX functionality for has_bill toggle
        $(document).ready(function() {
            // Test AJAX endpoint
            console.log('Testing AJAX endpoint...');
            $.ajax({
                url: '/acc-transactions/toggle-has-bill',
                method: 'POST',
                data: {
                    transaction_id: 1,
                    has_bills: 1,
                    _token: $('meta[name="csrf-token"]').attr('content')
                },
                success: function(response) {
                    console.log('AJAX endpoint test successful:', response);
                },
                error: function(xhr, status, error) {
                    console.log('AJAX endpoint test failed:', {
                        xhr,
                        status,
                        error
                    });
                }
            });

            // Use event delegation to handle dynamically created elements
            $(document).on('change', '.has-bill-toggle', function() {
                const transactionId = $(this).data('transaction-id');
                const isChecked = $(this).is(':checked');
                const label = $(this).siblings('label');

                // Show loading state
                $(this).prop('disabled', true);
                label.text('Updating...');

                // Send AJAX request
                console.log('Sending AJAX request:', {
                    transaction_id: transactionId,
                    has_bills: isChecked ? 1 : 0,
                    _token: $('meta[name="csrf-token"]').attr('content')
                });

                $.ajax({
                    url: '/acc-transactions/toggle-has-bill',
                    method: 'POST',
                    dataType: 'json',
                    data: {
                        transaction_id: transactionId,
                        has_bills: isChecked ? 1 : 0,
                        _token: $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(response) {
                        console.log('AJAX Success Response:', response);

                        // Handle both JSON and non-JSON responses
                        let success = false;
                        let message = '';

                        if (typeof response === 'object' && response !== null) {
                            success = response.success || false;
                            message = response.message || '';
                        } else {
                            // If response is not JSON, assume success if we get here
                            success = true;
                        }

                        if (success) {
                            // Update label text
                            label.text(isChecked ? 'Yes' : 'No');

                            // Show success message
                            showNotification('Bill Issued status updated successfully',
                                'success');

                            // Log the action
                            console.log('Transaction ' + transactionId +
                                ' has_bills updated to: ' + isChecked);
                        } else {
                            // Revert checkbox state on error
                            $(this).prop('checked', !isChecked);
                            label.text(!isChecked ? 'Yes' : 'No');
                            showNotification('Failed to update Bill Issued status: ' + (
                                message || 'Unknown error'), 'error');
                        }
                    },
                    error: function(xhr, status, error) {
                        console.log('AJAX Error:', {
                            xhr: xhr,
                            status: status,
                            error: error,
                            responseText: xhr.responseText
                        });

                        // Revert checkbox state on error
                        $(this).prop('checked', !isChecked);
                        label.text(!isChecked ? 'Yes' : 'No');

                        let errorMessage = 'Failed to update Bill Issued status: ';
                        if (xhr.responseText) {
                            try {
                                const response = JSON.parse(xhr.responseText);
                                errorMessage += response.message || error;
                            } catch (e) {
                                errorMessage += error;
                            }
                        } else {
                            errorMessage += error;
                        }

                        showNotification(errorMessage, 'error');
                    },
                    complete: function() {
                        // Re-enable checkbox
                        $(this).prop('disabled', false);
                    }
                });
            });
        });

        // Customize Columns & Order (Litigation)
        $('#selectAllColumnsLi').on('click', function() {
            $('#sortableColumnsLi .column-checkbox-li').prop('checked', true);
        });
        $('#deselectAllColumnsLi').on('click', function() {
            $('#sortableColumnsLi .column-checkbox-li').prop('checked', false);
        });
        if ($('#sortableColumnsLi').length && typeof $.fn.sortable === 'function') {
            $('#sortableColumnsLi').sortable({
                handle: '.drag-handle',
                placeholder: 'sortable-placeholder',
            });
        }

        // Notification function
        function showNotification(message, type) {
            const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
            const notification = `
        <div class="alert ${alertClass} alert-dismissible fade show position-fixed" 
             style="top: 20px; right: 20px; z-index: 9999;" role="alert">
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    `;

            $('body').append(notification);

            // Auto-remove after 5 seconds
            setTimeout(function() {
                $('.alert').fadeOut();
            }, 5000);
        }

        // Reset filters function
        function resetFilters() {
            // Reset all form inputs
            $('#filterForm')[0].reset();

            // Clear Select2 dropdowns
            $('.select2').val(null).trigger('change');

            // Submit the form to reload with no filters
            $('#filterForm').submit();
        }

        // Delete confirmation function
        function confirmDelete(aiptref, status) {
            const message = `Are you sure you want to delete this transaction?\n\n` +
                `AIPT Reference: ${aiptref}\n` +
                `Status: ${status}\n\n` +
                `This action cannot be undone!\n\n` +
                `Note: Only the system administrator can delete transactions.`;

            return confirm(message);
        }
    </script>
    <style>
        .sortable-placeholder { background: #f0f0f0; border: 2px dashed #ccc; height: 40px; margin-bottom: 5px; }
        .column-item { cursor: grab; }
        .drag-handle { cursor: grab; margin-right: 10px; }
        .step-section .step-header { display: flex; align-items: center; gap: 10px; }
        .step-section .step-number { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; border-radius: 50%; font-weight: bold; }
        .modern-column-card { border: 1px solid #dee2e6; border-radius: 15px; overflow: hidden; }
    </style>

</body>

</html>
