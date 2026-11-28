@extends('clientportal::layouts.admin-master')

@section('title', $update->title)

@section('content')
<div class="container-fluid">
    <div class="mb-3 d-flex flex-wrap gap-2">
        <a href="{{ route('admin.client-portal.updates.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back
        </a>
        <div class="btn-group">
            <button type="button" class="btn btn-danger dropdown-toggle" data-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-file-pdf me-2"></i>Download PDF
            </button>
            <div class="dropdown-menu">
                <a class="dropdown-item" href="{{ route('admin.client-portal.updates.pdf', ['update' => $update, 'content' => 'summary']) }}">Summary only</a>
                <a class="dropdown-item" href="{{ route('admin.client-portal.updates.pdf', ['update' => $update, 'content' => 'full']) }}">Summary &amp; full explanation</a>
            </div>
        </div>
        <a href="{{ route('admin.client-portal.updates.edit', $update) }}" class="btn btn-warning">
            <i class="fas fa-edit me-2"></i>Edit
        </a>
        <a href="{{ route('admin.client-portal.updates.acknowledgements', $update) }}" class="btn btn-info">
            <i class="fas fa-clipboard-check me-2"></i>Confirmation report
        </a>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="mb-0">{{ $update->title }}</h5>
            <div>
                @if($update->is_published)
                    <span class="badge bg-success">Published</span>
                @else
                    <span class="badge bg-secondary">Draft</span>
                @endif
                @if($update->audience === 'all')
                    <span class="badge bg-primary">All clients</span>
                @else
                    <span class="badge bg-info text-dark">{{ $recipientCount }} {{ \Illuminate\Support\Str::plural('client', $recipientCount) }}</span>
                @endif
                @if($update->requires_acknowledgement)
                    <span class="badge bg-warning text-dark">Confirmation required</span>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3 text-muted small">
                <div class="col-md-4">
                    Published: {{ optional($update->published_at)->format('Y-m-d H:i') ?: '—' }}
                </div>
                <div class="col-md-4">
                    Created by: {{ optional($update->creator)->name ?? '—' }}
                </div>
                <div class="col-md-4">
                    Confirmed: {{ $update->acknowledgements_count }} / {{ $recipientCount }}
                </div>
            </div>

            <h6>Summary</h6>
            <p>{{ $update->summary }}</p>

            <h6>Full explanation</h6>
            <div class="border rounded p-3 bg-light" style="white-space: pre-wrap;">{{ $update->body }}</div>

            @if($update->audience === 'selected')
                <h6 class="mt-4">Recipients</h6>
                <ul class="mb-0">
                    @forelse($update->targets as $target)
                        <li>
                            {{ optional($target->client)->company_name ?: optional($target->client)->username ?: ('#'.$target->portal_client_id) }}
                            @if($target->client)
                                <span class="text-muted">— {{ $target->client->email }}</span>
                            @endif
                        </li>
                    @empty
                        <li class="text-muted">No clients selected.</li>
                    @endforelse
                </ul>
            @endif
        </div>
    </div>
</div>
@endsection
