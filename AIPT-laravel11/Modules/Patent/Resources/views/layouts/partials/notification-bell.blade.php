<li class="nav-item dropdown me-2 patent-notification-bell">
    <a class="btn btn-outline-light btn-sm position-relative dropdown-toggle patent-notification-toggle"
       href="#"
       role="button"
       data-bs-toggle="dropdown"
       aria-expanded="false"
       id="navbar-notification-dropdown"
       aria-label="{{ __('Notifications') }}">
        <i class="fas fa-bell"></i>
        <span id="navbar-notification-badge"
              class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger patent-notification-badge {{ ($navUnreadCount ?? 0) > 0 ? '' : 'd-none' }}">
            {{ ($navUnreadCount ?? 0) > 99 ? '99+' : ($navUnreadCount ?? 0) }}
        </span>
    </a>

    <ul class="dropdown-menu dropdown-menu-end shadow patent-notification-menu">
        <li class="dropdown-header d-flex justify-content-between align-items-center py-2">
            <span class="fw-bold">{{ __('Patent Notifications') }}</span>
            @if(($navUnreadCount ?? 0) > 0)
                <span class="badge bg-danger rounded-pill">{{ ($navUnreadCount ?? 0) > 99 ? '99+' : ($navUnreadCount ?? 0) }}</span>
            @endif
        </li>
        <li><hr class="dropdown-divider my-0"></li>

        @forelse($recentNotifications ?? [] as $notification)
            @if(!empty($notification->id))
            <li>
                <a class="dropdown-item py-2 patent-notification-item"
                   href="{{ route('patent.notifications.open', ['id' => $notification->id]) }}">
                    @if($notification->type === 'deadline_reminder')
                        <span class="badge bg-warning text-dark mb-1">{{ __('Deadline reminder') }}</span>
                    @elseif($notification->type === 'annual_fee_reminder')
                        <span class="badge bg-danger mb-1">{{ __('Annual fee reminder') }}</span>
                    @else
                        <span class="badge bg-primary mb-1">{{ __('Update') }}</span>
                    @endif
                    @php $feeText = $notification->type === 'annual_fee_reminder' ? app(\Modules\Patent\Services\AnnualFeeReminderService::class)->presentation($notification) : null; @endphp
                    <div class="fw-semibold text-truncate">{{ $feeText['title'] ?? $notification->title }}</div>
                    <div class="small text-muted text-truncate">{{ $feeText['message'] ?? $notification->message }}</div>
                    @if($notification->actor_name)
                        <div class="small text-primary">
                            {{ __('Updated By') }}: {{ $notification->actor_name }}
                            @if($notification->actor_role)({{ $notification->actor_role }})@endif
                        </div>
                    @endif
                    <div class="text-muted" style="font-size: 0.72rem;">
                        {{ \Carbon\Carbon::parse($notification->created_at)->diffForHumans() }}
                    </div>
                </a>
            </li>
            @endif
        @empty
            <li>
                <span class="dropdown-item-text text-muted small py-3 d-block text-center">
                    {{ __('No notifications.') }}
                </span>
            </li>
        @endforelse

        <li><hr class="dropdown-divider my-0"></li>
        <li>
            <a class="dropdown-item text-center text-primary small fw-semibold py-2"
               href="{{ route('patent.notifications.index') }}">
                {{ __('See All Notifications') }}
            </a>
        </li>
    </ul>
</li>

<style>
    .patent-notification-toggle.dropdown-toggle::after {
        display: none;
    }

    .patent-notification-menu {
        min-width: 320px;
        max-width: 380px;
        max-height: 420px;
        overflow-y: auto;
    }

    .patent-notification-item:hover {
        background-color: rgba(13, 110, 253, 0.08);
    }

    .patent-notification-bell .patent-notification-badge {
        font-size: 0.65rem;
        min-width: 1.1rem;
        padding: 0.2em 0.45em;
    }

    @keyframes patent-bell-shake {
        0%, 100% { transform: rotate(0deg); }
        20% { transform: rotate(12deg); }
        40% { transform: rotate(-10deg); }
        60% { transform: rotate(8deg); }
        80% { transform: rotate(-6deg); }
    }

    .patent-notification-bell.is-ringing .fa-bell {
        animation: patent-bell-shake 0.6s ease-in-out;
        color: #ffc107;
    }
</style>
