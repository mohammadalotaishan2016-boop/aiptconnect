@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="row">
            <div class="col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header"><strong>Ticket logs</strong></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0 table-sm">
                                <thead class="thead-light">
                                <tr>
                                    <th>When</th>
                                    <th>Action</th>
                                    <th>Ticket</th>
                                    <th>Actor</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($ticketLogs as $l)
                                    <tr>
                                        <td class="text-muted">{{ $l->created_at?->format('m-d H:i') }}</td>
                                        <td><span class="badge badge-light border">{{ $l->action }}</span></td>
                                        <td>
                                            <a href="{{ route('companytasks.tickets.show', $l->ticket) }}">#{{ $l->ticket_id }}</a>
                                        </td>
                                        <td class="text-muted">{{ $l->actor?->name ?? 'system' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted p-3">No ticket logs.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer">{{ $ticketLogs->links() }}</div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card shadow-sm">
                    <div class="card-header"><strong>System logs</strong></div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table mb-0 table-sm">
                                <thead class="thead-light">
                                <tr>
                                    <th>When</th>
                                    <th>Action</th>
                                    <th>Entity</th>
                                    <th>Actor</th>
                                </tr>
                                </thead>
                                <tbody>
                                @forelse($systemLogs as $l)
                                    <tr>
                                        <td class="text-muted">{{ $l->created_at?->format('m-d H:i') }}</td>
                                        <td><span class="badge badge-light border">{{ $l->action }}</span></td>
                                        <td class="text-muted small">{{ class_basename($l->entity_type ?? '') }}#{{ $l->entity_id ?? '—' }}</td>
                                        <td class="text-muted">{{ $l->actor?->name ?? 'system' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="text-muted p-3">No system logs.</td></tr>
                                @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer">{{ $systemLogs->links() }}</div>
                </div>
            </div>
        </div>
    </div>
@endsection

