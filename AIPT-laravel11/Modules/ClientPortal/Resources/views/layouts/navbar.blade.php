<nav class="navbar navbar-expand-lg cp-header sticky-top" role="navigation" aria-label="Main navigation">
    <div class="container-xl">
        <a class="navbar-brand cp-logo" href="{{ auth('client')->check() ? route('client.dashboard') : route('client.login') }}" aria-label="AIP&T Client Portal home">
            AIP&amp;T
            <span class="cp-logo-sub">{{ __('clientportal::portal.client_portal') }}</span>
        </a>

        @auth('client')
            <button type="button" class="cp-sidebar-open d-lg-none" id="cpSidebarOpen" aria-controls="cpSidebar" aria-expanded="false" aria-label="{{ __('clientportal::portal.open_menu') }}">
                <i class="fas fa-bars" aria-hidden="true"></i>
            </button>
        @else
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="{{ __('clientportal::portal.open_menu') }}">
                <span class="navbar-toggler-icon"></span>
            </button>
        @endauth

        <div class="collapse navbar-collapse" id="navbarNav">
            @auth('client')
                <ul class="navbar-nav align-items-lg-center gap-1 ms-auto">
                    <li class="nav-item px-lg-2 py-2 py-lg-0">
                        @include('clientportal::components.language-switcher')
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link cp-tool position-relative" href="javascript:void(0)" role="button" id="notificationDropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="{{ __('clientportal::portal.notifications') }}">
                            <i class="fas fa-bell" aria-hidden="true"></i>
                            @if(auth('client')->user()->unread_notifications_count > 0)
                                <span class="notification-badge" aria-hidden="true">
                                    {{ auth('client')->user()->unread_notifications_count }}
                                </span>
                            @endif
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationDropdown" style="width: 320px; max-width: 95vw;">
                            <li class="px-3 py-2 border-bottom">
                                <strong>{{ __('clientportal::portal.notifications') }}</strong>
                            </li>
                            @php $notifications = auth('client')->user()->unreadNotifications()->take(5)->get(); @endphp
                            @forelse($notifications as $notification)
                                <li>
                                    <a class="dropdown-item py-3 text-decoration-none" href="{{ $notification->action_url ?? '#' }}">
                                        <div class="d-flex gap-3">
                                            <div class="flex-shrink-0 mt-1">
                                                <i class="fas fa-{{ $notification->type == 'deadline' ? 'clock' : 'info-circle' }}" aria-hidden="true"></i>
                                            </div>
                                            <div class="flex-grow-1 min-w-0">
                                                <div class="fw-semibold">{{ $notification->title }}</div>
                                                <div class="small text-muted text-break">{{ $notification->message }}</div>
                                                <div class="small text-muted mt-1">{{ $notification->created_at->diffForHumans() }}</div>
                                            </div>
                                        </div>
                                    </a>
                                </li>
                            @empty
                                <li class="text-center py-4 text-muted">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block" aria-hidden="true"></i>
                                    <span>{{ __('clientportal::portal.no_notifications') }}</span>
                                </li>
                            @endforelse
                        </ul>
                    </li>

                    <li class="nav-item dropdown">
                        <a class="nav-link cp-tool dropdown-toggle d-flex align-items-center" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" id="userMenuLabel">
                            @if(auth('client')->user()->company_logo)
                                <img src="{{ Storage::url(auth('client')->user()->company_logo) }}" alt="" class="me-2" width="28" height="28">
                            @endif
                            <span>{{ auth('client')->user()->company_name ?? auth('client')->user()->username }}</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenuLabel">
                            <li>
                                <a class="dropdown-item" href="{{ route('client.profile') }}">
                                    <i class="fas fa-user me-2" aria-hidden="true"></i>{{ __('clientportal::portal.profile') }}
                                </a>
                            </li>
                            <li>
                                <a class="dropdown-item" href="{{ route('client.guide') }}">
                                    <i class="fas fa-book-open me-2" aria-hidden="true"></i>{{ __('clientportal::guide.read_guide') }}
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="{{ route('client.logout') }}" method="POST" class="mb-0">
                                    @csrf
                                    <button type="submit" class="dropdown-item border-0 bg-transparent w-100 text-start">
                                        <i class="fas fa-sign-out-alt me-2" aria-hidden="true"></i>{{ __('clientportal::portal.logout') }}
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            @else
                <ul class="navbar-nav cp-nav ms-lg-auto align-items-lg-center">
                    <li class="nav-item px-lg-2 py-2 py-lg-0">
                        @include('clientportal::components.language-switcher')
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('client.guide') ? 'active' : '' }}" href="{{ route('client.guide') }}">{{ __('clientportal::guide.menu') }}</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('client.login') ? 'active' : '' }}" href="{{ route('client.login') }}">{{ __('clientportal::portal.login') }}</a>
                    </li>
                </ul>
            @endauth
        </div>
    </div>
</nav>
