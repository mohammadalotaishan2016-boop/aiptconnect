@extends('accounting::layouts.app')

@section('title', 'Clients')

@section('header-buttons')

    <a href="{{ route('accounting.clients.export', request()->only('search')) }}" class="btn btn-outline-success">
        <i class="fas fa-file-excel me-2"></i>Export Excel
    </a>
    @can('account-import-clint')
    <button class="btn btn-success"
        data-bs-toggle="modal"
        data-bs-target="#importModal">
    <i class="fa fa-upload"></i> Import Clients
</button>
@endcan
    <a href="{{ route('accounting.clients.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-2"></i> Add New Client
    </a>

    <!-- Statement of Account Excel import -->
    <form action="{{ route('accounting.clients.import') }}" method="POST" enctype="multipart/form-data" class="d-flex align-items-center gap-2 mb-0 flex-wrap">
        @csrf
        <input type="file" name="file" accept=".xlsx,.xls" class="form-control" style="max-width: 220px;" required>
        <label class="mb-0 d-flex align-items-center gap-1">
            <input type="checkbox" name="preview" value="1" {{ old('preview') ? 'checked' : '' }}> Preview only
        </label>
        <label class="mb-0 d-flex align-items-center gap-1">
            <input type="checkbox" name="update_existing" value="1" {{ old('update_existing', true) ? 'checked' : '' }}> Update existing invoices
        </label>
        <button type="submit" class="btn btn-success">
            <i class="fas fa-file-import me-1"></i> Import statement
        </button>
    </form>
</div>
@endsection


@section('content')
@if(session('import_result'))
    @php $ir = session('import_result'); @endphp
    <div class="alert {{ ($ir['success'] ?? false) ? 'alert-info' : 'alert-warning' }} alert-dismissible fade show">
        <strong>{{ $ir['message'] ?? 'Import completed.' }}</strong>
        @if(!empty($ir['invoices_created']) || !empty($ir['invoices_updated']) || !empty($ir['lines_created']))
            <div class="mt-2 small">
                @if(!empty($ir['statement_id']))
                    <a href="{{ route('accounting.statements.show', $ir['statement_id']) }}" class="alert-link">View statement</a>
                    @if(!empty($ir['client_id']))
                        · <a href="{{ route('accounting.clients.show', $ir['client_id']) }}" class="alert-link">View client</a>
                    @endif
                @endif
            </div>
        @endif
        @if(!empty($ir['errors']))
            <div class="mt-2">
                <strong>Row errors:</strong>
                <ul class="mb-0 mt-1 small">
                    @foreach($ir['errors'] as $row => $msg)
                        <li>Row {{ $row }}: {{ $msg }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @if(!empty($ir['warnings']))
            <div class="mt-2 small text-muted">
                <strong>Warnings:</strong>
                <ul class="mb-0 mt-1">
                    @foreach($ir['warnings'] as $row => $msg)
                        <li>Row {{ $row }}: {{ $msg }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif
<div class="card">
    <div class="card-header">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h5 class="mb-0">
                    <i class="fas fa-users me-2"></i>
                    Clients Management
                </h5>
            </div>
            <div class="col-md-6">
                <form action="{{ route('accounting.clients.index') }}" method="GET" class="input-group" role="search">
                    <input type="text" class="form-control" name="search" id="searchInput" placeholder="Search by reference, name, email, phone..." value="{{ old('search', $search ?? '') }}">
                    <button class="btn btn-outline-secondary" type="submit" id="searchBtn">
                        <i class="fas fa-search"></i>
                    </button>
                    @if(!empty($search))
                        <a href="{{ route('accounting.clients.index') }}" class="btn btn-outline-secondary" type="button" title="Clear search">Clear</a>
                    @endif
                </form>
            </div>
        </div>
    </div>
    <div class="card-body">
        @if($clients->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover" id="clientsTable">
                    <thead class="table-light">
                        <tr>
                            <th>Reference</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Country</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($clients as $client)
                            <tr>
                                <td>
                                    <span class="badge bg-primary">{{ $client->reference }}</span>
                                </td>
                                <td>
                                    <strong>{{ $client->name }}</strong>
                                </td>
                                <td>
                                    @if($client->email)
                                        <a href="mailto:{{ $client->email }}" class="text-decoration-none">
                                            {{ $client->email }}
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($client->phone)
                                        <a href="tel:{{ $client->phone }}" class="text-decoration-none">
                                            {{ $client->phone }}
                                        </a>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($client->country)
                                        <span class="badge bg-info">{{ $client->country->country_name }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if($client->trashed())
                                        <span class="badge bg-danger">Deleted</span>
                                    @else
                                        <span class="badge bg-success">Active</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="btn-group" role="group">
                                        <a href="{{ route('accounting.clients.show', $client) }}" 
                                           class="btn btn-sm btn-outline-primary" 
                                           title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('accounting.clients.edit', $client) }}" 
                                           class="btn btn-sm btn-outline-warning" 
                                           title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        @if($client->trashed())
                                            <form action="{{ route('accounting.clients.restore', $client->id) }}" 
                                                  method="POST" 
                                                  class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-outline-success" title="Restore">
                                                    <i class="fas fa-undo"></i>
                                                </button>
                                            </form>
                                        @else
                                            <form action="{{ route('accounting.clients.destroy', $client) }}" 
                                                  method="POST" 
                                                  class="d-inline"
                                                  onsubmit="return confirm('Are you sure you want to delete this client?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            <div class="d-flex justify-content-between align-items-center mt-3">
                <div class="text-muted">
                    Showing {{ $clients->count() }} of {{ $clients->total() }} clients
                </div>
                @if($clients->hasPages())
                    {{ $clients->links() }}
                @endif
            </div>
        @else
            <div class="text-center py-5">
                <i class="fas fa-users fa-3x text-muted mb-3"></i>
                <h5 class="text-muted">No clients found</h5>
                <p class="text-muted">Get started by adding your first client.</p>
                <a href="{{ route('accounting.clients.create') }}" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add New Client
                </a>
            </div>



        @endif
    </div>
</div>
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <form action="{{ route('accounting.clients.importClients') }}"
                  method="POST"
                  enctype="multipart/form-data">
                @csrf

                <div class="modal-header">
                    <h5 class="modal-title">Import Clients</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>

                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label">Excel File</label>
                        <input type="file"
                               name="file"
                               class="form-control"
                               required>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">
                        Upload
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const table = document.getElementById('clientsTable');
    if (!table) return;
    const tbody = table.getElementsByTagName('tbody')[0];
    if (!tbody) return;
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;

    var rows = tbody.getElementsByTagName('tr');
    function filterCurrentPage() {
        var term = searchInput.value.toLowerCase();
        for (var i = 0; i < rows.length; i++) {
            var found = term === '' || rows[i].textContent.toLowerCase().indexOf(term) !== -1;
            rows[i].style.display = found ? '' : 'none';
        }
    }
    searchInput.addEventListener('input', filterCurrentPage);
});


</script>
@endsection