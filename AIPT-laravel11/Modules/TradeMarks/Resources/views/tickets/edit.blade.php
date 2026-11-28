<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Trademark Details - {{ $trademarkstkt[0]->trademark_name ?? 'N/A' }}</title>

    @include('layouts.headerscript')

    <!-- Custom Styles for Modern UI -->
    <style>
        :root {
            --primary-color: #4a5568;
            --primary-hover: #2d3748;
            --success-color: #48bb78;
            --success-hover: #38a169;
            --danger-color: #f56565;
            --danger-hover: #e53e3e;
            --info-color: #4299e1;
            --info-hover: #3182ce;
            --warning-color: #ed8936;
            --warning-hover: #dd6b20;
            --card-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 15px 40px rgba(0, 0, 0, 0.15);
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
            color: white;
            padding: 2rem 0;
            margin-bottom: 2rem;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }

        .page-header .breadcrumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 30px;
            padding: 0.5rem 1rem;
        }

        .page-header .breadcrumb-item a {
            color: white;
            text-decoration: none;
            font-weight: 500;
        }

        .page-header .breadcrumb-item.active {
            color: rgba(255, 255, 255, 0.8);
        }

        /* Sticky Action Bar */
        .action-bar {
            position: sticky;
            top: 60px;
            z-index: 1000;
            background: white;
            padding: 1rem 0;
            margin-bottom: 2rem;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .action-bar.scrolled {
            box-shadow: var(--hover-shadow);
        }

        .action-bar .btn-group-custom {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        .btn-modern {
            padding: 0.75rem 1.5rem;
            border-radius: 8px;
            font-weight: 500;
            border: 1px solid transparent;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.9rem;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
        }

        .btn-modern:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.12);
        }

        .btn-modern:active {
            transform: translateY(0);
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }

        .btn-modern.disabled,
        .btn-modern:disabled {
            opacity: 0.6 !important;
            cursor: not-allowed !important;
            pointer-events: none !important;
            transform: none !important;
            box-shadow: none !important;
        }

        .btn-modern.disabled:hover,
        .btn-modern:disabled:hover {
            transform: none !important;
            box-shadow: none !important;
        }

        .btn-primary-modern {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .btn-primary-modern:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
            color: white;
        }

        .btn-success-modern {
            background: var(--success-color);
            color: white;
            border-color: var(--success-color);
        }

        .btn-success-modern:hover {
            background: var(--success-hover);
            border-color: var(--success-hover);
            color: white;
        }

        .btn-warning-modern {
            background: var(--warning-color);
            color: white;
            border-color: var(--warning-color);
        }

        .btn-warning-modern:hover {
            background: var(--warning-hover);
            border-color: var(--warning-hover);
            color: white;
        }

        .btn-info-modern {
            background: var(--info-color);
            color: white;
            border-color: var(--info-color);
        }

        .btn-info-modern:hover {
            background: var(--info-hover);
            border-color: var(--info-hover);
            color: white;
        }

        .btn-danger-modern {
            background: var(--danger-color);
            color: white;
            border-color: var(--danger-color);
        }

        .btn-danger-modern:hover {
            background: var(--danger-hover);
            border-color: var(--danger-hover);
            color: white;
        }

        /* Modern Card Styles */
        .card-modern {
            border: none;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            overflow: hidden;
            transition: all 0.3s ease;
            margin-bottom: 2rem;
        }

        .card-modern:hover {
            box-shadow: var(--hover-shadow);
            transform: translateY(-5px);
        }

        .card-header-modern {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1.5rem;
            font-weight: 700;
            font-size: 1.25rem;
            border: none;
        }

        /* Tabs Navigation */
        .nav-tabs-modern {
            border: none;
            background: white;
            border-radius: 15px;
            padding: 0.5rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        .nav-tabs-modern .nav-link {
            border: none;
            color: #6c757d;
            border-radius: 10px;
            padding: 1rem 1.5rem;
            font-weight: 600;
            transition: all 0.3s ease;
            margin: 0 0.25rem;
        }

        .nav-tabs-modern .nav-link:hover {
            background: rgba(74, 85, 104, 0.1);
            color: #4a5568;
        }

        .nav-tabs-modern .nav-link.active {
            background: var(--primary-color);
            color: white;
            box-shadow: 0 5px 15px rgba(74, 85, 104, 0.3);
        }

        .nav-tabs-modern .nav-link i {
            margin-right: 0.5rem;
        }

        /* Overview Section */
        .trademark-overview {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        .trademark-logo-container {
            text-align: center;
            padding: 2rem;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            border-radius: 15px;
            margin-bottom: 2rem;
        }

        .trademark-logo {
            max-width: 300px;
            max-height: 300px;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            transition: all 0.3s ease;
        }

        .trademark-logo:hover {
            transform: scale(1.05);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.3);
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }

        .info-item {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 1.5rem;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .info-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .info-label {
            font-size: 0.875rem;
            color: #6c757d;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 0.5rem;
        }

        .info-value {
            font-size: 1.125rem;
            color: #2d3748;
            font-weight: 700;
        }

        /* Status Badge */
        .status-badge {
            display: inline-block;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: 600;
            font-size: 0.875rem;
        }

        /* Form Styling */
        .form-group-modern {
            margin-bottom: 1.5rem;
        }

        .form-label-modern {
            font-weight: 600;
            color: #2d3748;
            margin-bottom: 0.5rem;
            display: block;
        }

        .form-control-modern {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .form-control-modern:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        /* History Table */
        .table-modern {
            background: white;
            border-radius: 10px;
            overflow: hidden;
        }

        .table-modern thead {
            background: var(--primary-color);
            color: white;
        }

        .table-modern thead th {
            font-weight: 700;
            padding: 1rem;
            border: none;
        }

        .table-modern tbody tr {
            transition: all 0.2s ease;
        }

        .table-modern tbody tr:hover {
            background: rgba(102, 126, 234, 0.05);
            transform: scale(1.01);
        }

        .table-modern tbody td {
            padding: 1rem;
            vertical-align: middle;
        }

        /* Timeline for Notifications */
        .timeline {
            position: relative;
            padding: 2rem 0;
        }

        .timeline::before {
            content: '';
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, #667eea 0%, #764ba2 100%);
            border-radius: 2px;
        }

        .timeline-item {
            position: relative;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
        }

        .timeline-item:nth-child(odd) {
            flex-direction: row-reverse;
        }

        .timeline-content {
            width: 45%;
            background: white;
            padding: 1.5rem;
            border-radius: 10px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .timeline-content:hover {
            box-shadow: var(--hover-shadow);
            transform: translateY(-3px);
        }

        .timeline-badge {
            position: absolute;
            left: 50%;
            transform: translateX(-50%);
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 700;
            box-shadow: 0 0 0 5px white, 0 0 0 10px rgba(74, 85, 104, 0.2);
        }

        /* Copy Button Styling */
        .copy-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: var(--info-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            border: none;
        }

        .copy-badge:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        /* Alert Messages */
        .alert-modern {
            border: none;
            border-radius: 10px;
            padding: 1rem 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: var(--card-shadow);
        }

        .alert-success-modern {
            background: linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%);
            color: #155724;
        }

        .alert-danger-modern {
            background: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            color: #721c24;
        }

        /* Mobile Responsive */
        @media (max-width: 768px) {
            .info-grid {
                grid-template-columns: 1fr;
            }

            .timeline::before {
                left: 20px;
            }

            .timeline-item {
                flex-direction: column !important;
                align-items: flex-start;
                padding-left: 50px;
            }

            .timeline-content {
                width: 100%;
            }

            .timeline-badge {
                left: 20px;
            }

            .action-bar .btn-group-custom {
                flex-direction: column;
            }

            .btn-modern {
                width: 100%;
                justify-content: center;
            }
        }

        /* Loading Animation */
        .loading-spinner {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: white;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Transaction Type Selector */
        .selector-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: var(--card-shadow);
            margin-top: 1rem;
        }

        .selector-step {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .selector-step label {
            font-weight: 600;
            color: #2d3748;
        }

        .selector-step select {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            transition: all 0.3s ease;
        }

        .selector-step select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        #trademarkForm fieldset:disabled .form-control,
        #trademarkForm fieldset:disabled .form-control:disabled {
            background-color: #f8fafc;
            color: #334155;
            cursor: not-allowed;
            opacity: 1;
        }

        #trademarkForm fieldset:disabled .select2-container--bootstrap4 .select2-selection,
        #trademarkForm .select2-container--disabled .select2-selection {
            background-color: #f8fafc;
            cursor: not-allowed;
        }
    </style>
</head>

<body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">

        <!-- Preloader -->
        <div class="preloader flex-column justify-content-center align-items-center">
            <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo"
                height="60" width="60">
        </div>

        <!-- Navbar -->
        @include('layouts.navbar')

        <!-- Main Sidebar Container -->
        @include('trademarks::layouts.sidebar')

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <!-- Page Header -->
            <div class="content-header">
                <div class="container-fluid">
                    <div class="page-header">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h1 class="mb-2">
                                    <i class="fas fa-trademark"></i>
                                    {{ $trademarkstkt[0]->trademark_name ?? 'Trademark Details' }}
                                </h1>
                                <div class="d-flex align-items-center gap-3 flex-wrap">
                                    <span class="badge badge-light" style="font-size: 1rem; padding: 0.5rem 1rem;">
                                        ID: {{ $trademarkstkt[0]->id }}
                                    </span>
                                    @if (isset($trademarkstkt[0]->approval_status))
                                        @if ($trademarkstkt[0]->approval_status == 'pending')
                                            <span class="badge badge-warning" style="background: #ffc107; color: #212529; font-size: 0.9rem; padding: 0.5rem 1rem;">
                                                <i class="fas fa-clock mr-1"></i>Pending Approval
                                            </span>
                                            @can('trademark-approve')
                                                <form action="{{ route('trademarkstkts.approve', $trademarkstkt[0]->id) }}" method="POST" style="display: inline-block; margin: 0;">
                                                    @csrf
                                                    <button type="submit" 
                                                            class="btn btn-success"
                                                            style="font-size: 0.9rem; padding: 0.5rem 1.5rem; font-weight: 600; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.2); transition: all 0.3s ease;"
                                                            title="Approve this trademark"
                                                            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(0,0,0,0.3)';"
                                                            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.2)';"
                                                            onclick="return confirm('Are you sure you want to approve this trademark?');">
                                                        <i class="fas fa-check-circle mr-1"></i>Approve Trademark
                                                    </button>
                                                </form>
                                                <form action="{{ route('trademarkstkts.reject', $trademarkstkt[0]->id) }}" method="POST" style="display: inline-block; margin: 0 0 0 0.5rem;">
                                                    @csrf
                                                    <button type="submit" 
                                                            class="btn btn-danger"
                                                            style="font-size: 0.9rem; padding: 0.5rem 1.5rem; font-weight: 600; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.2); transition: all 0.3s ease;"
                                                            title="Reject and move to trash"
                                                            onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(0,0,0,0.3)';"
                                                            onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.2)';"
                                                            onclick="return confirm('Are you sure you want to reject this trademark? It will be moved to trash.');">
                                                        <i class="fas fa-trash-alt mr-1"></i>Reject & Trash
                                                    </button>
                                                </form>
                                            @endcan
                                        @elseif ($trademarkstkt[0]->approval_status == 'approved')
                                            <span class="badge badge-success" style="background: #28a745; color: white; font-size: 0.9rem; padding: 0.5rem 1rem;">
                                                <i class="fas fa-check-circle mr-1"></i>Approved
                                            </span>
                                            @if (isset($trademarkstkt[0]->approved_at))
                                                <small class="text-muted ml-2">
                                                    Approved on {{ \Carbon\Carbon::parse($trademarkstkt[0]->approved_at)->format('M d, Y') }}
                                                </small>
                                            @endif
                                        @elseif ($trademarkstkt[0]->approval_status == 'rejected')
                                            <span class="badge badge-danger" style="background: #dc3545; color: white; font-size: 0.9rem; padding: 0.5rem 1rem;">
                                                <i class="fas fa-times-circle mr-1"></i>Rejected
                                            </span>
                                            @if (isset($trademarkstkt[0]->approved_at))
                                                <small class="text-muted ml-2">
                                                    Rejected on {{ \Carbon\Carbon::parse($trademarkstkt[0]->approved_at)->format('M d, Y') }}
                                                </small>
                                            @endif
                                        @endif
                                    @endif
                                    @include('trademarks::partials.verified-label', [
                                        'verifiedAt' => $trademarkstkt[0]->verified_at ?? null,
                                        'verifiedByName' => $trademarkstkt[0]->verified_by_name ?? null,
                                        'inline' => true,
                                        'onDark' => true,
                                    ])
                                    @if (isset($trademarkstkt[0]->is_related_to_case) &&
                                            $trademarkstkt[0]->is_related_to_case == 1 &&
                                            isset($trademarkstkt[0]->related_case_id))
                                        <a href="{{ route('litigation.cases.edit', $trademarkstkt[0]->related_case_id) }}"
                                            class="badge badge-info"
                                            style="background: #17a2b8; color: white; font-size: 0.9rem; padding: 0.5rem 1rem; text-decoration: none; cursor: pointer; transition: all 0.3s ease;"
                                            onmouseover="this.style.background='#138496'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(0,0,0,0.2)';"
                                            onmouseout="this.style.background='#17a2b8'; this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                                            <i class="fas fa-link mr-1"></i>Related to Case
                                        </a>
                                    @elseif(isset($trademarkstkt[0]->is_related_to_case) && $trademarkstkt[0]->is_related_to_case == 1)
                                        <span class="badge badge-info"
                                            style="background: #17a2b8; color: white; font-size: 0.9rem; padding: 0.5rem 1rem;">
                                            <i class="fas fa-link mr-1"></i>Related to Case
                                        </span>
                                    @endif
                                    @if (isset($trademarkstkt[0]->has_opponent) &&
                                            $trademarkstkt[0]->has_opponent == 1 &&
                                            isset($trademarkstkt[0]->opponent_trademark_id))
                                        <a href="{{ route('litigation.opponent-trademarks.show', $trademarkstkt[0]->opponent_trademark_id) }}"
                                            class="badge badge-warning"
                                            style="background: #ffc107; color: #212529; font-size: 0.9rem; padding: 0.5rem 1rem; text-decoration: none; cursor: pointer; transition: all 0.3s ease;"
                                            onmouseover="this.style.background='#e0a800'; this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 8px rgba(0,0,0,0.2)';"
                                            onmouseout="this.style.background='#ffc107'; this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                                            <i class="fas fa-balance-scale mr-1"></i>Has Opponent
                                        </a>
                                    @elseif(isset($trademarkstkt[0]->has_opponent) && $trademarkstkt[0]->has_opponent == 1)
                                        <span class="badge badge-warning"
                                            style="background: #ffc107; color: #212529; font-size: 0.9rem; padding: 0.5rem 1rem;">
                                            <i class="fas fa-balance-scale mr-1"></i>Has Opponent
                                        </span>
                                    @endif
                                    @if (
                                        (!isset($trademarkstkt[0]->is_related_to_case) || $trademarkstkt[0]->is_related_to_case == 0) &&
                                            (!isset($trademarkstkt[0]->has_opponent) || $trademarkstkt[0]->has_opponent == 0))
                                        <span class="badge badge-secondary"
                                            style="background: #6c757d; color: white; font-size: 0.9rem; padding: 0.5rem 1rem;">
                                            <i class="fas fa-trademark mr-1"></i>Main Trademark
                                        </span>
                                    @endif
                                    <button class="copy-badge" id="copyButton" title="Copy ID to clipboard">
                                        <i class="fas fa-copy"></i>
                                        <span id="copy-text">Copy ID</span>
                                        <input type="hidden" value="{{ $trademarkstkt[0]->id }}" id="textToCopy">
                                    </button>
                                </div>
                            </div>
                            <div class="col-md-4 text-right">
                                <ol class="breadcrumb float-right mb-0">
                                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                                    <li class="breadcrumb-item"><a
                                            href="{{ route('trademarkstkts.index') }}">Trademarks</a></li>
                                    <li class="breadcrumb-item active">Details</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main content -->
            <section class="content">
                <div class="container-fluid">

                    <!-- Alert Messages -->
                    @if (session('success'))
                        <div class="alert alert-success-modern alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle mr-2"></i>
                            <strong>Success!</strong> {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if (session('info'))
                        <div class="alert alert-info alert-dismissible fade show" role="alert">
                            <i class="fas fa-info-circle mr-2"></i>
                            {{ session('info') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-danger-modern alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle mr-2"></i>
                            <strong>Error!</strong> {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger-modern">
                            <i class="fas fa-exclamation-triangle mr-2"></i>
                            <strong>Whoops!</strong> There were some problems with your input:
                            <ul class="mb-0 mt-2">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @include('trademarks::partials.verified-label', [
                        'variant' => 'panel',
                        'ticketId' => $trademarkstkt[0]->id,
                        'verifiedAt' => $trademarkstkt[0]->verified_at ?? null,
                        'verifiedByName' => $trademarkstkt[0]->verified_by_name ?? null,
                    ])

                    <!-- Sticky Action Bar -->
                    <div class="action-bar">
                        <div class="container-fluid">
                            <div class="btn-group-custom">
                                @include('taskops::components.create-work-item-button', [
                                    'subjectType' => 'trademark_ticket',
                                    'subjectId' => $trademarkstkt[0]->id,
                                    'class' => 'btn btn-outline-light btn-sm mr-2 mb-2',
                                    'label' => 'TaskOps',
                                ])
                                @php
                                    $trademarkIsVerified = !empty($trademarkstkt[0]->verified_at);
                                    $isPendingOrRejected = isset($trademarkstkt[0]->approval_status) && 
                                                          in_array($trademarkstkt[0]->approval_status, ['pending', 'rejected']);
                                    $disabledClass = $isPendingOrRejected ? 'disabled' : '';
                                    $disabledAttr = $isPendingOrRejected ? 'disabled' : '';
                                    $disabledStyle = $isPendingOrRejected ? 'pointer-events: none; opacity: 0.6; cursor: not-allowed;' : '';
                                @endphp

                                @if($isPendingOrRejected)
                                    <a href="javascript:void(0);"
                                        class="btn btn-primary-modern btn-modern {{ $disabledClass }}"
                                        style="{{ $disabledStyle }}"
                                        title="This action is disabled for pending/rejected trademarks">
                                        <i class="fas fa-dollar-sign"></i>
                                        View Transactions
                                    </a>

                                    <button type="button" class="btn btn-success-modern btn-modern {{ $disabledClass }}"
                                        style="{{ $disabledStyle }}"
                                        disabled
                                        title="This action is disabled for pending/rejected trademarks">
                                        <i class="fas fa-plus-circle"></i>
                                        Add Transaction
                                    </button>
                                    <button type="button" class="btn btn-success-modern btn-modern {{ $disabledClass }}"
                                        style="{{ $disabledStyle }}"
                                        disabled
                                        title="This action is disabled for pending/rejected trademarks">
                                        <i class="fas fa-plus-circle"></i>
                                        Other Transaction
                                    </button>
                                    <button type="button" class="btn btn-warning-modern btn-modern {{ $disabledClass }}"
                                        style="{{ $disabledStyle }}"
                                        disabled
                                        title="This action is disabled for pending/rejected trademarks">
                                        <i class="fas fa-file-alt"></i>
                                        Office Action
                                    </button>

                                    <a href="javascript:void(0);"
                                        class="btn btn-info-modern btn-modern {{ $disabledClass }}"
                                        style="{{ $disabledStyle }}"
                                        title="This action is disabled for pending/rejected trademarks">
                                        <i class="fas fa-bell"></i>
                                        Add Notification
                                    </a>

                                    <a href="javascript:void(0);"
                                        class="btn btn-info-modern btn-modern {{ $disabledClass }}"
                                        style="{{ $disabledStyle }}"
                                        title="This action is disabled for pending/rejected trademarks">
                                        <i class="fas fa-bell"></i>
                                        View Notifications
                                    </a>

                                    <a href="javascript:void(0);"
                                        class="btn btn-success-modern btn-modern {{ $disabledClass }}"
                                        style="{{ $disabledStyle }}"
                                        title="This action is disabled for pending/rejected trademarks">
                                        <i class="fas fa-clipboard-list"></i>
                                        Secretary Ticket
                                    </a>

                                    <a href="javascript:void(0);"
                                        class="btn btn-warning-modern btn-modern {{ $disabledClass }}"
                                        style="{{ $disabledStyle }}"
                                        title="This action is disabled for pending/rejected trademarks">
                                        <i class="fas fa-link"></i>
                                        Add Related Request
                                    </a>

                                    <a href="{{ route('trademarkstkts.instruction-sheet', $trademarkstkt[0]->id) }}"
                                        class="btn btn-primary-modern btn-modern"
                                        title="Export Instruction Sheet Trademark Filing PDF">
                                        <i class="fas fa-file-pdf"></i>
                                        Instruction Sheet
                                    </a>

                                    <button type="button" class="btn btn-success-modern btn-modern {{ $disabledClass }}"
                                        style="{{ $disabledStyle }}"
                                        disabled
                                        title="This action is disabled for pending/rejected trademarks">
                                        <i class="fas fa-save"></i>
                                        Save Changes
                                    </button>
                                @else
                                    <a href="{{ route('acc-transactions.index', ['table' => 'trade_mark_tickets', 'id' => $trademarkstkt[0]->id]) }}"
                                        class="btn btn-primary-modern btn-modern">
                                        <i class="fas fa-dollar-sign"></i>
                                        View Transactions
                                    </a>

                                    <button type="button" class="btn btn-success-modern btn-modern"
                                        onclick="showTypeSelector({{ $trademarkstkt[0]->id }})">
                                        <i class="fas fa-plus-circle"></i>
                                        Add Transaction
                                    </button>
                                    <button type="button" class="btn btn-success-modern btn-modern"
                                        onclick="showTypeSelector({{ $trademarkstkt[0]->id }})">
                                        <i class="fas fa-plus-circle"></i>
                                        Other Transaction
                                    </button>
                                    <button type="button" class="btn btn-warning-modern btn-modern"
                                        onclick="showOfficeActionSelector({{ $trademarkstkt[0]->id }})">
                                        <i class="fas fa-file-alt"></i>
                                        Office Action
                                    </button>

                                    <a href="{{ route('notifications.create', $trademarkstkt[0]->id) }}"
                                        class="btn btn-info-modern btn-modern">
                                        <i class="fas fa-bell"></i>
                                        Add Notification
                                    </a>

                                    <a href="{{ route('notifications.relatedNotification', $trademarkstkt[0]->id) }}"
                                        class="btn btn-info-modern btn-modern">
                                        <i class="fas fa-bell"></i>
                                        View Notifications
                                    </a>

                                    <a href="{{ route('secretary.tickets.create', ['related_type' => 'trademark', 'related_id' => $trademarkstkt[0]->id]) }}"
                                        class="btn btn-success-modern btn-modern">
                                        <i class="fas fa-clipboard-list"></i>
                                        Secretary Ticket
                                    </a>

                                    <a href="{{ route('trademarkstkts.add_request', $trademarkstkt[0]->id) }}"
                                        class="btn btn-warning-modern btn-modern">
                                        <i class="fas fa-link"></i>
                                        Add Related Request
                                    </a>

                                    <a href="{{ route('trademarkstkts.instruction-sheet', $trademarkstkt[0]->id) }}"
                                        class="btn btn-primary-modern btn-modern"
                                        title="Export Instruction Sheet Trademark Filing PDF">
                                        <i class="fas fa-file-pdf"></i>
                                        Instruction Sheet
                                    </a>

                                    <button type="submit" form="trademarkForm"
                                        class="btn btn-success-modern btn-modern"
                                        @if ($trademarkIsVerified) title="Saves Status, the status deadline, and Procedure. Other details stay locked." @endif>
                                        <i class="fas fa-save"></i>
                                        Save Changes
                                    </button>
                                @endif

                                @if (isset($trademarkstkt[0]->approval_status) && $trademarkstkt[0]->approval_status == 'pending')
                                    @can('trademark-approve')
                                        <form action="{{ route('trademarkstkts.approve', $trademarkstkt[0]->id) }}" method="POST" style="display: inline;">
                                            @csrf
                                            <button type="submit" 
                                                    class="btn btn-success-modern btn-modern"
                                                    title="Approve Trademark"
                                                    onclick="return confirm('Are you sure you want to approve this trademark?');">
                                                <i class="fas fa-check"></i>
                                                Approve
                                            </button>
                                        </form>
                                        <form action="{{ route('trademarkstkts.reject', $trademarkstkt[0]->id) }}" method="POST" style="display: inline;">
                                            @csrf
                                            <button type="submit" 
                                                    class="btn btn-danger-modern btn-modern"
                                                    title="Reject and move to trash"
                                                    onclick="return confirm('Are you sure you want to reject this trademark? It will be moved to trash.');">
                                                <i class="fas fa-trash-alt"></i>
                                                Reject & Trash
                                            </button>
                                        </form>
                                    @endcan
                                @endif

                                @if (auth()->id() == 1 || auth()->user()->can('trademark-soft-delete') || auth()->user()->can('trademark-approve'))
                                    <form action="{{ route('trademarkstkts.softDelete', $trademarkstkt[0]->id) }}" method="POST" style="display: inline;">
                                        @csrf
                                        <button type="submit" class="btn btn-danger-modern btn-modern"
                                            title="Move to trash"
                                            onclick="return confirm('Are you sure you want to delete the trademark \'{{ addslashes($trademarkstkt[0]->trademark_name) }}\'?\n\nThis will move the trademark to trash. You can restore it later from the Trashed Trademarks page.');">
                                            <i class="fas fa-trash-alt"></i>
                                            Delete Trademark
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Transaction Type Selector (Hidden by default) -->
                    <div id="type-selector" style="display: none;">
                        <div class="selector-card">
                            <!-- Step 1: Select Target -->
                            <div id="target-selector" class="selector-step">
                                <h5><i class="fas fa-bullseye mr-2"></i>Step 1: Choose Target</h5>
                                <label for="request-target">Transaction Target:</label>
                                <select id="request-target" class="form-control">
                                    <option value="">-- Select Target --</option>
                                    <option value="associates">Associates</option>
                                    <option value="clients">Clients</option>
                                </select>
                                <button class="btn btn-primary-modern btn-modern" onclick="showRequestTypeSelector()">
                                    <i class="fas fa-arrow-right"></i>
                                    Next
                                </button>
                            </div>

                            <!-- Step 2: Select Request Type -->
                            <div id="request-type-selector" style="display: none;" class="selector-step">
                                <button class="btn btn-secondary btn-modern mb-3" onclick="goBackToTargetSelector()">
                                    <i class="fas fa-arrow-left"></i> Back
                                </button>
                                <h5><i class="fas fa-list mr-2"></i>Step 2: Choose Request Type</h5>
                                <label for="request-type">Request Type:</label>
                                <select id="request-type" class="form-control">
                                    <option value="">-- Select Type --</option>
                                    @php
                                        $requestTypes = \App\Models\ActionsTypeTransaction::availableForUser(auth()->user(), 2);
                                    @endphp
                                    @foreach ($requestTypes as $type)
                                        <option value="{{ $type->id }}">{{ $type->name }}</option>
                                    @endforeach
                                </select>
                                <button class="btn btn-success-modern btn-modern"
                                    onclick="submitType({{ $trademarkstkt[0]->id }})">
                                    <i class="fas fa-check"></i>
                                    Create Transaction
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Office Action Type Selector (Hidden by default) -->
                    <div id="office-action-selector" style="display: none;">
                        <div class="selector-card">
                            <!-- Single Step: Select Target -->
                            <div id="office-target-selector" class="selector-step">
                                <h5><i class="fas fa-file-alt mr-2"></i>Create Office Action Transaction</h5>
                                <div class="alert alert-warning">
                                    <i class="fas fa-info-circle"></i>
                                    <strong>Office Action:</strong> This transaction type bypasses the normal
                                    transaction limits. The transaction type will be automatically set to "Office
                                    Action".
                                </div>
                                <label for="office-request-target">Transaction Target:</label>
                                <select id="office-request-target" class="form-control">
                                    <option value="">-- Select Target --</option>
                                    <option value="associates">Associates</option>
                                    <option value="clients">Clients</option>
                                </select>
                                <button class="btn btn-warning-modern btn-modern"
                                    onclick="submitOfficeAction({{ $trademarkstkt[0]->id }})">
                                    <i class="fas fa-check"></i>
                                    Create Office Action Transaction
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Navigation Tabs -->
                    <ul class="nav nav-tabs-modern" id="trademarkTabs" role="tablist">
                        <li class="nav-item">
                            <a class="nav-link active" id="overview-tab" data-toggle="tab" href="#overview"
                                role="tab">
                                <i class="fas fa-eye"></i>
                                Overview
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="details-tab" data-toggle="tab" href="#details" role="tab">
                                <i class="fas fa-info-circle"></i>
                                Details
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="notifications-tab" data-toggle="tab" href="#notifications"
                                role="tab">
                                <i class="fas fa-bell"></i>
                                Notifications
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="history-tab" data-toggle="tab" href="#history" role="tab">
                                <i class="fas fa-history"></i>
                                History
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="attachments-comments-tab" data-toggle="tab"
                                href="#attachments-comments" role="tab">
                                <i class="fas fa-paperclip"></i>
                                Attachments & Comments
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="documents-tab" data-toggle="tab" href="#documents"
                                role="tab">
                                <i class="fas fa-folder-open"></i>
                                Documents
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="secretary-tickets-tab" data-toggle="tab"
                                href="#secretary-tickets" role="tab">
                                <i class="fas fa-tasks"></i>
                                Secretary tickets
                                @if (isset($secretaryRelatedTickets) && $secretaryRelatedTickets->count() > 0)
                                    <span class="badge badge-light ml-1">{{ $secretaryRelatedTickets->count() }}</span>
                                @endif
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="actions-timeline-tab" data-toggle="tab"
                                href="#actions-timeline" role="tab">
                                <i class="fas fa-stream"></i>
                                Actions Timeline
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" id="audit-logs-tab" data-toggle="tab" href="#audit-logs"
                                role="tab">
                                <i class="fas fa-clipboard-list"></i>
                                Audit Logs
                            </a>
                        </li>
                    </ul>

                    <!-- Tab Content -->
                    <div class="tab-content" id="trademarkTabContent">

                        <!-- Overview Tab -->
                        <div class="tab-pane fade show active" id="overview" role="tabpanel">
                            <div class="trademark-overview">
                                <div class="row">
                                    <!-- Logo Section -->
                                    <div class="col-md-4">
                                        <div class="trademark-logo-container">
                                            <h5 class="mb-3" style="color: #2d3748; font-weight: 700;">Trademark
                                                Logo</h5>
                                            @if ($trademarkstkt[0]->img_paths)
                                                @php
                                                    // Intelligent path detection for both local and production
                                                    $imagePath = null;
                                                    $basePublicPath = '/public/TradeMarksLogo/';

                                                    // Check if img_paths is set in database
                                                    if (!empty($trademarkstkt[0]->img_paths)) {
                                                        // Try multiple path variations
                                                        $possiblePaths = [
                                                            '/public/TradeMarksLogo/' . $trademarkstkt[0]->img_paths,
                                                            '/TradeMarksLogo/' . $trademarkstkt[0]->img_paths,
                                                            asset(
                                                                'public/TradeMarksLogo/' . $trademarkstkt[0]->img_paths,
                                                            ),
                                                        ];

                                                        // Check physical file existence in both possible locations
                                                        $newPhysicalPath = public_path(
                                                            'public/TradeMarksLogo/' . $trademarkstkt[0]->img_paths,
                                                        );
                                                        $oldPhysicalPath = public_path(
                                                            'TradeMarksLogo/' . $trademarkstkt[0]->img_paths,
                                                        );

                                                        if (file_exists($newPhysicalPath)) {
                                                            $imagePath = $basePublicPath . $trademarkstkt[0]->img_paths;
                                                        } elseif (file_exists($oldPhysicalPath)) {
                                                            $imagePath =
                                                                '/TradeMarksLogo/' . $trademarkstkt[0]->img_paths;
                                                        } else {
                                                            // Default to /public/TradeMarksLogo/ path
                                                            $imagePath = $basePublicPath . $trademarkstkt[0]->img_paths;
                                                        }
                                                    }
                                                @endphp
                                                @if ($imagePath)
                                                    <img src="{{ $imagePath }}" alt="Trademark Logo"
                                                        class="trademark-logo img-fluid"
                                                        onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                    <div class="text-muted" style="display: none;">
                                                        <i class="fas fa-image"
                                                            style="font-size: 5rem; opacity: 0.3;"></i>
                                                        <p class="mt-3">Image failed to load</p>
                                                    </div>
                                                @else
                                                    <div class="text-muted">
                                                        <i class="fas fa-image"
                                                            style="font-size: 5rem; opacity: 0.3;"></i>
                                                        <p class="mt-3">No logo available</p>
                                                    </div>
                                                @endif
                                            @else
                                                <div class="text-muted">
                                                    <i class="fas fa-image"
                                                        style="font-size: 5rem; opacity: 0.3;"></i>
                                                    <p class="mt-3">No logo available</p>
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Key Information -->
                                    <div class="col-md-8">
                                        <h4 class="mb-4" style="color: #2d3748; font-weight: 700;">
                                            <i class="fas fa-info-circle mr-2" style="color: #667eea;"></i>
                                            Key Information
                                        </h4>
                                        <div class="info-grid">
                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-hashtag mr-1"></i>
                                                    AIPT Reference
                                                </div>
                                                <div class="info-value">{{ $trademarkstkt[0]->aiptref ?? 'N/A' }}
                                                </div>
                                            </div>

                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-user mr-1"></i>
                                                    Client Reference
                                                </div>
                                                <div class="info-value">{{ $trademarkstkt[0]->clientref ?? 'N/A' }}
                                                </div>
                                            </div>

                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-trademark mr-1"></i>
                                                    Trademark Name
                                                </div>
                                                <div class="info-value">
                                                    {{ $trademarkstkt[0]->trademark_name ?? 'N/A' }}
                                                </div>
                                            </div>

                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-tag mr-1"></i>
                                                    Class(es)
                                                </div>
                                                <div class="info-value">{{ $trademarkstkt[0]->class ?? 'N/A' }}</div>
                                            </div>

                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-file-alt mr-1"></i>
                                                    Filing Number
                                                </div>
                                                <div class="info-value">{{ $trademarkstkt[0]->filing_no ?? 'N/A' }}
                                                </div>
                                            </div>

                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-certificate mr-1"></i>
                                                    Registration Number
                                                </div>
                                                <div class="info-value">{{ $trademarkstkt[0]->register_no ?? 'N/A' }}
                                                </div>
                                            </div>

                                            @php
                                                $country = DB::table('countries')
                                                    ->where('id', $trademarkstkt[0]->country_id)
                                                    ->first();
                                            @endphp
                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-globe mr-1"></i>
                                                    Country
                                                </div>
                                                <div class="info-value">{{ $country->country_name ?? 'N/A' }}</div>
                                            </div>

                                            @php
                                                $methode = DB::table('methodes')
                                                    ->where('id', $trademarkstkt[0]->methode_id)
                                                    ->first();
                                            @endphp
                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-tasks mr-1"></i>
                                                    Status
                                                </div>
                                                <div class="info-value">
                                                    <span class="status-badge"
                                                        style="background-color: {{ $methode->color ?? '#6c757d' }}; color: white;">
                                                        {{ $methode->_methode_name ?? 'N/A' }}
                                                    </span>
                                                </div>
                                            </div>

                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-calendar-alt mr-1"></i>
                                                    Filing Date
                                                </div>
                                                <div class="info-value">{{ $trademarkstkt[0]->filing_date ?? 'N/A' }}
                                                </div>
                                            </div>

                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-redo mr-1"></i>
                                                    Renewal Date
                                                </div>
                                                <div class="info-value">{{ $trademarkstkt[0]->renewal_date ?? 'N/A' }}
                                                </div>
                                            </div>

                                            @php
                                                $client = collect($clients)->firstWhere('id', $trademarkstkt[0]->client_id);
                                            @endphp
                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-building mr-1"></i>
                                                    Client
                                                </div>
                                                <div class="info-value">{{ $client->client_name ?? 'N/A' }}</div>
                                            </div>

                                            @php
                                                $associate = collect($associates)->firstWhere('id', $trademarkstkt[0]->associate_id);
                                            @endphp
                                            <div class="info-item">
                                                <div class="info-label">
                                                    <i class="fas fa-handshake mr-1"></i>
                                                    Associate
                                                </div>
                                                <div class="info-value">{{ $associate->associate_name ?? 'N/A' }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Transaction Statistics Section -->
                                    @php
                                        // Get transaction statistics for this trademark
                                        $gccCountries = ['Saudi Arabia', 'Bahrain', 'United Arab Emirates'];
                                        $currentCountryName = $country->country_name ?? '';
                                        $isGCCCountry = in_array($currentCountryName, $gccCountries);

                                        // Get Office Action transaction type ID
                                        $officeActionType = DB::table('actions_type_transactions')
                                            ->where('name', 'Office Action')
                                            ->where('department_id', 2)
                                            ->first();
                                        $officeActionTypeId = $officeActionType ? $officeActionType->id : null;

                                        // Get all transactions for this trademark
                                        $allTransactions = DB::table('acc_transactions')
                                            ->where('related_table', 'trade_mark_tickets')
                                            ->where('related_id', $trademarkstkt[0]->id)
                                            ->get();

                                        // Separate regular transactions from office action transactions
                                        $regularTransactions = collect();
                                        $officeActionTransactions = collect();

                                        foreach ($allTransactions as $transaction) {
                                            if (
                                                $officeActionTypeId &&
                                                $transaction->type_transactions_id == $officeActionTypeId
                                            ) {
                                                $officeActionTransactions->push($transaction);
                                            } else {
                                                $regularTransactions->push($transaction);
                                            }
                                        }

                                        $totalTransactions = $regularTransactions->count();
                                        $totalOfficeActions = $officeActionTransactions->count();
                                        $totalAllTransactions = $allTransactions->count();

                                        // GCC required transaction types
                                        $requiredTransactionTypes = [
                                            10 => 'Filing',
                                            12 => 'Publication',
                                            13 => 'Final Registration',
                                        ];

                                        // Check completed required transactions for GCC (excluding office actions)
                                        $completedRequiredTransactions = [];
                                        if ($isGCCCountry) {
                                            foreach ($regularTransactions as $transaction) {
                                                if (
                                                    isset($transaction->type_transactions_id) &&
                                                    array_key_exists(
                                                        $transaction->type_transactions_id,
                                                        $requiredTransactionTypes,
                                                    )
                                                ) {
                                                    $completedRequiredTransactions[$transaction->type_transactions_id] =
                                                        $requiredTransactionTypes[$transaction->type_transactions_id];
                                                }
                                            }
                                        }

                                        $completedCount = count($completedRequiredTransactions);
                                        $maxAllowed = $isGCCCountry ? 3 : 1;
                                        $remainingSlots = $maxAllowed - $totalTransactions;
                                        $remainingRequired = $isGCCCountry
                                            ? 3 - $completedCount
                                            : ($totalTransactions > 0
                                                ? 0
                                                : 1);
                                    @endphp

                                    <div class="row mt-4">
                                        <div class="col-12">
                                            <div
                                                style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 15px; padding: 2rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);">
                                                <h4 class="mb-3" style="font-weight: 700;">
                                                    <i class="fas fa-exchange-alt mr-2"></i>
                                                    Transaction Summary
                                                </h4>

                                                <div class="row">
                                                    <!-- Regular Transactions -->
                                                    <div class="col-md-3 mb-3">
                                                        <div style="background: rgba(255, 255, 255, 0.15); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;"
                                                            onmouseover="this.style.background='rgba(255, 255, 255, 0.25)'"
                                                            onmouseout="this.style.background='rgba(255, 255, 255, 0.15)'">
                                                            <div
                                                                style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">
                                                                {{ $totalTransactions }}</div>
                                                            <div
                                                                style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">
                                                                Regular Transactions</div>
                                                        </div>
                                                    </div>

                                                    <!-- Office Action Transactions -->
                                                    <div class="col-md-3 mb-3">
                                                        <div style="background: rgba(255, 193, 7, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;"
                                                            onmouseover="this.style.background='rgba(255, 193, 7, 0.35)'"
                                                            onmouseout="this.style.background='rgba(255, 193, 7, 0.25)'">
                                                            <div
                                                                style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">
                                                                {{ $totalOfficeActions }}</div>
                                                            <div
                                                                style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">
                                                                Office Actions</div>
                                                        </div>
                                                    </div>

                                                    @if ($isGCCCountry)
                                                        <!-- GCC: Completed Required -->
                                                        <div class="col-md-3 mb-3">
                                                            <div style="background: rgba(32, 227, 178, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;"
                                                                onmouseover="this.style.background='rgba(32, 227, 178, 0.35)'"
                                                                onmouseout="this.style.background='rgba(32, 227, 178, 0.25)'">
                                                                <div
                                                                    style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">
                                                                    {{ $completedCount }}/3</div>
                                                                <div
                                                                    style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">
                                                                    Required Completed</div>
                                                            </div>
                                                        </div>

                                                        <!-- GCC: Remaining Required -->
                                                        <div class="col-md-3 mb-3">
                                                            <div style="background: rgba(255, 193, 7, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;"
                                                                onmouseover="this.style.background='rgba(255, 193, 7, 0.35)'"
                                                                onmouseout="this.style.background='rgba(255, 193, 7, 0.25)'">
                                                                <div
                                                                    style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">
                                                                    {{ $remainingRequired }}</div>
                                                                <div
                                                                    style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">
                                                                    Still Required</div>
                                                            </div>
                                                        </div>

                                                        <!-- GCC: Available Slots -->
                                                        <div class="col-md-3 mb-3">
                                                            <div style="background: rgba(79, 172, 254, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;"
                                                                onmouseover="this.style.background='rgba(79, 172, 254, 0.35)'"
                                                                onmouseout="this.style.background='rgba(79, 172, 254, 0.25)'">
                                                                <div
                                                                    style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">
                                                                    {{ max(0, $remainingSlots) }}</div>
                                                                <div
                                                                    style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">
                                                                    Available Slots</div>
                                                            </div>
                                                        </div>
                                                    @else
                                                        <!-- Non-GCC: Max Allowed -->
                                                        <div class="col-md-3 mb-3">
                                                            <div style="background: rgba(255, 255, 255, 0.15); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;"
                                                                onmouseover="this.style.background='rgba(255, 255, 255, 0.25)'"
                                                                onmouseout="this.style.background='rgba(255, 255, 255, 0.15)'">
                                                                <div
                                                                    style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">
                                                                    {{ $maxAllowed }}</div>
                                                                <div
                                                                    style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">
                                                                    Max Allowed</div>
                                                            </div>
                                                        </div>

                                                        <!-- Non-GCC: Remaining -->
                                                        <div class="col-md-3 mb-3">
                                                            <div style="background: rgba(255, 193, 7, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;"
                                                                onmouseover="this.style.background='rgba(255, 193, 7, 0.35)'"
                                                                onmouseout="this.style.background='rgba(255, 193, 7, 0.25)'">
                                                                <div
                                                                    style="font-size: 3rem; font-weight: 700; margin-bottom: 0.5rem;">
                                                                    {{ max(0, $remainingSlots) }}</div>
                                                                <div
                                                                    style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">
                                                                    Remaining Slots</div>
                                                            </div>
                                                        </div>

                                                        <!-- Non-GCC: Status -->
                                                        <div class="col-md-3 mb-3">
                                                            <div style="background: rgba({{ $totalTransactions > 0 ? '32, 227, 178' : '245, 87, 108' }}, 0.25); padding: 1.5rem; border-radius: 10px; text-align: center; transition: all 0.3s ease;"
                                                                onmouseover="this.style.background='rgba({{ $totalTransactions > 0 ? '32, 227, 178' : '245, 87, 108' }}, 0.35)'"
                                                                onmouseout="this.style.background='rgba({{ $totalTransactions > 0 ? '32, 227, 178' : '245, 87, 108' }}, 0.25)'">
                                                                <div
                                                                    style="font-size: 2rem; font-weight: 700; margin-bottom: 0.5rem;">
                                                                    @if ($totalTransactions > 0)
                                                                        <i class="fas fa-check-circle"></i>
                                                                    @else
                                                                        <i class="fas fa-exclamation-circle"></i>
                                                                    @endif
                                                                </div>
                                                                <div
                                                                    style="font-size: 0.875rem; opacity: 0.9; text-transform: uppercase; letter-spacing: 1px;">
                                                                    {{ $totalTransactions > 0 ? 'Transaction Exists' : 'No Transaction' }}
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endif
                                                </div>

                                                <!-- Info Messages -->
                                                <div class="mt-3">
                                                    @if ($isGCCCountry)
                                                        <div
                                                            style="background: rgba(255, 255, 255, 0.1); padding: 1rem; border-radius: 10px; border-left: 4px solid #ffc107;">
                                                            <strong><i class="fas fa-flag mr-2"></i>GCC Country:
                                                                {{ $currentCountryName }}</strong>
                                                            <p class="mb-1 mt-2">This trademark requires <strong>3
                                                                    specific transactions</strong>: Filing, Publication,
                                                                and Final Registration.</p>
                                                            <div class="mt-2">
                                                                @foreach ($requiredTransactionTypes as $typeId => $typeName)
                                                                    <span
                                                                        style="display: inline-block; padding: 0.5rem 1rem; margin-right: 0.5rem; margin-bottom: 0.5rem; border-radius: 20px; background: rgba(255, 255, 255, {{ isset($completedRequiredTransactions[$typeId]) ? '0.3' : '0.1' }});">
                                                                        <i
                                                                            class="fas fa-{{ isset($completedRequiredTransactions[$typeId]) ? 'check-circle' : 'times-circle' }} mr-1"></i>
                                                                        {{ $typeName }}
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                            @if ($remainingRequired > 0)
                                                                <p class="mb-0 mt-2">
                                                                    <i class="fas fa-exclamation-triangle mr-2"></i>
                                                                    <strong>{{ $remainingRequired }} required
                                                                        transaction(s)</strong> still needed for
                                                                    compliance.
                                                                </p>
                                                            @else
                                                                <p class="mb-0 mt-2">
                                                                    <i class="fas fa-check-circle mr-2"></i>
                                                                    <strong>All required transactions
                                                                        completed!</strong>
                                                                </p>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <div
                                                            style="background: rgba(255, 255, 255, 0.1); padding: 1rem; border-radius: 10px; border-left: 4px solid #17a2b8;">
                                                            <strong><i class="fas fa-info-circle mr-2"></i>Non-GCC
                                                                Country: {{ $currentCountryName }}</strong>
                                                            <p class="mb-0 mt-2">
                                                                This trademark is limited to <strong>1
                                                                    transaction</strong> maximum.
                                                                @if ($totalTransactions > 0)
                                                                    <i class="fas fa-check-circle ml-2"
                                                                        style="color: #20e3b2;"></i>
                                                                    <span style="color: #20e3b2;"><strong>Transaction
                                                                            exists.</strong></span>
                                                                @else
                                                                    <i class="fas fa-exclamation-circle ml-2"
                                                                        style="color: #ffc107;"></i>
                                                                    <span style="color: #ffc107;"><strong>No
                                                                            transaction created yet.</strong></span>
                                                                @endif
                                                            </p>
                                                        </div>
                                                    @endif
                                                </div>

                                                <!-- Quick Action Button -->
                                                <div class="mt-3 text-center">
                                                    <a href="{{ route('acc-transactions.index', ['table' => 'trade_mark_tickets', 'id' => $trademarkstkt[0]->id]) }}"
                                                        class="btn btn-light btn-lg"
                                                        style="font-weight: 600; padding: 0.75rem 2rem; border-radius: 25px;">
                                                        <i class="fas fa-list mr-2"></i>
                                                        View All Transactions
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <!-- Details Tab (Edit Form) -->
                        <div class="tab-pane fade" id="details" role="tabpanel">
                            <div class="card-modern">
                                <div class="card-header-modern">
                                    <i class="fas {{ $trademarkIsVerified ? 'fa-lock' : 'fa-edit' }} mr-2"></i>
                                    {{ $trademarkIsVerified ? 'Trademark Details' : 'Edit Trademark Details' }}
                                </div>
                                <div class="card-body p-4">
                                    @if ($trademarkIsVerified)
                                        <div class="alert alert-success-modern" role="status">
                                            <i class="fas fa-lock mr-2"></i>
                                            This trademark is verified. Its details are locked. Status, the status deadline, and Procedure can still be changed.
                                        </div>
                                    @endif
                                    <form id="trademarkForm"
                                        action="{{ route('trademarkstkts.update', $trademarkstkt[0]->id) }}"
                                        method="POST" enctype="multipart/form-data"
                                        @if ($trademarkIsVerified) data-locked="1" @endif>
                                        @csrf
                                        @method('PATCH')

                                        <input type="hidden" name="status_action_date" id="status_action_date" value="{{ old('status_action_date') }}">
                                        <input type="hidden" name="procedure_action_date" id="procedure_action_date" value="{{ old('procedure_action_date') }}">
                                        @php
                                            $receivedDateValue = '';
                                            if (
                                                !empty($trademarkstkt[0]->received_date) &&
                                                $trademarkstkt[0]->received_date !== '0000-00-00' &&
                                                $trademarkstkt[0]->received_date !== '0000-00-00 00:00:00'
                                            ) {
                                                try {
                                                    $receivedDateValue = date('Y-m-d', strtotime($trademarkstkt[0]->received_date));
                                                } catch (\Exception $e) {
                                                    $receivedDateValue = date('Y-m-d', strtotime($trademarkstkt[0]->created_at));
                                                }
                                            } else {
                                                $receivedDateValue = date('Y-m-d', strtotime($trademarkstkt[0]->created_at));
                                            }
                                        @endphp
                                        @if ($trademarkIsVerified)
                                            <input type="hidden" name="aiptref" value="{{ $trademarkstkt[0]->aiptref }}">
                                            <input type="hidden" name="clientref" value="{{ $trademarkstkt[0]->clientref }}">
                                            <input type="hidden" name="Name_TradeMark" value="{{ $trademarkstkt[0]->trademark_name }}">
                                            <input type="hidden" name="client" value="{{ $trademarkstkt[0]->client_id }}">
                                            <input type="hidden" name="associate" value="{{ $trademarkstkt[0]->associate_id }}">
                                            <input type="hidden" name="applicant" value="{{ $trademarkstkt[0]->applicant_id }}">
                                            <input type="hidden" name="country" value="{{ $trademarkstkt[0]->country_id }}">
                                            <input type="hidden" name="assigned" value="{{ $trademarkstkt[0]->assigned_to }}">
                                            <input type="hidden" name="class" value="{{ $trademarkstkt[0]->class }}">
                                            <input type="hidden" name="filing_no" value="{{ $trademarkstkt[0]->filing_no }}">
                                            <input type="hidden" name="registrationno" value="{{ $trademarkstkt[0]->register_no }}">
                                            <input type="hidden" name="filing_date" value="{{ $trademarkstkt[0]->filing_date }}">
                                            <input type="hidden" name="renewal_date" value="{{ $trademarkstkt[0]->renewal_date }}">
                                            <input type="hidden" name="received_date" value="{{ $receivedDateValue }}">
                                            <input type="hidden" name="client_comments" value="{{ $trademarkstkt[0]->client_comments }}">
                                            <input type="hidden" name="inputPfolderlink" value="{{ $trademarkstkt[0]->folder_path }}">
                                        @endif
                                        <fieldset @if ($trademarkIsVerified) disabled @endif>

                                        <!-- Basic Information -->
                                        <h5 class="mb-3" style="color: #667eea; font-weight: 700;">
                                            <i class="fas fa-info-circle mr-2"></i>
                                            Basic Information
                                        </h5>

                                        <div class="row">
                                            <div class="col-md-6 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-hashtag mr-1"></i>
                                                    AIPT Reference
                                                </label>
                                                <input type="text" name="aiptref"
                                                    class="form-control form-control-modern"
                                                    value="{{ $trademarkstkt[0]->aiptref }}"
                                                    placeholder="Enter AIPT Reference" required>
                                            </div>

                                            <div class="col-md-6 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-user mr-1"></i>
                                                    Client Reference
                                                </label>
                                                <input type="text" name="clientref"
                                                    class="form-control form-control-modern"
                                                    value="{{ $trademarkstkt[0]->clientref }}"
                                                    placeholder="Enter Client Reference" required>
                                            </div>
                                        </div>

                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-trademark mr-1"></i>
                                                Trademark Name
                                            </label>
                                            <input type="text" name="Name_TradeMark"
                                                class="form-control form-control-modern"
                                                value="{{ $trademarkstkt[0]->trademark_name }}"
                                                placeholder="Enter Trademark Name" required>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-4 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-building mr-1"></i>
                                                    Client
                                                </label>
                                                <select name="client"
                                                    class="form-control form-control-modern select2" required>
                                                    @foreach ($clients as $client)
                                                        <option value="{{ $client->id }}"
                                                            {{ $client->id == $trademarkstkt[0]->client_id ? 'selected' : '' }}>
                                                            {{ $client->client_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-4 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-handshake mr-1"></i>
                                                    Associate
                                                </label>
                                                <select name="associate"
                                                    class="form-control form-control-modern select2" required>
                                                    @foreach ($associates as $associate)
                                                        <option value="{{ $associate->id }}"
                                                            {{ $associate->id == $trademarkstkt[0]->associate_id ? 'selected' : '' }}>
                                                            {{ $associate->associate_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-4 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-user-tie mr-1"></i>
                                                    Applicant
                                                </label>
                                                <select name="applicant"
                                                    class="form-control form-control-modern select2" required>
                                                    @foreach ($applicants as $applicant)
                                                        <option value="{{ $applicant->id }}"
                                                            {{ $applicant->id == $trademarkstkt[0]->applicant_id ? 'selected' : '' }}>
                                                            {{ $applicant->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        </fieldset>

                                        <div class="row">
                                            <div class="col-md-4 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-tasks mr-1"></i>
                                                    Status (Methode)
                                                </label>
                                                <select id="methodeSelect" name="methode"
                                                    class="form-control form-control-modern select2" required
                                                    data-original="{{ $trademarkstkt[0]->methode_id }}"
                                                    data-default-deadline-days="{{ $statusDeadlineDefaultDays ?? 0 }}">
                                                    @foreach ($methodes as $methode)
                                                        <option value="{{ $methode->id }}"
                                                            data-deadline-days="{{ $statusDeadlineDays[$methode->id] ?? '' }}"
                                                            {{ $methode->id == $trademarkstkt[0]->methode_id ? 'selected' : '' }}>
                                                            {{ $methode->_methode_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <div class="border rounded p-3 mt-3 bg-light">
                                                    <strong class="d-block mb-2">
                                                        <i class="fas fa-hourglass-half mr-1"></i>
                                                        STATUS DEADLINE
                                                    </strong>
                                                    @if ($currentStatusDeadline)
                                                        <input type="hidden" name="status_deadline_id"
                                                            value="{{ $currentStatusDeadline->id }}">
                                                    @endif
                                                    <div class="small text-muted mb-2">
                                                        <span id="status-deadline-start-display">From:
                                                        {{ $deadlineStartDate ? \Carbon\Carbon::parse($deadlineStartDate)->format('M d, Y') : '-' }}
                                                        </span>
                                                        <span class="mx-1">|</span>
                                                        @if ($currentStatusDeadline)
                                                            Due:
                                                                <strong id="status-deadline-due-display">{{ \Carbon\Carbon::parse($shownDeadlineDate)->format('M d, Y') }}</strong>
                                                        @else
                                                                Due: <strong id="status-deadline-due-display">{{ \Carbon\Carbon::parse($shownDeadlineDate)->format('M d, Y') }} (calculated)</strong>
                                                        @endif
                                                    </div>
                                                    @if ($currentStatusDeadline)
                                                        <div class="small mb-2">
                                                            @if ($deadlineIsDone)
                                                                <span class="text-success">
                                                                    Completed
                                                                    @if ($currentStatusDeadline->completed_at)
                                                                        on {{ \Carbon\Carbon::parse($currentStatusDeadline->completed_at)->format('M d, Y h:i A') }}
                                                                    @endif
                                                                </span>
                                                                <br>
                                                                <span class="text-muted">
                                                                    DONE BY:
                                                                    {{ $currentStatusDeadline->completed_by_name
                                                                        ?? $currentStatusDeadline->completed_by_username
                                                                        ?? '-' }}
                                                                </span>
                                                            @elseif ($deadlineRemainingDays >= 0)
                                                                <span id="status-deadline-countdown">{{ $deadlineRemainingDays }} day(s) remaining</span>
                                                            @else
                                                                <span id="status-deadline-countdown" class="text-danger">
                                                                    {{ abs($deadlineRemainingDays) }} day(s) overdue
                                                                </span>
                                                            @endif
                                                        </div>
                                                    @else
                                                        <div class="small text-muted mb-2">
                                                            No deadline has been set for this status yet.
                                                        </div>
                                                    @endif
                                                    @if (!$currentStatusDeadline)
                                                        <div class="small mb-2">
                                                            <span id="status-deadline-countdown">
                                                                @if ($deadlineRemainingDays >= 0)
                                                                    {{ $deadlineRemainingDays }} day(s) remaining
                                                                @else
                                                                    <span class="text-danger">{{ abs($deadlineRemainingDays) }} day(s) overdue</span>
                                                                @endif
                                                            </span>
                                                        </div>
                                                    @endif
                                                    <div class="small mb-2 d-none" id="status-deadline-preview-countdown"></div>
                                                    <label class="form-label-modern mb-1" for="status-deadline-date">
                                                        Deadline date
                                                    </label>
                                                    <input type="date" id="status-deadline-date"
                                                        name="status_deadline_date"
                                                        class="form-control form-control-modern mb-2"
                                                        value="{{ old('status_deadline_date', $shownDeadlineDate) }}"
                                                        data-original-date="{{ $currentStatusDeadline->date ?? $shownDeadlineDate }}"
                                                        {{ $deadlineIsDone ? 'disabled' : '' }}>
                                                    <div class="form-check">
                                                        <input type="checkbox" class="form-check-input"
                                                            id="status-deadline-done" name="status_deadline_done"
                                                            value="1"
                                                        {{ $deadlineIsDone ? 'checked disabled' : '' }}>
                                                        <label class="form-check-label" for="status-deadline-done">
                                                            DONE
                                                        </label>
                                                    </div>
                                                    <div class="form-check mt-2 d-none" id="status-change-confirm-wrapper">
                                                        <input type="checkbox" class="form-check-input"
                                                            id="status-change-confirmed" name="status_change_confirmed"
                                                            value="1">
                                                        <label class="form-check-label" for="status-change-confirmed">
                                                            CONFIRM STATUS CHANGE
                                                        </label>
                                                    </div>
                                                    @if ($deadlineIsDone)
                                                        <input type="hidden" name="status_change_confirmed" value="1">
                                                    @endif
                                                    <div class="alert alert-warning mt-2 mb-0 d-none" id="status-confirmation-notice" role="alert">
                                                        Select CONFIRM STATUS CHANGE to save the new status and its deadline.
                                                        Select DONE as well to complete the current status's deadline.
                                                    </div>
                                                    @if ($deadlineIsDone)
                                                        <small class="form-text text-muted">
                                                            Completed deadlines cannot be changed.
                                                        </small>
                                                    @elseif (!$currentStatusDeadline)
                                                        <small class="form-text text-muted">
                                                            Set a deadline date and save. You can mark it DONE after it has been created.
                                                        </small>
                                                    @else
                                                        <small class="form-text text-muted">
                                                            Check DONE and save to complete this deadline. The deadline date can be changed before completion.
                                                        </small>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="col-md-4 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-clipboard-list mr-1"></i>
                                                    Procedure
                                                </label>
                                                <select id="procedureSelect" name="procedure"
                                                    class="form-control form-control-modern select2" required
                                                    data-original="{{ $trademarkstkt[0]->procedure_id }}">
                                                    @foreach ($procedures as $procedure)
                                                        <option value="{{ $procedure->id }}"
                                                            {{ $procedure->id == $trademarkstkt[0]->procedure_id ? 'selected' : '' }}>
                                                            {{ $procedure->procedure_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-4 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-globe mr-1"></i>
                                                    Country
                                                </label>
                                                <select name="country"
                                                    class="form-control form-control-modern select2" required
                                                    @disabled($trademarkIsVerified)>
                                                    @foreach ($countries as $country)
                                                        <option value="{{ $country->id }}"
                                                            {{ $country->id == $trademarkstkt[0]->country_id ? 'selected' : '' }}>
                                                            {{ $country->country_name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <fieldset @if ($trademarkIsVerified) disabled @endif>

                                        <div class="row">
                                            <div class="col-md-6 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-user mr-1"></i>
                                                    Assigned To
                                                </label>
                                                <select name="assigned"
                                                    class="form-control form-control-modern select2">
                                                    @foreach ($users as $user)
                                                        <option value="{{ $user->id }}"
                                                            {{ $user->id == $trademarkstkt[0]->assigned_to ? 'selected' : '' }}>
                                                            {{ $user->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                            </div>

                                            <div class="col-md-6 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-tag mr-1"></i>
                                                    Class(es)
                                                </label>
                                                <input type="text" name="class"
                                                    class="form-control form-control-modern"
                                                    value="{{ $trademarkstkt[0]->class }}"
                                                    placeholder="Enter class(es)">
                                            </div>
                                        </div>

                                        <hr class="my-4">

                                        <!-- Filing & Registration -->
                                        <h5 class="mb-3" style="color: #667eea; font-weight: 700;">
                                            <i class="fas fa-file-alt mr-2"></i>
                                            Filing & Registration Details
                                        </h5>

                                        <div class="row">
                                            <div class="col-md-6 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-file-alt mr-1"></i>
                                                    Filing Number
                                                </label>
                                                <input type="text" name="filing_no"
                                                    class="form-control form-control-modern"
                                                    value="{{ $trademarkstkt[0]->filing_no }}"
                                                    placeholder="Enter filing number">
                                            </div>

                                            <div class="col-md-6 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-certificate mr-1"></i>
                                                    Registration Number
                                                </label>
                                                <input type="text" name="registrationno"
                                                    class="form-control form-control-modern"
                                                    value="{{ $trademarkstkt[0]->register_no }}"
                                                    placeholder="Enter registration number">
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-calendar-alt mr-1"></i>
                                                    Filing Date
                                                </label>
                                                <input type="date" name="filing_date"
                                                    class="form-control form-control-modern"
                                                    value="{{ $trademarkstkt[0]->filing_date }}">
                                            </div>

                                            <div class="col-md-6 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-redo mr-1"></i>
                                                    Renewal Date
                                                </label>
                                                <input type="date" name="renewal_date"
                                                    class="form-control form-control-modern"
                                                    value="{{ $trademarkstkt[0]->renewal_date }}">
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-calendar-check mr-1"></i>
                                                    Received Date <span style="color: #dc3545;">*</span>
                                                </label>
                                                <input type="date" id="received_date" name="received_date"
                                                    class="form-control form-control-modern"
                                                    value="{{ $receivedDateValue }}" required>
                                                <small class="form-text text-muted">
                                                    <i class="fas fa-info-circle mr-1"></i>
                                                    Actual date TM was received by company
                                                </small>
                                            </div>

                                            <div class="col-md-6 form-group-modern">
                                                <label class="form-label-modern">
                                                    <i class="fas fa-clock mr-1"></i>
                                                    System Created Date
                                                </label>
                                                <input type="text" class="form-control form-control-modern"
                                                    value="{{ $trademarkstkt[0]->created_at }}" disabled readonly>
                                                <small class="form-text text-muted">
                                                    <i class="fas fa-info-circle mr-1"></i>
                                                    Auto-generated by system
                                                </small>
                                            </div>
                                        </div>

                                        <hr class="my-4">

                                        <h5 class="mb-3" style="color: #667eea; font-weight: 700;">
                                            <i class="fas fa-calendar-alt mr-2"></i>
                                            Status Date
                                        </h5>
                                        <p class="text-muted">
                                            Enter a new action date to change a status change shown in the Actions Timeline. Leave a field empty to keep its current date.
                                        </p>
                                        <div class="row">
                                            @forelse ($statusEvents as $statusEvent)
                                                <div class="col-md-4 form-group-modern">
                                                    <label class="form-label-modern" for="status-date-{{ $statusEvent['log_id'] }}">
                                                        {{ $loop->iteration }}) {{ $statusEvent['to'] }}
                                                    </label>
                                                    <input
                                                        type="date"
                                                        id="status-date-{{ $statusEvent['log_id'] }}"
                                                        name="status_dates[{{ $statusEvent['log_id'] }}]"
                                                        class="form-control form-control-modern @error('status_dates.' . $statusEvent['log_id']) is-invalid @enderror"
                                                        value="{{ old('status_dates.' . $statusEvent['log_id']) }}">
                                                    @error('status_dates.' . $statusEvent['log_id'])
                                                        <div class="invalid-feedback">{{ $message }}</div>
                                                    @enderror
                                                    <small class="form-text text-muted">
                                                        Current: {{ \Carbon\Carbon::parse($statusEvent['done_at'])->format('M d, Y') }}
                                                        &middot; from {{ $statusEvent['from'] ?? '-' }} &middot; entered
                                                        {{ \Carbon\Carbon::parse($statusEvent['entered_at'])->format('M d, Y') }}
                                                        @if (!empty($statusEvent['changed_by']))
                                                            by {{ $statusEvent['changed_by'] }}
                                                        @endif
                                                    </small>
                                                </div>
                                            @empty
                                                <div class="col-12">
                                                    <div class="alert alert-info mb-0">
                                                        No status actions are available to edit yet.
                                                    </div>
                                                </div>
                                            @endforelse
                                        </div>
                                        <hr class="my-4">

                                        <!-- Logo Upload -->
                                        <h5 class="mb-3" style="color: #667eea; font-weight: 700;">
                                            <i class="fas fa-image mr-2"></i>
                                            Logo Management
                                        </h5>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group-modern">
                                                    <label class="form-label-modern">
                                                        <i class="fas fa-upload mr-1"></i>
                                                        Upload New Logo
                                                    </label>
                                                    <input type="file" name="image"
                                                        class="form-control form-control-modern" accept="image/*">
                                                    <small class="form-text text-muted">
                                                        <i class="fas fa-info-circle mr-1"></i>
                                                        Accepted formats: JPG, PNG, GIF, SVG (Max 2MB)
                                                    </small>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                @if ($trademarkstkt[0]->img_paths)
                                                    @php
                                                        // Use same path detection logic as above
                                                        $currentLogoPath = null;
                                                        if (!empty($trademarkstkt[0]->img_paths)) {
                                                            $newPhysicalPath = public_path(
                                                                'public/TradeMarksLogo/' . $trademarkstkt[0]->img_paths,
                                                            );
                                                            $oldPhysicalPath = public_path(
                                                                'TradeMarksLogo/' . $trademarkstkt[0]->img_paths,
                                                            );

                                                            if (file_exists($newPhysicalPath)) {
                                                                $currentLogoPath =
                                                                    '/public/TradeMarksLogo/' .
                                                                    $trademarkstkt[0]->img_paths;
                                                            } elseif (file_exists($oldPhysicalPath)) {
                                                                $currentLogoPath =
                                                                    '/TradeMarksLogo/' . $trademarkstkt[0]->img_paths;
                                                            } else {
                                                                $currentLogoPath =
                                                                    '/public/TradeMarksLogo/' .
                                                                    $trademarkstkt[0]->img_paths;
                                                            }
                                                        }
                                                    @endphp
                                                    <label class="form-label-modern">Current Logo</label>
                                                    <div class="text-center p-3"
                                                        style="background: #f5f7fa; border-radius: 10px;">
                                                        @if ($currentLogoPath)
                                                            <img src="{{ $currentLogoPath }}" alt="Current Logo"
                                                                style="max-width: 150px; max-height: 150px; border-radius: 10px;"
                                                                onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                                                            <div style="display: none;">
                                                                <i class="fas fa-image text-muted"></i>
                                                                <p class="text-muted">Image failed to load</p>
                                                            </div>
                                                        @else
                                                            <div>
                                                                <i class="fas fa-image text-muted"></i>
                                                                <p class="text-muted">No logo available</p>
                                                            </div>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        </div>

                                        <hr class="my-4">

                                        <!-- Additional Information -->
                                        <h5 class="mb-3" style="color: #667eea; font-weight: 700;">
                                            <i class="fas fa-info mr-2"></i>
                                            Additional Information
                                        </h5>

                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-comment mr-1"></i>
                                                Client Comments
                                            </label>
                                            <textarea name="client_comments" class="form-control form-control-modern" rows="4"
                                                placeholder="Enter any comments from the client...">{{ $trademarkstkt[0]->client_comments ?? '' }}</textarea>
                                        </div>

                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-folder mr-1"></i>
                                                Folder Link (QNAP Storage)
                                            </label>
                                            <input type="text" name="inputPfolderlink"
                                                class="form-control form-control-modern"
                                                value="{{ $trademarkstkt[0]->folder_path }}"
                                                placeholder="Enter folder path">
                                        </div>

                                        <!-- Update Deadline Date -->
                                        <div class="form-group-modern">
                                            <label class="form-label-modern">
                                                <i class="fas fa-calendar-check mr-1"></i>
                                                Update Deadline Date (Optional)
                                            </label>
                                            <input type="date" name="testdate2"
                                                class="form-control form-control-modern"
                                                placeholder="Select new deadline date">
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle mr-1"></i>
                                                Leave empty if no deadline update needed
                                            </small>
                                        </div>
                                        </fieldset>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Notifications Tab -->
                        <div class="tab-pane fade" id="notifications" role="tabpanel">
                            <div class="card-modern">
                                <div class="card-header-modern">
                                    <i class="fas fa-bell mr-2"></i>
                                    Deadline Notifications Timeline
                                </div>
                                <div class="card-body p-4">

                                    <!-- Current Notification -->
                                    @if (count($trademark_ticket_notifications_current) > 0)
                                        <div class="alert alert-info-modern mb-4">
                                            <h5 class="mb-3">
                                                <i class="fas fa-bell-on mr-2"></i>
                                                Current Active Notification
                                            </h5>
                                            @php
                                                $currentMethode = DB::table('methodes')
                                                    ->where('id', $trademarkstkt[0]->methode_id)
                                                    ->first();
                                            @endphp
                                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                                <span class="status-badge"
                                                    style="background-color: {{ $currentMethode->color ?? '#6c757d' }}; color: white; font-size: 1rem; padding: 0.75rem 1.5rem;">
                                                    {{ $currentMethode->_methode_name ?? 'N/A' }}
                                                </span>
                                                @foreach ($trademark_ticket_notifications_current as $item)
                                                    <div class="flex-grow-1">
                                                        <label class="form-label-modern mb-2">Deadline Date:</label>
                                                        <input type="date" id="notifidate"
                                                            value="{{ $item->date }}"
                                                            class="form-control form-control-modern"
                                                            style="max-width: 250px;"
                                                            @if ($trademarkIsVerified) disabled @endif>
                                                    </div>
                                                    <button class="btn btn-warning-modern btn-modern"
                                                        @if ($trademarkIsVerified)
                                                            disabled
                                                            title="Verified trademarks cannot be edited"
                                                        @else
                                                            onclick="extendNotification('{{ $item->id }}')"
                                                        @endif>
                                                        <i class="fas fa-clock mr-2"></i>
                                                        Extend Deadline
                                                    </button>
                                                    @if ($item->date < \Carbon\Carbon::today())
                                                        <div class="alert alert-danger-modern mt-2 w-100">
                                                            <i class="fas fa-exclamation-triangle mr-2"></i>
                                                            <strong>Warning:</strong> This deadline has been breached!
                                                        </div>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif

                                    <!-- Notification History Timeline -->
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <h5 style="color: #2d3748; font-weight: 700;">
                                            <i class="fas fa-history mr-2"></i>
                                            Notification History
                                        </h5>
                                        <button class="btn btn-info-modern btn-modern btn-sm" id="toggleTimeline">
                                            <i class="fas fa-eye mr-2"></i>
                                            <span id="toggleText">Show History</span>
                                        </button>
                                    </div>

                                    <div id="notificationTimeline" style="display: none;">
                                        <div class="timeline">
                                            @if (count($trademark_ticket_notifications_filing ?? []) > 0)
                                                @foreach ($trademark_ticket_notifications_filing as $item)
                                                    <div class="timeline-item">
                                                        <div class="timeline-badge">
                                                            <i class="fas fa-file"></i>
                                                        </div>
                                                        <div class="timeline-content">
                                                            <h6 style="color: #667eea; font-weight: 700;">
                                                                <i class="fas fa-file-alt mr-2"></i>
                                                                New Application (Filing)
                                                            </h6>
                                                            <p class="mb-2 text-muted">Filing deadline notification</p>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="fas fa-calendar-alt"
                                                                    style="color: #667eea;"></i>
                                                                <strong>{{ $item->date }}</strong>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @endif

                                            @if (count($trademark_ticket_notifications_underexamination ?? []) > 0)
                                                @foreach ($trademark_ticket_notifications_underexamination as $item)
                                                    <div class="timeline-item">
                                                        <div class="timeline-badge">
                                                            <i class="fas fa-search"></i>
                                                        </div>
                                                        <div class="timeline-content">
                                                            <h6 style="color: #667eea; font-weight: 700;">
                                                                <i class="fas fa-search mr-2"></i>
                                                                Under Examination
                                                            </h6>
                                                            <p class="mb-2 text-muted">Examination period notification
                                                            </p>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="fas fa-calendar-alt"
                                                                    style="color: #667eea;"></i>
                                                                <strong>{{ $item->date }}</strong>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @endif

                                            @if (count($trademark_ticket_notifications_Acceptance ?? []) > 0)
                                                @foreach ($trademark_ticket_notifications_Acceptance as $item)
                                                    <div class="timeline-item">
                                                        <div class="timeline-badge">
                                                            <i class="fas fa-check"></i>
                                                        </div>
                                                        <div class="timeline-content">
                                                            <h6 style="color: #667eea; font-weight: 700;">
                                                                <i class="fas fa-check-circle mr-2"></i>
                                                                Acceptance
                                                            </h6>
                                                            <p class="mb-2 text-muted">Application accepted
                                                                notification</p>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="fas fa-calendar-alt"
                                                                    style="color: #667eea;"></i>
                                                                <strong>{{ $item->date }}</strong>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @endif

                                            @if (count($trademark_ticket_notifications_Published ?? []) > 0)
                                                @foreach ($trademark_ticket_notifications_Published as $item)
                                                    <div class="timeline-item">
                                                        <div class="timeline-badge">
                                                            <i class="fas fa-newspaper"></i>
                                                        </div>
                                                        <div class="timeline-content">
                                                            <h6 style="color: #667eea; font-weight: 700;">
                                                                <i class="fas fa-newspaper mr-2"></i>
                                                                Published
                                                            </h6>
                                                            <p class="mb-2 text-muted">Publication notification</p>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="fas fa-calendar-alt"
                                                                    style="color: #667eea;"></i>
                                                                <strong>{{ $item->date }}</strong>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @endif

                                            @if (count($trademark_ticket_notifications_Rejected ?? []) > 0)
                                                @foreach ($trademark_ticket_notifications_Rejected as $item)
                                                    <div class="timeline-item">
                                                        <div class="timeline-badge">
                                                            <i class="fas fa-times"></i>
                                                        </div>
                                                        <div class="timeline-content">
                                                            <h6 style="color: #f5576c; font-weight: 700;">
                                                                <i class="fas fa-times-circle mr-2"></i>
                                                                Rejected
                                                            </h6>
                                                            <p class="mb-2 text-muted">Rejection notification</p>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="fas fa-calendar-alt"
                                                                    style="color: #f5576c;"></i>
                                                                <strong>{{ $item->date }}</strong>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @endif

                                            @if (count($trademark_ticket_notifications_Final_registration ?? []) > 0)
                                                @foreach ($trademark_ticket_notifications_Final_registration as $item)
                                                    <div class="timeline-item">
                                                        <div class="timeline-badge">
                                                            <i class="fas fa-certificate"></i>
                                                        </div>
                                                        <div class="timeline-content">
                                                            <h6 style="color: #20e3b2; font-weight: 700;">
                                                                <i class="fas fa-certificate mr-2"></i>
                                                                Final Registration
                                                            </h6>
                                                            <p class="mb-2 text-muted">Final registration notification
                                                            </p>
                                                            <div class="d-flex align-items-center gap-2">
                                                                <i class="fas fa-calendar-alt"
                                                                    style="color: #20e3b2;"></i>
                                                                <strong>{{ $item->date }}</strong>
                                                            </div>
                                                        </div>
                                                    </div>
                                                @endforeach
                                            @endif
                                        </div>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <!-- Attachments & Comments Tab -->
                        <div class="tab-pane fade" id="attachments-comments" role="tabpanel">
                            <div class="card-modern">
                                <div class="card-header-modern">
                                    <i class="fas fa-paperclip mr-2"></i>
                                    Add Attachments & Comments
                                </div>
                                <div class="card-body p-4">
                                    <form id="attachmentsCommentsForm"
                                        action="{{ route('trademarkstkts.update', $trademarkstkt[0]->id) }}"
                                        method="POST" enctype="multipart/form-data">
                                        @csrf
                                        @method('PATCH')

                                        <div class="form-group-modern">
                                            <label class="form-label-modern" for="ticket_comment">
                                                <i class="fas fa-comment-alt mr-1"></i>
                                                Comment (Max 500 characters)
                                            </label>
                                            <textarea id="ticket_comment" name="comment"
                                                class="form-control form-control-modern" rows="6"
                                                maxlength="500"
                                                placeholder="Enter your comment...">{{ old('comment') }}</textarea>
                                            <small class="form-text text-muted">
                                                <span id="ticket_comment_count">0</span> / 500 characters
                                            </small>
                                        </div>

                                        <div class="form-group-modern">
                                            <label class="form-label-modern" for="ticket_attach">
                                                <i class="fas fa-file mr-1"></i>
                                                Attachment (optional)
                                            </label>
                                            <input type="file" id="ticket_attach" name="attach"
                                                class="form-control form-control-modern"
                                                accept=".pdf,.xlsx,.csv,.docx,.doc">
                                            <small class="form-text text-muted">
                                                <i class="fas fa-info-circle mr-1"></i>
                                                Accepted: PDF, XLSX, CSV, DOCX, DOC. You can submit a comment only, or add a file with your comment.
                                            </small>
                                        </div>

                                        <button type="submit" class="btn btn-success-modern btn-modern">
                                            <i class="fas fa-paper-plane mr-1"></i>
                                            Submit Comment
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- History Tab -->
                        <div class="tab-pane fade" id="history" role="tabpanel">
                            <div class="card-modern">
                                <div class="card-header-modern">
                                    <i class="fas fa-history mr-2"></i>
                                    Ticket History
                                </div>
                                <div class="card-body p-4">
                                    @php
                                        $commentRowTypes = ['commment', 'attachment Upload'];
                                        $historyRows = collect($trademark_ticket_histories)
                                            ->filter(fn ($c) => !in_array((string) $c->type, $commentRowTypes, true))
                                            ->values();
                                        $commentRows = collect($trademark_ticket_histories)
                                            ->filter(fn ($c) => in_array((string) $c->type, $commentRowTypes, true))
                                            ->values();
                                    @endphp

                                    <!-- Split: History vs Comments -->
                                    <ul class="nav nav-tabs-modern" id="historySplitTabs" role="tablist">
                                        <li class="nav-item">
                                            <a class="nav-link active" id="history-events-tab" data-toggle="tab"
                                                href="#history-events" role="tab">
                                                <i class="fas fa-list mr-2"></i>
                                                History
                                            </a>
                                        </li>
                                        <li class="nav-item">
                                            <a class="nav-link" id="history-comments-tab" data-toggle="tab"
                                                href="#history-comments" role="tab">
                                                <i class="fas fa-comment mr-2"></i>
                                                Comments
                                            </a>
                                        </li>
                                    </ul>

                                    <div class="tab-content" id="historySplitTabContent">
                                        <div class="tab-pane fade show active" id="history-events" role="tabpanel">
                                            <div class="table-responsive mt-3">
                                                <table id="historyTableHistory" class="table table-modern table-hover">
                                                    <thead>
                                                        <tr>
                                                            <th><i class="fas fa-tag mr-2"></i>Type</th>
                                                            <th><i class="fas fa-comment mr-2"></i>Comment</th>
                                                            <th><i class="fas fa-paperclip mr-2"></i>Attachment</th>
                                                            <th><i class="fas fa-user mr-2"></i>Added By</th>
                                                            <th><i class="fas fa-calendar mr-2"></i>Date</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse ($historyRows as $comment)
                                                            <tr>
                                                                <td>
                                                                    <span class="badge badge-info"
                                                                        style="padding: 0.5rem 1rem; border-radius: 20px;">
                                                                        {{ $comment->type }}
                                                                    </span>
                                                                </td>
                                                                <td>{{ $comment->comment }}</td>
                                                                <td>
                                                                    @if (!is_null($comment->file_path))
                                                                        <div class="btn-group" role="group">
                                                                            <a href="{{ route('trademarkstkts.history.download', ['id' => $trademarkstkt[0]->id, 'historyId' => $comment->id]) }}"
                                                                                class="btn btn-sm btn-success-modern btn-modern">
                                                                                <i class="fas fa-download mr-1"></i>Download
                                                                            </a>
                                                                        </div>
                                                                    @else
                                                                        <span class="text-muted">
                                                                            <i class="fas fa-minus-circle mr-1"></i>No
                                                                            attachment
                                                                        </span>
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    <i class="fas fa-user-circle mr-1"
                                                                        style="color: #667eea;"></i>
                                                                    {{ $comment->username }}
                                                                </td>
                                                                <td>
                                                                    <i class="fas fa-clock mr-1" style="color: #6c757d;"></i>
                                                                    {{ \Carbon\Carbon::parse($comment->created_at)->format('M d, Y h:i A') }}
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="5" class="text-muted text-center py-4">
                                                                    <i class="fas fa-info-circle mr-2"></i>No history events found.
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>

                                        <div class="tab-pane fade" id="history-comments" role="tabpanel">
                                            <div class="table-responsive mt-3">
                                                <table id="historyTableComments" class="table table-modern table-hover">
                                                    <thead>
                                                        <tr>
                                                            <th><i class="fas fa-tag mr-2"></i>Type</th>
                                                            <th><i class="fas fa-comment mr-2"></i>Comment</th>
                                                            <th><i class="fas fa-paperclip mr-2"></i>Attachment</th>
                                                            <th><i class="fas fa-user mr-2"></i>Added By</th>
                                                            <th><i class="fas fa-calendar mr-2"></i>Date</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        @forelse ($commentRows as $comment)
                                                            <tr>
                                                                <td>
                                                                    <span class="badge badge-info"
                                                                        style="padding: 0.5rem 1rem; border-radius: 20px;">
                                                                        {{ $comment->type }}
                                                                    </span>
                                                                </td>
                                                                <td>{{ $comment->comment }}</td>
                                                                <td>
                                                                    @if (!is_null($comment->file_path))
                                                                        <div class="btn-group" role="group">
                                                                            <a href="{{ route('trademarkstkts.history.download', ['id' => $trademarkstkt[0]->id, 'historyId' => $comment->id]) }}"
                                                                                class="btn btn-sm btn-success-modern btn-modern">
                                                                                <i class="fas fa-download mr-1"></i>Download
                                                                            </a>
                                                                        </div>
                                                                    @else
                                                                        <span class="text-muted">
                                                                            <i class="fas fa-minus-circle mr-1"></i>No
                                                                            attachment
                                                                        </span>
                                                                    @endif
                                                                </td>
                                                                <td>
                                                                    <i class="fas fa-user-circle mr-1"
                                                                        style="color: #667eea;"></i>
                                                                    {{ $comment->username }}
                                                                </td>
                                                                <td>
                                                                    <i class="fas fa-clock mr-1" style="color: #6c757d;"></i>
                                                                    {{ \Carbon\Carbon::parse($comment->created_at)->format('M d, Y h:i A') }}
                                                                </td>
                                                            </tr>
                                                        @empty
                                                            <tr>
                                                                <td colspan="5" class="text-muted text-center py-4">
                                                                    <i class="fas fa-info-circle mr-2"></i>No comments found.
                                                                </td>
                                                            </tr>
                                                        @endforelse
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Documents Tab (Secure Ticket Library) -->
                        <div class="tab-pane fade" id="documents" role="tabpanel">
                            <div class="card-modern">
                                <div class="card-header-modern d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-folder-open mr-2"></i>
                                        Ticket Documents
                                    </div>
                                </div>
                                <div class="card-body p-4">
                                    @if (empty($ticketFilesEnabled))
                                        <div class="alert alert-warning">
                                            Ticket documents are not enabled on this environment yet.
                                            Please apply the migration for <code>trademark_ticket_files</code>.
                                        </div>
                                    @endif

                                    @if (!empty($ticketFilesEnabled) && auth()->user()->can('trademark-edit'))
                                        <form action="{{ route('trademarkstkts.files.store', ['id' => $trademarkstkt[0]->id]) }}"
                                            method="POST" enctype="multipart/form-data" class="mb-4">
                                            @csrf
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <label class="font-weight-bold">Upload file</label>
                                                    <input type="file" name="file" class="form-control" required>
                                                    <small class="text-muted">Allowed: pdf, doc, docx, xlsx, csv, png, jpg, jpeg (max 10MB)</small>
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="font-weight-bold">Note (optional)</label>
                                                    <input type="text" name="note" class="form-control" maxlength="250"
                                                        placeholder="Short description">
                                                </div>
                                            </div>
                                            <div class="row mt-3">
                                                <div class="col-md-4">
                                                    <label class="font-weight-bold">Visibility</label>
                                                    <select name="visibility" id="tm-doc-visibility" class="form-control">
                                                        <option value="ticket" selected>Ticket team</option>
                                                        <option value="private">Only me</option>
                                                        <option value="roles">Specific roles</option>
                                                        <option value="users">Specific users</option>
                                                    </select>
                                                </div>
                                                <div class="col-md-4" id="tm-doc-roles-wrap" style="display:none;">
                                                    <label class="font-weight-bold">Roles</label>
                                                    <select name="allowed_role_ids[]" class="form-control select2" multiple style="width:100%;">
                                                        @foreach (($rolesList ?? collect()) as $r)
                                                            <option value="{{ $r->id }}">{{ $r->name }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-4" id="tm-doc-users-wrap" style="display:none;">
                                                    <label class="font-weight-bold">Users</label>
                                                    <select name="allowed_user_ids[]" class="form-control select2" multiple style="width:100%;">
                                                        @foreach (($usersList ?? collect()) as $u)
                                                            <option value="{{ $u->id }}">{{ $u->name }} @if(!empty($u->username)) ({{ $u->username }}) @endif</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="mt-3">
                                                <button class="btn btn-success-modern btn-modern" type="submit">
                                                    <i class="fas fa-upload mr-1"></i>Upload
                                                </button>
                                            </div>
                                        </form>
                                    @endif

                                    <div class="table-responsive">
                                        <table class="table table-modern table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Name</th>
                                                    <th>Type</th>
                                                    <th>Size</th>
                                                    <th>Uploaded</th>
                                                    <th>Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @forelse (($ticketFiles ?? collect()) as $file)
                                                    <tr>
                                                        <td>
                                                            <i class="fas fa-file mr-2 text-muted"></i>
                                                            {{ $file->original_name }}
                                                        </td>
                                                        <td>{{ $file->mime_type ?? '-' }}</td>
                                                        <td>
                                                            @if (!empty($file->size_bytes))
                                                                {{ number_format($file->size_bytes / 1024, 1) }} KB
                                                            @else
                                                                -
                                                            @endif
                                                        </td>
                                                        <td>
                                                            {{ \Carbon\Carbon::parse($file->created_at)->format('M d, Y h:i A') }}
                                                        </td>
                                                        <td>
                                                            <div class="btn-group" role="group">
                                                                <a class="btn btn-sm btn-info-modern btn-modern"
                                                                    href="{{ route('trademarkstkts.files.download', ['id' => $trademarkstkt[0]->id, 'fileId' => $file->id]) }}">
                                                                    <i class="fas fa-download mr-1"></i>Download
                                                                </a>
                                                                @if (auth()->user()->can('trademark-edit'))
                                                                    <form
                                                                        action="{{ route('trademarkstkts.files.destroy', ['id' => $trademarkstkt[0]->id, 'fileId' => $file->id]) }}"
                                                                        method="POST"
                                                                        onsubmit="return confirm('Delete this file?');">
                                                                        @csrf
                                                                        @method('DELETE')
                                                                        <button type="submit"
                                                                            class="btn btn-sm btn-danger-modern btn-modern">
                                                                            <i class="fas fa-trash mr-1"></i>Delete
                                                                        </button>
                                                                    </form>
                                                                @endif
                                                            </div>
                                                        </td>
                                                    </tr>
                                                @empty
                                                    <tr>
                                                        <td colspan="5" class="text-muted">
                                                            No files uploaded for this ticket yet.
                                                        </td>
                                                    </tr>
                                                @endforelse
                                            </tbody>
                                        </table>
                                    </div>

                                    <hr>
                                    <div class="alert alert-warning mb-0">
                                        <strong>Note:</strong> Old attachments (uploaded before this upgrade) still appear in the <strong>History</strong> tab.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Secretary module: tickets linked to this trademark -->
                        <div class="tab-pane fade" id="secretary-tickets" role="tabpanel">
                            @include('trademarks::tickets.partials.secretary-related-tickets')
                        </div>

                        <!-- Actions Timeline Tab (Audit-based) -->
                        <div class="tab-pane fade" id="actions-timeline" role="tabpanel">
                            <div class="card-modern">
                                <div class="card-header-modern d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-stream mr-2"></i>
                                        Procedures / Actions Timeline
                                    </div>
                                </div>
                                <div class="card-body p-4">
                                    @if (empty($actionsTimeline))
                                        <div class="alert alert-info mb-0">
                                            No procedure/status actions were found in audit logs for this ticket.
                                        </div>
                                    @else
                                        <div class="table-responsive">
                                            <table class="table table-modern table-hover">
                                                <thead>
                                                    <tr>
                                                        <th>Action</th>
                                                        <th>From</th>
                                                        <th>To</th>
                                                        <th>Done at</th>
                                                        <th>Entered at</th>
                                                        <th>Due/Deadline</th>
                                                        <th>By</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach ($actionsTimeline as $evt)
                                                        <tr>
                                                            <td>
                                                                @if (($evt['type'] ?? '') === 'status_change')
                                                                    <span class="badge badge-primary" style="padding: 0.45rem 0.8rem; border-radius: 20px;">
                                                                        Status
                                                                    </span>
                                                                @else
                                                                    <span class="badge badge-warning" style="padding: 0.45rem 0.8rem; border-radius: 20px;">
                                                                        Procedure
                                                                    </span>
                                                                @endif
                                                            </td>
                                                            <td>{{ $evt['from'] ?? '-' }}</td>
                                                            <td>{{ $evt['to'] ?? '-' }}</td>
                                                            <td>
                                                                @if (!empty($evt['done_at']))
                                                                    {{ \Carbon\Carbon::parse($evt['done_at'])->format('M d, Y h:i A') }}
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if (!empty($evt['entered_at']))
                                                                    {{ \Carbon\Carbon::parse($evt['entered_at'])->format('M d, Y h:i A') }}
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td>{{ $evt['due_at'] ?? '-' }}</td>
                                                            <td>{{ $evt['changed_by'] ?? '-' }}</td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Audit Logs Tab -->
                        <div class="tab-pane fade" id="audit-logs" role="tabpanel">
                            <div class="card-modern">
                                <div class="card-header-modern d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-clipboard-list mr-2"></i>
                                        Activity & Change Log
                                    </div>
                                    <button class="btn btn-sm btn-modern"
                                        style="background: var(--info-color); color: white;"
                                        onclick="loadAuditLogs()">
                                        <i class="fas fa-sync-alt mr-2"></i>Refresh
                                    </button>
                                </div>
                                <div class="card-body p-4">
                                    <div id="audit-logs-container">
                                        <div class="text-center py-5">
                                            <div class="spinner-border text-primary" role="status">
                                                <span class="sr-only">Loading...</span>
                                            </div>
                                            <p class="mt-3 text-muted">Loading audit logs...</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                    <!-- End Tab Content -->

                </div>
            </section>
            <!-- /.content -->
        </div>

        @include('layouts.footer')

        <aside class="control-sidebar control-sidebar-dark">
            <!-- Control sidebar content goes here -->
        </aside>
    </div>
    <!-- ./wrapper -->

    @include('layouts.footerscript')

    <script>
        $(function() {
            // Initialize Select2
            $('.select2').select2({
                theme: 'bootstrap4',
                width: '100%'
            });

            const trademarkForm = document.getElementById('trademarkForm');
            if (trademarkForm && trademarkForm.dataset.locked === '1') {
                $('#trademarkForm').find('select').not('#methodeSelect, #procedureSelect')
                    .prop('disabled', true)
                    .trigger('change.select2');
            }

            // Documents visibility toggles
            const vis = document.getElementById('tm-doc-visibility');
            const rolesWrap = document.getElementById('tm-doc-roles-wrap');
            const usersWrap = document.getElementById('tm-doc-users-wrap');
            function syncDocAclUI() {
                if (!vis || !rolesWrap || !usersWrap) return;
                rolesWrap.style.display = (vis.value === 'roles') ? 'block' : 'none';
                usersWrap.style.display = (vis.value === 'users') ? 'block' : 'none';
            }
            if (vis) {
                vis.addEventListener('change', syncDocAclUI);
                syncDocAclUI();
            }

            // Attachments & Comments tab: character counter + restore tab after submit
            const ticketComment = document.getElementById('ticket_comment');
            const ticketCommentCount = document.getElementById('ticket_comment_count');
            if (ticketComment && ticketCommentCount) {
                const updateCount = () => {
                    ticketCommentCount.textContent = String(ticketComment.value.length);
                };
                ticketComment.addEventListener('input', updateCount);
                updateCount();
            }
            if (window.location.hash === '#attachments-comments') {
                $('#attachments-comments-tab').tab('show');
            }

            // Initialize DataTables for the split History/Comments tables (if present)
            const initHistoryTable = (selector) => {
                const el = document.querySelector(selector);
                if (!el) return;

                $(selector).DataTable({
                    "responsive": true,
                    "lengthChange": true,
                    "autoWidth": false,
                    "pageLength": 10,
                    "order": [
                        [4, "desc"]
                    ], // Sort by date descending (Date column)
                    "language": {
                        "search": "Search:",
                        "lengthMenu": "Show _MENU_ entries",
                        "info": "Showing _START_ to _END_ of _TOTAL_ entries"
                    }
                });
            };

            initHistoryTable('#historyTableHistory');
            initHistoryTable('#historyTableComments');

            // Sticky action bar effect
            $(window).scroll(function() {
                if ($(window).scrollTop() > 100) {
                    $('.action-bar').addClass('scrolled');
                } else {
                    $('.action-bar').removeClass('scrolled');
                }
            });
        });

        // Copy ID to clipboard (guard: section might not be rendered)
        const copyBtn = document.getElementById('copyButton');
        if (copyBtn) {
            copyBtn.addEventListener('click', function() {
                const textToCopyEl = document.getElementById('textToCopy');
                const copyText = document.getElementById('copy-text');
                const textToCopy = textToCopyEl ? textToCopyEl.value : '';

                if (!textToCopy || !copyText) return;

                navigator.clipboard.writeText(textToCopy).then(() => {
                    copyText.innerHTML = '<i class="fas fa-check mr-1"></i>Copied!';
                    setTimeout(() => {
                        copyText.innerHTML = '<i class="fas fa-copy mr-1"></i>Copy ID';
                    }, 2000);
                }).catch(err => {
                    console.error('Failed to copy:', err);
                });
            });
        }

        // Transaction Type Selector Functions
        function showTypeSelector(trademarkId) {
            const selector = document.getElementById('type-selector');
            if (selector.style.display === 'none') {
                selector.style.display = 'block';
                // Scroll to selector
                selector.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });
            } else {
                selector.style.display = 'none';
            }
        }

        function showRequestTypeSelector() {
            const target = document.getElementById('request-target').value;
            if (!target) {
                alert("Please select a target.");
                return;
            }

            document.getElementById('target-selector').style.display = 'none';
            document.getElementById('request-type-selector').style.display = 'block';
        }

        function goBackToTargetSelector() {
            document.getElementById('request-type-selector').style.display = 'none';
            document.getElementById('target-selector').style.display = 'block';
        }

        function submitType(trademarkId,otjher) {
            const target = document.getElementById('request-target').value;
            const type = document.getElementById('request-type').value;

            if (!target || !type) {
                alert("Please make sure both target and type are selected.");
                return;
            }

            const finalUrl = `{{ route('acc-transactions.create', ['id' => '__ID__']) }}`.replace('__ID__', trademarkId) +
                `?target=${encodeURIComponent(target)}&type=${encodeURIComponent(type)}&from_trademark=true`;

            window.location.href = finalUrl;
        }

        // Office Action Selector Functions
        function showOfficeActionSelector(trademarkId) {
            const selector = document.getElementById('office-action-selector');
            // Hide regular selector if open
            document.getElementById('type-selector').style.display = 'none';

            if (selector.style.display === 'none') {
                selector.style.display = 'block';
                // Scroll to selector
                selector.scrollIntoView({
                    behavior: 'smooth',
                    block: 'nearest'
                });
            } else {
                selector.style.display = 'none';
            }
        }

        function submitOfficeAction(trademarkId) {
            const target = document.getElementById('office-request-target').value;

            if (!target) {
                alert("Please select a target (Clients or Associates).");
                return;
            }

            // Office Action transaction type will be looked up by name in the controller
            // We pass is_office_action=true and the controller will find the "Office Action" type
            const finalUrl = `{{ route('acc-transactions.create', ['id' => '__ID__']) }}`.replace('__ID__', trademarkId) +
                `?target=${encodeURIComponent(target)}&from_trademark=true&is_office_action=true`;

            window.location.href = finalUrl;
        }

        // Extend notification
        function extendNotification(notificationId) {
            const dateValue = document.getElementById('notifidate').value;
            if (!dateValue) {
                alert('Please select a new deadline date.');
                return;
            }

            const url = "{{ route('notifications.extend') }}?id=" + notificationId + "&date=" + encodeURIComponent(
                dateValue);
            window.location.href = url;
        }

        // Toggle notification timeline (guard: only exists for some tickets)
        const toggleTimelineBtn = document.getElementById('toggleTimeline');
        if (toggleTimelineBtn) {
            toggleTimelineBtn.addEventListener('click', function() {
                const timeline = document.getElementById('notificationTimeline');
                const toggleText = document.getElementById('toggleText');

                if (!timeline || !toggleText) return;

                if (timeline.style.display === 'none') {
                    timeline.style.display = 'block';
                    toggleText.innerHTML = '<i class="fas fa-eye-slash mr-2"></i>Hide History';
                } else {
                    timeline.style.display = 'none';
                    toggleText.innerHTML = '<i class="fas fa-eye mr-2"></i>Show History';
                }
            });
        }

        // Form submission handler
        $(document).on("click", "#formPass", function() {
            $(this).parents("form").submit();
        });

        function localDateString() {
            const today = new Date();
            const month = String(today.getMonth() + 1).padStart(2, '0');
            const day = String(today.getDate()).padStart(2, '0');
            return `${today.getFullYear()}-${month}-${day}`;
        }

        // Form submission handler - received_date is now fixed (set at creation) and stored in hidden field
        $('#trademarkForm').on('submit', function(e) {
            const methodeSelect = document.getElementById('methodeSelect');
            const procedureSelect = document.getElementById('procedureSelect');
            const statusActionDate = document.getElementById('status_action_date');
            const procedureActionDate = document.getElementById('procedure_action_date');

            const originalMethode = methodeSelect ? String(methodeSelect.getAttribute('data-original') || '') : '';
            const originalProcedure = procedureSelect ? String(procedureSelect.getAttribute('data-original') || '') : '';
            const newMethode = methodeSelect ? String(methodeSelect.value || '') : '';
            const newProcedure = procedureSelect ? String(procedureSelect.value || '') : '';
            const deadlineDateInput = document.getElementById('status-deadline-date');
            const confirmCheckbox = document.getElementById('status-change-confirmed');
            const confirmationNotice = document.getElementById('status-confirmation-notice');
            const deadlineAlreadyDone = @json((bool) $deadlineIsDone);

            // If status changed, require an explicit action date (YYYY-MM-DD).
            // A deadline that is already completed does not need another confirmation.
            if (methodeSelect && originalMethode !== '' && newMethode !== '' && originalMethode !== newMethode) {
                if (!deadlineAlreadyDone && (!confirmCheckbox || !confirmCheckbox.checked)) {
                    if (confirmationNotice) {
                        confirmationNotice.classList.remove('d-none');
                        confirmationNotice.style.display = '';
                    }
                    e.preventDefault();
                    return false;
                } else {
                    if (confirmationNotice) confirmationNotice.classList.add('d-none');
                    if (!statusActionDate.value) {
                        const v = window.prompt('Status changed. Enter ACTION DATE (YYYY-MM-DD):', localDateString());
                        if (!v) {
                            e.preventDefault();
                            return false;
                        }
                        if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) {
                            alert('Invalid date format. Please use YYYY-MM-DD.');
                            e.preventDefault();
                            return false;
                        }
                        statusActionDate.value = v;
                    }
                    if (deadlineDateInput) {
                        deadlineDateInput.disabled = false;
                        if (deadlineDateInput.dataset.manuallyChanged !== 'true') {
                            updateStatusDeadline(statusActionDate.value);
                        }
                    }
                }
            }

            // Procedure action date is optional (no prompt). If you still want to store it,
            // you can set `procedure_action_date` manually before submit.

            // Show loading indicator
            const submitBtn = $('button[type="submit"][form="trademarkForm"]');
            if (submitBtn.length) {
                submitBtn.html('<i class="fas fa-spinner fa-spin"></i> Saving...').prop('disabled', true);
            }

            return true;
        });

        const methodeSelect = document.getElementById('methodeSelect');
        const deadlineDateInput = document.getElementById('status-deadline-date');
        const statusActionDate = document.getElementById('status_action_date');
        const confirmCheckbox = document.getElementById('status-change-confirmed');
        const confirmWrapper = document.getElementById('status-change-confirm-wrapper');
        const originalMethode = methodeSelect ? String(methodeSelect.dataset.original || '') : '';

        function updateStatusDeadline(actionDate) {
            if (!methodeSelect || !deadlineDateInput || !actionDate) return;

            const selectedOption = methodeSelect.options[methodeSelect.selectedIndex];
            const mappedDays = selectedOption ? selectedOption.dataset.deadlineDays : '';
            const fallbackDays = methodeSelect.dataset.defaultDeadlineDays;
            const days = mappedDays !== '' ? Number(mappedDays) : Number(fallbackDays || 0);
            const date = new Date(`${actionDate}T00:00:00Z`);
            date.setUTCDate(date.getUTCDate() + (Number.isFinite(days) ? days : 0));
            const dueDate = date.toISOString().slice(0, 10);

            deadlineDateInput.value = dueDate;
            deadlineDateInput.dataset.manuallyChanged = 'false';

            const dueDisplay = document.getElementById('status-deadline-due-display');
            if (dueDisplay) dueDisplay.textContent = date.toLocaleDateString(undefined, {
                year: 'numeric',
                month: 'short',
                day: 'numeric'
            }) + ' (calculated)';

            const startDisplay = document.getElementById('status-deadline-start-display');
            if (startDisplay) {
                const startDate = new Date(`${actionDate}T00:00:00Z`);
                startDisplay.textContent = `From: ${startDate.toLocaleDateString(undefined, {
                    year: 'numeric',
                    month: 'short',
                    day: 'numeric'
                })}`;
            }

            const countdown = document.getElementById('status-deadline-countdown');
            const previewCountdown = document.getElementById('status-deadline-preview-countdown');
            if (countdown || previewCountdown) {
                const today = new Date(`${localDateString()}T00:00:00Z`);
                const difference = Math.ceil((date.getTime() - today.getTime()) / 86400000);
                const countdownText = difference >= 0
                    ? `${difference} day(s) remaining`
                    : `${Math.abs(difference)} day(s) overdue`;
                [countdown, previewCountdown].filter(Boolean).forEach(function(element) {
                    element.textContent = countdownText;
                    element.classList.toggle('text-danger', difference < 0);
                });
                if (previewCountdown) previewCountdown.classList.remove('d-none');
            }
        }

        if (deadlineDateInput) {
            deadlineDateInput.addEventListener('input', function() {
                deadlineDateInput.dataset.manuallyChanged = 'true';
                const dueDisplay = document.getElementById('status-deadline-due-display');
                if (dueDisplay && deadlineDateInput.value) {
                    const selectedDate = new Date(`${deadlineDateInput.value}T00:00:00Z`);
                    dueDisplay.textContent = selectedDate.toLocaleDateString(undefined, {
                        year: 'numeric',
                        month: 'short',
                        day: 'numeric'
                    }) + ' (adjusted)';

                    const countdown = document.getElementById('status-deadline-countdown');
                    const previewCountdown = document.getElementById('status-deadline-preview-countdown');
                    if (countdown || previewCountdown) {
                        const today = new Date(`${localDateString()}T00:00:00Z`);
                        const difference = Math.ceil((selectedDate.getTime() - today.getTime()) / 86400000);
                        const countdownText = difference >= 0
                            ? `${difference} day(s) remaining`
                            : `${Math.abs(difference)} day(s) overdue`;
                        [countdown, previewCountdown].filter(Boolean).forEach(function(element) {
                            element.textContent = countdownText;
                            element.classList.toggle('text-danger', difference < 0);
                        });
                    }
                }
            });
        }

        if (confirmCheckbox) {
            confirmCheckbox.addEventListener('change', function() {
                const confirmationNotice = document.getElementById('status-confirmation-notice');
                if (confirmationNotice && confirmCheckbox.checked) {
                    confirmationNotice.classList.add('d-none');
                }
            });
        }

        if (methodeSelect) {
            // Select2 notifies jQuery, not a native change listener.
            $('#methodeSelect').on('change', function() {
                const isNewStatus = String(methodeSelect.value) !== originalMethode;
                const deadlineAlreadyDone = @json((bool) $deadlineIsDone);

                if (isNewStatus) {
                    if (statusActionDate) statusActionDate.value = '';
                    // The date field becomes the new status's deadline; DONE still refers to the current one.
                    if (deadlineDateInput) deadlineDateInput.disabled = false;
                    if (confirmWrapper && !deadlineAlreadyDone) confirmWrapper.classList.remove('d-none');
                    if (confirmCheckbox) confirmCheckbox.checked = false;
                    const previewCountdown = document.getElementById('status-deadline-preview-countdown');
                    if (previewCountdown) previewCountdown.classList.remove('d-none');
                    if (deadlineDateInput) {
                        deadlineDateInput.dataset.manuallyChanged = 'false';
                        updateStatusDeadline(localDateString());
                    }
                } else {
                    const previewCountdown = document.getElementById('status-deadline-preview-countdown');
                    if (previewCountdown) previewCountdown.classList.add('d-none');
                    if (deadlineDateInput) {
                        deadlineDateInput.disabled = {{ $deadlineIsDone ? 'true' : 'false' }};
                        deadlineDateInput.value = deadlineDateInput.dataset.originalDate || '';
                        deadlineDateInput.dataset.manuallyChanged = 'false';
                    }
                    if (confirmWrapper) confirmWrapper.classList.add('d-none');
                    if (confirmCheckbox) confirmCheckbox.checked = false;
                }
            });
        }

        // Auto-dismiss alerts after 5 seconds
        setTimeout(function() {
            $('.alert').not('#status-confirmation-notice').fadeOut('slow');
        }, 5000);

        // Audit Logs Functions
        function loadAuditLogs() {
            const container = document.getElementById('audit-logs-container');

            container.innerHTML = `
    <div class="text-center py-5">
      <div class="spinner-border text-primary" role="status">
        <span class="sr-only">Loading...</span>
      </div>
      <p class="mt-3 text-muted">Loading audit logs...</p>
    </div>
  `;

            fetch('{{ route('trademarkstkts.audit-logs', $trademarkstkt[0]->id) }}')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayAuditLogs(data.logs);
                    } else {
                        container.innerHTML = '<div class="alert alert-warning">Failed to load audit logs.</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    container.innerHTML = '<div class="alert alert-danger">Error loading audit logs.</div>';
                });
        }

        function displayAuditLogs(logs) {
            const container = document.getElementById('audit-logs-container');

            if (logs.length === 0) {
                container.innerHTML = `
      <div class="text-center py-5">
        <i class="fas fa-clipboard-list fa-3x text-muted mb-3"></i>
        <p class="text-muted">No change logs recorded yet.</p>
        <small class="text-muted">All changes to this trademark will be tracked here.</small>
      </div>
    `;
                return;
            }

            let html = '<div class="timeline">';

            logs.forEach((log, index) => {
                const isLast = index === logs.length - 1;
                const badgeColor = getBadgeColor(log.badge_class);
                const iconClass = getEventIcon(log.action);

                html += `
      <div class="timeline-item ${isLast ? 'timeline-item-last' : ''}">
        <div class="timeline-badge" style="background: ${badgeColor};">
          <i class="${iconClass}"></i>
        </div>
        <div class="timeline-content">
          <div class="d-flex justify-content-between align-items-start mb-2">
            <h6 class="mb-0" style="color: #667eea; font-weight: 700;">
              <span class="badge ${log.badge_class}" style="padding: 0.5rem 1rem; border-radius: 20px;">
                ${log.action.toUpperCase()}
              </span>
            </h6>
            <small class="text-muted">
              <i class="fas fa-clock mr-1"></i>${log.formatted_date}
            </small>
          </div>
          
          ${log.notes ? `<p class="mb-2 text-muted"><i class="fas fa-sticky-note mr-1"></i>${log.notes}</p>` : ''}
          
          <div class="d-flex align-items-center gap-3 mb-3">
            <span class="text-muted">
              <i class="fas fa-user mr-1"></i>
              <strong>${log.user_name}</strong>
              ${log.user_email ? '<br><small>' + log.user_email + '</small>' : ''}
            </span>
            ${log.ip_address ? `
                  <span class="text-muted">
                    <i class="fas fa-network-wired mr-1"></i>
                    ${log.ip_address}
                  </span>
                ` : ''}
          </div>
          
          ${log.changes && log.changes.length > 0 ? `
                <div class="mt-3">
                  <button class="btn btn-sm btn-outline-info" onclick="toggleChanges('changes-${log.id}')">
                    <i class="fas fa-list mr-1"></i>View ${log.changes.length} Field Change${log.changes.length > 1 ? 's' : ''}
                  </button>
                  <div id="changes-${log.id}" class="mt-2" style="display: none;">
                    <div class="table-responsive">
                      <table class="table table-sm table-bordered" style="background: white;">
                        <thead style="background: #f8f9fa;">
                          <tr>
                            <th style="width: 25%;">Field</th>
                            <th style="width: 37.5%;">Old Value</th>
                            <th style="width: 37.5%;">New Value</th>
                          </tr>
                        </thead>
                        <tbody>
                          ${log.changes.map(change => `
                        <tr>
                          <td><strong>${change.field}</strong><br><small class="text-muted">${change.field_name}</small></td>
                          <td>
                            <span class="badge badge-light" style="background: #ffe6e6; color: #c00;">
                              ${change.old_value || '<em>Empty</em>'}
                            </span>
                          </td>
                          <td>
                            <span class="badge badge-light" style="background: #e6f7e6; color: #0a0;">
                              ${change.new_value || '<em>Empty</em>'}
                            </span>
                          </td>
                        </tr>
                      `).join('')}
                        </tbody>
                      </table>
                    </div>
                  </div>
                </div>
              ` : `
                ${log.changed_fields && log.changed_fields.length > 0 ? `
              <div class="mt-2">
                <small class="text-muted">
                  <i class="fas fa-edit mr-1"></i>Modified fields: 
                  <strong>${log.changed_fields.join(', ')}</strong>
                </small>
              </div>
            ` : ''}
              `}
        </div>
      </div>
    `;
            });

            html += '</div>';
            container.innerHTML = html;
        }

        function toggleChanges(id) {
            const element = document.getElementById(id);
            if (element.style.display === 'none') {
                element.style.display = 'block';
            } else {
                element.style.display = 'none';
            }
        }

        function getBadgeColor(badgeClass) {
            const colors = {
                'badge-success': '#28a745',
                'badge-primary': '#007bff',
                'badge-danger': '#dc3545',
                'badge-warning': '#ffc107',
                'badge-info': '#17a2b8',
                'badge-secondary': '#6c757d'
            };
            return colors[badgeClass] || '#6c757d';
        }

        function getEventIcon(event) {
            const icons = {
                'created': 'fas fa-plus-circle',
                'updated': 'fas fa-edit',
                'deleted': 'fas fa-trash',
                'restored': 'fas fa-undo',
                'status_changed': 'fas fa-exchange-alt',
                'assigned': 'fas fa-user-check'
            };
            return icons[event] || 'fas fa-circle';
        }

        // Load audit logs when the audit logs tab is shown
        $(document).ready(function() {
            $('#audit-logs-tab').on('shown.bs.tab', function(e) {
                loadAuditLogs();
            });
        });

    </script>

</body>

</html>
