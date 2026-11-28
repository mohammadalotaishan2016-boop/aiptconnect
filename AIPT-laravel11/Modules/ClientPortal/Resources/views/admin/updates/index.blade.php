@extends('clientportal::layouts.admin-master')

@section('title', 'Client Updates')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <h2 class="card-title mb-2">
                            <i class="fas fa-bullhorn me-2 text-primary"></i>Client Updates
                        </h2>
                        <p class="text-muted mb-0">Announce a change to one client, a chosen group, or every portal client.</p>
                    </div>
                    <div class="d-flex gap-2 flex-wrap">
                        <a href="{{ route('admin.client-portal.clients.index') }}" class="btn btn-outline-secondary">
                            Portal Clients
                        </a>
                        @if (Route::has('admin.client-portal.updates.pdf-summary'))
                            <button type="submit" form="summaryPdfForm" class="btn btn-danger">
                                <i class="fas fa-file-pdf me-2"></i>Download PDF summary
                            </button>
                        @endif
                        <a href="{{ route('admin.client-portal.updates.create') }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>New Update
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            @if (Route::has('admin.client-portal.updates.pdf-summary'))
                <form id="summaryPdfForm" method="POST" action="{{ route('admin.client-portal.updates.pdf-summary') }}">
                    @csrf
                </form>
                <p class="text-muted small mb-2">Tick the updates to include, then download one PDF of their summaries.</p>
            @endif
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 36px;">
                                <input type="checkbox" id="selectAllUpdates" title="Select all updates on this page" aria-label="Select all updates on this page">
                            </th>
                            <th>Title</th>
                            <th>Audience</th>
                            <th>Status</th>
                            <th>Confirm</th>
                            <th>Confirmed</th>
                            <th>Published</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($updates as $update)
                            @php
                                $recipients = $update->audience === 'selected' ? $update->targets_count : $clientCount;
                            @endphp
                            <tr>
                                <td>
                                    <input type="checkbox" class="update-pdf-check" name="ids[]" value="{{ $update->id }}" form="summaryPdfForm" aria-label="Include {{ $update->title }} in the summary PDF">
                                </td>
                                <td>
                                    <strong>{{ $update->title }}</strong>
                                    <div class="small text-muted">{{ \Illuminate\Support\Str::limit($update->summary, 80) }}</div>
                                </td>
                                <td>
                                    @if($update->audience === 'all')
                                        <span class="badge bg-primary">All clients</span>
                                    @else
                                        <span class="badge bg-info text-dark">{{ $update->targets_count }} {{ \Illuminate\Support\Str::plural('client', $update->targets_count) }}</span>
                                    @endif
                                </td>
                                <td>
                                    @if($update->is_published)
                                        <span class="badge bg-success">Published</span>
                                    @else
                                        <span class="badge bg-secondary">Draft</span>
                                    @endif
                                </td>
                                <td>{{ $update->requires_acknowledgement ? 'Yes' : 'No' }}</td>
                                <td>{{ $update->acknowledgements_count }} <span class="text-muted">/ {{ $recipients }}</span></td>
                                <td>{{ optional($update->published_at)->format('Y-m-d H:i') ?: '—' }}</td>
                                <td class="text-nowrap">
                                    <a href="{{ route('admin.client-portal.updates.show', $update) }}" class="btn btn-sm btn-primary">View</a>
                                    <a href="{{ route('admin.client-portal.updates.pdf', $update) }}" class="btn btn-sm btn-outline-danger">PDF</a>
                                    <a href="{{ route('admin.client-portal.updates.acknowledgements', $update) }}" class="btn btn-sm btn-info">Report</a>
                                    <a href="{{ route('admin.client-portal.updates.edit', $update) }}" class="btn btn-sm btn-warning">Edit</a>
                                    @if($update->is_published)
                                        <form action="{{ route('admin.client-portal.updates.unpublish', $update) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-secondary" type="submit">Unpublish</button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.client-portal.updates.publish', $update) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button class="btn btn-sm btn-success" type="submit">Publish</button>
                                        </form>
                                    @endif
                                    <form action="{{ route('admin.client-portal.updates.destroy', $update) }}" method="POST" class="d-inline"
                                          onsubmit="return confirm('Delete this update?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No updates yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($updates->hasPages())
                <div class="d-flex justify-content-center mt-3">{{ $updates->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    (function () {
        var form = document.getElementById('summaryPdfForm');
        var selectAll = document.getElementById('selectAllUpdates');
        if (!form) {
            return;
        }

        form.addEventListener('submit', function (event) {
            if (!document.querySelector('.update-pdf-check:checked')) {
                event.preventDefault();
                alert('Select at least one update.');
            }
        });

        if (!selectAll) {
            return;
        }

        selectAll.addEventListener('change', function () {
            document.querySelectorAll('.update-pdf-check').forEach(function (box) {
                box.checked = selectAll.checked;
            });
        });

        document.querySelectorAll('.update-pdf-check').forEach(function (box) {
            box.addEventListener('change', function () {
                var boxes = document.querySelectorAll('.update-pdf-check');
                var checked = document.querySelectorAll('.update-pdf-check:checked');
                selectAll.checked = boxes.length > 0 && checked.length === boxes.length;
            });
        });
    })();
</script>
@endsection
