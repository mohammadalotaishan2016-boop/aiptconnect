@extends('tasks::layouts.app')

@section('title', $workspace->name . ' · Timeline')

@push('head')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/vis-timeline@7.7.3/standalone/umd/vis-timeline-graph2d.min.css">
@endpush

@section('topbar')
    <div class="d-flex align-items-center gap-2"><h5 class="mb-0">{{ $workspace->name }}</h5><span class="text-muted">· Timeline</span></div>
@endsection

@section('content')
    <div class="tk-card tk-card-padded">
        <div id="vis-timeline" style="height: 70vh;"></div>
    </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/vis-timeline@7.7.3/standalone/umd/vis-timeline-graph2d.min.js"></script>
<script>
    (async function () {
        const r = await fetch('{{ route('tasks.timeline.feed', $workspace) }}', { credentials: 'same-origin' });
        const data = await r.json();
        const items = new vis.DataSet(data.items || []);
        const groups = new vis.DataSet(data.groups || []);
        const container = document.getElementById('vis-timeline');
        const t = new vis.Timeline(container, items, groups, {
            stack: true,
            zoomKey: 'ctrlKey',
            margin: { item: 8 },
            tooltip: { followMouse: true },
        });
        t.on('select', function (props) {
            if (props.items && props.items[0]) {
                window.location = '{{ url('tasks/' . $workspace->id . '/tasks/') }}/' + props.items[0];
            }
        });
    })();
</script>
@endpush
