@extends('tasks::layouts.app')

@section('title', 'Notification preferences')

@section('content')
    <div class="d-flex align-items-center mb-3">
        <a href="{{ route('tasks.notifications.index') }}" class="text-muted me-3"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="mb-0"><i class="fa-solid fa-sliders me-2"></i> Notification preferences</h2>
    </div>

    <form method="post" action="{{ route('tasks.notifications.prefs.save') }}" class="tk-card tk-card-padded">
        @csrf
        <table class="table align-middle">
            <thead>
                <tr><th>Event</th><th class="text-center">In-app</th><th class="text-center">Web push (Beams)</th><th class="text-center">Email</th></tr>
            </thead>
            <tbody>
                @foreach($events as $e)
                    @php $p = $prefs[$e] ?? null; @endphp
                    <tr>
                        <td><code>{{ $e }}</code></td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" name="events[{{ $e }}][database]" value="1" @checked(! $p || $p->database_enabled)></td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" name="events[{{ $e }}][beams]" value="1" @checked(! $p || $p->beams_enabled)></td>
                        <td class="text-center"><input type="checkbox" class="form-check-input" name="events[{{ $e }}][email]" value="1" @checked($p && $p->email_enabled)></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="text-end"><button class="btn-tk">Save preferences</button></div>
    </form>

    <div class="text-muted small mt-3">
        <i class="fa-solid fa-circle-info me-1"></i> Web push needs the browser to be subscribed and Pusher Beams to be configured.
        Beams is currently <strong>{{ config('tasks.beams.enabled', true) && config('services.pusher_beams.instance_id') ? 'enabled' : 'disabled' }}</strong>.
    </div>
@endsection
