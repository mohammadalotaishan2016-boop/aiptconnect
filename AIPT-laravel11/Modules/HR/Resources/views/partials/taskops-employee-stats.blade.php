{{-- Metrics use Modules\TaskOps\Services\TaskOpsWorkTimeMetrics (same as TaskOps reports). --}}
@php
    use Modules\TaskOps\Support\TaskOpsTimeFormat;
    $uid = isset($employee) && $employee->user_id ? (int) $employee->user_id : null;
    $isSelf = auth()->check() && $uid && (int) auth()->id() === $uid;
    $canEditHrEmployee = auth()->check()
        && auth()->user()->hrEmployee
        && (
            (int) auth()->user()->hrEmployee->id === (int) ($employee->id ?? 0)
            || auth()->user()->hrEmployee?->canManageEmployees()
        );
@endphp
@if(!empty($taskopsStats))
    <div class="row {{ $wrapperClass ?? 'mt-3' }}">
        <div class="col-12">
            <div class="card {{ $cardClass ?? 'border-left-info' }}" style="border-left: 4px solid #17a2b8;">
                <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center">
                    <div>
                        <h5 class="card-title mb-1"><i class="fas fa-bolt text-info me-2"></i> TaskOps</h5>
                        <small class="text-muted">
                            <span title="Timer segments on tasks where this person is the assignee — same as TaskOps Reports → Time logged by assignee.">Assignee time</span>
                            may differ from
                            <span title="Time recorded while this user had the stopwatch running (any task).">timer user time</span>
                            if someone else logged time on their tasks.
                        </small>
                    </div>
                    <div class="btn-group btn-group-sm" role="group">
                        @if($uid)
                            @can('taskops-work-item-list')
                                <a href="{{ route('taskops.work-items.index', ['assignee_id' => $uid]) }}" class="btn btn-outline-primary" title="All tasks assigned to this user">Assigned tasks</a>
                            @endcan
                            @if($isSelf)
                                @can('taskops-work-item-list')
                                    <a href="{{ route('taskops.my-work') }}" class="btn btn-outline-primary" title="Your open TaskOps work">My work</a>
                                @endcan
                            @endif
                        @endif
                        @can('taskops-reports-view')
                            <a href="{{ route('taskops.reports.index') }}" class="btn btn-outline-info" title="Analytics and CSV export">Reports</a>
                        @endcan
                    </div>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-6 col-md-3 mb-3 mb-md-0">
                            <div class="h5 mb-0 font-weight-bold" title="Sum of completed timer segments on tasks where this user is assignee (matches reports).">{{ TaskOpsTimeFormat::secondsToLabel((int) ($taskopsStats['time_logged_seconds_total'] ?? 0)) }}</div>
                            <small class="text-muted d-block">Total assignee time</small>
                        </div>
                        <div class="col-6 col-md-3 mb-3 mb-md-0">
                            <div class="h5 mb-0 font-weight-bold" title="Timer segments ended this calendar month.">{{ TaskOpsTimeFormat::secondsToLabel((int) ($taskopsStats['time_logged_seconds_this_month'] ?? 0)) }}</div>
                            <small class="text-muted d-block">Assignee time (this month)</small>
                        </div>
                        <div class="col-6 col-md-3 mb-3 mb-md-0">
                            <div class="h5 mb-0 font-weight-bold">{{ TaskOpsTimeFormat::secondsToLabel((int) ($taskopsStats['time_logged_seconds_this_year'] ?? 0)) }}</div>
                            <small class="text-muted d-block">Assignee time (this year)</small>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="h5 mb-0 font-weight-bold">
                                @if(($taskopsStats['taskops_review_avg'] ?? null) !== null)
                                    {{ number_format((float) $taskopsStats['taskops_review_avg'], 2) }} <span class="small text-muted">/ 5</span>
                                @else
                                    —
                                @endif
                            </div>
                            <small class="text-muted d-block" title="Manager reviews on tasks assigned to this user.">Avg. TaskOps review</small>
                        </div>
                    </div>

                    <div class="row text-center mt-3 pt-2 border-top">
                        <div class="col-12 mb-2">
                            <small class="text-muted font-weight-bold text-uppercase">Timer user (who ran the stopwatch)</small>
                        </div>
                        <div class="col-6 col-md-4 offset-md-2">
                            <div class="h6 mb-0" title="All timer segments credited to this user as the person who stopped the timer.">{{ TaskOpsTimeFormat::secondsToLabel((int) ($taskopsStats['time_logged_as_timer_user_seconds_total'] ?? 0)) }}</div>
                            <small class="text-muted d-block">Total logged (all tasks)</small>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="h6 mb-0">{{ TaskOpsTimeFormat::secondsToLabel((int) ($taskopsStats['time_logged_as_timer_user_seconds_this_month'] ?? 0)) }}</div>
                            <small class="text-muted d-block">This month</small>
                        </div>
                    </div>

                    @if(!empty($taskopsStats['assignee_time_by_month']) && is_array($taskopsStats['assignee_time_by_month']))
                        @php
                            $months = $taskopsStats['assignee_time_by_month'];
                            $maxSec = max(1, ...array_map(fn ($m) => (int) ($m['seconds'] ?? 0), $months));
                        @endphp
                        <div class="mt-4 pt-2 border-top">
                            <div class="small text-muted mb-2">Assignee time by month (last 6)</div>
                            <div class="d-flex align-items-end justify-content-between" style="min-height: 72px; gap: 4px;">
                                @foreach($months as $m)
                                    @php
                                        $sec = (int) ($m['seconds'] ?? 0);
                                        $barH = (int) round(56 * $sec / $maxSec);
                                    @endphp
                                    <div class="flex-fill text-center" style="max-width: 16%;">
                                        <div class="bg-info rounded-top mx-auto" style="height: {{ max(2, $barH) }}px; max-height: 56px; width: 100%; opacity: 0.85;" title="{{ TaskOpsTimeFormat::secondsToLabel($sec) }}"></div>
                                        <div class="small text-muted mt-1" style="font-size: 0.65rem;">{{ $m['label'] ?? '' }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <hr class="my-3">
                    <div class="row text-center small">
                        <div class="col-4">
                            <strong>{{ (int) ($taskopsStats['taskops_review_count'] ?? 0) }}</strong>
                            <span class="text-muted d-block">TaskOps reviews</span>
                        </div>
                        <div class="col-4">
                            <strong>{{ (int) ($taskopsStats['tasks_assigned_open'] ?? 0) }}</strong>
                            <span class="text-muted d-block">Open tasks</span>
                        </div>
                        <div class="col-4">
                            <strong>{{ (int) ($taskopsStats['tasks_assigned_done'] ?? 0) }}</strong>
                            <span class="text-muted d-block">Done tasks</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@elseif(isset($employee) && !$employee->user_id)
    <div class="alert alert-light border {{ $wrapperClass ?? 'mt-3' }} mb-0">
        <div class="d-flex flex-wrap justify-content-between align-items-center">
            <div>
                <i class="fas fa-user-link me-1 text-muted"></i>
                Link a system user to this employee to show TaskOps time and reviews.
            </div>
            @if($canEditHrEmployee ?? false)
                <a href="{{ route('hr.employees.edit', $employee) }}" class="btn btn-sm btn-outline-primary">Edit employee &amp; link user</a>
            @endif
        </div>
    </div>
@endif
