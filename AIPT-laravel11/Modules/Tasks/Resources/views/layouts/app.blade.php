<!DOCTYPE html>
<html lang="en" data-bs-theme="{{ session('tasks.theme', 'light') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Tasks') · {{ config('app.name') }}</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap">

    <style>
        :root {
            --tk-sidebar-w: 264px;
            --tk-bg: #f7f8fb;
            --tk-card: #ffffff;
            --tk-text: #1f2937;
            --tk-muted: #6b7280;
            --tk-accent: #6366f1;
            --tk-accent-2: #8b5cf6;
            --tk-border: #e5e7eb;
            --tk-shadow: 0 1px 3px rgba(0,0,0,.04), 0 1px 2px rgba(0,0,0,.06);
            --tk-shadow-lg: 0 10px 25px -5px rgba(0,0,0,.08), 0 8px 10px -6px rgba(0,0,0,.05);
        }
        [data-bs-theme="dark"] {
            --tk-bg: #0f172a;
            --tk-card: #1e293b;
            --tk-text: #e2e8f0;
            --tk-muted: #94a3b8;
            --tk-border: #334155;
            --tk-shadow: 0 1px 3px rgba(0,0,0,.4);
            --tk-shadow-lg: 0 10px 25px -5px rgba(0,0,0,.5);
        }
        html, body { height: 100%; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--tk-bg);
            color: var(--tk-text);
            margin: 0;
            font-size: 14px;
        }
        a { color: var(--tk-accent); text-decoration: none; }
        a:hover { color: var(--tk-accent-2); }

        .tk-shell { display: grid; grid-template-columns: var(--tk-sidebar-w) 1fr; min-height: 100vh; }

        .tk-sidebar {
            background: linear-gradient(180deg, #111827 0%, #0b1220 100%);
            color: #cbd5e1;
            padding: 16px 12px;
            position: sticky; top: 0; height: 100vh; overflow-y: auto;
        }
        [data-bs-theme="dark"] .tk-sidebar { background: linear-gradient(180deg, #020617 0%, #0f172a 100%); }
        .tk-sidebar .tk-brand { display: flex; align-items: center; gap: 10px; padding: 8px 10px; margin-bottom: 18px; }
        .tk-sidebar .tk-brand-mark { width: 32px; height: 32px; border-radius: 8px; background: linear-gradient(135deg, var(--tk-accent), var(--tk-accent-2)); display: grid; place-items: center; color: #fff; font-weight: 700; }
        .tk-sidebar .tk-brand-text { font-weight: 600; color: #fff; letter-spacing: .2px; }
        .tk-sidebar h6 { color: #94a3b8; text-transform: uppercase; font-size: 11px; letter-spacing: 1px; padding: 14px 12px 6px; margin: 0; }
        .tk-sidebar .nav-link { color: #cbd5e1; padding: 8px 12px; border-radius: 8px; display: flex; align-items: center; gap: 10px; font-size: 13.5px; }
        .tk-sidebar .nav-link:hover { background: rgba(255,255,255,.06); color: #fff; }
        .tk-sidebar .nav-link.active { background: linear-gradient(90deg, rgba(99,102,241,.3), rgba(139,92,246,.15)); color: #fff; }
        .tk-sidebar .nav-link .badge { margin-left: auto; }
        .tk-sidebar .tk-ws-dot { width: 8px; height: 8px; border-radius: 50%; flex: 0 0 auto; }

        .tk-main { display: flex; flex-direction: column; min-width: 0; }

        .tk-topbar {
            display: flex; align-items: center; gap: 12px; padding: 10px 18px;
            background: var(--tk-card); border-bottom: 1px solid var(--tk-border);
            position: sticky; top: 0; z-index: 100;
        }
        .tk-topbar .tk-search { flex: 1; max-width: 520px; position: relative; }
        .tk-topbar .tk-search input { width: 100%; padding: 8px 12px 8px 36px; border-radius: 10px; border: 1px solid var(--tk-border); background: var(--tk-bg); color: var(--tk-text); }
        .tk-topbar .tk-search i { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); color: var(--tk-muted); }
        .tk-topbar .tk-icon-btn { width: 36px; height: 36px; border-radius: 10px; display: grid; place-items: center; background: var(--tk-bg); color: var(--tk-text); border: 1px solid var(--tk-border); position: relative; }
        .tk-topbar .tk-icon-btn:hover { background: var(--tk-card); }
        .tk-topbar .tk-icon-btn .tk-dot { position: absolute; top: 8px; right: 8px; width: 8px; height: 8px; border-radius: 50%; background: #ef4444; }
        .tk-topbar .tk-avatar { width: 32px; height: 32px; border-radius: 50%; background: var(--tk-accent); color: #fff; display: grid; place-items: center; font-weight: 600; font-size: 13px; }

        .tk-content { padding: 22px 28px; min-width: 0; }

        .tk-card { background: var(--tk-card); border: 1px solid var(--tk-border); border-radius: 14px; box-shadow: var(--tk-shadow); }
        .tk-card-padded { padding: 18px; }
        .tk-card.elev { box-shadow: var(--tk-shadow-lg); }

        .btn-tk { background: linear-gradient(135deg, var(--tk-accent), var(--tk-accent-2)); color: #fff; border: 0; border-radius: 10px; padding: 8px 14px; font-weight: 500; transition: transform .1s; }
        .btn-tk:hover { transform: translateY(-1px); color: #fff; box-shadow: 0 8px 20px -8px var(--tk-accent); }
        .btn-tk-ghost { background: transparent; color: var(--tk-text); border: 1px solid var(--tk-border); border-radius: 10px; padding: 8px 14px; }
        .btn-tk-ghost:hover { background: var(--tk-bg); color: var(--tk-text); }

        .tk-pri-low      { color: #6b7280; }
        .tk-pri-normal   { color: #2563eb; }
        .tk-pri-high     { color: #f59e0b; }
        .tk-pri-urgent   { color: #ef4444; }
        .tk-pri-critical { color: #7f1d1d; }

        .tk-chip { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; background: var(--tk-bg); border: 1px solid var(--tk-border); font-size: 12px; color: var(--tk-text); }
        .tk-chip.tk-chip-solid { color: #fff; border: 0; }
        .tk-mention { background: rgba(99, 102, 241, .15); color: var(--tk-accent); padding: 0 4px; border-radius: 4px; font-weight: 600; }
        .comment-body { white-space: pre-wrap; word-break: break-word; }

        .tk-kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; }
        .tk-kpi-card { padding: 16px; border-radius: 14px; background: var(--tk-card); border: 1px solid var(--tk-border); }
        .tk-kpi-card .label { color: var(--tk-muted); font-size: 12px; text-transform: uppercase; letter-spacing: .5px; }
        .tk-kpi-card .value { font-size: 28px; font-weight: 700; margin-top: 6px; }
        .tk-kpi-card .delta { font-size: 12px; color: var(--tk-muted); }

        .tk-board { display: flex; gap: 12px; overflow-x: auto; padding-bottom: 16px; }
        .tk-board-col { width: 300px; flex: 0 0 300px; background: var(--tk-bg); border-radius: 12px; border: 1px solid var(--tk-border); display: flex; flex-direction: column; max-height: calc(100vh - 200px); }
        .tk-board-col .tk-col-header { display: flex; align-items: center; gap: 8px; padding: 12px 14px; border-bottom: 1px solid var(--tk-border); position: sticky; top: 0; background: var(--tk-bg); border-radius: 12px 12px 0 0; }
        .tk-board-col .tk-col-name { font-weight: 600; flex: 1; }
        .tk-board-col .tk-col-count { font-size: 12px; color: var(--tk-muted); background: var(--tk-card); padding: 2px 8px; border-radius: 999px; }
        .tk-board-col .tk-col-color { width: 8px; height: 8px; border-radius: 50%; }
        .tk-board-col .tk-col-body { padding: 10px; overflow-y: auto; flex: 1; min-height: 50px; }

        .tk-task-card { background: var(--tk-card); border: 1px solid var(--tk-border); border-radius: 10px; padding: 10px 12px; margin-bottom: 8px; box-shadow: var(--tk-shadow); cursor: grab; transition: box-shadow .15s, transform .1s; }
        .tk-task-card:hover { box-shadow: var(--tk-shadow-lg); transform: translateY(-1px); }
        .tk-task-card.sortable-ghost { opacity: .35; }
        .tk-task-card.sortable-chosen { cursor: grabbing; }
        .tk-task-card .tk-tc-ref { font-size: 11px; color: var(--tk-muted); font-weight: 600; }
        .tk-task-card .tk-tc-title { font-weight: 500; margin: 4px 0; line-height: 1.35; word-break: break-word; }
        .tk-task-card .tk-tc-meta { display: flex; gap: 6px; align-items: center; flex-wrap: wrap; margin-top: 6px; font-size: 11px; color: var(--tk-muted); }
        .tk-task-card .tk-tc-due.tk-overdue { color: #ef4444; font-weight: 500; }

        .tk-modal-card { background: var(--tk-card); border-radius: 16px; }

        .tk-tabs { display: flex; gap: 6px; border-bottom: 1px solid var(--tk-border); margin-bottom: 18px; flex-wrap: wrap; }
        .tk-tabs .tk-tab { padding: 10px 14px; cursor: pointer; border-bottom: 2px solid transparent; color: var(--tk-muted); font-size: 14px; font-weight: 500; }
        .tk-tabs .tk-tab.active { color: var(--tk-text); border-bottom-color: var(--tk-accent); }

        .tk-history-item { display: flex; gap: 12px; padding: 10px 0; border-bottom: 1px dashed var(--tk-border); }
        .tk-history-item:last-child { border-bottom: 0; }
        .tk-history-icon { width: 32px; height: 32px; border-radius: 50%; background: var(--tk-bg); display: grid; place-items: center; color: var(--tk-accent); flex: 0 0 auto; }

        .tk-chat-shell { display: grid; grid-template-columns: 280px 1fr; gap: 0; height: calc(100vh - 64px - 44px); border: 1px solid var(--tk-border); border-radius: 14px; overflow: hidden; background: var(--tk-card); }
        .tk-chat-list { border-right: 1px solid var(--tk-border); overflow-y: auto; }
        .tk-chat-list .tk-thread { padding: 12px 14px; border-bottom: 1px solid var(--tk-border); cursor: pointer; }
        .tk-chat-list .tk-thread:hover { background: var(--tk-bg); }
        .tk-chat-list .tk-thread.active { background: var(--tk-bg); border-left: 3px solid var(--tk-accent); }
        .tk-chat-thread { display: flex; flex-direction: column; min-height: 0; }
        .tk-chat-messages { flex: 1; overflow-y: auto; padding: 18px; display: flex; flex-direction: column; gap: 10px; }
        .tk-chat-msg { display: flex; gap: 10px; max-width: 70%; }
        .tk-chat-msg.mine { margin-left: auto; flex-direction: row-reverse; }
        .tk-chat-msg .bubble { padding: 10px 14px; border-radius: 14px; background: var(--tk-bg); border: 1px solid var(--tk-border); }
        .tk-chat-msg.mine .bubble { background: var(--tk-accent); color: #fff; border-color: transparent; }
        .tk-chat-composer { border-top: 1px solid var(--tk-border); padding: 12px 14px; }

        @media (max-width: 920px) {
            .tk-shell { grid-template-columns: 1fr; }
            .tk-sidebar { position: relative; height: auto; }
            .tk-chat-shell { grid-template-columns: 1fr; height: auto; }
            .tk-chat-list { border-right: 0; border-bottom: 1px solid var(--tk-border); max-height: 200px; }
        }

        .priority-low { background: rgba(107,114,128,.15) !important; }
        .priority-normal { background: rgba(37,99,235,.15) !important; }
        .priority-high { background: rgba(245,158,11,.2) !important; }
        .priority-urgent { background: rgba(239,68,68,.25) !important; }
        .priority-critical { background: rgba(127,29,29,.3) !important; }

        .tk-flash { padding: 12px 16px; border-radius: 10px; margin-bottom: 16px; }
        .tk-flash.success { background: rgba(34,197,94,.1); border: 1px solid rgba(34,197,94,.3); color: #15803d; }
        .tk-flash.error { background: rgba(239,68,68,.1); border: 1px solid rgba(239,68,68,.3); color: #b91c1c; }
    </style>
    @stack('head')
</head>
<body>

<div class="tk-shell">

    <aside class="tk-sidebar">
        <div class="tk-brand">
            <div class="tk-brand-mark">T</div>
            <div class="tk-brand-text">Tasks</div>
        </div>

        <div class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('tasks.dashboard*') ? 'active' : '' }}" href="{{ route('tasks.dashboard') }}">
                <i class="fa-solid fa-chart-line"></i> Dashboard
            </a>
            <a class="nav-link {{ request()->routeIs('tasks.workspaces.index') ? 'active' : '' }}" href="{{ route('tasks.workspaces.index') }}">
                <i class="fa-solid fa-folder-tree"></i> Workspaces
            </a>
            @can('tasks-access')
            <a class="nav-link {{ request()->routeIs('tasks.task-templates.*') ? 'active' : '' }}" href="{{ route('tasks.task-templates.index') }}">
                <i class="fa-solid fa-clipboard-list"></i> Task templates
            </a>
            @endcan
            <a class="nav-link {{ request()->routeIs('tasks.chat.*') ? 'active' : '' }}" href="{{ route('tasks.chat.index') }}">
                <i class="fa-solid fa-comments"></i> Chat
            </a>
            <a class="nav-link {{ request()->routeIs('tasks.notifications.*') ? 'active' : '' }}" href="{{ route('tasks.notifications.index') }}">
                <i class="fa-solid fa-bell"></i> Notifications
                <span id="tasks-unread-badge" class="badge bg-danger" style="display:none;"></span>
            </a>
            <a class="nav-link {{ request()->routeIs('tasks.performance.department-approvers') ? 'active' : '' }}" href="{{ route('tasks.performance.department-approvers') }}">
                <i class="fa-solid fa-chart-simple"></i> Approvers performance
            </a>
            <a class="nav-link {{ request()->routeIs('tasks.performance.employees') ? 'active' : '' }}" href="{{ route('tasks.performance.employees') }}">
                <i class="fa-solid fa-people-group"></i> Employees performance
            </a>
        </div>

        <h6>My Workspaces</h6>
        <div class="nav flex-column">
            @forelse($tasksSidebarWorkspaces ?? [] as $ws)
                <a class="nav-link {{ (isset($workspace) && $workspace->id === $ws->id) ? 'active' : '' }}" href="{{ route('tasks.board', $ws) }}">
                    <span class="tk-ws-dot" style="background: {{ $ws->color }}"></span>
                    <span class="text-truncate">{{ $ws->name }}</span>
                </a>
            @empty
                <div class="text-muted small px-3 py-2">No workspaces yet.</div>
            @endforelse
            <a class="nav-link" href="{{ route('tasks.workspaces.create') }}">
                <i class="fa-solid fa-plus"></i> New workspace
            </a>
        </div>

        @if(isset($workspace))
        <h6>{{ $workspace->name }}</h6>
        <div class="nav flex-column">
            <a class="nav-link {{ request()->routeIs('tasks.board') ? 'active' : '' }}" href="{{ route('tasks.board', $workspace) }}"><i class="fa-solid fa-columns"></i> Board</a>
            <a class="nav-link {{ request()->routeIs('tasks.list') ? 'active' : '' }}" href="{{ route('tasks.list', $workspace) }}"><i class="fa-solid fa-list"></i> List</a>
            <a class="nav-link {{ request()->routeIs('tasks.calendar') ? 'active' : '' }}" href="{{ route('tasks.calendar', $workspace) }}"><i class="fa-regular fa-calendar"></i> Calendar</a>
            <a class="nav-link {{ request()->routeIs('tasks.gantt') ? 'active' : '' }}" href="{{ route('tasks.gantt', $workspace) }}"><i class="fa-solid fa-bars-staggered"></i> Gantt</a>
            <a class="nav-link {{ request()->routeIs('tasks.timeline') ? 'active' : '' }}" href="{{ route('tasks.timeline', $workspace) }}"><i class="fa-solid fa-stream"></i> Timeline</a>
            <a class="nav-link" href="{{ route('tasks.workspaces.edit', $workspace) }}"><i class="fa-solid fa-gear"></i> Settings</a>
        </div>
        @endif

        <div style="margin-top: 24px; padding: 12px; border-top: 1px solid rgba(255,255,255,.05);">
            <a href="/" class="nav-link"><i class="fa-solid fa-arrow-left"></i> Back to AIPT</a>
        </div>
    </aside>

    <main class="tk-main">
        <div class="tk-topbar">
            @hasSection('topbar')
                @yield('topbar')
            @else
                <div class="tk-search">
                    <i class="fa-solid fa-search"></i>
                    <input type="search" placeholder="Search tasks, workspaces…" id="tk-global-search">
                </div>
            @endif

            <div class="ms-auto d-flex gap-2 align-items-center">
                @if(isset($workspace))
                    <a href="{{ route('tasks.create', $workspace) }}" class="btn-tk"><i class="fa-solid fa-plus me-1"></i> New task</a>
                @endif
                <a class="tk-icon-btn" href="{{ route('tasks.notifications.index') }}" title="Notifications">
                    <i class="fa-regular fa-bell"></i>
                    <span id="tasks-unread-dot" class="tk-dot" style="display:none;"></span>
                </a>
                <a class="tk-icon-btn" href="{{ route('tasks.notifications.prefs') }}" title="Notification preferences"><i class="fa-solid fa-sliders"></i></a>
                <div class="tk-avatar" title="{{ auth()->user()?->name }}">{{ strtoupper(mb_substr(auth()->user()?->name ?? '?', 0, 1)) }}</div>
            </div>
        </div>

        <div class="tk-content">
            @if(session('success'))
                <div class="tk-flash success"><i class="fa-solid fa-check-circle me-2"></i>{{ session('success') }}</div>
            @endif
            @if($errors && $errors->any())
                <div class="tk-flash error"><i class="fa-solid fa-triangle-exclamation me-2"></i>
                    <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                </div>
            @endif

            @yield('content')
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    window.AIPT_TASKS = {
        csrf: '{{ csrf_token() }}',
        userId: {{ (int) (auth()->id() ?? 0) }},
        userName: @json(auth()->user()?->name ?? ''),
        beamsInstanceId: @json(config('services.pusher_beams.instance_id')),
        beamsEnabled: {{ config('tasks.beams.enabled', true) ? 'true' : 'false' }},
        routes: {
            unreadCount: '{{ route('tasks.notifications.unread-count') }}',
        }
    };
</script>

<script>
    (function () {
        const badge = document.getElementById('tasks-unread-badge');
        const dot = document.getElementById('tasks-unread-dot');
        if (!badge || !dot) return;
        if (!window.AIPT_TASKS?.routes?.unreadCount) return;

        const toast = (count) => {
            if (typeof Swal === 'undefined') return;
            const label = count === 1 ? 'notification' : 'notifications';
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'info',
                title: `You have ${count} unread ${label}`,
                showConfirmButton: false,
                timer: 2500,
                timerProgressBar: true,
            });
        };

        let last = null;
        async function tick() {
            try {
                const r = await fetch(window.AIPT_TASKS.routes.unreadCount, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (!r.ok) return;
                const data = await r.json();
                const count = Math.max(0, parseInt(data?.count ?? 0, 10) || 0);

                if (count > 0) {
                    badge.textContent = String(count);
                    badge.style.display = '';
                    dot.style.display = '';
                } else {
                    badge.textContent = '';
                    badge.style.display = 'none';
                    dot.style.display = 'none';
                }

                if (last !== null && count > last) {
                    toast(count);
                }
                last = count;
            } catch (e) {}
        }

        tick();
        setInterval(tick, 15000);
    })();
</script>

{{-- Pusher Beams Web SDK + auto-subscribe to user.{id} --}}
@if(config('tasks.beams.enabled', true) && config('services.pusher_beams.instance_id'))
<script src="https://js.pusher.com/beams/2.1.0/push-notifications-cdn.js"></script>
<script>
    (async function initBeams() {
        try {
            if (!('serviceWorker' in navigator)) return;
            const beams = new PusherPushNotifications.Client({ instanceId: window.AIPT_TASKS.beamsInstanceId });
            await beams.start();
            await beams.addDeviceInterest('user.' + window.AIPT_TASKS.userId);
        } catch (e) { console.warn('Beams init failed', e); }
    })();
</script>
@endif

@stack('scripts')
</body>
</html>
