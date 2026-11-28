@extends('trademarks::layouts.master')

@section('content')
<style>
    .poa-hero {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 3rem 2rem;
        border-radius: 15px;
        margin-bottom: 2rem;
        box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
    }

    .stats-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
        box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        transition: all 0.3s ease;
    }

    .stats-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 5px 20px rgba(0,0,0,0.12);
    }

    .stat-value {
        font-size: 2.5rem;
        font-weight: 700;
        background: linear-gradient(135deg, #667eea, #764ba2);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .template-card {
        background: white;
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1rem;
        border-left: 4px solid #667eea;
        transition: all 0.3s ease;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    }

    .template-card:hover {
        transform: translateX(5px);
        box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    }

    .country-badge {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 0.4rem 1rem;
        border-radius: 20px;
        font-size: 0.85rem;
        font-weight: 600;
        display: inline-block;
    }

    .status-badge {
        padding: 0.3rem 0.8rem;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: 600;
    }

    .status-active {
        background: #d4edda;
        color: #155724;
    }

    .status-inactive {
        background: #f8d7da;
        color: #721c24;
    }

    .action-btn {
        padding: 0.4rem 1rem;
        border-radius: 8px;
        margin: 0.2rem;
        font-size: 0.85rem;
        transition: all 0.3s ease;
        border: none;
    }

    .btn-view {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
    }

    .btn-edit {
        background: linear-gradient(135deg, #f093fb, #f5576c);
        color: white;
    }

    .btn-generate {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        color: white;
    }

    .btn-delete {
        background: linear-gradient(135deg, #fa709a, #fee140);
        color: white;
    }

    .action-btn:hover {
        transform: scale(1.05);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }

    .create-btn {
        background: linear-gradient(135deg, #667eea, #764ba2);
        color: white;
        padding: 0.8rem 2rem;
        border-radius: 25px;
        border: none;
        font-weight: 600;
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        transition: all 0.3s ease;
    }

    .create-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
        color: white;
    }

    .variable-badge {
        background: #e3f2fd;
        color: #1976d2;
        padding: 0.2rem 0.6rem;
        border-radius: 10px;
        font-size: 0.75rem;
        margin: 0.2rem;
        display: inline-block;
        font-family: 'Courier New', monospace;
    }

    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        background: white;
        border-radius: 15px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }

    .empty-icon {
        font-size: 4rem;
        color: #667eea;
        margin-bottom: 1rem;
    }
</style>

<div class="container-fluid">
    <!-- Hero Section -->
    <div class="poa-hero">
        <div class="row align-items-center">
            <div class="col-md-8">
                <h1 class="mb-2">
                    <i class="fas fa-file-contract"></i> Power of Attorney Templates
                </h1>
                <p class="mb-0" style="font-size: 1.1rem; opacity: 0.95;">
                    Manage and generate country-specific POA documents with dynamic variables
                </p>
            </div>
            <div class="col-md-4 text-md-right">
                <a href="{{ route('poa.create') }}" class="create-btn">
                    <i class="fas fa-plus-circle"></i> Create New Template
                </a>
                <a href="{{ route('poa.select') }}" class="create-btn" style="margin-left: 0.5rem;">
                    <i class="fas fa-magic"></i> Generate POA
                </a>
            </div>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row">
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stat-label text-muted mb-2">
                    <i class="fas fa-file-contract"></i> Total Templates
                </div>
                <div class="stat-value">{{ $templates->total() }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stat-label text-muted mb-2">
                    <i class="fas fa-check-circle"></i> Active Templates
                </div>
                <div class="stat-value">{{ $templates->where('is_active', true)->count() }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stat-label text-muted mb-2">
                    <i class="fas fa-globe"></i> Countries Covered
                </div>
                <div class="stat-value">{{ $templates->unique('country_id')->count() }}</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stats-card">
                <div class="stat-label text-muted mb-2">
                    <i class="fas fa-clock"></i> This Month
                </div>
                <div class="stat-value">{{ $templates->where('created_at', '>=', now()->startOfMonth())->count() }}</div>
            </div>
        </div>
    </div>

    <!-- Success/Error Messages -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle"></i> {{ session('error') }}
            <button type="button" class="close" data-dismiss="alert">&times;</button>
        </div>
    @endif

    <!-- Templates List -->
    @if($templates->count() > 0)
        @foreach($templates as $template)
            <div class="template-card">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h4 class="mb-2">
                            <i class="fas fa-file-alt text-primary"></i>
                            {{ $template->template_name }}
                        </h4>
                        <div class="mb-2">
                            <span class="country-badge">
                                <i class="fas fa-map-marker-alt"></i>
                                {{ $template->country->country_name ?? 'N/A' }}
                            </span>
                            <span class="status-badge {{ $template->is_active ? 'status-active' : 'status-inactive' }}">
                                <i class="fas fa-{{ $template->is_active ? 'check' : 'times' }}-circle"></i>
                                {{ $template->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        @if($template->description)
                            <p class="text-muted mb-2" style="font-size: 0.9rem;">
                                <i class="fas fa-info-circle"></i> {{ Str::limit($template->description, 100) }}
                            </p>
                        @endif
                        @if($template->available_variables && count($template->available_variables) > 0)
                            <div class="mb-2">
                                <small class="text-muted">Variables:</small>
                                @foreach($template->available_variables as $variable)
                                    <span class="variable-badge">{!! '{' . $variable . '}' !!}</span>
                                @endforeach
                            </div>
                        @endif
                        <small class="text-muted">
                            <i class="fas fa-user"></i> {{ $template->creator->name ?? 'N/A' }} •
                            <i class="fas fa-calendar"></i> {{ $template->created_at->format('M d, Y') }}
                        </small>
                    </div>
                    <div class="col-md-6 text-md-right">
                        <a href="{{ route('poa.show', $template->id) }}" class="action-btn btn-view">
                            <i class="fas fa-eye"></i> View
                        </a>
                        <a href="{{ route('poa.generate.form', $template->id) }}" class="action-btn btn-generate">
                            <i class="fas fa-magic"></i> Generate
                        </a>
                        <a href="{{ route('poa.edit', $template->id) }}" class="action-btn btn-edit">
                            <i class="fas fa-edit"></i> Edit
                        </a>
                        <button type="button" class="action-btn btn-delete" onclick="deleteTemplate({{ $template->id }})">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                        <form id="delete-form-{{ $template->id }}" action="{{ route('poa.destroy', $template->id) }}" method="POST" style="display: none;">
                            @csrf
                            @method('DELETE')
                        </form>
                    </div>
                </div>
            </div>
        @endforeach

        <!-- Pagination -->
        <div class="d-flex justify-content-center mt-4">
            {{ $templates->links() }}
        </div>
    @else
        <div class="empty-state">
            <div class="empty-icon">
                <i class="fas fa-file-contract"></i>
            </div>
            <h3>No POA Templates Yet</h3>
            <p class="text-muted">Start by creating your first Power of Attorney template</p>
            <a href="{{ route('poa.create') }}" class="create-btn mt-3">
                <i class="fas fa-plus-circle"></i> Create First Template
            </a>
        </div>
    @endif
</div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
function deleteTemplate(id) {
    Swal.fire({
        title: 'Are you sure?',
        text: "This will permanently delete the POA template!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById('delete-form-' + id).submit();
        }
    });
}
</script>
@endsection






