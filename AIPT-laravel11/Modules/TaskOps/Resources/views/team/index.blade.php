@extends('taskops::layouts.master')

@section('title', 'Team')

@section('content')
<div class="content-wrapper" style="background: transparent;">
    <section class="content pt-3">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h1 class="h4 mb-1">Team</h1>
                    <div class="text-ops-muted small">
                        @if($isAdmin)
                            Admin view (all users)
                        @else
                            Your direct reports
                        @endif
                    </div>
                </div>
            </div>

            <div class="card taskops-card mb-3">
                <div class="card-body">
                    <form method="GET" action="{{ route('taskops.team.index') }}" class="form-inline">
                        <div class="input-group input-group-sm" style="max-width: 520px;">
                            <input name="q" value="{{ $q }}" class="form-control" placeholder="Search name / email / username">
                            <div class="input-group-append">
                                <button class="btn btn-outline-info">Search</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card taskops-card">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm table-dark mb-0">
                            <thead>
                                <tr class="text-ops-muted small">
                                    <th class="pl-4">User</th>
                                    <th>Email</th>
                                    <th class="text-right pr-3">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($users as $u)
                                    <tr>
                                        <td class="pl-4">
                                            <strong>{{ $u->name }}</strong>
                                            <div class="text-ops-muted small">#{{ $u->id }}</div>
                                        </td>
                                        <td>{{ $u->email }}</td>
                                        <td class="text-right pr-3">
                                            <a class="btn btn-xs btn-info" href="{{ route('taskops.responsibilities.weekly', $u) }}">
                                                Weekly eval
                                            </a>
                                            <a class="btn btn-xs btn-outline-light" href="{{ route('taskops.responsibilities.history', $u) }}">
                                                History
                                            </a>
                                            @if(auth()->user()->can('taskops-responsibility-manage'))
                                                <a class="btn btn-xs btn-outline-info" href="{{ route('taskops.responsibilities.index', $u) }}">
                                                    Responsibilities
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="pl-4 py-4 text-ops-muted">No users found.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="p-3">{{ $users->links() }}</div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

