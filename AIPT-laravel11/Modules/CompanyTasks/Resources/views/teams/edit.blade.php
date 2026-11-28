@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header"><strong>Edit team #{{ $team->id }}</strong></div>
            <div class="card-body">
                <form method="post" action="{{ route('companytasks.teams.update', $team) }}">
                    @csrf
                    @method('PUT')
                    @include('companytasks::teams._form', ['team' => $team, 'departments' => $departments, 'users' => $users])
                    <button class="btn btn-primary">Save</button>
                </form>
            </div>
        </div>
    </div>
@endsection

