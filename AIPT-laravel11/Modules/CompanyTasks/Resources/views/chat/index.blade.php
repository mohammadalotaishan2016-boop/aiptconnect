@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header"><strong>Chat</strong></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 table-hover">
                        <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Type</th>
                            <th>Ticket</th>
                            <th>Participants</th>
                            <th>Updated</th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($threads as $th)
                            <tr>
                                <td><a href="{{ route('companytasks.chat.show', $th) }}">{{ $th->id }}</a></td>
                                <td><span class="badge badge-light border">{{ $th->type }}</span></td>
                                <td>
                                    @if($th->ticket)
                                        <a href="{{ route('companytasks.tickets.show', $th->ticket) }}">#{{ $th->ticket->id }}</a>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="text-muted small">
                                    {{ $th->participants->pluck('user.name')->filter()->take(4)->implode(', ') }}
                                </td>
                                <td class="text-muted">{{ $th->updated_at?->format('Y-m-d H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-muted p-3">No threads yet.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">{{ $threads->links() }}</div>
        </div>
    </div>
@endsection

