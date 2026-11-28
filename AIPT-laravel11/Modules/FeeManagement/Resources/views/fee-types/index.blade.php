@extends('feemanagement::layouts.master')

@section('title', 'Procedures')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-list-ul"></i> Procedures</h2>
            <p class="text-muted mb-0">Manage procedures within categories</p>
        </div>
        <div>
            <a href="{{ route('feemanagement.fee-types.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Procedure
            </a>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-3">
    <div class="card-body">
        <form method="GET" action="{{ route('feemanagement.fee-types.index') }}" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Status</label>
                <select name="is_active" class="form-select">
                    <option value="">All</option>
                    <option value="1" {{ request('is_active') === '1' ? 'selected' : '' }}>Active</option>
                    <option value="0" {{ request('is_active') === '0' ? 'selected' : '' }}>Inactive</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <div class="d-grid gap-2">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-funnel"></i> Filter
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Procedures List -->
<div class="card">
    <div class="card-body">
        @if($feeTypes->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Category</th>
                            <th>Countries</th>
                            <th>Recurring</th>
                            <th>Taxable</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($feeTypes as $feeType)
                        <tr>
                            <td>
                                <strong>{{ $feeType->name }}</strong>
                                @if($feeType->description)
                                    <br><small class="text-muted">{{ Str::limit($feeType->description, 50) }}</small>
                                @endif
                            </td>
                            <td><span class="badge bg-secondary">{{ $feeType->code }}</span></td>
                            <td>
                                <a href="{{ route('feemanagement.categories.show', $feeType->category_id) }}">
                                    {{ $feeType->category->name }}
                                </a>
                            </td>
                            <td>
                                @php
                                    // Collect unique countries from both official and attorney fees
                                    $countries = collect();
                                    foreach($feeType->officialFees as $fee) {
                                        if($fee->country) {
                                            $countries->push($fee->country);
                                        }
                                    }
                                    foreach($feeType->attorneyFees as $fee) {
                                        if($fee->country) {
                                            $countries->push($fee->country);
                                        }
                                    }
                                    $uniqueCountries = $countries->unique('id')->take(3);
                                    $totalCountries = $countries->unique('id')->count();
                                @endphp
                                
                                @if($uniqueCountries->count() > 0)
                                    @foreach($uniqueCountries as $country)
                                        <span class="badge bg-info me-1 mb-1" title="{{ $country->name }}">
                                            <i class="bi bi-geo-alt"></i> {{ $country->name }}
                                        </span>
                                    @endforeach
                                    @if($totalCountries > 3)
                                        <span class="badge bg-secondary">+{{ $totalCountries - 3 }} more</span>
                                    @endif
                                @else
                                    <small class="text-muted">No countries</small>
                                @endif
                            </td>
                            <td>
                                @if($feeType->is_recurring)
                                    <i class="bi bi-check-circle text-success"></i>
                                    <small class="text-muted">({{ $feeType->recurring_period_months }} mo)</small>
                                @else
                                    <i class="bi bi-x-circle text-secondary"></i>
                                @endif
                            </td>
                            <td>
                                @if($feeType->is_taxable)
                                    <i class="bi bi-check-circle text-success"></i>
                                    <small class="text-muted">({{ $feeType->tax_percentage }}%)</small>
                                @else
                                    <i class="bi bi-x-circle text-secondary"></i>
                                @endif
                            </td>
                            <td>
                                @if($feeType->is_active)
                                    <span class="badge bg-success">Active</span>
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('feemanagement.fee-types.show', $feeType->id) }}" class="btn btn-outline-primary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('feemanagement.fee-types.edit', $feeType->id) }}" class="btn btn-outline-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route('feemanagement.fee-types.destroy', $feeType->id) }}" method="POST" style="display:inline;" onsubmit="return confirmDelete(this)">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $feeTypes->links() }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                <p class="text-muted mt-3">No procedures found.</p>
                <a href="{{ route('feemanagement.fee-types.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Create First Procedure
                </a>
            </div>
        @endif
    </div>
</div>
@endsection

