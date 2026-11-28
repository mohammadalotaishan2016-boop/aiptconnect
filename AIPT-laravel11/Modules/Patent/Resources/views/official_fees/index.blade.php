@extends('patent::layouts.master')

@section('title', __('Official Fee Rules Management'))

@section('content')
<div class="container-fluid mt-4">
    <div class="card shadow">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-money-bill-wave me-2"></i>{{ __('Official Fee Rules Management') }}
            </h4>
            <div class="d-flex gap-2">
                <a href="{{ route('patent.official-fees.tutorial') }}" class="btn btn-warning btn-sm text-dark">
                    <i class="fas fa-graduation-cap me-1"></i> الدليل التدريبي (عربي)
                </a>
                <a href="{{ route('patent.official-fees.create') }}" class="btn btn-light btn-sm">
                    <i class="fas fa-plus me-1"></i>{{ __('Add New Rule') }}
                </a>
            </div>
        </div>

        <div class="card-body">
            <!-- Filters -->
            <form method="GET" action="{{ route('patent.official-fees.index') }}" class="mb-4">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">{{ __('Country') }}</label>
                        <select name="country_id" class="form-select">
                            <option value="">{{ __('All Countries') }}</option>
                            @foreach($countries as $country)
                                <option value="{{ $country->id }}" {{ request('country_id') == $country->id ? 'selected' : '' }}>
                                    {{ $country->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('Applicant Type') }}</label>
                        <select name="applicant_type" class="form-select">
                            <option value="">{{ __('All Types') }}</option>
                            @foreach($applicantTypes as $key => $label)
                                <option value="{{ $key }}" {{ request('applicant_type') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('Fee Year') }}</label>
                        <select name="fee_year" class="form-select">
                            <option value="">{{ __('All Years') }}</option>
                            @foreach($years as $year)
                                <option value="{{ $year }}" {{ request('fee_year') == $year ? 'selected' : '' }}>
                                    Year {{ $year }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('Status') }}</label>
                        <select name="status" class="form-select">
                            <option value="">{{ __('All Statuses') }}</option>
                            @foreach($statuses as $key => $label)
                                <option value="{{ $key }}" {{ request('status') == $key ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">{{ __('Search') }}</label>
                        <input type="text" name="search" class="form-control" placeholder="Search..." value="{{ request('search') }}">
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-filter"></i> {{ __('Filter') }}
                        </button>
                    </div>
                </div>
            </form>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            <!-- Table -->
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>{{ __('Country') }}</th>
                            <th>{{ __('Type') }}</th>
                            <th>{{ __('Fee Year') }}</th>
                            <th>{{ __('Due Date Rule') }}</th>
                            <th>{{ __('Official Fee') }}</th>
                            <th>{{ __('Penalties') }}</th>
                            <th>{{ __('Currency') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Created By') }}</th>
                            <th>{{ __('Actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rules as $index => $rule)
                            <tr>
                                <td>{{ $rules->firstItem() + $index }}</td>
                                <td>
                                    <span class="badge bg-info">{{ $rule->country->name ?? 'N/A' }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $rule->applicant_type == 'corporate' ? 'bg-primary' : 'bg-success' }}">
                                        {{ ucfirst($rule->applicant_type) }}
                                    </span>
                                </td>
                                <td><strong>Year {{ $rule->fee_year }}</strong></td>
                                <td>
                                    <small title="{{ $rule->due_date_summary }}">{{ \Illuminate\Support\Str::limit($rule->due_date_summary, 60) }}</small>
                                </td>
                                <td>
                                    <strong>{{ number_format($rule->official_fee, 2) }}</strong>
                                </td>
                                <td>
                                    @if($rule->hasPenaltyRules())
                                        <span class="badge bg-warning text-dark" title="{{ $rule->penalty_summary }}">{{ __('Tiered') }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>{{ $rule->currency }}</td>
                                <td>
                                    <span class="badge {{ $rule->status == 'active' ? 'bg-success' : 'bg-secondary' }}">
                                        {{ ucfirst($rule->status) }}
                                    </span>
                                </td>
                                <td>{{ $rule->creator->name ?? 'N/A' }}</td>
                                <td>
                                    <div class="btn-group btn-group-sm">
                                        <a href="{{ route('patent.official-fees.show', $rule->id) }}" 
                                           class="btn btn-info" title="{{ __('View') }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="{{ route('patent.official-fees.edit', $rule->id) }}" 
                                           class="btn btn-warning" title="{{ __('Edit') }}">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <form action="{{ route('patent.official-fees.destroy', $rule->id) }}" 
                                              method="POST" class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to delete this rule?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-danger" title="{{ __('Delete') }}">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center py-4">
                                    <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                    <p class="text-muted">No official fee rules found.</p>
                                    <a href="{{ route('patent.official-fees.create') }}" class="btn btn-primary">
                                        <i class="fas fa-plus me-1"></i>{{ __('Create First Rule') }}
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="mt-3">
                {{ $rules->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

