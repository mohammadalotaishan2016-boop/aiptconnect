@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Teams</strong>
                <a href="{{ route('companytasks.teams.create') }}" class="btn btn-sm btn-primary">New team</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 table-hover">
                        <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Department</th>
                            <th>Name</th>
                            <th>Lead</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($teams as $team)
                            <tr>
                                <td>{{ $team->id }}</td>
                                <td>{{ $team->department?->department_name ?? '—' }}</td>
                                <td>{{ $team->name }}</td>
                                <td>{{ $team->lead?->name ?? '—' }}</td>
                                <td class="text-right">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('companytasks.teams.edit', $team) }}">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted p-3">No teams.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">{{ $teams->links() }}</div>
        </div>
    </div>
@endsection

