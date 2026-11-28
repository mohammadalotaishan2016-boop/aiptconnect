


<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>

<!-- Navbar -->
  <nav class="main-header navbar navbar-expand navbar-white navbar-light">
    <!-- Left navbar links -->
    <ul class="navbar-nav">
      <li class="nav-item">
        <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="{{route('home')}}" class="nav-link">Home</a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="{{ route('system-updates.index') }}" class="nav-link">
          What's New
          @if(!empty($pendingSystemUpdate))
            <span class="badge badge-danger navbar-badge" style="position: relative; top: -2px; right: auto; margin-left: 2px;">1</span>
          @endif
        </a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="{{route('clear')}}" class="nav-link">Refresh</a>
      </li>
      <li class="nav-item d-none d-sm-inline-block">
        <a href="#" class="nav-link">Contact</a>
      </li>

      
    </ul>

    <!-- Right navbar links -->
    <ul class="navbar-nav ml-auto">
      <!-- Navbar Search -->
      <li class="nav-item">
        <a class="nav-link" data-widget="navbar-search" href="#" role="button">
          <i class="fas fa-search"></i>
        </a>
        <div class="navbar-search-block">
          <form class="form-inline">
            <div class="input-group input-group-sm">
              <input class="form-control form-control-navbar" type="search" placeholder="Search" aria-label="Search">
              <div class="input-group-append">
                <button class="btn btn-navbar" type="submit">
                  <i class="fas fa-search"></i>
                </button>
                <button class="btn btn-navbar" type="button" data-widget="navbar-search">
                  <i class="fas fa-times"></i>
                </button>
              </div>
            </div>
          </form>
        </div>
      </li>

      <!-- Messages Dropdown Menu -->
      <?php 
    
//$notifications= DB::select("SELECT COUNT(is_read) AS unread FROM messages where messages.type='active' and messages.roll_name = '".auth()->user()->seniority."' ; ");
 // @foreach($notifications as $key) {{ $key->unread }}   @endforeach 
   ?>
      <!-- Notifications Dropdown Menu    -->
   
      @php
        // Single cheap COUNT(*) per page render for the bell badge — cached briefly to
        // de-duplicate per-request reads when the partial appears on every authenticated page.
        $navUnreadCount = 0;
        if (auth()->check()) {
            $navUnreadCount = (int) \Illuminate\Support\Facades\Cache::remember(
                'nav.unread_count.'.auth()->id(),
                5,
                fn () => auth()->user()->unreadNotifications()->count()
            );
        }
      @endphp
      <li class="nav-item dropdown">
        <a class="nav-link" data-toggle="dropdown" href="#" id="navbar-notification-dropdown" aria-label="{{ __('Notifications') }}">
          <i class="far fa-bell"></i>
          <span class="badge badge-warning navbar-badge" id="navbar-notification-badge">{{ $navUnreadCount }}</span>
        </a>
        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
          <span class="dropdown-item dropdown-header">{{ $navUnreadCount }} Unread Notifications</span>
          <div class="dropdown-divider"></div>
          <a href="{{ route('notifications.index') }}" class="dropdown-item dropdown-footer">See All Notifications</a>
        </div>
      </li>
    
      
      
      <li class="nav-item dropdown">
          <a id="navbarDropdown" class="nav-link dropdown-toggle" href="#" role="button"
              data-toggle="dropdown" aria-haspopup="true" aria-expanded="false" v-pre>
              @if(auth()->check() == true)
              {{ Auth::user()->username }}
              @endif
          </a>

          <div class="dropdown-menu dropdown-menu-right" aria-labelledby="navbarDropdown">
              <a class="dropdown-item" href="{{ route('custom.logout') }}" onclick="event.preventDefault();
                                    document.getElementById('logout-form').submit();">
                  {{ __('Logout') }}
              </a>

              <form id="logout-form" action="{{ route('custom.logout') }}" method="POST" class="d-none">
                  @csrf
              </form>
          </div>
      </li>

    </ul>
@if(Route::has('hr.dashboard'))
<a href="{{ route('hr.dashboard') }}"
   class="sidebar-link flex items-center px-6 py-3 m-3 rounded-lg transition
          text-gray-100 hover:bg-gray-700
          {{ request()->routeIs('hr.dashboard') ? 'bg-gray-800 font-semibold' : '' }}">
    
    <i class="fa fa-users w-6 h-6"></i>
    <span class="mx-3">HR</span>
</a>
@endif

  </nav>
  <!-- /.navbar -->



    