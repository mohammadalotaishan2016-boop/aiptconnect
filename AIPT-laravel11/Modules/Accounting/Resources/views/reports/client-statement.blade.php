@extends('accounting::layouts.app')
@section('title', 'Client Statement Report')
@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Client Statement Report</h1>
    <form class="row g-3 mb-4">
        <div class="col-md-3">
            <label for="client" class="form-label">Client</label>
            <select class="form-select select2" id="client" name="client" style="width:100%">
                <option selected>Select Client</option>
                <option>Client A</option>
                <option>Client B</option>
                <option>Client C</option>
            </select>
        </div>
        <div class="col-md-3">
            <label for="date_from" class="form-label">From</label>
            <input type="date" class="form-control" id="date_from" name="date_from">
        </div>
        <div class="col-md-3">
            <label for="date_to" class="form-label">To</label>
            <input type="date" class="form-control" id="date_to" name="date_to">
        </div>
        <div class="col-md-3 align-self-end">
            <button type="submit" class="btn btn-primary w-100">View</button>
        </div>
    </form>
    <div class="card mb-4">
        <div class="card-header">Client Summary</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><strong>Client:</strong> Client A</div>
                <div class="col-md-3"><strong>Opening Balance:</strong> $0.00</div>
                <div class="col-md-3"><strong>Total Charges:</strong> $5,000.00</div>
                <div class="col-md-3"><strong>Total Payments:</strong> $3,000.00</div>
            </div>
            <div class="row mt-3">
                <div class="col-md-3"><strong>Current Balance:</strong> $2,000.00</div>
                <div class="col-md-3"><strong>Overdue Amount:</strong> $500.00</div>
                <div class="col-md-3"><strong>Credit Limit:</strong> $10,000.00</td>
                <div class="col-md-3"><strong>Available Credit:</strong> $8,000.00</div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Account Activity</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Reference</th>
                            <th>Debit</th>
                            <th>Credit</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>2024-07-01</td>
                            <td>Invoice INV-001</td>
                            <td>INV-001</td>
                            <td>$1,000.00</td>
                            <td>-</td>
                            <td>$1,000.00</td>
                        </tr>
                        <tr>
                            <td>2024-07-02</td>
                            <td>Payment</td>
                            <td>PAY-001</td>
                            <td>-</td>
                            <td>$500.00</td>
                            <td>$500.00</td>
                        </tr>
                        <tr>
                            <td>2024-07-03</td>
                            <td>Invoice INV-002</td>
                            <td>INV-002</td>
                            <td>$1,500.00</td>
                            <td>-</td>
                            <td>$2,000.00</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection 