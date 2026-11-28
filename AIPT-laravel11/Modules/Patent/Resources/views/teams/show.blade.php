@extends('patent::layouts.master')

@section('title', __('Team Details'))

@section('content')
<div class="container mt-4">
    <div class="card shadow">
        <div class="card-header bg-primary text-white">
            <h4>Team: {{ $team->name }}</h4>
        </div>

        <div class="card-body">
            <h5>{{ __('Team Members') }}</h5>
            <ul class="list-group mb-4">
                @forelse($users as $user)
                    <li class="list-group-item">
                        <strong>{{ $user->name }}</strong> ({{ $user->email }})
                    </li>
                @empty
                    <li class="list-group-item text-muted">{{ __('No members') }}</li>
                @endforelse
            </ul>

            <h5>{{ __('Method & Country Filters') }}</h5>
            <ul class="list-group">
                @forelse($filters as $filter)
                    <li class="list-group-item">
                        <span class="badge bg-info">{{ $filter->method_name ?? '-' }}</span>
                        <span class="badge bg-success">{{ $filter->country_name ?? '-' }}</span>
                    </li>
                @empty
                    <li class="list-group-item text-muted">{{ __('No filters') }}</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
