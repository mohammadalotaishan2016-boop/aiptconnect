@extends('accounting::layouts.app')

@section('title', 'Sections')

@section('header-buttons')
    <a href="{{ route('accounting.sections.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Section
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0">
                    <i class="fas fa-layer-group me-2"></i>
                    Sections Management
                </h5>
            </div>
            <div class="col-md-6">
                <div class="input-group">
                    <input type="text" class="form-control" id="searchInput" placeholder="Search sections...">
                    <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body">
        @if($sections->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover" id="sectionsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Section Name</th>
                            <th>Description</th>
                            <th>Services</th>
                            <th>Invoice Items</th>
                            <th>Added By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($sections as $section)
                            <tr>
                                <td>
                                    <strong>{{ $section->section_name }}</strong>
                                </td>
                                <td>
                                    @if($section->description)
                                        {{ Str::limit($section->description, 50) }}
                                    @else
                                        <span class="text-muted">No description</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-info">{{ $section->services->count() }}</span>
                                    <small class="text-muted">services</small>
                                </td>
                                <td>
                                    <span class="badge bg-secondary">{{ $section->invoiceItems ? $section->invoiceItems->count() : 0 }}</span>
                                    <small class="text-muted">items</small>
                                </td>
                                <td>
                                    @if($section->addedBy)
                                        {{ $section->addedBy->name }}
                                    @else
                                        <span class="text-muted">System</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('accounting.sections.show', $section) }}" 
                                           class="btn btn-sm btn-outline-primary" 
                                           title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('accounting.sections.edit', $section) }}" 
                                           class="btn btn-sm btn-outline-warning" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="{{ route('accounting.sections.services.index', $section) }}" 
                                           class="btn btn-sm btn-outline-info" 
                                           title="View Services">
                                            <i class="fas fa-cogs"></i>
                                        </a>
                                        <form action="{{ route('accounting.sections.destroy', $section) }}" 
                                              method="POST" 
                                              class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to delete this section?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">
                    Showing {{ $sections->count() }} of {{ $sections->total() }} sections
                </div>
                @if($sections->hasPages())
                    {{ $sections->links() }}
                @endif
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-layer-group fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No sections found</h5>
                <p class="text-muted">Get started by adding your first section.</p>
                <a href="{{ route('accounting.sections.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add First Section
                </a>
            </div>
        @endif
    </div>
</div>

<!-- Summary Cards -->
<div class="row mt-4">
    <div class="col-md-3">
        <div class="card border-left-primary">
            <div class="card-body text-center">
                <h4 class="text-primary mb-1">{{ $sections->count() }}</h4>
                <small class="text-muted">Total Sections</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-success">
            <div class="card-body text-center">
                <h4 class="text-success mb-1">{{ $sections->sum(function($s) { return $s->services->count(); }) }}</h4>
                <small class="text-muted">Total Services</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-info">
            <div class="card-body text-center">
                <h4 class="text-info mb-1">{{ $sections->sum(function($s) { return $s->invoiceItems->count(); }) }}</h4>
                <small class="text-muted">Invoice Items</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-warning">
            <div class="card-body text-center">
                <h4 class="text-warning mb-1">{{ $sections->where('description', '!=', null)->count() }}</h4>
                <small class="text-muted">With Description</small>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const searchBtn = document.getElementById('searchBtn');
    const table = document.getElementById('sectionsTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');

    function filterTable() {
        const searchTerm = searchInput.value.toLowerCase();
        
        for (let row of rows) {
            const cells = row.getElementsByTagName('td');
            let found = false;
            
            for (let cell of cells) {
                if (cell.textContent.toLowerCase().includes(searchTerm)) {
                    found = true;
                    break;
                }
            }
            
            row.style.display = found ? '' : 'none';
        }
    }

    searchInput.addEventListener('input', filterTable);
    searchBtn.addEventListener('click', filterTable);
});
</script>
@endsection