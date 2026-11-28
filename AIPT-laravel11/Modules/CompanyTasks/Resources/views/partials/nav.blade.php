@php
    $active = fn (string $name) => request()->routeIs($name) ? 'active' : '';
@endphp

<div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
    <div class="d-flex align-items-center">
        <h4 class="mb-0 mr-3">Company Tasks</h4>
        <span class="badge badge-pill badge-light border">Teams → Tickets → Results</span>
    </div>
    <div class="btn-group">
        <a class="btn btn-sm btn-outline-primary {{ $active('companytasks.dashboard') }}" href="{{ route('companytasks.dashboard') }}">Dashboard</a>
        <a class="btn btn-sm btn-outline-primary {{ $active('companytasks.tickets.index') }}" href="{{ route('companytasks.tickets.index') }}">Tickets</a>
        <a class="btn btn-sm btn-outline-primary {{ $active('companytasks.kanban') }}" href="{{ route('companytasks.kanban') }}">Kanban</a>
        <a class="btn btn-sm btn-outline-primary {{ $active('companytasks.chat.index') }}" href="{{ route('companytasks.chat.index') }}">Chat</a>
        <a class="btn btn-sm btn-outline-primary {{ $active('companytasks.templates.index') }}" href="{{ route('companytasks.templates.index') }}">Templates</a>
        <a class="btn btn-sm btn-outline-primary {{ $active('companytasks.recurring.index') }}" href="{{ route('companytasks.recurring.index') }}">Recurring</a>
        <a class="btn btn-sm btn-outline-primary {{ $active('companytasks.admin.logs') }}" href="{{ route('companytasks.admin.logs') }}">Audit</a>
    </div>
</div>

