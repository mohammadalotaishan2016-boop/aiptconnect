@extends('accounting::layouts.app')
@section('title', 'Custom Financial Report')
@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Custom Financial Report</h1>
    <form class="row g-3 mb-4">
        <div class="col-md-2">
            <label for="date_from" class="form-label">From</label>
            <input type="date" class="form-control" id="date_from" name="date_from">
        </div>
        <div class="col-md-2">
            <label for="date_to" class="form-label">To</label>
            <input type="date" class="form-control" id="date_to" name="date_to">
        </div>
        <div class="col-md-2">
            <label for="report_type" class="form-label">Report Type</label>
            <select class="form-select select2" id="report_type" name="report_type" style="width:100%">
                <option selected>Custom Analysis</option>
                <option>Revenue by Category</option>
                <option>Expense by Vendor</option>
                <option>Profit by Client</option>
                <option>Cash Flow Analysis</option>
            </select>
        </div>
        <div class="col-md-2">
            <label for="group_by" class="form-label">Group By</label>
            <select class="form-select select2" id="group_by" name="group_by" style="width:100%">
                <option selected>Date</option>
                <option>Client</option>
                <option>Category</option>
                <option>Department</option>
            </select>
        </div>
        <div class="col-md-2">
            <label for="sort_by" class="form-label">Sort By</label>
            <select class="form-select select2" id="sort_by" name="sort_by" style="width:100%">
                <option selected>Amount</option>
                <option>Date</option>
                <option>Name</option>
            </select>
        </div>
        <div class="col-md-2 align-self-end">
            <button type="submit" class="btn btn-primary w-100">Generate</button>
        </div>
    </form>
    <div class="card mb-4">
        <div class="card-header">Report Summary</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><strong>Total Records:</strong> 150</div>
                <div class="col-md-3"><strong>Total Amount:</strong> $25,000.00</div>
                <div class="col-md-3"><strong>Average Amount:</strong> $167.00</div>
                <div class="col-md-3"><strong>Date Range:</strong> 30 Days</div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Custom Analysis Results</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Group</th>
                            <th>Count</th>
                            <th>Total Amount</th>
                            <th>Average</th>
                            <th>Percentage</th>
                            <th>Trend</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>Client A</td>
                            <td>45</td>
                            <td>$8,000.00</td>
                            <td>$178.00</td>
                            <td>32%</td>
                            <td><span class="badge bg-success">↑ 15%</span></td>
                        </tr>
                        <tr>
                            <td>Client B</td>
                            <td>35</td>
                            <td>$6,500.00</td>
                            <td>$186.00</td>
                            <td>26%</td>
                            <td><span class="badge bg-success">↑ 8%</span></td>
                        </tr>
                        <tr>
                            <td>Client C</td>
                            <td>30</td>
                            <td>$5,200.00</td>
                            <td>$173.00</td>
                            <td>21%</td>
                            <td><span class="badge bg-warning">→ 0%</span></td>
                        </tr>
                        <tr>
                            <td>Client D</td>
                            <td>25</td>
                            <td>$4,300.00</td>
                            <td>$172.00</td>
                            <td>17%</td>
                            <td><span class="badge bg-danger">↓ 5%</span></td>
                        </tr>
                        <tr>
                            <td>Client E</td>
                            <td>15</td>
                            <td>$1,000.00</td>
                            <td>$67.00</td>
                            <td>4%</td>
                            <td><span class="badge bg-success">↑ 12%</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection 