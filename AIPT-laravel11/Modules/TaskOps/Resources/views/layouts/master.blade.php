<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'TaskOps') — {{ config('app.name') }}</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=DM+Sans:400,500,600,700&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link rel="stylesheet" href="{{ URL::asset('plugins/select2/css/select2.min.css') }}">
    <link rel="stylesheet" href="{{ URL::asset('plugins/select2-bootstrap4-theme/select2-bootstrap4.min.css') }}">
    <style>
        :root {
            --ops-bg: #0f1419;
            --ops-surface: #1a2332;
            --ops-accent: #3ee0c8;
            --ops-accent-dim: #2a9d8f;
            --ops-warn: #f4a261;
            --ops-danger: #e76f51;
            --ops-text: #e8eef4;
            --ops-muted: #8b9cb3;
        }
        body.taskops-skin { font-family: 'DM Sans', 'Source Sans Pro', sans-serif; background: linear-gradient(160deg, #0f1419 0%, #1a2332 50%, #152028 100%); min-height: 100vh; color: var(--ops-text); }
        .taskops-topbar { background: rgba(26, 35, 50, 0.98) !important; border-bottom: 1px solid rgba(62, 224, 200, 0.15); min-height: 3.5rem; }
        .taskops-topbar .nav-link { color: var(--ops-text) !important; }
        .taskops-topbar .nav-link[data-widget="pushmenu"] { font-size: 1.1rem; padding-left: 0.75rem; }
        .taskops-sidebar.main-sidebar { background: var(--ops-surface) !important; border-right: 1px solid rgba(255,255,255,0.06); }
        .taskops-sidebar .brand-link { border-bottom: 1px solid rgba(255,255,255,0.06); color: var(--ops-accent) !important; font-weight: 700; letter-spacing: 0.04em; }
        .taskops-sidebar .brand-link:hover { color: #b8f5e8 !important; }
        .taskops-sidebar .sidebar { padding-bottom: 1rem; }
        .taskops-sidebar .nav-sidebar .nav-link { color: rgba(232, 238, 244, 0.92); border-radius: 8px; margin: 2px 0.5rem; }
        .taskops-sidebar .nav-sidebar .nav-link:hover { background: rgba(62, 224, 200, 0.08); color: var(--ops-text); }
        .taskops-sidebar .nav-sidebar .nav-link.active { background: rgba(62, 224, 200, 0.18); color: var(--ops-accent) !important; }
        .taskops-sidebar .nav-sidebar .nav-icon { color: var(--ops-muted); }
        .taskops-sidebar .nav-sidebar .nav-link.active .nav-icon { color: var(--ops-accent); }
        .taskops-sidebar .nav-sidebar .badge { font-size: 0.65rem; font-weight: 700; }
        .taskops-card { background: var(--ops-surface); border: 1px solid rgba(255,255,255,0.06); border-radius: 14px; box-shadow: 0 8px 32px rgba(0,0,0,0.25); }
        .taskops-card .card-header { border-bottom: 1px solid rgba(255,255,255,0.06); background: transparent; color: var(--ops-text); }
        .taskops-pill { border-radius: 999px; padding: 0.2rem 0.75rem; font-size: 0.75rem; font-weight: 600; }
        .ops-priority-urgent { background: rgba(231, 111, 81, 0.25); color: #ffb4a2; }
        .ops-priority-high { background: rgba(244, 162, 97, 0.25); color: #ffd6a5; }
        .ops-priority-medium { background: rgba(62, 224, 200, 0.15); color: var(--ops-accent); }
        .ops-priority-low { background: rgba(139, 156, 179, 0.2); color: var(--ops-muted); }
        .ops-status-triage { color: #a8b8d0; }
        .ops-status-in_progress { color: var(--ops-accent); }
        .ops-status-blocked { color: var(--ops-danger); }
        .ops-status-review { color: var(--ops-warn); }
        .ops-status-done { color: #8ce99a; }
        .ops-status-cancelled { color: var(--ops-muted); }
        .kanban-column { min-height: 280px; background: rgba(0,0,0,0.15); border-radius: 12px; padding: 0.75rem; }
        .kanban-card { cursor: grab; border-left: 3px solid var(--ops-accent); }
        .kanban-card:active { cursor: grabbing; }
        .text-ops-muted { color: var(--ops-muted) !important; }
        a.text-ops-accent { color: var(--ops-accent) !important; }
        .ops-domain-pill { background: rgba(139, 156, 179, 0.2); color: #c5d0e0; font-size: 0.7rem; }
        .main-footer.taskops-footer { background: transparent; border: 0; color: var(--ops-muted); font-size: 0.8rem; }
        /* Subtle seasonal tint on top bar (optional delight) */
        body.taskops-skin.taskops-season-3 .taskops-topbar,
        body.taskops-skin.taskops-season-4 .taskops-topbar { border-bottom-color: rgba(244, 162, 97, 0.22); }
        body.taskops-skin.taskops-season-6 .taskops-topbar,
        body.taskops-skin.taskops-season-7 .taskops-topbar { border-bottom-color: rgba(62, 224, 200, 0.22); }
        body.taskops-skin.taskops-season-12 .taskops-topbar { border-bottom-color: rgba(180, 200, 255, 0.2); }
    </style>
    @stack('styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed taskops-skin taskops-season-{{ (int) now()->month }}">
@php
    $dNav = request('domain');
    $taskopsDomainQuery = ($dNav !== null && $dNav !== '' && $dNav !== 'all') ? ['domain' => $dNav] : [];
    $unread = (int) ($taskopsUnreadNotificationCount ?? 0);
    $unreadBadge = $unread > 99 ? '99+' : (string) $unread;
    $taskopsCan = function (string $perm): bool {
        if (!auth()->check()) return false;
        $u = auth()->user();
        return method_exists($u, 'canTransaction') ? $u->canTransaction($perm) : $u->can($perm);
    };
@endphp
<div class="wrapper">
    <nav class="main-header navbar navbar-expand taskops-topbar">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-widget="pushmenu" href="#" role="button" aria-label="Toggle sidebar"><i class="fas fa-bars"></i></a>
            </li>
        </ul>
        <ul class="navbar-nav ml-auto align-items-center">
            @auth
            <li class="nav-item d-none d-sm-inline-block">
                <span class="nav-link text-ops-muted small mb-0 py-1">{{ auth()->user()->name }}</span>
            </li>
            <li class="nav-item d-none d-md-inline-block">
                <span class="nav-link text-ops-muted small mb-0 py-1" title="Open command palette"><kbd class="bg-secondary border-secondary px-1 rounded small">Ctrl</kbd><span class="mx-1">+</span><kbd class="bg-secondary border-secondary px-1 rounded small">K</kbd></span>
            </li>
            @endauth
        </ul>
    </nav>

    <aside class="main-sidebar sidebar-dark-primary elevation-4 taskops-sidebar">
        <a href="{{ route('taskops.hub', $taskopsDomainQuery) }}" class="brand-link">
            <span class="brand-text font-weight-light"><i class="fas fa-bolt me-1"></i> TaskOps</span>
        </a>
        <div class="sidebar">
            <nav class="mt-2">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="navigation" data-accordion="false">
                    @auth
                    <li class="nav-item">
                        <a href="{{ route('taskops.hub', $taskopsDomainQuery) }}" class="nav-link {{ request()->routeIs('taskops.hub') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-home"></i>
                            <p>Hub</p>
                        </a>
                    </li>
                    @can('taskops-dashboard-view')
                    <li class="nav-item">
                        <a href="{{ route('taskops.my-insights', $taskopsDomainQuery) }}" class="nav-link {{ request()->routeIs('taskops.my-insights') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-chart-line"></i>
                            <p>My insights</p>
                        </a>
                    </li>
                    @endcan
                    <li class="nav-item">
                        <a href="{{ route('taskops.notifications.index') }}" class="nav-link {{ request()->routeIs('taskops.notifications.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-bell"></i>
                            <p>
                                Alerts
                                @if($unread > 0)
                                    <span class="badge badge-info right" id="taskops-alerts-badge">{{ $unreadBadge }}</span>
                                @endif
                            </p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('taskops.my-work', $taskopsDomainQuery) }}" class="nav-link {{ request()->routeIs('taskops.my-work') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-user-check"></i>
                            <p>My work</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('taskops.kanban', $taskopsDomainQuery) }}" class="nav-link {{ request()->routeIs('taskops.kanban') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-columns"></i>
                            <p>Board</p>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="{{ route('taskops.work-items.index', $taskopsDomainQuery) }}" class="nav-link {{ request()->routeIs('taskops.work-items.*') && !request()->routeIs('taskops.work-items.create') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-list"></i>
                            <p>All tasks</p>
                        </a>
                    </li>
                    @if($taskopsCan('taskops-chat-use'))
                    <li class="nav-item">
                        <a href="{{ route('taskops.chat.index') }}" class="nav-link {{ request()->routeIs('taskops.chat.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-comments"></i>
                            <p>Chat</p>
                        </a>
                    </li>
                    @endif
                    @if($taskopsCan('taskops-responsibility-manage'))
                    <li class="nav-item">
                        <a href="{{ route('taskops.employees.index') }}" class="nav-link {{ request()->routeIs('taskops.employees.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-users"></i>
                            <p>Employees</p>
                        </a>
                    </li>
                    @endif
                    @if(($taskopsCan('taskops-responsibility-manage')) || ($taskopsCan('taskops-responsibility-evaluate') && auth()->check() && auth()->user()->employees()->count() > 0))
                    <li class="nav-item">
                        <a href="{{ route('taskops.team.index') }}" class="nav-link {{ request()->routeIs('taskops.team.*') || request()->routeIs('taskops.responsibilities.weekly*') || request()->routeIs('taskops.responsibilities.history*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-clipboard-check"></i>
                            <p>Team weekly eval</p>
                        </a>
                    </li>
                    @endif
                    @if(auth()->user()->can('taskops-assistant-use') || auth()->user()->can('taskops-work-item-list'))
                    <li class="nav-item">
                        <a href="{{ route('taskops.assistant.index', $taskopsDomainQuery) }}" class="nav-link {{ request()->routeIs('taskops.assistant.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-robot"></i>
                            <p>AI assistant</p>
                        </a>
                    </li>
                    @endif
                    @can('taskops-work-item-create')
                    <li class="nav-item">
                        <a href="{{ route('taskops.work-items.create', $taskopsDomainQuery) }}" class="nav-link {{ request()->routeIs('taskops.work-items.create') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-plus-circle"></i>
                            <p>New task</p>
                        </a>
                    </li>
                    @endcan
                    @can('taskops-reports-view')
                    <li class="nav-item">
                        <a href="{{ route('taskops.reports.index', $taskopsDomainQuery) }}" class="nav-link {{ request()->routeIs('taskops.reports.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-chart-bar"></i>
                            <p>Reports</p>
                        </a>
                    </li>
                    @endcan
                    @if($taskopsCan('taskops-task-template-manage'))
                    <li class="nav-item">
                        <a href="{{ route('taskops.task-templates.index') }}" class="nav-link {{ request()->routeIs('taskops.task-templates.*') ? 'active' : '' }}">
                            <i class="nav-icon fas fa-clipboard-list"></i>
                            <p>Task templates</p>
                        </a>
                    </li>
                    @endif
                    @endauth
                </ul>
            </nav>
        </div>
    </aside>

    <div class="content-wrapper" style="background: transparent;">
        <section class="content pt-4">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success border-0 shadow-sm" style="background: rgba(62,224,200,0.15); color: #b8f5e8;">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif
                @yield('content')
            </div>
        </section>
    </div>
</div>

<div class="modal fade" id="taskopsCmdPalette" tabindex="-1" role="dialog" aria-labelledby="taskopsCmdPaletteTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content taskops-card border-secondary text-light">
            <div class="modal-header border-secondary">
                <h5 class="modal-title" id="taskopsCmdPaletteTitle">TaskOps quick nav</h5>
                <button type="button" class="close text-light" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <form method="get" action="{{ route('taskops.go') }}" class="mb-2" id="taskops-cmd-go-form">
                    @if(request()->filled('domain') && request('domain') !== 'all')
                        <input type="hidden" name="domain" value="{{ request('domain') }}">
                    @endif
                    <label class="small text-ops-muted d-block">Reference or intent</label>
                    <div class="input-group">
                        <input type="text" name="ref" class="form-control bg-dark text-light border-secondary" placeholder="OPS-2026-00001 · assign:me · due:today · domain:hr" autocomplete="off" id="taskops-cmd-ref-input">
                        <div class="input-group-append">
                            <button class="btn btn-outline-light" type="submit">Go</button>
                        </div>
                    </div>
                </form>
                <p class="small text-ops-muted mb-3">Try <code class="text-light">assign:me</code>, <code class="text-light">due:today</code>, <code class="text-light">domain:patents</code>, or a work item reference.</p>
                <div class="mb-4" id="taskops-cmd-recent-wrap">
                    <div class="small text-ops-muted mb-1">Recent &amp; pinned refs</div>
                    <div class="d-flex flex-wrap mb-1" id="taskops-cmd-pinned"></div>
                    <div class="d-flex flex-wrap" id="taskops-cmd-recent"></div>
                </div>
                <div class="small text-ops-muted mb-2">Shortcuts</div>
                <div class="list-group list-group-flush">
                    <a href="{{ route('taskops.hub', $taskopsDomainQuery) }}" class="list-group-item list-group-item-action taskops-card border-secondary text-light">Hub</a>
                    @can('taskops-dashboard-view')
                    <a href="{{ route('taskops.my-insights', $taskopsDomainQuery) }}" class="list-group-item list-group-item-action taskops-card border-secondary text-light">My insights</a>
                    @endcan
                    <a href="{{ route('taskops.my-work', $taskopsDomainQuery) }}" class="list-group-item list-group-item-action taskops-card border-secondary text-light">My work</a>
                    <a href="{{ route('taskops.kanban', $taskopsDomainQuery) }}" class="list-group-item list-group-item-action taskops-card border-secondary text-light">Board</a>
                    <a href="{{ route('taskops.work-items.index', $taskopsDomainQuery) }}" class="list-group-item list-group-item-action taskops-card border-secondary text-light">All tasks</a>
                    @if(auth()->user()->can('taskops-assistant-use') || auth()->user()->can('taskops-work-item-list'))
                    <a href="{{ route('taskops.assistant.index', $taskopsDomainQuery) }}" class="list-group-item list-group-item-action taskops-card border-secondary text-light">AI assistant</a>
                    @endif
                    <a href="{{ route('taskops.notifications.index') }}" class="list-group-item list-group-item-action taskops-card border-secondary text-light">Alerts</a>
                    @can('taskops-reports-view')
                    <a href="{{ route('taskops.reports.index', $taskopsDomainQuery) }}" class="list-group-item list-group-item-action taskops-card border-secondary text-light">Reports</a>
                    @endcan
                    @if($taskopsCan('taskops-task-template-manage'))
                    <a href="{{ route('taskops.task-templates.index') }}" class="list-group-item list-group-item-action taskops-card border-secondary text-light">Task templates</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>
<script src="{{ URL::asset('plugins/select2/js/select2.full.min.js') }}"></script>
@include('layouts.partials.select2-init')
@include('layouts.partials.notification-poll')
<script>
(function() {
    var pal = document.getElementById('taskopsCmdPalette');
    if (!pal || typeof jQuery === 'undefined') return;
    var $ = jQuery;
    var RECENT_KEY = 'taskops_cmd_recent_refs_v1';
    var PINNED_KEY = 'taskops_cmd_pinned_refs_v1';
    function readJson(key, fallback) {
        try { return JSON.parse(localStorage.getItem(key) || '') || fallback; } catch (e) { return fallback; }
    }
    function writeJson(key, val) {
        localStorage.setItem(key, JSON.stringify(val));
    }
    function renderRefChips() {
        var pinEl = document.getElementById('taskops-cmd-pinned');
        var recEl = document.getElementById('taskops-cmd-recent');
        if (!pinEl || !recEl) return;
        var pinned = readJson(PINNED_KEY, []);
        var recent = readJson(RECENT_KEY, []);
        pinEl.innerHTML = '';
        recEl.innerHTML = '';
        pinned.slice(0, 8).forEach(function (ref) {
            var wrap = document.createElement('span');
            wrap.className = 'mr-2 mb-1 d-inline-flex align-items-center';
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-sm btn-outline-light';
            b.textContent = ref;
            b.addEventListener('click', function () {
                document.getElementById('taskops-cmd-ref-input').value = ref;
                document.getElementById('taskops-cmd-go-form').submit();
            });
            var unpin = document.createElement('button');
            unpin.type = 'button';
            unpin.className = 'btn btn-sm btn-link text-ops-muted p-0 ml-1';
            unpin.innerHTML = '&times;';
            unpin.title = 'Unpin';
            unpin.addEventListener('click', function (e) {
                e.preventDefault();
                writeJson(PINNED_KEY, readJson(PINNED_KEY, []).filter(function (x) { return x !== ref; }));
                renderRefChips();
            });
            wrap.appendChild(b);
            wrap.appendChild(unpin);
            pinEl.appendChild(wrap);
        });
        recent.filter(function (r) { return pinned.indexOf(r) === -1; }).slice(0, 8).forEach(function (ref) {
            var wrap = document.createElement('span');
            wrap.className = 'mr-2 mb-1 d-inline-flex align-items-center';
            var b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-sm btn-outline-secondary';
            b.textContent = ref;
            b.addEventListener('click', function () {
                document.getElementById('taskops-cmd-ref-input').value = ref;
                document.getElementById('taskops-cmd-go-form').submit();
            });
            var pinBtn = document.createElement('button');
            pinBtn.type = 'button';
            pinBtn.className = 'btn btn-sm btn-link text-ops-accent p-0 ml-1';
            pinBtn.innerHTML = '<i class="far fa-star"></i>';
            pinBtn.title = 'Pin';
            pinBtn.addEventListener('click', function (e) {
                e.preventDefault();
                var p = readJson(PINNED_KEY, []);
                if (p.indexOf(ref) === -1) {
                    p.unshift(ref);
                    writeJson(PINNED_KEY, p.slice(0, 8));
                }
                renderRefChips();
            });
            wrap.appendChild(b);
            wrap.appendChild(pinBtn);
            recEl.appendChild(wrap);
        });
    }
    function pushRecent(ref) {
        if (!ref || ref.length < 4) return;
        var r = readJson(RECENT_KEY, []);
        r = [ref].concat(r.filter(function (x) { return x !== ref; }));
        writeJson(RECENT_KEY, r.slice(0, 12));
    }
    $('#taskopsCmdPalette').on('shown.bs.modal', function() {
        renderRefChips();
        $('#taskops-cmd-ref-input').trigger('focus');
    });
    var goForm = document.getElementById('taskops-cmd-go-form');
    if (goForm) {
        goForm.addEventListener('submit', function () {
            var v = (document.getElementById('taskops-cmd-ref-input') || {}).value;
            if (v && /^[A-Za-z]{2,}-\d{4}-/.test(v.trim())) pushRecent(v.trim());
        });
    }
    document.addEventListener('keydown', function(e) {
        var t = e.target;
        if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.tagName === 'SELECT' || t.isContentEditable)) {
            return;
        }
        if ((e.ctrlKey || e.metaKey) && (e.key === 'k' || e.key === 'K')) {
            e.preventDefault();
            $('#taskopsCmdPalette').modal('show');
        }
    }, true);
})();
</script>
@stack('scripts')
</body>
</html>
