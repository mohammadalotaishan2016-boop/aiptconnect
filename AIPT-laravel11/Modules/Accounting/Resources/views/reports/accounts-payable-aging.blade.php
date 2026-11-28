@extends('accounting::layouts.app')
@section('title', 'Accounts Payable Aging')
@section('content')
<div class="container-fluid">
    <h1 class="mb-4">Accounts Payable Aging</h1>
    <form class="row g-3 mb-4">
        <div class="col-md-4">
            <label for="as_of_date" class="form-label">As of Date</label>
            <input type="date" class="form-control" id="as_of_date" name="as_of_date">
        </div>
        <div class="col-md-4 align-self-end">
            <button type="submit" class="btn btn-primary w-100">View</button>
        </div>
    </form>
    <div class="card mb-4">
        <div class="card-header">Summary</div>
        <div class="card-body p-0">
            <table class="table mb-0">
                <thead>
                    <tr>
                        <th>Bucket</th>
                        <th class="text-end">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    <tr><td>Current</td><td class="text-end">$1,500.00</td></tr>
                    <tr><td>1-30 Days</td><td class="text-end">$800.00</td></tr>
                    <tr><td>31-60 Days</td><td class="text-end">$400.00</td></tr>
                    <tr><td>61-90 Days</td><td class="text-end">$200.00</td></tr>
                    <tr><td>90+ Days</td><td class="text-end">$100.00</td></tr>
                    <tr class="table-secondary"><th>Total</th><th class="text-end">$3,000.00</th></tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection 