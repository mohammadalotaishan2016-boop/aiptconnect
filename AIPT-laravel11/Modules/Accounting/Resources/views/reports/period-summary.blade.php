@extends('accounting::layouts.app')
@section('title', 'Period Summary Report')
@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Period Summary Report</h1>
    <form class="row g-3 mb-4">
        <div class="col-md-3">
            <label for="period_type" class="form-label">Period Type</label>
            <select class="form-select select2" id="period_type" name="period_type" style="width:100%">
                <option selected>Monthly</option>
                <option>Quarterly</option>
                <option>Yearly</option>
            </select>
        </div>
        <div class="col-md-3">
            <label for="year" class="form-label">Year</label>
            <select class="form-select select2" id="year" name="year" style="width:100%">
                <option selected>2024</option>
                <option>2023</option>
                <option>2022</option>
            </select>
        </div>
        <div class="col-md-3">
            <label for="month" class="form-label">Month</label>
            <select class="form-select select2" id="month" name="month" style="width:100%">
                <option selected>All Months</option>
                <option>January</option>
                <option>February</option>
                <option>March</option>
            </select>
        </div>
        <div class="col-md-3 align-self-end">
            <button type="submit" class="btn btn-primary w-100">View</button>
        </div>
    </form>
    <div class="card mb-4">
        <div class="card-header">Annual Summary</div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-3"><strong>Total Revenue:</strong> $120,000.00</div>
                <div class="col-md-3"><strong>Total Expenses:</strong> $80,000.00</div>
                <div class="col-md-3"><strong>Net Profit:</strong> $40,000.00</div>
                <div class="col-md-3"><strong>Growth Rate:</strong> 15%</div>
            </div>
        </div>
    </div>
    <div class="card">
        <div class="card-header">Monthly Breakdown</div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Period</th>
                            <th>Revenue</th>
                            <th>Expenses</th>
                            <th>Net Profit</th>
                            <th>Profit Margin</th>
                            <th>Growth</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>January 2024</td>
                            <td>$10,000.00</td>
                            <td>$7,000.00</td>
                            <td>$3,000.00</td>
                            <td>30%</td>
                            <td><span class="badge bg-success">+10%</span></td>
                        </tr>
                        <tr>
                            <td>February 2024</td>
                            <td>$12,000.00</td>
                            <td>$8,000.00</td>
                            <td>$4,000.00</td>
                            <td>33%</td>
                            <td><span class="badge bg-success">+15%</span></td>
                        </tr>
                        <tr>
                            <td>March 2024</td>
                            <td>$15,000.00</td>
                            <td>$9,000.00</td>
                            <td>$6,000.00</td>
                            <td>40%</td>
                            <td><span class="badge bg-success">+20%</span></td>
                        </tr>
                        <tr class="table-secondary">
                            <th>Q1 Total</th>
                            <th>$37,000.00</th>
                            <th>$24,000.00</th>
                            <th>$13,000.00</th>
                            <th>35%</th>
                            <th><span class="badge bg-success">+15%</span></th>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection 