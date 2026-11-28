@extends('accounting::layouts.app')

@section('title', 'Sales Report')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-chart-pie me-2"></i>Sales Report
                    </h5>
                </div>
                <div class="card-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        This is a placeholder for the Sales Report. 
                        Please use the <a href="{{ route('accounting.financial-reports.profit-loss-statement') }}" class="alert-link">Profit & Loss Statement</a> for detailed financial analysis.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 