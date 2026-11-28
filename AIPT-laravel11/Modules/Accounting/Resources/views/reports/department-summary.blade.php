@extends('accounting::layouts.app')
@section('title', 'Departmental Financial Summary')
@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Departmental Financial Summary</h1>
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
            <label for="department" class="form-label">Department</label>
            <select class="form-select select2" id="department" name="department" style="width:100%">
                <option selected>All Departments</option>
                <option>Accounting</option>
                <option>Sales</option>
                <option>Marketing</option>
                <option>IT</option>
            </select>
        </div>
        <div class="col-md-3 align-self-end">
            <button type="submit" class="btn btn-primary w-100">View</button>
        </div>
    </form>
    <div class="card mb-4">
        <div class="card-header">Overall Summary</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><strong>Total Revenue:</strong> $50,000.00</div>
                <div class="col-md-3"><strong>Total Expenses:</strong> $30,000.00</div>
                <div class="col-md-3"><strong>Net Profit:</strong> $20,000.00</div>
                <div class="col-md-3"><strong>Profit Margin:</strong> 40%</div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Department Performance</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Department</th>
                            <th>Revenue</th>
                            <th>Expenses</th>
                            <th>Net Profit</th>
                            <th>Profit Margin</th>
                            <th>Performance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Accounting</td>
                            <td>$15,000.00</td>
                            <td>$8,000.00</td>
                            <td>$7,000.00</td>
                            <td>47%</td>
                            <td><span class="badge bg-success">Excellent</span></td>
                        </tr>
                        <tr>
                            <td>Sales</td>
                            <td>$20,000.00</td>
                            <td>$12,000.00</td>
                            <td>$8,000.00</td>
                            <td>40%</td>
                            <td><span class="badge bg-success">Good</span></td>
                        </tr>
                        <tr>
                            <td>Marketing</td>
                            <td>$10,000.00</td>
                            <td>$7,000.00</td>
                            <td>$3,000.00</td>
                            <td>30%</td>
                            <td><span class="badge bg-warning">Average</span></td>
                        </tr>
                        <tr>
                            <td>IT</td>
                            <td>$5,000.00</td>
                            <td>$3,000.00</td>
                            <td>$2,000.00</td>
                            <td>40%</td>
                            <td><span class="badge bg-success">Good</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection 