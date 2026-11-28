@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="row">
            <div class="col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header d-flex align-items-center justify-content-between">
                        <strong>My open tickets</strong>
                        <a href="{{ route('companytasks.tickets.create') }}" class="btn btn-sm btn-primary">New ticket</a>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0 table-hover">
                                <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>Title</th>
                                    <th>Status</th>
                                    <th>Due</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($myOpen as $t)
                                    <tr>
                                        <td>{{ $t->id }}</td>
                                        <td><a href="{{ route('companytasks.tickets.show', $t) }}">{{ $t->title }}</a></td>
                                        <td><span class="badge badge-info">{{ $t->status }}</span></td>
                                        <td>{{ $t->due_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted p-3">No open tickets assigned to you.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header">
                        <strong>Overdue</strong>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0 table-hover">
                                <thead class="thead-light">
                                <tr>
                                    <th>#</th>
                                    <th>Title</th>
                                    <th>Due</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($overdue as $t)
                                    <tr>
                                        <td>{{ $t->id }}</td>
                                        <td><a href="{{ route('companytasks.tickets.show', $t) }}">{{ $t->title }}</a></td>
                                        <td><span class="badge badge-danger">{{ $t->due_at?->format('Y-m-d H:i') }}</span></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-muted p-3">Nothing overdue. Great.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

