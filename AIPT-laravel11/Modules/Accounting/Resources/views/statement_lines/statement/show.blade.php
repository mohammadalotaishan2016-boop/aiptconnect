@extends('accounting::layouts.app')

@section('title', 'Statement Details')

@section('header-buttons')
    <a href="{{ route('accounting.statement_lines.show', $statementLine) }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Statement Line
    </a>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card shadow-sm">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-file-alt me-2"></i>
                    Statement Details for Line #{{ $statementLine->id }}
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <h6 class="text-muted">Statement Information</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Statement ID:</strong></td>
                                <td>{{ $statement->id }}</td>
                            </tr>
                            <tr>
                                <td><strong>Client:</strong></td>
                                <td>
                                    <a href="{{ route('accounting.clients.show', $statement->client) }}">
                                        {{ $statement->client->name }}
                                    </a>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Country:</strong></td>
                                <td>{{ $statement->country->country_name }}</td>
                            </tr>
                            <tr>
                                <td><strong>Period Start:</strong></td>
                                <td>{{ $statement->period_start->format('M d, Y') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Period End:</strong></td>
                                <td>{{ $statement->period_end ? $statement->period_end->format('M d, Y') : 'Ongoing' }}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h6 class="text-muted">Financial Summary</h6>
                        <table class="table table-borderless">
                            <tr>
                                <td><strong>Total Lines:</strong></td>
                                <td>{{ $statement->statementLines->count() }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Fees:</strong></td>
                                <td>{{ money($statement->statementLines->sum('total_fees'), 'SAR') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Balance SAR:</strong></td>
                                <td>{{ money($statement->statementLines->sum('balance_sar'), 'SAR') }}</td>
                            </tr>
                            <tr>
                                <td><strong>Total Balance USD:</strong></td>
                                <td>{{ money($statement->statementLines->sum('balance_usd'), 'USD') }}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                @if($statement->notes)
                <div class="mt-4">
                    <h6 class="text-muted">Notes</h6>
                    <div class="alert alert-light">
                        {{ $statement->notes }}
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-cogs me-2"></i>
                    Quick Actions
                </h6>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2">
                    <a href="{{ route('accounting.statements.show', $statement) }}" class="btn btn-outline-primary text-start">
                        <i class="fas fa-eye me-2"></i> View Full Statement
                    </a>
                    <a href="{{ route('accounting.statements.statement_lines.index', $statement) }}" class="btn btn-outline-info text-start">
                        <i class="fas fa-list me-2"></i> View All Statement Lines
                    </a>
                    <a href="{{ route('accounting.statements.statement_lines.create', $statement) }}" class="btn btn-outline-success text-start">
                        <i class="fas fa-plus me-2"></i> Add Statement Line
                    </a>
                    <a href="{{ route('accounting.statements.edit', $statement) }}" class="btn btn-outline-warning text-start">
                        <i class="fas fa-edit me-2"></i> Edit Statement
                    </a>
                </div>
            </div>
        </div>
        
        <div class="card shadow-sm mt-3">
            <div class="card-header">
                <h6 class="mb-0">
                    <i class="fas fa-info-circle me-2"></i>
                    Statement Line Information
                </h6>
            </div>
            <div class="card-body">
                <p><strong>Line ID:</strong> {{ $statementLine->id }}</p>
                <p><strong>Date:</strong> {{ $statementLine->date->format('M d, Y') }}</p>
                <p><strong>Particulars:</strong> {{ $statementLine->particulars }}</p>
                <p><strong>Total Fees:</strong> {{ money($statementLine->total_fees, 'SAR') }}</p>
            </div>
        </div>
    </div>
</div>
@endsection
