@extends('accounting::layouts.app')
@section('title', 'General Ledger Report')
@section('content')
<div class="container-fluid">
    <h1 class="mb-4">General Ledger Report</h1>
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
            <label for="account" class="form-label">Account</label>
            <select class="form-select select2" id="account" name="account" style="width:100%">
                <option selected>All Accounts</option>
                <option>Cash</option>
                <option>Receivables</option>
                <option>Payables</option>
            </select>
        </div>
        <div class="col-md-3 align-self-end">
            <button type="submit" class="btn btn-primary w-100">Filter</button>
        </div>
    </form>
    <div class="card mb-4">
        <div class="card-header">Summary</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4"><strong>Total Debits:</strong> $10,000.00</div>
                <div class="col-md-4"><strong>Total Credits:</strong> $9,500.00</div>
                <div class="col-md-4"><strong>Net Balance:</strong> $500.00</div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Ledger Entries</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Account</th>
                            <th>Description</th>
                            <th>Debit</th>
                            <th>Credit</th>
                            <th>Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>2024-07-01</td>
                            <td>Cash</td>
                            <td>Opening Balance</td>
                            <td>$1,000.00</td>
                            <td>-</td>
                            <td>$1,000.00</td>
                        </tr>
                        <tr>
                            <td>2024-07-02</td>
                            <td>Receivables</td>
                            <td>Invoice Payment</td>
                            <td>-</td>
                            <td>$500.00</td>
                            <td>$500.00</td>
                        </tr>
                        <tr>
                            <td>2024-07-03</td>
                            <td>Payables</td>
                            <td>Supplier Payment</td>
                            <td>$200.00</td>
                            <td>-</td>
                            <td>$700.00</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection 