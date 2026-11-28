@extends('accounting::layouts.app')
@section('title', 'Expenses Report')
@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Expenses Report</h1>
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
            <label for="category" class="form-label">Category</label>
            <select class="form-select select2" id="category" name="category" style="width:100%">
                <option selected>All Categories</option>
                <option>Office Supplies</option>
                <option>Travel</option>
                <option>Marketing</option>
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
                <div class="col-md-3"><strong>Total Expenses:</strong> $5,000.00</div>
                <div class="col-md-3"><strong>Number of Expenses:</strong> 25</div>
                <div class="col-md-3"><strong>Average Expense:</strong> $200.00</div>
                <div class="col-md-3"><strong>Paid Amount:</strong> $4,500.00</div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Expenses Details</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>2024-07-01</td>
                            <td>Office Supplies</td>
                            <td>Office Supplies</td>
                            <td>$150.00</td>
                            <td><span class="badge bg-success">Paid</span></td>
                        </tr>
                        <tr>
                            <td>2024-07-02</td>
                            <td>Travel Expenses</td>
                            <td>Travel</td>
                            <td>$300.00</td>
                            <td><span class="badge bg-warning">Pending</span></td>
                        </tr>
                        <tr>
                            <td>2024-07-03</td>
                            <td>Marketing Materials</td>
                            <td>Marketing</td>
                            <td>$200.00</td>
                            <td><span class="badge bg-success">Paid</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection 