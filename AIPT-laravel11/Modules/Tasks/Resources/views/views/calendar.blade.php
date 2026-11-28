@extends('tasks::layouts.app')

@section('title', $workspace->name . ' · Calendar')

@push('head')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.css" rel="stylesheet">
@endpush

@section('topbar')
    <div class="d-flex align-items-center gap-2"><h5 class="mb-0">{{ $workspace->name }}</h5><span class="text-muted">· Calendar</span></div>
    <div class="ms-auto"><a href="{{ route('tasks.create', $workspace) }}" class="btn-tk btn-sm"><i class="fa-solid fa-plus"></i> Task</a></div>
@endsection

@section('content')
    <div class="tk-card tk-card-padded">
        <div id="calendar"></div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js"></script>
<script>
    (function () {
        const el = document.getElementById('calendar');
        if (!el) return;
        const cal = new FullCalendar.Calendar(el, {
            initialView: 'dayGridMonth',
            height: 'auto',
            headerToolbar: { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,listWeek' },
            events: '{{ route('tasks.calendar.feed', $workspace) }}',
            eventClick: function (info) { info.jsEvent.preventDefault(); window.location = info.event.url; }
        });
        cal.render();
    })();
</script>
@endpush
