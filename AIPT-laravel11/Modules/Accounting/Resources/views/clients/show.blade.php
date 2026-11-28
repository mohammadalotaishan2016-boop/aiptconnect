@extends('accounting::layouts.app')

@section('title', 'Client Details')

@section('header-buttons')
    <div class="btn-group" role="group">
        <a href="{{ route('accounting.clients.edit', $client) }}" class="btn btn-warning">
            <i class="fas fa-edit me-2"></i>Edit Client
        </a>
        <a href="{{ route('accounting.clients.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left me-2"></i>Back to Clients
        </a>
    </div>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-user me-2"></i>
                    Client Information
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="35%">Reference:</th>
                                <td><span class="badge bg-primary">{{ $client->reference }}</span></td>
                            </tr>
                            <tr>
                                <th>Full Name:</th>
                                <td><strong>{{ $client->name }}</strong></td>
                            </tr>
                            <tr>
                                <th>Email:</th>
                                <td>
                                    @if($client->email)
                                        <a href="mailto:{{ $client->email }}" class="text-decoration-none">
                                            {{ $client->email }}
                                        </a>
                                    @else
                                        <span class="text-muted">Not provided</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Phone:</th>
                                <td>
                                    @if($client->phone)
                                        <a href="tel:{{ $client->phone }}" class="text-decoration-none">
                                            {{ $client->phone }}
                                        </a>
                                    @else
                                        <span class="text-muted">Not provided</span>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <table class="table table-borderless">
                            <tr>
                                <th width="35%">Country:</th>
                                <td>
                                    @if($client->country)
                                        <span class="badge bg-info">{{ $client->country->name ?? $client->country->country_name }}</span>
                                    @else
                                        <span class="text-muted">Not specified</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Client type:</th>
                                <td>
                                    <span class="badge bg-secondary">{{ \Modules\Accounting\Enums\ClientType::label($client->client_type ?? 'corporate') }}</span>
                                    <small class="text-muted">(for fee schedule lookup)</small>
                                </td>
                            </tr>
                            <tr>
                                <th>Status:</th>
                                <td>
                                    @if($client->trashed())
                                        <span class="badge bg-danger">Deleted</span>
                                    @else
                                        <span class="badge bg-success">Active</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <th>Created:</th>
                                <td>{{ $client->created_at->format('M d, Y H:i') }}</td>
                            </tr>
                            <tr>
                                <th>Last Updated:</th>
                                <td>{{ $client->updated_at->format('M d, Y H:i') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if($client->billing_address)
                    <hr>
                    <div class="mb-3">
                        <h6><i class="fas fa-map-marker-alt me-2"></i>Billing Address</h6>
                        <p class="mb-0">{{ $client->billing_address }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Related Data Tabs -->
        <div class="card mt-4">
            <div class="card-header">
                <ul class="nav nav-tabs card-header-tabs" id="clientTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="invoices-tab" data-bs-toggle="tab" data-bs-target="#invoices" type="button" role="tab">
                            <i class="fas fa-file-invoice me-2"></i>Invoices
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="statements-tab" data-bs-toggle="tab" data-bs-target="#statements" type="button" role="tab">
                            <i class="fas fa-file-alt me-2"></i>Statements
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="attachments-tab" data-bs-toggle="tab" data-bs-target="#attachments" type="button" role="tab">
                            <i class="fas fa-paperclip me-2"></i>Attachments
                        </button>
                    </li>
                </ul>
            </div>
            <div class="card-body">
                <div class="tab-content" id="clientTabsContent">
                    <div class="tab-pane fade show active" id="invoices" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Client Invoices</h6>
                            <a href="{{ route('accounting.clients.invoices.index', $client) }}" class="btn btn-sm btn-primary">
                                View All Invoices
                            </a>
                        </div>
                        @if($client->invoices->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Invoice #</th>
                                            <th>Date</th>
                                            <th>Amount</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($client->invoices->take(5) as $invoice)
                                            <tr>
                                                <td>{{ $invoice->invoice_number }}</td>
                                                <td>{{ $invoice->invoice_date->format('M d, Y') }}</td>
                                                <td>${{ number_format($invoice->gross_amount, 2) }}</td>
                                                <td>
                                                    <span class="badge bg-{{ $invoice->status === 'paid' ? 'success' : ($invoice->status === 'issued' ? 'warning' : 'secondary') }}">
                                                        {{ ucfirst($invoice->status) }}
                                                    </span>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted">No invoices found for this client.</p>
                        @endif
                    </div>

                    <div class="tab-pane fade" id="statements" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Client Statements</h6>
                            <a href="{{ route('accounting.clients.statements.index', $client) }}" class="btn btn-sm btn-primary">
                                View All Statements
                            </a>
                        </div>
                        @if($client->statements->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Period</th>
                                            <th>Opening Balance</th>
                                            <th>Lines</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($client->statements->take(5) as $statement)
                                            <tr>
                                                <td>{{ $statement->period_start->format('M d, Y') }} - {{ $statement->period_end ? $statement->period_end->format('M d, Y') : 'Ongoing' }}</td>
                                                <td>${{ number_format($statement->opening_balance_usd, 2) }}</td>
                                                <td>{{ $statement->statementLines->count() }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <p class="text-muted">No statements found for this client.</p>
                        @endif
                    </div>

                    <div class="tab-pane fade" id="attachments" role="tabpanel">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="mb-0">Client Attachments</h6>
                            <a href="{{ route('accounting.clients.attachments.index', $client) }}" class="btn btn-sm btn-primary">
                                View All Attachments
                            </a>
                        </div>
                        @if($client->attachments->count() > 0)
                            <div class="row">
                                @foreach($client->attachments->take(6) as $attachment)
                                    <div class="col-md-4 mb-3">
                                        <div class="card border">
                                            <div class="card-body text-center">
                                                <i class="fas fa-file fa-2x text-muted mb-2"></i>
                                                <p class="small mb-1">{{ Str::limit($attachment->filename, 20) }}</p>
                                                <small class="text-muted">{{ number_format($attachment->size / 1024, 1) }} KB</small>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-muted">No attachments found for this client.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-chart-bar me-2"></i>
                    Quick Stats
                </h6>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-primary mb-1">{{ $client->invoices->count() }}</h4>
                            <small class="text-muted">Invoices</small>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-success mb-1">{{ $client->statements->count() }}</h4>
                            <small class="text-muted">Statements</small>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-info mb-1">{{ $client->attachments->count() }}</h4>
                            <small class="text-muted">Attachments</small>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-warning mb-1">${{ number_format($client->invoices->sum('gross_amount'), 0) }}</h4>
                            <small class="text-muted">Total Billed</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mt-3">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-cogs me-2"></i>
                    Actions
                </h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="{{ route('accounting.invoices.create') }}?client_id={{ $client->id }}" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-plus me-2"></i>Create Invoice
                    </a>
                    <a href="{{ route('accounting.statements.create') }}?client_id={{ $client->id }}" class="btn btn-outline-info btn-sm">
                        <i class="fas fa-file-alt me-2"></i>Create Statement
                    </a>
                    <a href="{{ route('accounting.clients.attachments.index', $client) }}" class="btn btn-outline-secondary btn-sm">
                        <i class="fas fa-paperclip me-2"></i>Upload Attachment
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection