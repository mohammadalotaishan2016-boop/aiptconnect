@extends('accounting::layouts.app')

@section('title', 'Statement Attachments')

@section('header-buttons')
    <a href="{{ route('accounting.attachments.create', ['attachableType' => 'statements', 'attachableId' => $statement->id]) }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Attachment
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0">
                    <i class="fas fa-paperclip me-2"></i>
                    Attachments for Statement #{{ str_pad($statement->id, 6, '0', STR_PAD_LEFT) }}
                </h5>
            </div>
            <div class="col-md-6">
                <div class="input-group">
                    <input type="text" class="form-control" id="searchInput" placeholder="Search attachments...">
                    <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>File Name</th>
                        <th>Type</th>
                        <th>Size</th>
                        <th>Uploaded</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($attachments as $attachment)
                    <tr>
                        <td>{{ $attachment->id }}</td>
                        <td>
                            <a href="{{ route('accounting.attachments.show', $attachment->id) }}">
                                {{ $attachment->original_name }}
                            </a>
                        </td>
                        <td>
                            <span class="badge bg-info">{{ $attachment->mime_type }}</span>
                        </td>
                        <td>{{ number_format($attachment->size / 1024, 2) }} KB</td>
                        <td>{{ $attachment->created_at ? $attachment->created_at->format('M d, Y H:i') : 'N/A' }}</td>
                        <td>
                            <div class="btn-group" role="group">
                                <a href="{{ route('accounting.attachments.show', $attachment->id) }}" 
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="{{ route('accounting.attachments.download', $attachment->id) }}" 
                                   class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-download"></i>
                                </a>
                                <form action="{{ route('accounting.attachments.destroy', $attachment->id) }}" 
                                      method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger" 
                                            onclick="return confirm('Are you sure you want to delete this attachment?')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            <div class="text-muted">
                                <i class="fas fa-paperclip fa-2x mb-3"></i>
                                <p>No attachments found for this statement.</p>
                                <a href="{{ route('accounting.attachments.create', ['attachableType' => 'statements', 'attachableId' => $statement->id]) }}" 
                                   class="btn btn-primary">
                                    <i class="fas fa-plus me-2"></i>Add First Attachment
                                </a>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($attachments->hasPages())
    <div class="card-footer">
        <div class="d-flex justify-content-center">
            {{ $attachments->links() }}
        </div>
    </div>
    @endif
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const searchBtn = document.getElementById('searchBtn');
    const tableRows = document.querySelectorAll('tbody tr');

    function filterTable() {
        const searchTerm = searchInput.value.toLowerCase();
        
        tableRows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    }

    searchBtn.addEventListener('click', filterTable);
    searchInput.addEventListener('keyup', filterTable);
});
</script>
@endsection
