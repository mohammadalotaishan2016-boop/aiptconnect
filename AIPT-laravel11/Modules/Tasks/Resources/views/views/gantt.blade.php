@extends('tasks::layouts.app')

@section('title', $workspace->name . ' · Gantt')

@push('head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/frappe-gantt@0.6.1/dist/frappe-gantt.css">
@endpush

@section('topbar')
    <div class="d-flex align-items-center gap-2"><h5 class="mb-0">{{ $workspace->name }}</h5><span class="text-muted">· Gantt</span></div>
    <div class="ms-auto d-flex gap-2">
        <button class="btn-tk-ghost btn-sm" data-mode="Day">Day</button>
        <button class="btn-tk-ghost btn-sm" data-mode="Week">Week</button>
        <button class="btn-tk-ghost btn-sm" data-mode="Month">Month</button>
    </div>
@endsection

@section('content')
    <div class="tk-card tk-card-padded">
        <svg id="gantt"></svg>
        <div id="gantt-empty" class="text-center text-muted py-5" style="display:none;">No tasks have a start or due date yet.</div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/frappe-gantt@0.6.1/dist/frappe-gantt.umd.js"></script>
<script>
    (async function () {
        const r = await fetch('{{ route('tasks.gantt.feed', $workspace) }}', { credentials: 'same-origin' });
        const tasks = await r.json();
        if (!tasks.length) {
            document.getElementById('gantt').style.display = 'none';
            document.getElementById('gantt-empty').style.display = 'block';
            return;
        }
        const gantt = new Gantt('#gantt', tasks, {
            view_mode: 'Week',
            on_click: t => { if (t && t.id) window.location = '{{ url('tasks/' . $workspace->id . '/tasks/') }}/' + t.id; },
            custom_popup_html: function (task) {
                return `<div style="padding:10px;background:#fff;border-radius:8px;box-shadow:0 8px 20px rgba(0,0,0,.15);">
                    <strong>${task.name}</strong><br>
                    <small>${task.start} → ${task.end}</small><br>
                    <small>Progress: ${task.progress}%</small>
                </div>`;
            }
        });
        document.querySelectorAll('[data-mode]').forEach(b => b.addEventListener('click', () => gantt.change_view_mode(b.dataset.mode)));
    })();
</script>
@endpush
