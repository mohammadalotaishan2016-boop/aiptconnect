@extends('accounting::layouts.app')

@section('title', 'Statement Details')

@section('header-buttons')
    <a href="{{ route('accounting.statements.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Statements
    </a>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between mb-4">
                    <div>
                        <h4>Statement Details</h4>
                        <p class="text-muted">Statement ID: {{ $statement->id }}</p>
                    </div>
                    <div class="text-end">
                        <h3>${{ number_format($statement->opening_balance_usd, 2) }}</h3>
                        <p class="text-muted">Opening Balance (USD)</p>
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <h6>Statement Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Period Start:</strong></td>
                                <td>{{ $statement->period_start->format('F j, Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Period End:</strong></td>
                                <td>{{ $statement->period_end ? $statement->period_end->format('F j, Y') : 'Ongoing' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Opening Balance (USD):</strong></td>
                                <td>${{ number_format($statement->opening_balance_usd, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Opening Balance (SAR):</strong></td>
                                <td>SAR {{ number_format($statement->opening_balance_sar, 2) }}</td>
                            </tr>
                            <tr>
                                <td><strong>Created:</strong></td>
                                <td>{{ $statement->created_at->format('F j, Y g:i A') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Updated:</strong></td>
                                <td>{{ $statement->updated_at->format('F j, Y g:i A') }}</td>
                            </tr>
                        </table>
                    </div>
                    
                    <div class="col-md-6">
                        <h6>Client Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Client:</strong></td>
                                <td>
                                    <a href="{{ route('accounting.clients.show', $statement->client) }}">
                                        {{ $statement->client->name }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Client Reference:</strong></td>
                                <td>{{ $statement->client->reference }}</td>
                            </tr>
                            <tr>
                                <td><strong>Country:</strong></td>
                                <td>
                                    @if($statement->country)
                                        <span class="badge bg-info">{{ $statement->country->country_name }}</span>
                                    @else
                                        <span class="text-muted">Not specified</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Client Email:</strong></td>
                                <td>{{ $statement->client->email ?? 'Not provided' }}</td>
                            </tr>
                            <tr>
                                <td><strong>Client Phone:</strong></td>
                                <td>{{ $statement->client->phone ?? 'Not provided' }}</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Statement Lines -->
        <div class="card shadow-sm mt-4">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <h6 class="mb-0">
                        <i class="fas fa-list me-2"></i>Statement Lines
                    </h6>
                    <a href="{{ route('accounting.statements.statement_lines.create', $statement) }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-2"></i>Add Line
                    </a>
                </div>
            </div>
            <div class="card-body">
                @if($statement->statementLines && $statement->statementLines->count() > 0)
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Date</th>
                                    <th>Particulars</th>
                                    <th>Filing No.</th>
                                    <th>Official Fees</th>
                                    <th>Attorney Fees</th>
                                    <th>Total Fees</th>
                                    <th>Balance (USD)</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($statement->statementLines as $line)
                                    <tr>
                                        <td>{{ $line->date->format('M d, Y') }}</td>
                                        <td>{{ Str::limit($line->particulars, 50) }}</td>
                                        <td>{{ $line->filing_no ?? '—' }}</td>
                                        <td>${{ number_format($line->official_fees, 2) }}</td>
                                        <td>${{ number_format($line->attorney_fees, 2) }}</td>
                                        <td>${{ number_format($line->total_fees, 2) }}</td>
                                        <td>${{ number_format($line->balance_usd, 2) }}</td>
                                        <td>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <a href="{{ route('accounting.statement_lines.show', $line) }}" class="btn btn-outline-primary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('accounting.statement_lines.edit', $line) }}" class="btn btn-outline-warning">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-4">
                        <i class="fas fa-list fa-2x text-muted mb-3"></i>
                        <h6 class="text-muted">No statement lines found</h6>
                        <p class="text-muted">Add statement lines to track transactions and fees.</p>
                        <a href="{{ route('accounting.statements.statement_lines.create', $statement) }}" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Add First Line
                        </a>
                    </div>
                @endif
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <h5 class="card-title">Quick Actions</h5>
                <div class="d-grid gap-2">
                    <a href="{{ route('accounting.statements.edit', $statement) }}" class="btn btn-outline-primary text-start">
                        <i class="fas fa-edit me-2"></i> Edit Statement
                    </a>
                    <a href="{{ route('accounting.clients.show', $statement->client) }}" class="btn btn-outline-info text-start">
                        <i class="fas fa-user me-2"></i> View Client
                    </a>
                    <a href="{{ route('accounting.statements.statement_lines.create', $statement) }}" class="btn btn-outline-success text-start">
                        <i class="fas fa-plus me-2"></i> Add Statement Line
                    </a>
                    <a href="{{ route('accounting.statements.export-excel', $statement) }}" class="btn btn-outline-warning text-start">
                        <i class="fas fa-file-excel me-2"></i> Export to Excel
                    </a>
                    <a href="{{ route('accounting.statements.export-atb', $statement) }}" class="btn btn-outline-info text-start">
                        <i class="fas fa-file-alt me-2"></i> Export Client Format
                    </a>
                    <a href="{{ route('accounting.statements.export-atb-pdf', $statement) }}" class="btn btn-outline-danger text-start">
                        <i class="fas fa-file-pdf me-2"></i> Export Client PDF
                    </a>
                    <a href="{{ route('accounting.attachments.create', ['statements', $statement->id]) }}" class="btn btn-outline-secondary text-start">
                        <i class="fas fa-paperclip me-2"></i> Upload Attachment
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card shadow-sm mt-3">
            <div class="card-body">
                <h5 class="card-title">Summary</h5>
                <div class="row text-center">
                    <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-primary mb-1">{{ $statement->statementLines->count() }}</h4>
                            <small class="text-muted">Total Lines</small>
                        </div>
                    </div>
      <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-primary mb-1">{{ money(
    $statement->statementLines->sum('debit_usd')
    - 
    $statement->statementLines->sum('credit_usd'),
    'USD'
); }}</h4>
                            <small class="text-muted">Balance:</small>
                        </div>
                    </div>
                           
                     <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-primary mb-1">{{ money($statement->statementLines->sum('debit_usd'), 'USD') }}</h4>
                            <small class="text-muted">debit:</small>
                        </div>
                    </div>
                           

                    
                    <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-success mb-1">${{ number_format($statement->statementLines->sum('total_fees'), 2) }}</h4>
                            <small class="text-muted">Total Fees</small>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-info mb-1">${{ number_format($statement->statementLines->sum('official_fees'), 2) }}</h4>
                            <small class="text-muted">Official Fees</small>
                        </div>
                    </div>
                    <div class="col-6 mb-3">
                        <div class="border rounded p-3">
                            <h4 class="text-warning mb-1">${{ number_format($statement->statementLines->sum('attorney_fees'), 2) }}</h4>
                            <small class="text-muted">Attorney Fees</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        @if($statement->attachments && $statement->attachments->count() > 0)
        <div class="card shadow-sm mt-3">
            <div class="card-body">
                <h5 class="card-title">Attachments</h5>
                <div class="list-group list-group-flush">
                    @foreach($statement->attachments->take(5) as $attachment)
                        <div class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <i class="fas fa-file me-2"></i>
                                <small>{{ Str::limit($attachment->filename, 25) }}</small>
                            </div>
                            <a href="{{ route('accounting.attachments.download', $attachment) }}" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-download"></i>
                            </a>
                        </div>
                    @endforeach
                </div>
                @if($statement->attachments->count() > 5)
                    <div class="text-center mt-2">
                        <a href="{{ route('accounting.attachments.index', ['statement', $statement->id]) }}" class="btn btn-sm btn-outline-secondary">
                            View All ({{ $statement->attachments->count() }})
                        </a>
                    </div>
                @endif
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
