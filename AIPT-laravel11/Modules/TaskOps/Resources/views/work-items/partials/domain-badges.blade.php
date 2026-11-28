{{-- Expects $workItem with workDomains loaded (optional). --}}
@php
    $labels = config('taskops.work_domains', []);
    $doms = $workItem->workDomains;
@endphp
@if($doms->isEmpty())
    <span class="text-ops-muted small">—</span>
@else
    @foreach($doms as $wd)
        @php
            $hue = (crc32((string) $wd->domain) % 360);
            $ring = "hsla({$hue}, 55%, 45%, 0.55)";
        @endphp
        <span class="taskops-pill ops-domain-pill mr-1 mb-1 d-inline-block @if($wd->done_at) ops-domain-pill-done @endif" style="box-shadow: inset 0 0 0 1px {{ $ring }};" title="{{ $wd->done_at ? 'Done for this domain' : 'Open' }}">
            @if($wd->done_at)<i class="fas fa-check small mr-1"></i>@endif{{ $labels[$wd->domain] ?? $wd->domain }}
        </span>
    @endforeach
@endif

@push('styles')
<style>
    .ops-domain-pill-done { background: rgba(62, 224, 200, 0.22) !important; color: #d4f5ef !important; }
</style>
@endpush
