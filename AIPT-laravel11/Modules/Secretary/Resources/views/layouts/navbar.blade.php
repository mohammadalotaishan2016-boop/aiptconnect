<!-- Navbar -->
<nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
        <li class="nav-item">
            <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
        </li>
        <li class="nav-item d-none d-sm-inline-block">
            <a href="{{ route('secretary.dashboard') }}" class="nav-link">Dashboard</a>
        </li>
        <li class="nav-item d-none d-sm-inline-block">
            <a href="{{ route('secretary.tickets.index') }}" class="nav-link">Tickets</a>
        </li>
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
        <!-- Notifications Dropdown Menu -->
        <li class="nav-item dropdown">
            <a class="nav-link" data-toggle="dropdown" href="#" title="{{ __('Notifications') }}">
                <i class="far fa-bell"></i>
                <span class="badge badge-warning navbar-badge" id="navbar-notification-badge">{{ auth()->user()->unreadNotifications()->count() }}</span>
            </a>
            <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                <span class="dropdown-item dropdown-header">{{ __('Notifications') }}</span>
                <div class="dropdown-divider"></div>
                <a href="{{ route('notifications.index') }}" class="dropdown-item">
                    <i class="fas fa-inbox mr-2"></i> {{ __('View all notifications') }}
                </a>
                <div class="dropdown-divider"></div>
                <a href="{{ route('notifications.index') }}" class="dropdown-item dropdown-footer">{{ __('See all notifications') }}</a>
            </div>
        </li>
        
        <!-- User Account Dropdown Menu -->
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                <i class="fas fa-user-circle"></i>
                {{ Auth::user()->name }}
            </a>
            <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdown">
                <a class="dropdown-item" href="{{ route('secretary.tickets.index', ['created_by' => Auth::id()]) }}">
                    <i class="fas fa-ticket-alt mr-2"></i> My Tickets
                </a>
                <a class="dropdown-item" href="{{ route('secretary.tickets.index', ['assigned_to' => Auth::id()]) }}">
                    <i class="fas fa-tasks mr-2"></i> Assigned to Me
                </a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="{{ route('custom.logout') }}" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                </a>
                <form id="logout-form" action="{{ route('custom.logout') }}" method="POST" class="d-none">
                    @csrf
                </form>
            </div>
        </li>
    </ul>
    <a href="{{ route('hr.dashboard') }}" 
   class="sidebar-link d-none d-lg-inline-flex flex items-center px-6 py-3 m-3 text-gray-100 {{ Route::currentRouteNamed('hr.dashboard') ? 'active' : '' }}">
    <i class="fa fa-users w-6 h-6"></i>
    <span class="mx-3">HR Dashboard</span>
</a>
</nav>














