@php
    use Modules\Tasks\Support\TasksTimeFormat;
    $estimateMin = $task->estimate_minutes ? (int) $task->estimate_minutes : null;
    $liveExtra = ($activeTimer ?? null) ? (int) now()->diffInSeconds($activeTimer->started_at, true) : 0;
    $displaySeconds = $totalTimeSpentSeconds + $liveExtra;
@endphp

<div class="tk-card tk-card-padded mb-3"
     id="tasks-time-live"
     data-base-seconds="{{ (int) $totalTimeSpentSeconds }}"
     @if($activeTimer ?? null) data-started-at="{{ $activeTimer->started_at->toIso8601String() }}" @endif>
    <h6 class="mb-3 fw-semibold">Time</h6>
    @if ($errors->has('timer'))
        <div class="alert alert-danger py-2 small mb-2">{{ $errors->first('timer') }}</div>
    @endif
    <div class="d-flex flex-wrap justify-content-between align-items-baseline mb-2">
        <div>
            <div class="small text-muted">Expected</div>
            <div class="fw-medium">{{ TasksTimeFormat::minutesToLabel($estimateMin) }}</div>
        </div>
        <div class="text-end">
            <div class="small text-muted">Time spent (this task)</div>
            <div class="fs-5 fw-bold mb-0">
                <span id="tasks-time-total-label">{{ TasksTimeFormat::secondsToLabel($displaySeconds) }}</span>
            </div>
        </div>
    </div>
    @if($estimateMin && $estimateMin > 0)
        @php
            $expectedSec = $estimateMin * 60;
            $pct = min(100, $expectedSec > 0 ? (int) round(100 * $displaySeconds / $expectedSec) : 0);
        @endphp
        <div class="progress mb-3" style="height: 6px;">
            <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
    @endif
    <hr class="border-secondary opacity-25 my-2">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        @if($activeTimer ?? null)
            <span class="badge bg-warning text-dark">Timer running</span>
            <form method="post" action="{{ route('tasks.timer.stop', [$workspace, $task]) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn-tk-ghost btn-sm">Stop &amp; save</button>
            </form>
        @else
            <form method="post" action="{{ route('tasks.timer.start', [$workspace, $task]) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn-tk-ghost btn-sm"><i class="fa-solid fa-play me-1"></i> Start timer</button>
            </form>
            <small class="text-muted">Starting stops any other running timer for you.</small>
        @endif
    </div>
    @if(($timeEntries ?? collect())->isNotEmpty())
        <div class="small text-muted mb-1">Recent sessions</div>
        <div class="table-responsive">
            <table class="table table-sm table-borderless mb-0 small">
                <thead>
                    <tr class="text-muted">
                        <th>Who</th>
                        <th class="text-end">Duration</th>
                        <th class="text-end">Ended</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($timeEntries as $entry)
                        <tr>
                            <td>{{ $entry->user->name ?? '—' }}</td>
                            <td class="text-end">{{ TasksTimeFormat::secondsToLabel((int) $entry->duration_seconds) }}</td>
                            <td class="text-end text-muted">{{ $entry->ended_at?->format('M j, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@if($activeTimer ?? null)
@push('scripts')
<script>
(function () {
    var root = document.getElementById('tasks-time-live');
    var label = document.getElementById('tasks-time-total-label');
    if (!root || !label || !root.getAttribute('data-started-at')) return;
    var base = parseInt(root.getAttribute('data-base-seconds'), 10) || 0;
    var startMs = Date.parse(root.getAttribute('data-started-at'));
    function fmt(s) {
        if (s < 60) return s + 's';
        var h = Math.floor(s / 3600);
        var m = Math.floor((s % 3600) / 60);
        var sec = s % 60;
        if (h > 0) return h + 'h ' + (m < 10 ? '0' : '') + m + 'm';
        if (m > 0) return m + 'm' + (sec ? ' ' + sec + 's' : '');
        return sec + 's';
    }
    function tick() {
        var cur = base + Math.floor((Date.now() - startMs) / 1000);
        label.textContent = fmt(cur);
    }
    tick();
    setInterval(tick, 1000);
})();
</script>
@endpush
@endif
