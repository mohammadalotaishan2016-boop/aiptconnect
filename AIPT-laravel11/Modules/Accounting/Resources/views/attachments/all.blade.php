@extends('accounting::layouts.app')

@section('title', 'All Attachments')

@section('header-buttons')
    <a href="{{ route('accounting.dashboard') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Dashboard
    </a>
@endsection

@section('content')
<div class="card shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h5 class="card-title">All Attachments</h5>
            <div class="text-muted">
                Total: {{ $attachments->total() }} attachments
            </div>
        </div>
        
        <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
                    <tr>
                        <th>File Name</th>
                        <th>Type</th>
                        <th>Size</th>
                        <th>Attached To</th>
                        <th>Uploaded At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attachments as $attachment)
                        <tr>
                            <td>{{ $attachment->filename }}</td>
                            <td>{{ $attachment->mime_type }}</td>
                            <td>{{ $attachment->size_for_humans ?? number_format($attachment->size / 1024, 2) . ' KB' }}</td>
                            <td>
                                @if($attachment->attachable)
                                    @switch(class_basename($attachment->attachable))
                                        @case('Invoice')
                                            <a href="{{ route('accounting.invoices.show', $attachment->attachable) }}">
                                                Invoice #{{ $attachment->attachable->invoice_number }}
                                            </a>
                                            @break
                                        @case('Client')
                                            <a href="{{ route('accounting.clients.show', $attachment->attachable) }}">
                                                {{ $attachment->attachable->name }}
                                            </a>
                                            @break
                                        @case('Statement')
                                            <a href="{{ route('accounting.statements.show', $attachment->attachable) }}">
                                                Statement #{{ $attachment->attachable->id }}
                                            </a>
                                            @break
                                        @default
                                            {{ class_basename($attachment->attachable) }} #{{ $attachment->attachable->id }}
                                    @endswitch
                                @else
                                    <span class="text-muted">Unknown</span>
                                @endif
                            </td>
                            <td>{{ $attachment->created_at->format('M d, Y H:i') }}</td>
                            <td>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('accounting.attachments.download', $attachment) }}" 
                                       class="btn btn-sm btn-light" title="Download">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    <a href="{{ route('accounting.attachments.show', $attachment) }}" 
                                       class="btn btn-sm btn-light" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <form action="{{ route('accounting.attachments.destroy', $attachment) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" 
                                                onclick="return confirm('Are you sure you want to delete this attachment?')"
                                                title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-4">No attachments found</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        <div class="d-flex justify-content-center mt-3">
            {{ $attachments->links() }}
        </div>
    </div>
</div>
@endsection 