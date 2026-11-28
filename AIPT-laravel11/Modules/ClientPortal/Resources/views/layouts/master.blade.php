<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \Modules\ClientPortal\Support\WorldLanguages::isRtl(app()->getLocale()) ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="AIPT Client Portal — Access your trademarks, patents, and cases.">

    <title>@yield('title', __('clientportal::portal.client_portal')) — AIP&amp;T</title>

    @if(\Modules\ClientPortal\Support\WorldLanguages::isRtl(app()->getLocale()))
        <link href="{{ asset('vendor/portal/bootstrap/css/bootstrap.rtl.min.css') }}" rel="stylesheet">
    @else
        <link href="{{ asset('vendor/portal/bootstrap/css/bootstrap.min.css') }}" rel="stylesheet">
    @endif
    <link rel="stylesheet" href="{{ asset('vendor/portal/fontawesome/css/all.min.css') }}">

    <style>
        :root {
            --cp-primary: #26A9C5;
            --cp-primary-dark: #1d8aa3;
            --cp-surface: #ffffff;
            --cp-bg: #E3F2FD;
            --cp-text: #4d4643;
            --cp-text-muted: #847872;
            --cp-border: #e7e7e7;
            --bs-primary: #26A9C5;
            --bs-primary-rgb: 38, 169, 197;
            --bs-link-color: #26A9C5;
            --bs-link-hover-color: #1d8aa3;
            --bs-pagination-active-bg: #26A9C5;
            --bs-pagination-active-border-color: #26A9C5;
            --primary-gradient: #26A9C5;
            --success-gradient: #1e8e5a;
            --warning-gradient: #c48a12;
            --danger-gradient: #c0392b;
            --cp-font: "Segoe UI", "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", "Noto Sans SC", "Source Han Sans SC", sans-serif;
        }

        * { box-sizing: border-box; }

        body {
            font-family: var(--cp-font);
            background: var(--cp-bg);
            color: var(--cp-text);
            min-height: 100vh;
            line-height: 1.6;
            font-size: 16px;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: var(--cp-font);
        }

        html[lang="zh"] body,
        html[lang="zh"] h1,
        html[lang="zh"] h2,
        html[lang="zh"] h3,
        html[lang="zh"] h4,
        html[lang="zh"] h5,
        html[lang="zh"] h6,
        html[lang="zh"] .cp-logo,
        html[lang="zh"] .cp-sidebar .nav-link {
            font-family: var(--cp-font);
        }

        a { color: var(--cp-primary); text-decoration: none; }
        a:hover { color: var(--cp-primary-dark); }

        .main-wrapper {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* Header — same bar as aiptlaw.com */
        .cp-header {
            background: #fff;
            box-shadow: 0 2px 15px rgba(0, 0, 0, 0.1);
            padding: 14px 0;
        }
        .cp-logo {
            font-family: var(--cp-font);
            font-weight: 700;
            font-size: 28px;
            line-height: 1;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: var(--cp-primary) !important;
            padding: 0;
        }
        .cp-logo-sub {
            display: block;
            margin-top: 4px;
            font-family: var(--cp-font);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.2px;
            text-transform: uppercase;
            color: var(--cp-text);
        }
        .cp-nav .nav-link {
            color: var(--cp-primary);
            font-family: var(--cp-font);
            font-weight: 600;
            font-size: 14px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            padding: 10px 12px;
            border-bottom: 2px solid transparent;
        }
        .cp-nav .nav-link:hover,
        .cp-nav .nav-link.active {
            color: var(--cp-primary);
            border-bottom-color: var(--cp-primary);
        }
        .cp-count {
            display: inline-block;
            margin-left: 4px;
            font-size: 11px;
            font-weight: 700;
            color: var(--cp-primary);
            vertical-align: super;
        }
        .cp-count-alert { color: #c0392b; }
        .cp-tool {
            color: var(--cp-text) !important;
            font-family: var(--cp-font);
            font-size: 14px;
            font-weight: 600;
            text-transform: none;
            letter-spacing: 0;
            border-bottom: none !important;
        }
        .cp-header .dropdown-item { color: var(--cp-text); }
        .cp-header .dropdown-item:hover { color: var(--cp-primary); background: var(--cp-bg); }
        .dropdown-menu {
            border: 1px solid var(--cp-border);
            border-radius: 0;
            border-top: 2px solid var(--cp-primary);
            box-shadow: 0 0 30px rgba(127, 137, 161, 0.25);
            padding: 0.5rem;
        }

        .content-wrapper {
            flex: 1;
            width: 100%;
            padding: 36px 0 48px;
        }
        .cp-header .container-xl,
        .cp-footer .container-xl,
        .content-wrapper > .container-xl,
        .content-wrapper > .container-fluid,
        .content-wrapper > .container {
            max-width: 1140px;
            margin-left: auto;
            margin-right: auto;
            padding-left: 16px;
            padding-right: 16px;
        }

        /* Section titles, matching the site underline */
        .content-wrapper h1,
        .content-wrapper h2.fw-bold {
            color: var(--cp-primary);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.4px;
            position: relative;
            display: inline-block;
            padding-bottom: 12px;
        }
        .content-wrapper h1::after,
        .content-wrapper h2.fw-bold::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: 0;
            width: 50px;
            height: 3px;
            background: var(--cp-primary);
        }
        .content-wrapper h1 { font-size: 26px; }
        .content-wrapper h2.fw-bold { font-size: 28px; }

        /* Page-title cards sit on the ice background, like a site section */
        .card-custom:has(h1):not(:has(form)),
        .card-custom:has(h2.fw-bold):not(:has(form)) {
            background: transparent;
            border: none;
            box-shadow: none;
        }
        .card-custom:has(h1):not(:has(form)):hover,
        .card-custom:has(h2.fw-bold):not(:has(form)):hover {
            box-shadow: none;
        }
        .text-center h1::after,
        .text-center h2.fw-bold::after {
            left: 50%;
            margin-left: -25px;
        }

        .card-custom {
            background: var(--cp-surface);
            border: 1px solid var(--cp-border);
            border-radius: 0;
            box-shadow: none;
        }
        .card-custom:hover { box-shadow: none; transform: none; }
        .card-custom .card-header {
            background: transparent;
            border-bottom: 1px solid var(--cp-border);
            padding: 1.1rem 1.25rem;
            font-weight: 500;
            color: var(--cp-text);
        }
        .card-custom .card-body { padding: 1.25rem; }
        .card-header h5 {
            font-family: var(--cp-font);
            font-weight: 500;
            font-size: 18px;
            color: var(--cp-text);
        }

        /* Statistic band — one teal strip, four figures */
        .cp-stats {
            background: var(--cp-primary);
            margin-left: calc(50% - 50vw);
            margin-right: calc(50% - 50vw);
            padding: 42px max(16px, calc(50vw - 570px));
        }
        .stat-card {
            background: transparent;
            border: none;
            border-radius: 0;
            box-shadow: none;
            text-align: center;
            color: #fff;
            padding: 8px;
        }
        .stat-card:hover { box-shadow: none; transform: none; }
        .stat-card .stat-icon,
        .stat-card::before { display: none; }
        .stat-card h3 {
            color: #fff;
            font-family: var(--cp-font);
            font-size: 40px;
            font-weight: 700;
            margin-bottom: 0;
        }
        .stat-card h3::after {
            content: "";
            display: block;
            width: 60px;
            height: 2px;
            margin: 10px auto 0;
            background: rgba(255, 255, 255, 0.85);
        }
        .stat-card p {
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            font-size: 13px;
            margin: 12px 0 0;
        }

        .btn-gradient {
            background: var(--cp-primary);
            border: none;
            color: #fff !important;
            font-family: var(--cp-font);
            font-weight: 500;
            padding: 0.6rem 1.25rem;
            border-radius: 2px;
            box-shadow: none;
        }
        .btn-gradient:hover {
            background: var(--cp-primary-dark);
            color: #fff !important;
            box-shadow: none;
            transform: none;
        }
        .btn-outline-primary,
        .btn-outline-success,
        .btn-outline-warning,
        .btn-outline-secondary {
            border-radius: 2px;
            font-weight: 600;
        }
        .btn-outline-primary { color: var(--cp-primary); border-color: var(--cp-primary); }
        .btn-outline-primary:hover { background: var(--cp-primary); border-color: var(--cp-primary); color: #fff; }

        .btn-back { color: var(--cp-text-muted); font-weight: 600; }
        .btn-back:hover { color: var(--cp-primary); }

        .form-control, .form-select {
            border-radius: 2px;
            border-color: var(--cp-border);
            padding: 0.6rem 0.85rem;
            color: var(--cp-text);
        }
        .form-control:focus, .form-select:focus {
            border-color: var(--cp-primary);
            box-shadow: 0 0 0 2px rgba(38, 169, 197, 0.2);
        }
        .input-group .input-group-text {
            border-radius: 2px 0 0 2px;
            border-color: var(--cp-border);
            background: #fff;
            color: var(--cp-text-muted);
        }
        .input-group .form-control { border-radius: 0 2px 2px 0; }
        .input-group:has(button) .form-control { border-radius: 0; }
        .input-group .btn-outline-secondary {
            border-radius: 0 2px 2px 0;
            border-color: var(--cp-border);
        }
        .form-label { font-weight: 600; color: var(--cp-text); }

        .modal-content { border: none; border-radius: 0; border-top: 3px solid var(--cp-primary); }
        .modal-header, .modal-footer { border-color: var(--cp-border); }

        .badge-custom {
            padding: 0.3rem 0.65rem;
            border-radius: 2px;
            font-weight: 600;
            font-size: 0.75rem;
            letter-spacing: 0.3px;
            text-transform: uppercase;
        }
        .badge-gradient-primary { background: var(--cp-primary); color: #fff; }
        .badge-gradient-success { background: #1e8e5a; color: #fff; }
        .badge-gradient-warning { background: #c48a12; color: #fff; }
        .badge-gradient-danger { background: #c0392b; color: #fff; }
        .badge-gradient-secondary { background: #847872; color: #fff; }

        .alert { border: none; border-radius: 0; border-left: 3px solid var(--cp-primary); }
        .alert-success { background: #e8f6ef; color: #146c43; border-left-color: #1e8e5a; }
        .alert-danger { background: #fdecea; color: #922b21; border-left-color: #c0392b; }
        .alert-info { background: #e7f6fa; color: #1d6f82; }
        .alert-warning { background: #fdf6e8; color: #7a5b10; border-left-color: #c48a12; }

        .empty-state { text-align: center; padding: 2.5rem 1.5rem; color: var(--cp-text-muted); }
        .empty-state i { font-size: 2rem; margin-bottom: 0.75rem; color: var(--cp-primary); }

        .notification-badge {
            position: absolute;
            top: 2px;
            right: 0;
            background: #c0392b;
            color: #fff;
            border-radius: 2px;
            min-width: 16px;
            height: 16px;
            font-size: 10px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .content-wrapper table thead th,
        .table-custom thead th {
            background: transparent;
            color: var(--cp-primary);
            font-family: var(--cp-font);
            font-weight: 500;
            font-size: 13px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            padding: 0.85rem 1rem;
            border-bottom: 2px solid var(--cp-primary);
        }
        .table-custom tbody td,
        .content-wrapper table tbody td {
            padding: 0.9rem 1rem;
            vertical-align: middle;
            border-color: var(--cp-border);
            color: var(--cp-text);
        }
        .table-custom tbody tr:hover,
        .content-wrapper table tbody tr:hover { background: rgba(38, 169, 197, 0.06); }

        .text-primary { color: var(--cp-primary) !important; }
        .text-muted { color: var(--cp-text-muted) !important; }

        .min-vh-75 { min-height: 70vh; }

        .cp-footer {
            background: var(--cp-primary);
            color: aliceblue;
            padding: 48px 0 20px;
        }
        .cp-footer h5,
        .cp-footer h6 {
            color: #fff;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            font-weight: 700;
            font-size: 15px;
            margin-bottom: 16px;
        }
        .cp-footer p { margin-bottom: 8px; color: aliceblue; }
        .cp-footer a { color: #fff; }
        .cp-footer a:hover { color: #fff; text-decoration: underline; }
        .cp-footer-copy {
            margin-top: 28px;
            padding-top: 16px;
            border-top: 1px solid rgba(255, 255, 255, 0.35);
            font-size: 13px;
        }

        .nav-link:focus-visible,
        .btn:focus-visible,
        .form-control:focus-visible,
        .form-select:focus-visible {
            outline: 2px solid var(--cp-primary);
            outline-offset: 2px;
        }

        .cp-shell {
            display: flex;
            flex: 1;
            align-items: stretch;
            min-width: 0;
        }
        .cp-main {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
        }
        .cp-main .content-wrapper { flex: 1; }
        .cp-sidebar {
            flex: 0 0 240px;
            width: 240px;
            background: #fff;
            border-inline-end: 1px solid var(--cp-border);
            position: sticky;
            top: 0;
            align-self: flex-start;
            height: 100vh;
            overflow-y: auto;
            z-index: 1020;
            padding: 12px 0 24px;
        }
        .cp-has-sidebar .cp-header {
            position: sticky;
            top: 0;
            z-index: 1030;
        }
        .cp-has-sidebar .cp-sidebar {
            top: 78px;
            height: calc(100vh - 78px);
        }
        .cp-has-sidebar .navbar-collapse {
            display: flex !important;
            flex-basis: auto;
        }
        .cp-sidebar .nav-link {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--cp-text);
            font-family: var(--cp-font);
            font-weight: 600;
            font-size: 14px;
            padding: 11px 18px;
            border-inline-start: 3px solid transparent;
        }
        .cp-sidebar .nav-link i {
            width: 18px;
            text-align: center;
            color: var(--cp-primary);
        }
        .cp-sidebar .nav-link:hover,
        .cp-sidebar .nav-link.active {
            color: var(--cp-primary);
            background: var(--cp-bg);
            border-inline-start-color: var(--cp-primary);
        }
        .cp-side-count {
            margin-inline-start: auto;
            font-size: 12px;
            font-weight: 700;
            color: var(--cp-primary);
        }
        .cp-side-count-alert { color: #c0392b; }
        .cp-sidebar-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 8px 16px 12px;
        }
        .cp-sidebar-open,
        .cp-sidebar-close {
            border: 0;
            background: transparent;
            color: var(--cp-primary);
            font-size: 20px;
            line-height: 1;
            padding: 8px;
        }
        .cp-has-sidebar .cp-header .container-xl {
            max-width: none;
        }
        .cp-has-sidebar .cp-stats {
            margin-left: 0;
            margin-right: 0;
            padding: 42px 16px;
        }
        .cp-sidebar-backdrop { display: none; }

        @media (max-width: 991.98px) {
            .cp-nav .nav-link { border-bottom: none; padding: 12px 0; }
            .cp-nav .nav-link.active { border-bottom: none; font-weight: 700; }
            .cp-header .navbar-collapse {
                margin-top: 12px;
                padding-top: 8px;
                border-top: 1px solid var(--cp-border);
            }
            .cp-has-sidebar .cp-sidebar {
                position: fixed;
                inset-inline-start: 0;
                top: 0;
                height: 100vh;
                transform: translateX(-100%);
                transition: transform .2s ease;
            }
            .cp-has-sidebar #clientLanguage { max-width: 8.5rem; }
            html[dir="rtl"] .cp-has-sidebar .cp-sidebar { transform: translateX(100%); }
            .cp-has-sidebar .cp-sidebar.is-open,
            html[dir="rtl"] .cp-has-sidebar .cp-sidebar.is-open { transform: none; }
            .cp-sidebar-backdrop:not([hidden]) {
                display: block;
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, 0.35);
                z-index: 1010;
            }
            .cp-sidebar { z-index: 1040; }
        }
    </style>

    @yield('styles')
</head>
<body>
    <div class="main-wrapper {{ auth('client')->check() ? 'cp-has-sidebar' : '' }}">
        @include('clientportal::layouts.navbar')

        <div class="{{ auth('client')->check() ? 'cp-shell' : '' }}">
        @auth('client')
            @include('clientportal::layouts.sidebar')
        @endauth
        <div class="{{ auth('client')->check() ? 'cp-main' : '' }}">
        <div class="content-wrapper">
            @if(session('success'))
                <div class="container-fluid">
                    <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
                        <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
            @endif
            @if(session('error'))
                <div class="container-fluid">
                    <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                </div>
            @endif
            @yield('content')
        </div>

        @include('clientportal::layouts.footer')
        </div>
        </div>
        @include('clientportal::components.whatsapp-button')
        @include('clientportal::components.update-ack-modal')
    </div>

    <script src="{{ asset('vendor/portal/jquery/jquery.min.js') }}"></script>
    <script src="{{ asset('vendor/portal/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <script src="{{ asset('vendor/portal/chartjs/chart.umd.min.js') }}"></script>

    @yield('scripts')
</body>
</html>
