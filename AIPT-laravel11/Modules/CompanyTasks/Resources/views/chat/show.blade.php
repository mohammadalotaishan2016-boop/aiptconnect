@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between">
                <div>
                    <strong>Thread #{{ $thread->id }}</strong>
                    <span class="badge badge-light border ml-2">{{ $thread->type }}</span>
                    @if($thread->ticket)
                        <span class="ml-2 text-muted">Ticket:</span>
                        <a href="{{ route('companytasks.tickets.show', $thread->ticket) }}">#{{ $thread->ticket->id }} — {{ $thread->ticket->title }}</a>
                    @endif
                </div>
                <div class="text-muted small">
                    Participants: {{ $thread->participants->pluck('user.name')->filter()->implode(', ') }}
                </div>
            </div>
            <div class="card-body" style="max-height: 420px; overflow: auto;">
                @forelse($thread->messages as $m)
                    <div class="mb-3">
                        <div class="d-flex justify-content-between">
                            <strong>{{ $m->user?->name ?? 'system' }}</strong>
                            <small class="text-muted">{{ $m->created_at?->format('Y-m-d H:i') }}</small>
                        </div>
                        @if($m->type === 'voice')
                            <div class="text-muted">Voice message</div>
                        @else
                            <div style="white-space: pre-wrap;">{{ $m->body }}</div>
                        @endif
                        @if($m->attachments->count())
                            <div class="mt-2">
                                @foreach($m->attachments as $a)
                                    <a class="badge badge-light border" href="{{ route('companytasks.chat.attachments.download', [$thread, $m, $a]) }}">
                                        {{ $a->kind }}: {{ $a->filename }}
                                    </a>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="text-muted">No messages yet.</div>
                @endforelse
            </div>
            <div class="card-footer">
                <form method="post" action="{{ route('companytasks.chat.messages.send', $thread) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="form-group mb-2">
                        <textarea name="body" class="form-control" rows="2" placeholder="Write a message..."></textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6 mb-2">
                            <label class="small text-muted mb-1">Attachments</label>
                            <input type="file" name="attachments[]" class="form-control" multiple>
                        </div>
                        <div class="form-group col-md-6 mb-2">
                            <label class="small text-muted mb-1">Voice (upload)</label>
                            <input type="file" name="voice" class="form-control" accept="audio/*">
                        </div>
                    </div>
                    <button class="btn btn-primary btn-sm">Send</button>
                </form>
            </div>
        </div>
    </div>
@endsection

