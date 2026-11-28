@extends('accounting::layouts.app')

@section('title', 'Services')

@section('header-buttons')
    <a href="{{ route('accounting.services.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i>Add Service
    </a>
@endsection

@section('content')
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0">
                    <i class="fas fa-cogs me-2"></i>
                    Services Management
                </h5>
            </div>
            <div class="col-md-6">
                <div class="input-group">
                    <input type="text" class="form-control" id="searchInput" placeholder="Search services...">
                    <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                        <i class="fas fa-search"></i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="card-body">
        @if($services->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover" id="servicesTable">
                    <thead class="table-light">
                        <tr>
                            <th>Service Name</th>
                            <th>Section</th>
                            <th>Description</th>
                            <th>Invoice Items</th>
                            <th>Added By</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($services as $service)
                            <tr>
                                <td>
                                    <strong>{{ $service->service_name }}</strong>
                                </td>
                                <td>
                                    @if($service->section)
                                        <span class="badge bg-info">{{ $service->section->section_name }}</span>
                                    @else
                                        <span class="text-muted">No section</span>
                                    @endif
                                </td>
                                <td>
                                    @if($service->description)
                                        {{ Str::limit($service->description, 50) }}
                                    @else
                                        <span class="text-muted">No description</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-secondary">{{ $service->invoiceItems->count() }}</span>
                                    <small class="text-muted">items</small>
                                </td>
                                <td>
                                    @if($service->addedBy)
                                        {{ $service->addedBy->name }}
                                    @else
                                        <span class="text-muted">System</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('accounting.services.show', $service) }}" 
                                           class="btn btn-sm btn-outline-primary" 
                                           title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('accounting.services.edit', $service) }}" 
                                           class="btn btn-sm btn-outline-warning" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="{{ route('accounting.services.invoice_items.index', $service) }}" 
                                           class="btn btn-sm btn-outline-info" 
                                           title="View Invoice Items">
                                            <i class="fas fa-list"></i>
                                        </a>
                                        <form action="{{ route('accounting.services.destroy', $service) }}" 
                                              method="POST" 
                                              class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to delete this service?')">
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
                    Showing {{ $services->count() }} of {{ $services->total() }} services
                </div>
                @if($services->hasPages())
                    {{ $services->links() }}
                @endif
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-cogs fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No services found</h5>
                <p class="text-muted">Get started by adding your first service.</p>
                <a href="{{ route('accounting.services.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add First Service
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
                <h4 class="text-primary mb-1">{{ $services->count() }}</h4>
                <small class="text-muted">Total Services</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-success">
            <div class="card-body text-center">
                <h4 class="text-success mb-1">{{ $services->sum(function($s) { return $s->invoiceItems->count(); }) }}</h4>
                <small class="text-muted">Invoice Items</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-info">
            <div class="card-body text-center">
                <h4 class="text-info mb-1">{{ $services->where('acc_sections_id', '!=', null)->count() }}</h4>
                <small class="text-muted">With Section</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-left-warning">
            <div class="card-body text-center">
                <h4 class="text-warning mb-1">{{ $services->where('description', '!=', null)->count() }}</h4>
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
    const table = document.getElementById('servicesTable');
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