@extends('patent::layouts.master')

@section('title', __('Patent Notifications'))

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <h4 class="mb-1">{{ __('Patent Notifications') }}</h4>
            <p class="text-muted mb-0">{{ __('Track patent updates, deadline reminders, and read status by role.') }}</p>
        </div>
        <form method="POST" action="{{ route('patent.notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-outline-secondary btn-sm">
                {{ __('Mark all as read') }}
            </button>
        </form>
    </div>

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Type') }}</th>
                        <th>{{ __('Title') }}</th>
                        <th>{{ __('Message') }}</th>
                        <th>{{ __('Updated By') }}</th>
                        <th>{{ __('When') }}</th>
                        <th>{{ __('Status') }}</th>
                        @if($canViewReads)
                            <th>{{ __('Read By Role') }}</th>
                        @endif
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($notifications as $notification)
                        @php $feeText = $notification->type === 'annual_fee_reminder' ? app(\Modules\Patent\Services\AnnualFeeReminderService::class)->presentation($notification) : null; @endphp
                        <tr class="{{ $notification->user_read_at ? '' : 'table-warning' }}">
                            <td>
                                @if($notification->type === 'deadline_reminder')
                                    <span class="badge bg-warning text-dark">{{ __('Deadline reminder') }}</span>
                                @elseif($notification->type === 'annual_fee_reminder')
                                    <span class="badge bg-danger">{{ __('Annual fee reminder') }}</span>
                                @else
                                    <span class="badge bg-primary">{{ __('Update') }}</span>
                                @endif
                            </td>
                            <td class="fw-semibold">{{ $feeText['title'] ?? $notification->title }}</td>
                            <td class="small">{{ $feeText['message'] ?? $notification->message }}</td>
                            <td>
                                @if($notification->actor_name)
                                    <div>{{ $notification->actor_name }}</div>
                                    <div class="text-muted small">{{ $notification->actor_role }}</div>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ \Carbon\Carbon::parse($notification->created_at)->format('Y-m-d H:i') }}</td>
                            <td>
                                @if($notification->user_read_at)
                                    <span class="badge bg-success">{{ __('Read') }}</span>
                                @else
                                    <span class="badge bg-danger">{{ __('Unread') }}</span>
                                @endif
                            </td>
                            @if($canViewReads)
                                <td class="small">
                                    @php $reads = $readsByEvent[$notification->id] ?? collect(); @endphp
                                    @forelse($reads as $role => $users)
                                        <div class="mb-1">
                                            <strong>{{ $role }}:</strong>
                                            {{ collect($users)->pluck('user_name')->implode(', ') }}
                                        </div>
                                    @empty
                                        <span class="text-muted">{{ __('Not opened yet') }}</span>
                                    @endforelse
                                </td>
                            @endif
                            <td class="text-nowrap">
                                <a href="{{ route('patent.notifications.open', ['id' => $notification->id]) }}" class="btn btn-sm btn-primary">
                                    {{ __('Open') }}
                                </a>
                                @if($canViewReads || $notification->type === 'annual_fee_reminder')
                                    <a href="{{ route('patent.notifications.show', $notification->id) }}" class="btn btn-sm btn-outline-secondary">
                                        {{ __('Details') }}
                                    </a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canViewReads ? 8 : 7 }}" class="text-center text-muted py-4">
                                {{ __('No notifications.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($notifications->hasPages())
            <div class="card-footer">{{ $notifications->links() }}</div>
        @endif
    </div>
</div>
@endsection
