@extends('clientportal::layouts.master')

@section('title', $update->title)

@section('content')
<div class="container-xl py-4">
    <a href="{{ route('client.updates.index') }}" class="btn btn-outline-secondary btn-sm mb-3">
        <i class="fas fa-arrow-left me-1" aria-hidden="true"></i>{{ __('clientportal::portal.updates') }}
    </a>
    <h1 class="h3 mb-2">{{ $update->title }}</h1>
    <p class="text-muted">{{ __('clientportal::portal.update_published', ['date' => optional($update->published_at)->format('d M Y')]) }}</p>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <strong>{{ __('clientportal::portal.update_summary') }}</strong>
            <p class="mb-0 mt-1">{{ $update->summary }}</p>
        </div>
    </div>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body" style="white-space: pre-wrap;">{{ $update->body }}</div>
    </div>

    @if($acknowledgement)
        <div class="alert alert-success">
            {{ __('clientportal::portal.update_confirmed_on', ['date' => optional($acknowledgement->acknowledged_at)->format('d M Y H:i')]) }}
        </div>
    @elseif($update->requires_acknowledgement)
        <form method="POST" action="{{ route('client.updates.acknowledge', $update) }}" class="card border-0 shadow-sm">
            @csrf
            <div class="card-body">
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="understood" value="1" id="understood" required>
                    <label class="form-check-label" for="understood">{{ __('clientportal::portal.update_understand') }}</label>
                </div>
                @error('understood')
                    <div class="text-danger small mb-2">{{ $message }}</div>
                @enderror
                <button type="submit" class="btn btn-primary">{{ __('clientportal::portal.update_confirm') }}</button>
            </div>
        </form>
    @else
        <p class="text-muted">{{ __('clientportal::portal.update_no_ack') }}</p>
    @endif
</div>
@endsection
