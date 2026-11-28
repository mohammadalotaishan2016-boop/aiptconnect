@extends('accounting::layouts.app')

@section('title', 'Accounts Receivable Aging')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-warning text-dark">
                    <h5 class="mb-0">
                        <i class="fas fa-clock me-2"></i>Accounts Receivable Aging
                    </h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        This is a placeholder for the Accounts Receivable Aging report. 
                        Please use the <a href="{{ route('accounting.financial-reports.aging-report') }}" class="alert-link">Aging Report</a> for detailed aging analysis.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 