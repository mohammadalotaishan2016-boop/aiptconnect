@extends('accounting::layouts.app')

@section('title', 'Client Details')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <h5 class="mb-0">
                            <i class="fas fa-user me-2"></i>
                            Client Details
                        </h5>
                    </div>
                    <div class="col-md-6 text-end">
                        <a href="{{ route('accounting.clients.show', $client->id) }}" class="btn btn-primary">
                            <i class="fas fa-eye me-2"></i>View Full Client
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Client Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Name:</strong></td>
                                <td>{{ $client->name }}</td>
                            </tr>
                            <tr>
                                <td><strong>Email:</strong></td>
                                <td>{{ $client->email ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Phone:</strong></td>
                                <td>{{ $client->phone ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Address:</strong></td>
                                <td>{{ $client->address ?? 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <span class="badge {{ $client->is_active ? 'bg-success' : 'bg-secondary' }}">
                                        {{ $client->is_active ? 'Active' : 'Inactive' }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Statistics</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Total Invoices:</strong></td>
                                <td>{{ $client->invoices_count ?? 0 }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Statements:</strong></td>
                                <td>{{ $client->statements_count ?? 0 }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Attachments:</strong></td>
                                <td>{{ $client->attachments_count ?? 0 }}</td>
                            </tr>
                            <tr>
                                <td><strong>Created:</strong></td>
                                <td>{{ $client->created_at ? $client->created_at->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Last Updated:</strong></td>
                                <td>{{ $client->updated_at ? $client->updated_at->format('M d, Y') : 'N/A' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
