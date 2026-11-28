{{-- Expects $workItem with workDomains loaded. --}}
@php
    $labels = config('taskops.work_domains', []);
    $domRows = $workItem->workDomains;
    $domTotal = $domRows->count();
    $domDone = $domRows->filter(fn ($d) => $d->done_at !== null)->count();
    $domPct = $domTotal > 0 ? (int) round(100 * $domDone / $domTotal) : 0;
@endphp
<div class="taskops-card mb-3 overflow-hidden taskops-work-domains-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center px-3 py-3 border-bottom border-secondary">
        <div>
            <h5 class="mb-1">Work domains</h5>
            <p class="text-ops-muted small mb-0">This task can span several ERP areas. Mark a domain when the work for that area is finished.</p>
        </div>
        @if($domTotal > 0)
            <div class="text-right">
                <span class="taskops-pill ops-domain-summary-pill">{{ $domDone }} / {{ $domTotal }} areas done</span>
                <div class="small text-ops-muted mt-1">{{ $domPct }}%</div>
            </div>
        @endif
    </div>
    @if($domTotal > 0)
        <div class="px-3 pt-0 pb-2">
            <div class="progress taskops-domain-progress">
                <div class="progress-bar bg-info" role="progressbar" style="width: {{ $domPct }}%;" aria-valuenow="{{ $domPct }}" aria-valuemin="0" aria-valuemax="100"></div>
            </div>
        </div>
    @endif

    @forelse($domRows as $wd)
        <div class="d-flex flex-wrap align-items-center justify-content-between px-3 py-2 border-bottom border-secondary taskops-domain-row @if($wd->done_at) taskops-domain-row-done @endif">
            <div class="d-flex align-items-center min-w-0 pr-2 mb-1 mb-md-0">
                @if($wd->done_at)
                    <i class="fas fa-check-circle text-success mr-2 flex-shrink-0"></i>
                @else
                    <i class="far fa-circle text-ops-muted mr-2 flex-shrink-0"></i>
                @endif
                <div>
                    <span class="font-weight-bold">{{ $labels[$wd->domain] ?? $wd->domain }}</span>
                    <span class="d-block small text-ops-muted">{{ $wd->domain }}</span>
                </div>
            </div>
            <div class="d-flex align-items-center flex-shrink-0">
                @if($wd->done_at)
                    <span class="small text-success mr-3">Done {{ $wd->done_at->format('M j, H:i') }}</span>
                @else
                    <span class="small text-ops-muted mr-3">Open</span>
                @endif
                @can('toggleWorkDomain', $workItem)
                    <form method="post" action="{{ route('taskops.work-items.work-domains.toggle', $workItem) }}" class="mb-0">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="domain" value="{{ $wd->domain }}">
                        <button type="submit" class="btn btn-sm @if($wd->done_at) btn-outline-secondary @else btn-outline-info @endif">
                            @if($wd->done_at)
                                Mark open
                            @else
                                Mark done for this domain
                            @endif
                        </button>
                    </form>
                @endcan
            </div>
        </div>
    @empty
        <div class="px-3 py-4 text-center text-ops-muted small">No domains on this task. Add them via Edit.</div>
    @endforelse
</div>

@push('styles')
<style>
    .taskops-domain-progress { height: 6px; background: rgba(255,255,255,0.08); border-radius: 4px; }
    .ops-domain-summary-pill { font-size: 0.75rem; background: rgba(62, 224, 200, 0.12); color: var(--ops-accent); }
    .taskops-domain-row { transition: background 0.15s ease; }
    .taskops-domain-row:hover { background: rgba(255,255,255,0.03); }
    .taskops-domain-row-done { background: rgba(62, 224, 200, 0.04); }
</style>
@endpush
