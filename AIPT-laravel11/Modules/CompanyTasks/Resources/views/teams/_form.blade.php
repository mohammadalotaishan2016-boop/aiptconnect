@php
    $team = $team ?? null;
    $selectedMembers = old('member_ids', $team ? $team->members->pluck('id')->all() : []);
@endphp

<div class="form-row">
    <div class="form-group col-md-4">
        <label>Department</label>
        <select class="form-control" name="department_id" required>
            @foreach($departments as $d)
                <option value="{{ $d->id }}" @selected((string) old('department_id', $team->department_id ?? '') === (string) $d->id)>{{ $d->department_name }}</option>
            @endforeach
        </select>
    </div>
    <div class="form-group col-md-4">
        <label>Name</label>
        <input class="form-control" name="name" required value="{{ old('name', $team->name ?? '') }}">
    </div>
    <div class="form-group col-md-4">
        <label>Lead</label>
        <select class="form-control" name="lead_user_id">
            <option value="">—</option>
            @foreach($users as $u)
                <option value="{{ $u->id }}" @selected((string) old('lead_user_id', $team->lead_user_id ?? '') === (string) $u->id)>{{ $u->name }}</option>
            @endforeach
        </select>
    </div>
</div>

<div class="form-group">
    <label>Members</label>
    <select class="form-control" name="member_ids[]" multiple size="10">
        @foreach($users as $u)
            <option value="{{ $u->id }}" @selected(in_array($u->id, $selectedMembers))>{{ $u->name }}</option>
        @endforeach
    </select>
    <small class="text-muted">Tip: Lead is auto-included as a member.</small>
</div>

