<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Manage System Updates</title>
    @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    @include('layouts.navbar')
    @include('layouts.main-sidebar')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid d-flex justify-content-between align-items-center">
                <h1 class="m-0">System Updates</h1>
                <div>
                    <a href="{{ route('system-updates.index') }}" class="btn btn-outline-secondary btn-sm">What's New</a>
                    <a href="{{ route('system-updates.create') }}" class="btn btn-primary btn-sm">
                        <i class="fas fa-plus"></i> New Update
                    </a>
                </div>
            </div>
        </section>
        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                <div class="card">
                    <div class="card-body table-responsive p-0">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Module</th>
                                    <th>Status</th>
                                    <th>Ack required</th>
                                    <th>Confirmed</th>
                                    <th>Published</th>
                                    <th style="width: 280px;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($updates as $update)
                                    <tr>
                                        <td>
                                            <strong>{{ $update->title }}</strong>
                                            <div class="small text-muted">{{ \Illuminate\Support\Str::limit($update->summary, 80) }}</div>
                                        </td>
                                        <td>
                                            @forelse($update->moduleLabels() as $label)
                                                <span class="badge badge-info mr-1">{{ $label }}</span>
                                            @empty
                                                —
                                            @endforelse
                                        </td>
                                        <td>
                                            @if($update->is_published)
                                                <span class="badge badge-success">Published</span>
                                            @else
                                                <span class="badge badge-secondary">Draft</span>
                                            @endif
                                        </td>
                                        <td>{{ $update->requires_acknowledgement ? 'Yes' : 'No' }}</td>
                                        <td>
                                            {{ $update->acknowledgements_count }}
                                            <span class="text-muted">/ {{ $activeUsers }}</span>
                                        </td>
                                        <td>{{ optional($update->published_at)->format('Y-m-d H:i') ?: '—' }}</td>
                                        <td>
                                            <a href="{{ route('system-updates.acknowledgements', $update) }}" class="btn btn-xs btn-info">Report</a>
                                            <a href="{{ route('system-updates.edit', $update) }}" class="btn btn-xs btn-warning">Edit</a>
                                            @if($update->is_published)
                                                <form action="{{ route('system-updates.unpublish', $update) }}" method="POST" class="d-inline">@csrf
                                                    <button class="btn btn-xs btn-secondary" type="submit">Unpublish</button>
                                                </form>
                                            @else
                                                <form action="{{ route('system-updates.publish', $update) }}" method="POST" class="d-inline">@csrf
                                                    <button class="btn btn-xs btn-success" type="submit">Publish</button>
                                                </form>
                                            @endif
                                            <form action="{{ route('system-updates.destroy', $update) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Delete this update?');">
                                                @csrf @method('DELETE')
                                                <button class="btn btn-xs btn-danger" type="submit">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">No updates yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if($updates->hasPages())
                        <div class="card-footer">{{ $updates->links() }}</div>
                    @endif
                </div>
            </div>
        </section>
    </div>
    @include('layouts.footer')
</div>
@include('layouts.footerscript')
</body>
</html>
