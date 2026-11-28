@extends('accounting::layouts.app')

@section('title', 'Country Details')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0">
                            <i class="fas fa-globe me-2"></i>
                            Country Details
                        </h5>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="{{ route('accounting.statements.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left me-2"></i>Back to Statements
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Country Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Name:</strong></td>
                                <td>{{ $country->name }}</td>
                            </tr>
                            <tr>
                                <td><strong>Code:</strong></td>
                                <td>{{ $country->code }}</td>
                            </tr>
                            <tr>
                                <td><strong>ISO Code:</strong></td>
                                <td>{{ $country->iso_code ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Currency:</strong></td>
                                <td>{{ $country->currency ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <span class="badge {{ $country->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $country->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Statistics</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Total Statements:</strong></td>
                                <td>{{ $country->statements_count ?? 0 }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Clients:</strong></td>
                                <td>{{ $country->clients_count ?? 0 }}</td>
                            </tr>
                            <tr>
                                <td><strong>Created:</strong></td>
                                <td>{{ $country->created_at ? $country->created_at->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Last Updated:</strong></td>
                                <td>{{ $country->updated_at ? $country->updated_at->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
