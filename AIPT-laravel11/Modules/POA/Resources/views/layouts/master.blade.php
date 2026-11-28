<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Power of Attorney') - {{ config('app.name', 'AIP&T') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bs-stepper/dist/css/bs-stepper.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css" rel="stylesheet">
    @yield('styles')
    <style>
        :root {
            --poa-primary: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --poa-accent: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
        body {
            font-family: 'Segoe UI', system-ui, sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
        }
        .poa-sidebar {
            min-height: 100vh;
            width: 260px;
            background: linear-gradient(180deg, #1e3c72 0%, #2a5298 100%);
            color: #fff;
            flex-shrink: 0;
        }
        .poa-sidebar .nav-link {
            color: rgba(255,255,255,.85);
            padding: .75rem 1.25rem;
            margin: .15rem .75rem;
            border-radius: 10px;
            transition: all .3s ease;
        }
        .poa-sidebar .nav-link:hover, .poa-sidebar .nav-link.active {
            background: rgba(255,255,255,.15);
            color: #fff;
            transform: translateX(4px);
        }
        .poa-content { flex: 1; padding: 1.5rem 2rem; }
        .poa-card {
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 8px 30px rgba(0,0,0,.08);
            border: none;
            animation: fadeInUp .5s ease;
        }
        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .poa-hero {
            background: var(--poa-primary);
            color: #fff;
            border-radius: 16px;
            padding: 2rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 10px 30px rgba(102,126,234,.35);
        }
        .btn-poa {
            background: var(--poa-primary);
            border: none;
            color: #fff;
            border-radius: 25px;
            padding: .65rem 1.75rem;
            font-weight: 600;
            transition: all .3s ease;
        }
        .btn-poa:hover { color: #fff; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(102,126,234,.4); }
        .btn-poa-accent {
            background: var(--poa-accent);
            border: none;
            color: #fff;
            border-radius: 25px;
            padding: .65rem 1.75rem;
            font-weight: 600;
        }
        .select2-container { width: 100% !important; }
        .select2-container--bootstrap-5 .select2-selection { min-height: 38px; }
        select.select2.is-invalid + .select2-container .select2-selection {
            border-color: #dc3545;
        }
    </style>
</head>
<body>
<div class="d-flex">
    <nav class="poa-sidebar py-3">
        <div class="px-3 mb-4">
            <h5 class="mb-0"><i class="bi bi-file-earmark-text"></i> POA System</h5>
            <small class="text-white-50">Power of Attorney</small>
        </div>
        <ul class="nav flex-column">
            @canany(\Modules\POA\Policies\POADocumentPolicy::ENTRY_PERMISSIONS)
            <li class="nav-item"><a href="{{ route('poa.dashboard') }}" class="nav-link {{ request()->routeIs('poa.dashboard') ? 'active' : '' }}"><i class="bi bi-grid me-2"></i>Dashboard</a></li>
            <li class="nav-item"><a href="{{ route('poa.documents.index') }}" class="nav-link {{ request()->routeIs('poa.documents.*') ? 'active' : '' }}"><i class="bi bi-folder2-open me-2"></i>Documents</a></li>
            @endcanany
            @can('poa-document-create')
            <li class="nav-item"><a href="{{ route('poa.wizard.create') }}" class="nav-link {{ request()->routeIs('poa.wizard.*') ? 'active' : '' }}"><i class="bi bi-magic me-2"></i>Create POA</a></li>
            <li class="nav-item"><a href="{{ route('poa.batches.create') }}" class="nav-link {{ request()->routeIs('poa.batches.*') ? 'active' : '' }}"><i class="bi bi-globe2 me-2"></i>POA by country</a></li>
            @endcan
            @canany(['poa-report-view', 'poa-document-list', 'poa-document-list-all'])
            <li class="nav-item"><a href="{{ route('poa.reports.index') }}" class="nav-link {{ request()->routeIs('poa.reports.*') ? 'active' : '' }}"><i class="bi bi-bar-chart-line me-2"></i>Reports</a></li>
            @endcanany
            @canany(['poa-admin-manage', 'poa-agent-list', 'poa-agent-view', 'poa-note-list', 'poa-note-view', 'poa-action-list', 'poa-subject-list', 'poa-template-list', 'poa-template-view', 'poa-clause-list', 'poa-clause-view'])
            <li class="nav-item mt-3"><small class="text-white-50 px-3">ADMIN</small></li>
            @endcanany
            @canany(['poa-agent-list', 'poa-agent-view', 'poa-admin-manage'])
            <li class="nav-item"><a href="{{ route('poa.admin.agents.index') }}" class="nav-link {{ request()->routeIs('poa.admin.agents.*') ? 'active' : '' }}"><i class="bi bi-people me-2"></i>Agents</a></li>
            @endcanany
            @canany(['poa-note-list', 'poa-note-view', 'poa-admin-manage'])
            <li class="nav-item"><a href="{{ route('poa.admin.notes.index') }}" class="nav-link {{ request()->routeIs('poa.admin.notes.*') ? 'active' : '' }}"><i class="bi bi-sticky me-2"></i>Country Notes</a></li>
            @endcanany
            @canany(['poa-action-list', 'poa-admin-manage'])
            <li class="nav-item"><a href="{{ route('poa.admin.actions') }}" class="nav-link {{ request()->routeIs('poa.admin.actions') ? 'active' : '' }}"><i class="bi bi-list-check me-2"></i>Actions</a></li>
            @endcanany
            @canany(['poa-subject-list', 'poa-admin-manage'])
            <li class="nav-item"><a href="{{ route('poa.admin.subjects') }}" class="nav-link {{ request()->routeIs('poa.admin.subjects') ? 'active' : '' }}"><i class="bi bi-tags me-2"></i>Subject Matters</a></li>
            @endcanany
            @canany(['poa-template-list', 'poa-template-view', 'poa-admin-manage'])
            <li class="nav-item"><a href="{{ route('poa.admin.drafts.index') }}" class="nav-link {{ request()->routeIs('poa.admin.drafts.*') ? 'active' : '' }}"><i class="bi bi-file-earmark-richtext me-2"></i>Draft POA</a></li>
            <li class="nav-item"><a href="{{ route('poa.admin.country-routes.index') }}" class="nav-link {{ request()->routeIs('poa.admin.country-routes.*') ? 'active' : '' }}"><i class="bi bi-signpost-split me-2"></i>Country types</a></li>
            <li class="nav-item"><a href="{{ route('poa.admin.templates.index') }}" class="nav-link {{ request()->routeIs('poa.admin.templates.*') ? 'active' : '' }}"><i class="bi bi-file-code me-2"></i>Templates</a></li>
            @endcanany
            @canany(['poa-clause-list', 'poa-clause-view', 'poa-admin-manage'])
            <li class="nav-item"><a href="{{ route('poa.admin.clauses.index') }}" class="nav-link {{ request()->routeIs('poa.admin.clauses') ? 'active' : '' }}"><i class="bi bi-journal-text me-2"></i>Clauses</a></li>
            @endcanany
            <li class="nav-item mt-3"><a href="{{ url('/') }}" class="nav-link"><i class="bi bi-house me-2"></i>Back to AIPT</a></li>
        </ul>
    </nav>
    <main class="poa-content">
        @yield('content')
    </main>
</div>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bs-stepper/dist/js/bs-stepper.min.js"></script>
<script>
$(function () {
    $('.select2').each(function () {
        var $el = $(this);
        if ($el.hasClass('select2-hidden-accessible')) {
            return;
        }
        if ($el.prop('required')) {
            $el.attr('data-required', '1').prop('required', false);
        }
        $el.select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: $el.data('placeholder') || $el.find('option[value=""]').first().text() || 'Select',
            allowClear: String($el.data('allowClear')) === 'true'
        });
    });

    $(document).on('submit', 'form', function (event) {
        var $missing = $(this).find('select.select2[data-required="1"]').filter(function () {
            return !$(this).val();
        });
        if ($missing.length) {
            event.preventDefault();
            Swal.fire({
                icon: 'warning',
                title: 'Missing selection',
                text: 'Choose a value before saving.',
                confirmButtonColor: '#667eea'
            });
        }
    });

    $(document).on('submit', 'form.js-swal-delete', function (event) {
        var form = this;
        if (form.dataset.swalConfirmed === '1') {
            return;
        }
        event.preventDefault();
        Swal.fire({
            title: 'Are you sure?',
            text: form.dataset.swalText || 'This cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, delete it'
        }).then(function (result) {
            if (result.isConfirmed) {
                form.dataset.swalConfirmed = '1';
                form.submit();
            }
        });
    });

    @if(session('success'))
    Swal.fire({ icon: 'success', title: 'Done', text: @json(session('success')), confirmButtonColor: '#667eea' });
    @endif
    @if(session('error'))
    Swal.fire({ icon: 'error', title: 'Something went wrong', text: @json(session('error')), confirmButtonColor: '#d33' });
    @endif
    @if(session('info'))
    Swal.fire({ icon: 'info', title: 'Notice', text: @json(session('info')), confirmButtonColor: '#3085d6' });
    @endif
});
</script>
@yield('scripts')
</body>
</html>
