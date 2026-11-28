@extends('accounting::layouts.app')

@section('title', 'Attachment Details')

@section('header-buttons')
    <div class="btn-group" role="group">
        <a href="{{ route('accounting.attachments.download', $attachment) }}" class="btn btn-primary">
            <i class="fas fa-download me-2"></i>Download
        </a>
        <a href="{{ route('accounting.attachments.index', [$attachment->attachable_type, $attachment->attachable_id]) }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Attachments
        </a>
    </div>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-file me-2"></i>
                    Attachment Details
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="30%">File Name:</th>
                                <td>{{ $attachment->filename }}</td>
                            </tr>
                            <tr>
                                <th>File Type:</th>
                                <td>
                                    <span class="badge bg-secondary">{{ $attachment->mime_type }}</span>
                                </td>
                            </tr>
                            <tr>
                                <th>File Size:</th>
                                <td>{{ number_format($attachment->size / 1024, 2) }} KB</td>
                            </tr>
                            <tr>
                                <th>Uploaded:</th>
                                <td>{{ $attachment->created_at->format('M d, Y H:i:s') }}</td>
                            </tr>
                            <tr>
                                <th>Last Modified:</th>
                                <td>{{ $attachment->updated_at->format('M d, Y H:i:s') }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <div class="text-center">
                            @if(in_array($attachment->mime_type, ['image/jpeg', 'image/png', 'image/gif']))
                                <img src="{{ Storage::url($attachment->path) }}" 
                                     class="img-fluid rounded" 
                                     alt="{{ $attachment->filename }}"
                                     style="max-height: 300px;">
                            @elseif($attachment->mime_type === 'application/pdf')
                                <div class="bg-light p-4 rounded">
                                    <i class="fas fa-file-pdf fa-4x text-danger"></i>
                                    <p class="mt-2 mb-0">PDF Document</p>
                                </div>
                            @else
                                <div class="bg-light p-4 rounded">
                                    <i class="fas fa-file fa-4x text-muted"></i>
                                    <p class="mt-2 mb-0">Document</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <div class="d-flex justify-content-between">
                    <div>
                        <h6>Actions</h6>
                        <div class="btn-group" role="group">
                            <a href="{{ route('accounting.attachments.download', $attachment) }}" 
                               class="btn btn-outline-primary">
                                <i class="fas fa-download me-2"></i>Download
                            </a>
                            <button type="button" 
                                    class="btn btn-outline-info" 
                                    onclick="copyToClipboard('{{ route('accounting.attachments.download', $attachment) }}')">
                                <i class="fas fa-link me-2"></i>Copy Link
                            </button>
                        </div>
                    </div>
                    
                    <div>
                        <h6>Danger Zone</h6>
                        <form action="{{ route('accounting.attachments.destroy', $attachment) }}" 
                              method="POST" 
                              class="d-inline"
                              onsubmit="return confirm('Are you sure you want to delete this attachment? This action cannot be undone.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger">
                                <i class="fas fa-trash me-2"></i>Delete Attachment
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    Related Information
                </h6>
            </div>
            <div class="card-body">
                <p><strong>Attached to:</strong> {{ ucfirst($attachment->attachable_type) }}</p>
                <p><strong>Entity ID:</strong> {{ $attachment->attachable_id }}</p>
                
                @if($attachment->attachable)
                    <hr>
                    <h6>Entity Details</h6>
                    <p><strong>Name:</strong> {{ $attachment->attachable->name ?? $attachment->attachable->reference ?? 'N/A' }}</p>
                    @if(isset($attachment->attachable->email))
                        <p><strong>Email:</strong> {{ $attachment->attachable->email }}</p>
                    @endif
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
function copyToClipboard(text) {
    navigator.clipboard.writeText(text).then(function() {
        alert('Link copied to clipboard!');
    }, function(err) {
        console.error('Could not copy text: ', err);
    });
}
</script>
@endsection 