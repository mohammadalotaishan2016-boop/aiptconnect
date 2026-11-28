@php
    use Modules\TaskOps\Support\TaskOpsTimeFormat;
@endphp
@can('trackTime', $workItem)
<div class="taskops-card p-3 mb-3"
     id="taskops-time-live"
     data-base-seconds="{{ (int) $totalTimeSpentSeconds }}"
     @if($activeTimer) data-started-at="{{ $activeTimer->started_at->toIso8601String() }}" @endif>
    <h5 class="mb-3">Time</h5>
    @if ($errors->has('timer'))
        <div class="alert alert-danger py-2 small mb-2">{{ $errors->first('timer') }}</div>
    @endif
    <div class="d-flex flex-wrap justify-content-between align-items-baseline mb-2">
        <div>
            <div class="small text-ops-muted">Expected</div>
            <div>{{ TaskOpsTimeFormat::minutesToLabel($workItem->expected_duration_minutes) }}</div>
        </div>
        <div class="text-right">
            <div class="small text-ops-muted">Time spent (this task)</div>
            <div class="h5 mb-0 font-weight-bold">
                <span id="taskops-time-total-label">{{ TaskOpsTimeFormat::secondsToLabel($totalTimeSpentSeconds + ($activeTimer ? (int) now()->diffInSeconds($activeTimer->started_at, true) : 0)) }}</span>
            </div>
        </div>
    </div>
    @if($workItem->expected_duration_minutes && $workItem->expected_duration_minutes > 0)
        @php
            $spentForBar = $totalTimeSpentSeconds + ($activeTimer ? (int) now()->diffInSeconds($activeTimer->started_at, true) : 0);
            $expectedSec = $workItem->expected_duration_minutes * 60;
            $pct = min(100, $expectedSec > 0 ? round(100 * $spentForBar / $expectedSec) : 0);
        @endphp
        <div class="progress mb-3" style="height: 6px;">
            <div class="progress-bar bg-info" role="progressbar" style="width: {{ $pct }}%;" aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
    @endif
    <div class="d-flex flex-wrap align-items-center mb-3">
        @if($activeTimer)
            <span class="badge badge-warning mr-2">Timer running</span>
            <form method="post" action="{{ route('taskops.work-items.timer.stop', $workItem) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light">Stop &amp; save</button>
            </form>
        @else
            <form method="post" action="{{ route('taskops.work-items.timer.start', $workItem) }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-light"><i class="fas fa-play mr-1"></i> Start timer</button>
            </form>
            <small class="text-ops-muted ml-2">Starting stops any other running timer for you.</small>
        @endif
    </div>
    @if($timeEntries->isNotEmpty())
        <div class="small text-ops-muted mb-1">Recent sessions</div>
        <div class="table-responsive">
            <table class="table table-sm table-borderless text-light mb-0 small">
                <thead>
                    <tr class="text-ops-muted">
                        <th>Who</th>
                        <th class="text-right">Duration</th>
                        <th class="text-right">Ended</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($timeEntries as $entry)
                        <tr>
                            <td>{{ $entry->user->name ?? '—' }}</td>
                            <td class="text-right">{{ TaskOpsTimeFormat::secondsToLabel((int) $entry->duration_seconds) }}</td>
                            <td class="text-right text-ops-muted">{{ $entry->ended_at?->format('M j, H:i') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@if($activeTimer)
@push('scripts')
<script>
(function () {
    var root = document.getElementById('taskops-time-live');
    var label = document.getElementById('taskops-time-total-label');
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
@endcan
