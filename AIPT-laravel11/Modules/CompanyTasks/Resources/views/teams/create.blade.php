@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header"><strong>New team</strong></div>
            <div class="card-body">
                <form method="post" action="{{ route('companytasks.teams.store') }}">
                    @csrf
                    @include('companytasks::teams._form', ['departments' => $departments, 'users' => $users])
                    <button class="btn btn-primary">Create</button>
                </form>
            </div>
        </div>
    </div>
@endsection

