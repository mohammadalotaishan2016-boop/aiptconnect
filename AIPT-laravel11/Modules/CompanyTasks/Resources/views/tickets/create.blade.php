@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header"><strong>New ticket</strong></div>
            <div class="card-body">
                <form method="post" action="{{ route('companytasks.tickets.store') }}">
                    @csrf
                    @include('companytasks::tickets._form', ['users' => $users])
                    <div class="d-flex justify-content-end">
                        <button class="btn btn-primary">Create</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

