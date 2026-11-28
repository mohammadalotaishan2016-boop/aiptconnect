@extends('clientportal::layouts.master')

@section('title', __('clientportal::guide.title'))

@section('styles')
<style>
    .cp-guide-nav {
        position: sticky;
        top: 92px;
    }
    .cp-guide-nav a {
        display: flex;
        align-items: baseline;
        gap: 0.65rem;
        color: var(--cp-text);
        padding: 0.35rem 0;
        font-size: 0.95rem;
    }
    .cp-guide-nav a:hover,
    .cp-guide-nav a:focus {
        color: var(--cp-primary-dark);
    }
    .cp-guide-num {
        flex: 0 0 1.5rem;
        color: var(--cp-primary);
        font-weight: 700;
    }
    .cp-guide-section {
        scroll-margin-top: 96px;
    }
    .cp-guide-icon {
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 50%;
        background: var(--cp-primary);
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
    }
    .cp-guide-section ol {
        margin-bottom: 0;
        padding-inline-start: 1.15rem;
    }
    .cp-guide-section li + li {
        margin-top: 0.35rem;
    }
</style>
@endsection

@section('content')
<div class="container-xl py-4">
    <div class="card-custom mb-4">
        <div class="card-body p-4 p-md-5">
            <h1 class="h3 fw-bold mb-2">{{ __('clientportal::guide.title') }}</h1>
            <p class="text-muted mb-0">{{ __('clientportal::guide.lead') }}</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-3">
            <nav class="cp-guide-nav card-custom" aria-label="{{ __('clientportal::guide.contents') }}">
                <div class="card-body p-4">
                    <h2 class="h6 fw-bold mb-3">{{ __('clientportal::guide.contents') }}</h2>
                    @foreach($sections as $number => $section)
                        <a href="#{{ $section['id'] }}">
                            <span class="cp-guide-num">{{ $number + 1 }}</span>
                            <span>{{ __('clientportal::guide.sections.'.$section['id'].'.title') }}</span>
                        </a>
                    @endforeach
                </div>
            </nav>
        </div>

        <div class="col-lg-9">
            @foreach($sections as $number => $section)
                @php
                    $canOpen = false;
                    $needsSignIn = false;
                    if ($section['route'] && $section['route'] !== 'client.login') {
                        $allowed = ! $section['access'] || ($client && $client->hasAccessTo($section['access']));
                        if ($client && $allowed) {
                            $canOpen = true;
                        } elseif (! $client && $section['auth']) {
                            $needsSignIn = true;
                        }
                    } elseif ($section['route'] === 'client.login' && ! $client) {
                        $canOpen = true;
                    }
                    $closed = $client && $section['access'] && ! $client->hasAccessTo($section['access']);
                @endphp
                <section id="{{ $section['id'] }}" class="card-custom mb-4 cp-guide-section">
                    <div class="card-body p-4">
                        <div class="d-flex align-items-start gap-3 mb-3">
                            <span class="cp-guide-icon" aria-hidden="true">
                                <i class="fas {{ $section['icon'] }}"></i>
                            </span>
                            <div>
                                <p class="small text-muted mb-1">{{ $number + 1 }}</p>
                                <h2 class="h5 fw-bold mb-1">{{ __('clientportal::guide.sections.'.$section['id'].'.title') }}</h2>
                                <p class="text-muted mb-0">{{ __('clientportal::guide.sections.'.$section['id'].'.summary') }}</p>
                            </div>
                        </div>
                        <ol>
                            @foreach(__('clientportal::guide.sections.'.$section['id'].'.points') as $point)
                                <li>{{ $point }}</li>
                            @endforeach
                        </ol>
                        @if($closed)
                            <p class="small text-muted mt-3 mb-0">{{ __('clientportal::guide.not_open') }}</p>
                        @elseif($canOpen)
                            <a href="{{ route($section['route']) }}" class="btn btn-gradient mt-3">{{ __('clientportal::guide.open_page') }}</a>
                        @elseif($needsSignIn)
                            <a href="{{ route('client.login') }}" class="btn btn-outline-primary mt-3">{{ __('clientportal::guide.sign_in_to_open') }}</a>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    </div>
</div>
@endsection
