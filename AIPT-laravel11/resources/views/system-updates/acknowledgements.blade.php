<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Acknowledgements — {{ $systemUpdate->title }}</title>
    @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    @include('layouts.navbar')
    @include('layouts.main-sidebar')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <a href="{{ route('system-updates.manage') }}" class="btn btn-sm btn-secondary mb-2">
                    <i class="fas fa-arrow-left"></i> Back
                </a>
                <h1 class="m-0">Confirmation report</h1>
                <p class="text-muted mb-0">{{ $systemUpdate->title }}</p>
            </div>
        </section>
        <section class="content">
            <div class="container-fluid">
                <div class="row mb-3">
                    <div class="col-md-4">
                        <div class="small-box bg-success">
                            <div class="inner">
                                <h3>{{ $acks->count() }}</h3>
                                <p>Confirmed</p>
                            </div>
                            <div class="icon"><i class="fas fa-check"></i></div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="small-box bg-warning">
                            <div class="inner">
                                <h3>{{ $pendingUsers->count() }}</h3>
                                <p>Not confirmed yet</p>
                            </div>
                            <div class="icon"><i class="fas fa-clock"></i></div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header"><strong>Confirmed</strong></div>
                            <div class="card-body table-responsive p-0" style="max-height: 480px; overflow:auto;">
                                <table class="table table-sm table-striped mb-0">
                                    <thead><tr><th>User</th><th>When</th><th>IP</th></tr></thead>
                                    <tbody>
                                        @forelse($acks as $ack)
                                            <tr>
                                                <td>{{ $ack->user->name ?? ('#'.$ack->user_id) }}</td>
                                                <td>{{ optional($ack->acknowledged_at)->format('Y-m-d H:i') }}</td>
                                                <td>{{ $ack->ip_address ?: '—' }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="3" class="text-center text-muted">Nobody yet</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header"><strong>Pending</strong></div>
                            <div class="card-body table-responsive p-0" style="max-height: 480px; overflow:auto;">
                                <table class="table table-sm table-striped mb-0">
                                    <thead><tr><th>User</th><th>Email</th></tr></thead>
                                    <tbody>
                                        @forelse($pendingUsers as $user)
                                            <tr>
                                                <td>{{ $user->name }}</td>
                                                <td>{{ $user->email }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="2" class="text-center text-muted">Everyone confirmed</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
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
</body>
</html>
