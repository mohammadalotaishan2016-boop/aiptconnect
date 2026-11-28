@extends('hr::layouts.app')

@section('title', 'Leave Calendar')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-calendar"></i>
                        Leave Calendar
                    </h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="card">
                                <div class="card-header">
                                    <h6 class="card-title">Leave Types</h6>
                                </div>
                                <div class="card-body">
                                    <div class="mb-2">
                                        <span class="badge badge-success">●</span>
                                        <small>Vacation</small>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge badge-danger">●</span>
                                        <small>Sick Leave</small>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge badge-info">●</span>
                                        <small>Personal Leave</small>
                                    </div>
                                    <div class="mb-2">
                                        <span class="badge badge-warning">●</span>
                                        <small>Other</small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div id="leave-calendar"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<link href='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.css' rel='stylesheet' />
<script src='https://cdn.jsdelivr.net/npm/fullcalendar@5.11.3/main.min.js'></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('leave-calendar');
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        events: [
            @foreach($leaves as $leave)
                @if($leave->employee)
            {
                title: '{{ $leave->employee->first_name }} {{ $leave->employee->last_name }} - {{ \Modules\HR\Entities\LeaveType::findByCode($leave->leave_type)?->name_en ?? ucfirst(str_replace('_', ' ', $leave->leave_type)) }}',
                start: '{{ $leave->start_date->format("Y-m-d") }}',
                end: '{{ $leave->end_date->format("Y-m-d") }}',
                backgroundColor: '{{ $leave->leave_type === "vacation" ? "#28a745" : ($leave->leave_type === "sick_leave" ? "#dc3545" : "#17a2b8") }}',
                borderColor: '{{ $leave->leave_type === "vacation" ? "#28a745" : ($leave->leave_type === "sick_leave" ? "#dc3545" : "#17a2b8") }}',
                url: '{{ route("hr.leaves.show", $leave) }}'
            },
                @endif
            @endforeach
        ],
        eventClick: function(info) {
            if (info.event.url) {
                window.open(info.event.url, '_blank');
                return false;
            }
        }
    });
    calendar.render();
});
</script>
@endpush
































