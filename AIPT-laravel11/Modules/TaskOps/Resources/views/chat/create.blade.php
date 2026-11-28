@extends('taskops::layouts.master')

@section('title', 'New chat')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-3">
    <div>
        <h1 class="h3 font-weight-bold mb-1">New chat</h1>
        <p class="text-ops-muted small mb-0">Start a DM or group chat.</p>
    </div>
    <a class="btn btn-sm btn-outline-light" href="{{ route('taskops.chat.index') }}">Back</a>
</div>

<div class="card taskops-card">
    <div class="card-body">
        <form method="POST" action="{{ route('taskops.chat.store') }}">
            @csrf
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label>Type</label>
                    <select class="form-control" name="type">
                        <option value="dm">dm</option>
                        <option value="group">group</option>
                    </select>
                </div>
                <div class="form-group col-md-9">
                    <label>Group title (optional)</label>
                    <input class="form-control" name="title" placeholder="Only used for group chats">
                </div>
            </div>
            <div class="form-group">
                <label>Participants</label>
                <select name="participant_ids[]" class="form-control" multiple size="12" required>
                    @foreach($users as $u)
                        @if((int)$u->id === (int)auth()->id()) @continue @endif
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                    @endforeach
                </select>
                <div class="text-ops-muted small mt-1">For DM, only the first selected user will be used.</div>
            </div>
            <button class="btn btn-sm btn-primary">Create</button>
        </form>
    </div>
</div>
@endsection

