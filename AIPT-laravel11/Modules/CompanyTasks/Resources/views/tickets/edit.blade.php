@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Edit ticket #{{ $ticket->id }}</strong>
                <form method="post" action="{{ route('companytasks.tickets.destroy', $ticket) }}" onsubmit="return confirm('Delete this ticket?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
            </div>
            <div class="card-body">
                <form method="post" action="{{ route('companytasks.tickets.update', $ticket) }}">
                    @csrf
                    @method('PUT')
                    @include('companytasks::tickets._form', ['ticket' => $ticket, 'users' => $users])
                    <div class="d-flex justify-content-end">
                        <button class="btn btn-primary">Save</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

