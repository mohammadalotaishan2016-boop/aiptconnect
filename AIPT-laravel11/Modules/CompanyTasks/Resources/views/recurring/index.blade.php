@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Recurring rules</strong>
                <a href="{{ route('companytasks.recurring.create') }}" class="btn btn-sm btn-primary">New rule</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 table-hover">
                        <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Schedule</th>
                            <th>Last generated</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($rules as $r)
                            <tr>
                                <td>{{ $r->id }}</td>
                                <td>{{ $r->title }}</td>
                                <td><span class="badge badge-light border">{{ $r->schedule_type }}</span></td>
                                <td class="text-muted">{{ $r->last_generated_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted p-3">No recurring rules.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">{{ $rules->links() }}</div>
        </div>
    </div>
@endsection

