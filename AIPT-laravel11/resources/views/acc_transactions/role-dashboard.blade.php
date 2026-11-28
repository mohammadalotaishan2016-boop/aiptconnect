<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Transaction Approval Dashboard - {{ $roleName }}</title>
    @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <!-- Preloader -->
    <div class="preloader flex-column justify-content-center align-items-center">
        <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
    </div>

    <!-- Navbar -->
    @include('layouts.navbar')
    <!-- /.navbar -->

    <!-- Main Sidebar Container -->
    @include(\App\Helpers\SidebarHelper::getSidebar())

    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Transaction Approval Dashboard</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="#">Home</a></li>
                            <li class="breadcrumb-item active">Approval Dashboard</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <!-- Welcome Card -->
                <div class="card card-primary">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-user-shield"></i> Welcome, {{ auth()->user()->name }}
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <h4>Role: {{ $roleName }}</h4>
                                <p class="text-muted">Manage transaction approvals and track workflow progress.</p>
                            </div>
                            <div class="col-md-4 text-right">
                                <div class="info-box">
                                    <span class="info-box-icon bg-info">
                                        <i class="fas fa-clock"></i>
                                    </span>
                                    <div class="info-box-content">
                                        <span class="info-box-text">Pending for You</span>
                                        <span class="info-box-number">{{ $pendingCount }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="row">
                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3>{{ $pendingCount }}</h3>
                                <p>Pending Your Approval</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <a href="{{ route('acc-transactions.pending-for-role') }}" class="small-box-footer">
                                More info <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-info">
                            <div class="inner">
                                <h3>{{ $waitingCount }}</h3>
                                <p>Waiting for Others</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-hourglass-half"></i>
                            </div>
                            <a href="{{ route('acc-transactions.waiting') }}" class="small-box-footer">
                                More info <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3>{{ $completedCount }}</h3>
                                <p>Completed Today</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <a href="#" class="small-box-footer">
                                View Reports <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>

                    <div class="col-lg-3 col-6">
                        <div class="small-box bg-danger">
                            <div class="inner">
                                <h3>{{ $overdueCount }}</h3>
                                <p>Overdue Items</p>
                            </div>
                            <div class="icon">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <a href="#" class="small-box-footer">
                                View Details <i class="fas fa-arrow-circle-right"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Action Cards -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card card-warning">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-tasks"></i> Pending Approvals
                                </h3>
                            </div>
                            <div class="card-body">
                                <p>You have <strong>{{ $pendingCount }}</strong> transactions waiting for your approval.</p>
                                <p class="text-muted">These transactions have passed all previous approval stages and are ready for your review.</p>
                                <a href="{{ route('acc-transactions.pending-for-role') }}" class="btn btn-warning">
                                    <i class="fas fa-eye"></i> Review Pending Transactions
                                </a>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="card card-info">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-hourglass-half"></i> Waiting Transactions
                                </h3>
                            </div>
                            <div class="card-body">
                                <p>You have <strong>{{ $waitingCount }}</strong> transactions waiting for other roles to approve.</p>
                                <p class="text-muted">These transactions are either not in your approval chain or you have already approved them.</p>
                                <a href="{{ route('acc-transactions.waiting') }}" class="btn btn-info">
                                    <i class="fas fa-list"></i> View Waiting Transactions
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Activity -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-history"></i> Recent Activity
                        </h3>
                    </div>
                    <div class="card-body">
                        @if($recentTransactions->count() > 0)
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Transaction</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                            <th>Updated</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($recentTransactions as $transaction)
                                            <tr>
                                                <td>
                                                    <strong>{{ $transaction->aiptref }}</strong>
                                                    @if($transaction->clientref)
                                                        <br><small class="text-muted">{{ $transaction->clientref }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    <span class="badge badge-info">{{ $transaction->transaction_type_name }}</span>
                                                </td>
                                                <td>
                                                    @php
                                                        $currentRole = collect($transaction->approval_sequence)->firstWhere('is_current', true);
                                                    @endphp
                                                    
                                                    @if($currentRole)
                                                        <span class="badge badge-warning">
                                                            <i class="fas fa-clock"></i> {{ $currentRole['name'] }}
                                                        </span>
                                                    @else
                                                        <span class="badge badge-success">
                                                            <i class="fas fa-check"></i> Completed
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <small class="text-muted">
                                                        {{ $transaction->updated_at->diffForHumans() }}
                                                    </small>
                                                </td>
                                                <td>
                                                    <a href="{{ route('acc-transactions.edit', $transaction->id) }}" 
                                                       class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @else
                            <div class="alert alert-info text-center">
                                <i class="fas fa-info-circle fa-2x mb-3"></i>
                                <h4>No Recent Activity</h4>
                                <p>No recent transaction activity to display.</p>
                            </div>
                        @endif
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-bolt"></i> Quick Actions
                        </h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <a href="{{ route('acc-transactions.pending-for-role') }}" class="btn btn-warning btn-block">
                                    <i class="fas fa-clock"></i><br>
                                    <small>Pending Approvals</small>
                                </a>
                            </div>
                            <div class="col-md-3">
                                <a href="{{ route('acc-transactions.waiting') }}" class="btn btn-info btn-block">
                                    <i class="fas fa-hourglass-half"></i><br>
                                    <small>Waiting Transactions</small>
                                </a>
                            </div>
                            <div class="col-md-3">
                                         <a href="{{ route('transactions.report.Tm.index') }}" class="sidebar-link flex items-center px-6 py-3 mt-2 text-gray-100 {{ Route::currentRouteNamed('transactions.report.*') ? 'active' : '' }}">
                <svg class="w-6 h-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span class="mx-3">View Report TradeMark</span>
            </a>
            
            <a href="{{ route('transactions.report.Li.index') }}" class="sidebar-link flex items-center px-6 py-3 mt-2 text-gray-100 {{ Route::currentRouteNamed('transactions.report.*') ? 'active' : '' }}">
                <svg class="w-6 h-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                <span class="mx-3">View Report litigation</span>
            </a>
                            </div>
                            <div class="col-md-3">
                                <a href="{{ route('acc-transactions.MyTransactions') }}" class="btn btn-primary btn-block">
                                    <i class="fas fa-list"></i><br>
                                    <small>My Transactions</small>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>

    @include('layouts.footer')
</div>

@include('layouts.footerscript')

<style>
.small-box {
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.small-box .inner h3 {
    font-size: 2.2rem;
    font-weight: bold;
}

.small-box .inner p {
    font-size: 1.1rem;
}

.card {
    border-radius: 8px;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.card-header {
    border-radius: 8px 8px 0 0 !important;
}

.btn-block {
    padding: 20px 10px;
    border-radius: 8px;
    font-weight: 500;
}

.btn-block i {
    font-size: 1.5rem;
    margin-bottom: 5px;
}

.info-box {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 15px;
}

.info-box-icon {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
}

.table th {
    background-color: #f8f9fa;
    border-top: none;
    font-weight: 600;
}

.badge {
    font-size: 0.8em;
}
</style>

</body>
</html>
