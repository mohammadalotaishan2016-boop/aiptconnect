@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <div>
                            <strong>#{{ $ticket->id }}</strong> — {{ $ticket->title }}
                            @if($ticket->parent_id)
                                <span class="badge badge-light border ml-2">Subticket of #{{ $ticket->parent_id }}</span>
                            @endif
                        </div>
                        <div class="btn-group">
                            <a href="{{ route('companytasks.tickets.edit', $ticket) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="d-flex flex-wrap mb-3">
                            <span class="badge badge-info mr-2">{{ $ticket->status }}</span>
                            <span class="badge badge-secondary mr-2">{{ $ticket->priority }}</span>
                            <span class="badge badge-light border mr-2">Assignee: {{ $ticket->assignee?->name ?? '—' }}</span>
                            <span class="badge badge-light border">Due: {{ $ticket->due_at?->format('Y-m-d H:i') ?? '—' }}</span>
                        </div>

                        <div class="mb-3">
                            <h6>Description</h6>
                            <div class="text-muted" style="white-space: pre-wrap;">{{ $ticket->description ?: '—' }}</div>
                        </div>

                        <hr>

                        <h6>Subtickets</h6>
                        <ul class="list-group mb-3">
                            @forelse($ticket->subtickets as $st)
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <a href="{{ route('companytasks.tickets.show', $st) }}">#{{ $st->id }} — {{ $st->title }}</a>
                                    <span class="badge badge-light border">{{ $st->status }}</span>
                                </li>
                            @empty
                                <li class="list-group-item text-muted">No subtickets.</li>
                            @endforelse
                        </ul>

                        <form method="post" action="{{ route('companytasks.tickets.subtickets.store', $ticket) }}" class="border rounded p-3">
                            @csrf
                            <h6 class="mb-2">Create subticket</h6>
                            <div class="form-row">
                                <div class="form-group col-md-6">
                                    <input class="form-control" name="title" placeholder="Subticket title" required>
                                </div>
                                <div class="form-group col-md-3">
                                    <select class="form-control" name="priority" required>
                                        @foreach(['low','medium','high','urgent'] as $p)
                                            <option value="{{ $p }}">{{ $p }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="form-group col-md-3">
                                    <select class="form-control" name="status" required>
                                        @foreach(['open','in_progress','blocked','done','cancelled','draft'] as $s)
                                            <option value="{{ $s }}">{{ $s }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <textarea class="form-control" name="description" rows="2" placeholder="Description (optional)"></textarea>
                            </div>
                            <button class="btn btn-sm btn-primary">Add subticket</button>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm mt-3">
                    <div class="card-header"><strong>Ticket chat</strong></div>
                    <div class="card-body">
                        @php($thread = $ticket->chatThread)
                        @if($thread)
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('companytasks.chat.show', $thread) }}">Open chat thread</a>
                        @else
                            <div class="text-muted">Chat thread will be created automatically when needed.</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-header"><strong>Assign</strong></div>
                    <div class="card-body">
                        <form method="post" action="{{ route('companytasks.tickets.assign', $ticket) }}">
                            @csrf
                            <div class="form-group">
                                <label>Assign to (user id)</label>
                                <input class="form-control" name="assigned_to" type="number" required>
                            </div>
                            <div class="form-group">
                                <label>Note</label>
                                <textarea class="form-control" name="note" rows="2"></textarea>
                            </div>
                            <button class="btn btn-primary btn-sm">Assign</button>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm mt-3">
                    <div class="card-header"><strong>Responsibilities</strong></div>
                    <div class="card-body">
                        <ul class="list-group mb-3">
                            @forelse($ticket->responsibilities as $r)
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <strong>{{ $r->user?->name ?? ('User#'.$r->user_id) }}</strong>
                                            <span class="badge badge-light border">{{ $r->role }}</span>
                                        </div>
                                        <form method="post" action="{{ route('companytasks.tickets.responsibilities.destroy', [$ticket, $r]) }}" onsubmit="return confirm('Remove responsibility?')">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-link text-danger">Remove</button>
                                        </form>
                                    </div>
                                    <div class="text-muted" style="white-space: pre-wrap;">{{ $r->responsibility_text }}</div>
                                </li>
                            @empty
                                <li class="list-group-item text-muted">No responsibilities set.</li>
                            @endforelse
                        </ul>

                        <form method="post" action="{{ route('companytasks.tickets.responsibilities.store', $ticket) }}" class="border rounded p-2">
                            @csrf
                            <div class="form-row">
                                <div class="form-group col-md-4">
                                    <input class="form-control" name="user_id" type="number" placeholder="user id" required>
                                </div>
                                <div class="form-group col-md-8">
                                    <select class="form-control" name="role" required>
                                        @foreach(['owner','reviewer','worker','observer'] as $role)
                                            <option value="{{ $role }}">{{ $role }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <textarea class="form-control" name="responsibility_text" rows="2" placeholder="Responsibility..." required></textarea>
                            </div>
                            <button class="btn btn-sm btn-outline-primary">Add</button>
                        </form>
                    </div>
                </div>

                <div class="card shadow-sm mt-3">
                    <div class="card-header"><strong>Manager evaluation</strong></div>
                    <div class="card-body">
                        <form method="post" action="{{ route('companytasks.tickets.review', $ticket) }}">
                            @csrf
                            <div class="form-group">
                                <label>Rating (1-5)</label>
                                <input class="form-control" name="rating" type="number" min="1" max="5" required>
                            </div>
                            <div class="form-group">
                                <label>Notes</label>
                                <textarea class="form-control" name="notes" rows="2"></textarea>
                            </div>
                            <button class="btn btn-sm btn-primary">Save review</button>
                        </form>
                        <hr>
                        <div class="small text-muted">Latest reviews</div>
                        <ul class="list-group mt-2">
                            @forelse($ticket->reviews->take(5) as $rev)
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between">
                                        <strong>{{ $rev->reviewer?->name ?? '—' }}</strong>
                                        <span class="badge badge-light border">{{ $rev->rating }}/5</span>
                                    </div>
                                    <div class="text-muted">{{ $rev->notes ?: '—' }}</div>
                                </li>
                            @empty
                                <li class="list-group-item text-muted">No reviews yet.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>

                <div class="card shadow-sm mt-3">
                    <div class="card-header"><strong>Audit timeline</strong></div>
                    <div class="card-body p-0">
                        <ul class="list-group list-group-flush">
                            @forelse($ticket->logs->take(12) as $log)
                                <li class="list-group-item">
                                    <div class="d-flex justify-content-between">
                                        <span class="badge badge-light border">{{ $log->action }}</span>
                                        <small class="text-muted">{{ $log->created_at?->format('Y-m-d H:i') }}</small>
                                    </div>
                                    <small class="text-muted">by {{ $log->actor?->name ?? 'system' }}</small>
                                </li>
                            @empty
                                <li class="list-group-item text-muted">No logs yet.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

