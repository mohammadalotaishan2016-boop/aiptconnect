<aside class="cp-sidebar" id="cpSidebar" aria-label="{{ __('clientportal::portal.portal') }}">
    <div class="cp-sidebar-head d-lg-none">
        <span class="cp-logo">AIP&amp;T</span>
        <button type="button" class="btn btn-link cp-sidebar-close" id="cpSidebarClose" aria-label="{{ __('clientportal::portal.open_menu') }}">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
    </div>
    <nav class="nav flex-column" aria-label="{{ __('clientportal::portal.portal') }}">
        <a class="nav-link {{ request()->routeIs('client.dashboard') ? 'active' : '' }}" href="{{ route('client.dashboard') }}">
            <i class="fas fa-house" aria-hidden="true"></i>
            <span>{{ __('clientportal::portal.dashboard') }}</span>
        </a>

        @if(auth('client')->user()->hasAccessTo('trademark'))
            <a class="nav-link {{ request()->routeIs('client.trademarks.*') ? 'active' : '' }}" href="{{ route('client.trademarks.index') }}">
                <i class="fas fa-trademark" aria-hidden="true"></i>
                <span>{{ __('clientportal::portal.trademarks') }}</span>
                <span class="cp-side-count">{{ auth('client')->user()->total_trademarks }}</span>
            </a>
        @endif

        @if(auth('client')->user()->hasAccessTo('patent'))
            <a class="nav-link {{ request()->routeIs('client.patents.*') ? 'active' : '' }}" href="{{ route('client.patents.index') }}">
                <i class="fas fa-lightbulb" aria-hidden="true"></i>
                <span>{{ __('clientportal::portal.patents') }}</span>
                <span class="cp-side-count">{{ auth('client')->user()->total_patents }}</span>
            </a>
        @endif

        @if(auth('client')->user()->hasAccessTo('litigation'))
            <a class="nav-link {{ request()->routeIs('client.cases.*') ? 'active' : '' }}" href="{{ route('client.cases.index') }}">
                <i class="fas fa-gavel" aria-hidden="true"></i>
                <span>{{ __('clientportal::portal.cases') }}</span>
                <span class="cp-side-count">{{ auth('client')->user()->total_cases }}</span>
            </a>
        @endif

        @if(auth('client')->user()->hasAccessTo('accounting'))
            <a class="nav-link {{ request()->routeIs('client.accounting.statements.*') ? 'active' : '' }}" href="{{ route('client.accounting.statements.index') }}">
                <i class="fas fa-file-invoice-dollar" aria-hidden="true"></i>
                <span>{{ __('clientportal::portal.statements') }}</span>
            </a>
        @endif

        <a class="nav-link {{ request()->routeIs('client.poa.*') ? 'active' : '' }}" href="{{ route('client.poa.create') }}">
            <i class="fas fa-file-signature" aria-hidden="true"></i>
            <span>{{ __('clientportal::portal.poa') }}</span>
        </a>

        <a class="nav-link {{ request()->routeIs('client.notes.*') ? 'active' : '' }}" href="{{ route('client.notes.index') }}">
            <i class="fas fa-sticky-note" aria-hidden="true"></i>
            <span>{{ __('clientportal::portal.notes') }}</span>
            @if(auth('client')->user()->unresolved_notes_count > 0)
                <span class="cp-side-count cp-side-count-alert">{{ auth('client')->user()->unresolved_notes_count }}</span>
            @endif
        </a>

        <a class="nav-link {{ request()->routeIs('client.updates.*') ? 'active' : '' }}" href="{{ route('client.updates.index') }}">
            <i class="fas fa-bullhorn" aria-hidden="true"></i>
            <span>{{ __('clientportal::portal.updates') }}</span>
            @if(!empty($pendingClientUpdate ?? null))
                <span class="cp-side-count cp-side-count-alert">1</span>
            @endif
        </a>

        <a class="nav-link {{ request()->routeIs('client.profile') ? 'active' : '' }}" href="{{ route('client.profile') }}">
            <i class="fas fa-user" aria-hidden="true"></i>
            <span>{{ __('clientportal::portal.profile') }}</span>
        </a>

        <a class="nav-link {{ request()->routeIs('client.guide') ? 'active' : '' }}" href="{{ route('client.guide') }}">
            <i class="fas fa-book-open" aria-hidden="true"></i>
            <span>{{ __('clientportal::guide.menu') }}</span>
        </a>
    </nav>
</aside>
<div class="cp-sidebar-backdrop" id="cpSidebarBackdrop" hidden></div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var sidebar = document.getElementById('cpSidebar');
    var backdrop = document.getElementById('cpSidebarBackdrop');
    var openBtn = document.getElementById('cpSidebarOpen');
    var closeBtn = document.getElementById('cpSidebarClose');
    if (!sidebar || !backdrop) return;

    function setOpen(open) {
        sidebar.classList.toggle('is-open', open);
        backdrop.hidden = !open;
        if (openBtn) openBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (openBtn) openBtn.addEventListener('click', function () { setOpen(true); });
    if (closeBtn) closeBtn.addEventListener('click', function () { setOpen(false); });
    backdrop.addEventListener('click', function () { setOpen(false); });
});
</script>
