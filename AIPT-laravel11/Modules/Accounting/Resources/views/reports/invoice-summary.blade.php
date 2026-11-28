@extends('accounting::layouts.app')

@section('title', 'Invoice Summary')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-file-invoice me-2"></i>Invoice Summary
                    </h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        This is a placeholder for the Invoice Summary. 
                        Please use the <a href="{{ route('accounting.financial-reports.profit-loss-statement') }}" class="alert-link">Profit & Loss Statement</a> for detailed financial analysis.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 