@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.updates'))

@section('content')
<div class="container-xl py-4">
    <h1 class="h3 mb-2">{{ __('clientportal::portal.updates') }}</h1>
    <p class="text-muted mb-4">{{ __('clientportal::portal.updates_lead') }}</p>

    <div class="row g-3">
        @forelse($updates as $update)
            @php $acked = $update->acknowledgements->isNotEmpty(); @endphp
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body d-flex justify-content-between align-items-start gap-3 flex-wrap">
                        <div>
                            <h2 class="h5 mb-1">
                                <a href="{{ route('client.updates.show', $update) }}">{{ $update->title }}</a>
                            </h2>
                            <p class="mb-2 text-muted">{{ $update->summary }}</p>
                            <small class="text-muted">{{ __('clientportal::portal.update_published', ['date' => optional($update->published_at)->format('d M Y')]) }}</small>
                        </div>
                        <div class="text-nowrap">
                            @if($update->requires_acknowledgement && ! $acked)
                                <span class="badge text-bg-warning">{{ __('clientportal::portal.update_confirm') }}</span>
                            @elseif($acked)
                                <span class="badge text-bg-success">{{ __('clientportal::portal.update_confirmed_badge') }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body text-center text-muted py-5">{{ __('clientportal::portal.no_updates') }}</div>
                </div>
            </div>
        @endforelse
    </div>

    @if($updates->hasPages())
        <div class="mt-4">{{ $updates->links() }}</div>
    @endif
</div>
@endsection
