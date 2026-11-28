@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header d-flex align-items-center justify-content-between">
                <strong>Tickets</strong>
                <a href="{{ route('companytasks.tickets.create') }}" class="btn btn-sm btn-primary">New ticket</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Assignee</th>
                            <th>Due</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($tickets as $t)
                            <tr>
                                <td>{{ $t->id }}</td>
                                <td><a href="{{ route('companytasks.tickets.show', $t) }}">{{ $t->title }}</a></td>
                                <td><span class="badge badge-info">{{ $t->status }}</span></td>
                                <td><span class="badge badge-secondary">{{ $t->priority }}</span></td>
                                <td>{{ $t->assignee?->name ?? '—' }}</td>
                                <td>{{ $t->due_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-muted p-3">No tickets yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">
                {{ $tickets->links() }}
            </div>
        </div>
    </div>
@endsection

