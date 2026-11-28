@extends('taskops::layouts.master')

@section('title', 'Evaluation history')

@section('content')
<div class="content-wrapper" style="background: transparent;">
    <section class="content pt-3">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h1 class="h4 mb-1">Evaluation history</h1>
                    <div class="text-ops-muted small">{{ $employeeUser->name }}</div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('taskops.team.index') }}" class="btn btn-sm btn-outline-light">
                        <i class="fas fa-arrow-left me-1"></i> Team
                    </a>
                    <a href="{{ route('taskops.responsibilities.weekly', $employeeUser) }}" class="btn btn-sm btn-info">
                        Weekly eval
                    </a>
                    @if(auth()->user()->can('taskops-responsibility-manage'))
                        <a href="{{ route('taskops.responsibilities.index', $employeeUser) }}" class="btn btn-sm btn-outline-info">
                            Responsibilities
                        </a>
                    @endif
                </div>
            </div>

            <div class="card taskops-card mb-3">
                <div class="card-body">
                    <form method="GET" action="{{ route('taskops.responsibilities.history', $employeeUser) }}" class="form-inline">
                        <div class="form-row align-items-end">
                            <div class="form-group mr-2">
                                <label class="small text-ops-muted mb-0">From (week start)</label>
                                <input type="date" name="from" class="form-control form-control-sm" value="{{ $from }}">
                            </div>
                            <div class="form-group mr-2">
                                <label class="small text-ops-muted mb-0">To (week start)</label>
                                <input type="date" name="to" class="form-control form-control-sm" value="{{ $to }}">
                            </div>
                            <button class="btn btn-sm btn-outline-info">Apply</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card taskops-card">
                <div class="card-body">
                    @if(count($weeks) === 0)
                        <div class="text-ops-muted">No evaluations in this range.</div>
                    @else
                        <div class="table-responsive">
                            <table class="table table-sm table-dark">
                                <thead>
                                    <tr class="text-ops-muted small">
                                        <th style="min-width:260px;">Responsibility</th>
                                        @foreach($weeks as $w)
                                            <th class="text-center" style="min-width:120px;">
                                                {{ \Carbon\Carbon::parse($w)->format('M d') }}
                                            </th>
                                        @endforeach
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($responsibilities as $r)
                                        <tr>
                                            <td>
                                                <strong>{{ $r->title }}</strong>
                                                @if($r->weight)
                                                    <span class="badge badge-secondary ml-2">W: {{ $r->weight }}</span>
                                                @endif
                                                @if($r->description)
                                                    <div class="text-ops-muted small">{{ \Illuminate\Support\Str::limit($r->description, 140) }}</div>
                                                @endif
                                            </td>
                                            @foreach($weeks as $w)
                                                @php($ev = null)
                                                @foreach($grid as $row)
                                                    @if($row['week_start_date'] === $w)
                                                        @php($ev = $row['items'][$r->id] ?? null)
                                                    @endif
                                                @endforeach
                                                <td class="text-center">
                                                    @if($ev)
                                                        <div><strong>{{ $ev->score ?? '-' }}</strong></div>
                                                        @if($ev->comment)
                                                            <div class="text-ops-muted small">{{ \Illuminate\Support\Str::limit($ev->comment, 60) }}</div>
                                                        @endif
                                                    @else
                                                        —
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

