@php
    $ticket = $ticket ?? null;
@endphp

<div class="form-row">
    <div class="form-group col-md-8">
        <label>Title</label>
        <input type="text" name="title" class="form-control" value="{{ old('title', $ticket->title ?? '') }}" required>
    </div>
    <div class="form-group col-md-4">
        <label>Assignee</label>
        <select name="current_assignee_id" class="form-control">
            <option value="">—</option>
            @foreach($users as $u)
                <option value="{{ $u->id }}" @selected((string) old('current_assignee_id', $ticket->current_assignee_id ?? '') === (string) $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="form-group">
    <label>Description</label>
    <textarea name="description" class="form-control" rows="4">{{ old('description', $ticket->description ?? '') }}</textarea>
</div>

<div class="form-row">
    <div class="form-group col-md-3">
        <label>Status</label>
        <select name="status" class="form-control" required>
            @foreach(['draft','open','in_progress','blocked','done','cancelled'] as $s)
                <option value="{{ $s }}" @selected(old('status', $ticket->status ?? 'open') === $s)>{{ $s }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group col-md-3">
        <label>Priority</label>
        <select name="priority" class="form-control" required>
            @foreach(['low','medium','high','urgent'] as $p)
                <option value="{{ $p }}" @selected(old('priority', $ticket->priority ?? 'medium') === $p)>{{ $p }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group col-md-3">
        <label>Due at</label>
        <input type="datetime-local" name="due_at" class="form-control"
               value="{{ old('due_at', isset($ticket?->due_at) ? $ticket->due_at->format('Y-m-d\\TH:i') : '') }}">
    </div>
    <div class="form-group col-md-3">
        <label>Department</label>
        <input type="number" name="department_id" class="form-control" value="{{ old('department_id', $ticket->department_id ?? '') }}" placeholder="dept id">
    </div>
</div>

