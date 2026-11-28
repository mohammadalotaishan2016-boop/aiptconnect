@extends('accounting::layouts.app')
@section('title', 'Tax Report')
@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Tax Report</h1>
    <form class="row g-3 mb-4">
        <div class="col-md-3">
            <label for="date_from" class="form-label">From</label>
            <input type="date" class="form-control" id="date_from" name="date_from">
        </div>
        <div class="col-md-3">
            <label for="date_to" class="form-label">To</label>
            <input type="date" class="form-control" id="date_to" name="date_to">
        </div>
        <div class="col-md-3">
            <label for="tax_type" class="form-label">Tax Type</label>
            <select class="form-select select2" id="tax_type" name="tax_type" style="width:100%">
                <option selected>All Taxes</option>
                <option>Sales Tax</option>
                <option>Income Tax</option>
                <option>VAT</option>
            </select>
        </div>
        <div class="col-md-3 align-self-end">
            <button type="submit" class="btn btn-primary w-100">View</button>
        </div>
    </form>
    <div class="card mb-4">
        <div class="card-header">Summary</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><strong>Total Tax Collected:</strong> $1,200.00</div>
                <div class="col-md-3"><strong>Total Tax Paid:</strong> $1,000.00</div>
                <div class="col-md-3"><strong>Tax Rate:</strong> 10%</div>
                <div class="col-md-3"><strong>Outstanding:</strong> $200.00</div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Tax Details</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Invoice #</th>
                            <th>Tax Type</th>
                            <th>Taxable Amount</th>
                            <th>Tax Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>2024-07-01</td>
                            <td>INV-001</td>
                            <td>Sales Tax</td>
                            <td>$1,000.00</td>
                            <td>$100.00</td>
                            <td><span class="badge bg-success">Paid</span></td>
                        </tr>
                        <tr>
                            <td>2024-07-02</td>
                            <td>INV-002</td>
                            <td>VAT</td>
                            <td>$800.00</td>
                            <td>$80.00</td>
                            <td><span class="badge bg-warning">Pending</span></td>
                        </tr>
                        <tr>
                            <td>2024-07-03</td>
                            <td>INV-003</td>
                            <td>Sales Tax</td>
                            <td>$1,200.00</td>
                            <td>$120.00</td>
                            <td><span class="badge bg-success">Paid</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection 