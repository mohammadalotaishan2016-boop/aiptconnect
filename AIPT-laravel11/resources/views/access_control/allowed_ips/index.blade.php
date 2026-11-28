<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Allowed IPs</title>
    @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    @include('layouts.navbar')
    @include('layouts.sidebar')

    <div class="content-wrapper">
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Access Control - Allowed IPs</h1>
                    </div>
                </div>
            </div>
        </div>

        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="row">
                    <div class="col-lg-5">
                        <div class="card card-primary">
                            <div class="card-header">
                                <h3 class="card-title">Add Allowed IP / CIDR</h3>
                            </div>
                            <form method="POST" action="{{ route('access-control.ips.store') }}">
                                @csrf
                                <div class="card-body">
                                    <div class="form-group">
                                        <label for="ip_rule">IP or CIDR Rule</label>
                                        <input type="text" id="ip_rule" name="ip_rule" class="form-control"
                                               value="{{ old('ip_rule') }}" placeholder="e.g. 192.168.1.10 or 172.16.0.0/23" required>
                                    </div>
                                </div>
                                <div class="card-footer">
                                    <button type="submit" class="btn btn-primary">Add Rule</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="col-lg-7">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Allowed Rules</h3>
                            </div>
                            <div class="card-body table-responsive p-0">
                                <table class="table table-hover">
                                    <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Rule</th>
                                        <th>Created</th>
                                        <th>Action</th>
                                    </tr>
                                    </thead>
                                    <tbody>
                                    @forelse($rules as $idx => $rule)
                                        <tr>
                                            <td>{{ $idx + 1 }}</td>
                                            <td><code>{{ $rule->ip_rule }}</code></td>
                                            <td>{{ optional($rule->created_at)->format('Y-m-d H:i') }}</td>
                                            <td>
                                                <form method="POST" action="{{ route('access-control.ips.destroy', $rule->id) }}" onsubmit="return confirm('Delete this IP rule?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center text-muted">No rules found.</td>
                                        </tr>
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
    <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('layouts.footerscript')
</body>
</html>

