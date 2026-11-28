@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Kanban — {{ $board->name }}</strong>
                <a href="{{ route('companytasks.tickets.create') }}" class="btn btn-sm btn-primary">New ticket</a>
            </div>
            <div class="card-body">
                <div class="row" id="ct-kanban">
                    @foreach($columns as $col)
                        @php($colTickets = $ticketsByColumn->get($col->id, collect()))
                        <div class="col-md-3 mb-3">
                            <div class="border rounded p-2 bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <strong>{{ $col->name }}</strong>
                                    <span class="badge badge-pill badge-secondary">{{ $colTickets->count() }}</span>
                                </div>
                                <div class="ct-dropzone" data-column-id="{{ $col->id }}" style="min-height: 180px;">
                                    @foreach($colTickets as $t)
                                        <div class="card mb-2 ct-card" draggable="true" data-ticket-id="{{ $t->id }}">
                                            <div class="card-body p-2">
                                                <div class="small text-muted">#{{ $t->id }}</div>
                                                <div class="font-weight-bold">
                                                    <a href="{{ route('companytasks.tickets.show', $t) }}">{{ $t->title }}</a>
                                                </div>
                                                <div class="small">
                                                    <span class="badge badge-light border">{{ $t->priority }}</span>
                                                    @if($t->due_at)
                                                        <span class="badge badge-light border">Due {{ $t->due_at->format('m-d') }}</span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var dragTicketId = null;
            function csrf() {
                var m = document.querySelector('meta[name="csrf-token"]');
                return m ? m.getAttribute('content') : '';
            }
            document.querySelectorAll('.ct-card').forEach(function (card) {
                card.addEventListener('dragstart', function (e) {
                    dragTicketId = card.getAttribute('data-ticket-id');
                    e.dataTransfer.effectAllowed = 'move';
                });
            });
            document.querySelectorAll('.ct-dropzone').forEach(function (zone) {
                zone.addEventListener('dragover', function (e) {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'move';
                });
                zone.addEventListener('drop', function (e) {
                    e.preventDefault();
                    var toColumnId = zone.getAttribute('data-column-id');
                    if (!dragTicketId || !toColumnId) return;
                    fetch("{{ url('/companytasks/kanban/tickets') }}/" + dragTicketId + "/move", {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf(),
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({to_column_id: parseInt(toColumnId, 10)})
                    }).then(function (r) {
                        if (!r.ok) return r.json().then(function (j) { throw j; });
                        window.location.reload();
                    }).catch(function (err) {
                        alert((err && err.message) ? err.message : 'Move failed.');
                    });
                });
            });
        })();
    </script>
@endsection

