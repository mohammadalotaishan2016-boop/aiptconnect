@extends('accounting::layouts.app')

@section('title', 'Badge Test')

@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-tags me-2"></i>Badge Display Test
                    </h5>
                </div>
                <div class="card-body">
                    <h6>Bootstrap 5 Badge Classes:</h6>
                    <div class="mb-3">
                        <span class="badge bg-primary">Primary</span>
                        <span class="badge bg-secondary">Secondary</span>
                        <span class="badge bg-success">Success</span>
                        <span class="badge bg-danger">Danger</span>
                        <span class="badge bg-warning">Warning</span>
                        <span class="badge bg-info">Info</span>
                        <span class="badge bg-light text-dark">Light</span>
                        <span class="badge bg-dark">Dark</span>
                    </div>

                    <h6>Bootstrap 4 Badge Classes (for comparison):</h6>
                    <div class="mb-3">
                        <span class="badge badge-primary">Primary</span>
                        <span class="badge badge-secondary">Secondary</span>
                        <span class="badge badge-success">Success</span>
                        <span class="badge badge-danger">Danger</span>
                        <span class="badge badge-warning">Warning</span>
                        <span class="badge badge-info">Info</span>
                        <span class="badge badge-light">Light</span>
                        <span class="badge badge-dark">Dark</span>
                    </div>

                    <h6>Your Specific Badge:</h6>
                    <div class="mb-3">
                        <span class="badge bg-info">renewal</span>
                    </div>

                    <h6>Badge with Inline Styles (for debugging):</h6>
                    <div class="mb-3">
                        <span class="badge bg-info" style="display: inline-block !important; border: 2px solid red;">renewal</span>
                    </div>

                    <h6>Badge in Table Cell:</h6>
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Status</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <span class="badge bg-info">renewal</span>
                                </td>
                                <td>This should be visible</td>
                            </tr>
                            <tr>
                                <td>
                                    <span class="badge bg-primary">Primary</span>
                                </td>
                                <td>This should also be visible</td>
                            </tr>
                        </tbody>
                    </table>

                    <h6>Debug Information:</h6>
                    <div class="alert alert-info">
                        <strong>Bootstrap Version:</strong> 5.3.0<br>
                        <strong>CSS Loaded:</strong> Yes<br>
                        <strong>Font Awesome:</strong> 6.4.0<br>
                        <strong>Current URL:</strong> {{ request()->url() }}
                    </div>

                    <h6>Troubleshooting Steps:</h6>
                    <ol>
                        <li>Check if all badges above are visible</li>
                        <li>Open browser developer tools (F12)</li>
                        <li>Look for any CSS errors in the Console tab</li>
                        <li>Inspect the badge elements in the Elements tab</li>
                        <li>Check if any CSS is hiding the badges</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 