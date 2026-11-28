@extends('patent::layouts.master')
@section('title', __('All Deadlines'))

@section('content')
@php
    $results = collect($results);
    $doneResults = $results->where('is_done', true)->sortBy('remaining_days');
    $notDoneResults = $results->where('is_done', false)->sortBy('remaining_days');
@endphp
<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">{{ __('Deadline Tracker') }}</h4>
        <small class="text-muted">
            Total: {{ $results->count() }} |
            Open: {{ $notDoneResults->count() }} |
            Done: {{ $doneResults->count() }}
        </small>
    </div>

    {{-- Quick stats --}}
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-muted text-uppercase">{{ __('Overdue') }}</div>
                            <div class="h5 mb-0">
                                {{ $notDoneResults->where('remaining_days', '<', 0)->count() }}
                            </div>
                        </div>
                        <span class="badge bg-danger rounded-pill">{{ __('Past') }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-muted text-uppercase">{{ __('Due in 7 days') }}</div>
                            <div class="h5 mb-0">
                                {{ $notDoneResults->where('remaining_days', '>=', 0)->where('remaining_days', '<=', 7)->count() }}
                            </div>
                        </div>
                        <span class="badge bg-warning text-dark rounded-pill">{{ __('Soon') }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-muted text-uppercase">{{ __('Done') }}</div>
                            <div class="h5 mb-0">{{ $doneResults->count() }}</div>
                        </div>
                        <span class="badge bg-success rounded-pill">{{ __('Closed') }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-muted text-uppercase">{{ __('Total Open') }}</div>
                            <div class="h5 mb-0">{{ $notDoneResults->count() }}</div>
                        </div>
                        <span class="badge bg-primary rounded-pill">{{ __('Active') }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-3">
            <input type="text" name="aipt_ref" value="{{ request('aipt_ref') }}" class="form-control" placeholder="{{ __('Search AIPT Ref') }}">
        </div>
        <div class="col-md-3">
            <select name="country_id" class="form-select">
                <option value="">{{ __('All Countries') }}</option>
                @foreach($countries as $country)
                    <option value="{{ $country->id }}" {{ request('country_id') == $country->id ? 'selected' : '' }}>
                        {{ $country->name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <select name="method_id" class="form-select">
                <option value="">{{ __('All Methods') }}</option>
                @foreach($methods as $method)
                    <option value="{{ $method->id }}" {{ request('method_id') == $method->id ? 'selected' : '' }}>
                        {{ $method->methode_name }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-primary w-100">{{ __('Filter') }}</button>
        </div>
    </form>

    {{-- Not Done Table --}}
    <h5 class="mt-4">
        🔴 Deadlines Not Done
        <small class="text-muted"> (sorted by remaining days)</small>
    </h5>
    <table class="table table-bordered table-striped align-middle table-sm">
        <thead class="table-light">
            <tr>
                <th>#</th>
                <th>{{ __('Ref') }}</th>
                <th>{{ __('Country') }}</th>
                <th>{{ __('Method') }}</th>
                <th>{{ __('Filing Type') }}</th>
                <th>{{ __('Filing Date') }}</th>
                <th>{{ __('Filing No') }}</th>
                <th>{{ __('Deadline Value') }}</th>
                <th>{{ __('Deadline Date') }}</th>
                <th>{{ __('Remaining') }}</th>
                <th>{{ __('Done') }}</th>
                <th>{{ __('Done BY') }}</th>
                <th>{{ __('Edit') }}</th>
            </tr>
        </thead>
        <tbody>
            @php $notDone = $notDoneResults->values(); @endphp
            @foreach($notDone as $i => $row)
                <tr class="{{ (int) $row['remaining_days'] === 2 ? 'table-warning deadline-two-days-row' : '' }}">
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $row['aipt_ref'] }}</td>
                    <td>{{ $row['country'] }}</td>
                    <td>{{ $row['method'] }}</td>
                    <td>{{ $row['filing_type'] }}</td>
                    <td>{{ $row['filing_date'] }}</td>
                    <td>{{ $row['filing_no'] }}</td>
                    <td>{{ $row['deadline_value'] }}</td>
                    <td>
                        {{ $row['deadline_date'] }}
                    </td>
                    <td>
                        @php $days = $row['remaining_days']; @endphp
                        @if($days < 0)
                            <span class="badge bg-danger">
                                {{ $days }} days (overdue)
                            </span>
                        @elseif($days === 0)
                            <span class="badge bg-warning text-dark">
                                {{ __('Due today') }}
                            </span>
                        @elseif($days === 2)
                            <span class="badge bg-danger">
                                {{ $days }} {{ __('days') }} — {{ __('Deadline reminder line') }}
                            </span>
                        @elseif($days <= 7)
                            <span class="badge bg-warning text-dark">
                                {{ $days }} days
                            </span>
                        @else
                            <span class="badge bg-success">
                                {{ $days }} days
                            </span>
                        @endif
                    </td>
                    <td class="text-center">
                        @if(Auth::user()->department_id==1 || Auth::user()->role_id==1)
                            <form method="POST" action="{{ route('patent.applications.country-details.done', $row['id_methode']) }}">
                                @csrf
                                @method('PUT')
                                <input type="checkbox"
                                       name="is_done"
                                       onchange="this.form.submit()"
                                       {{ $row['is_done'] ? 'checked' : '' }}>
                            </form>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if($row['done_by'])
                            {{ \App\Models\User::find($row['done_by'])->name ?? 'Unknown' }}
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        @if(Auth::user()->department_id==1 || Auth::user()->role_id==1)
                            <a href="{{ route('patent.applications.country-details.edit', $row['id']) }}" class="btn btn-sm btn-warning">
                                {{ __('Edit') }}
                            </a>
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Done Table --}}
    <h5 class="mt-5">
        ✅ Deadlines Done
        <small class="text-muted">(historical, read-only)</small>
    </h5>
    <table class="table table-bordered table-striped align-middle table-sm">
        <thead class="table-success">
            <tr>
                <th>#</th>
                <th>{{ __('Ref') }}</th>
                <th>{{ __('Country') }}</th>
                <th>{{ __('Method') }}</th>
                <th>{{ __('Filing Type') }}</th>
                <th>{{ __('Filing Date') }}</th>
                <th>{{ __('Filing No') }}</th>
                <th>{{ __('Deadline Value') }}</th>
                <th>{{ __('Deadline Date') }}</th>
                <th>{{ __('Remaining') }}</th>
                <th>{{ __('Done') }}</th>
                <th>{{ __('Done BY') }}</th>
                <th>{{ __('Edit') }}</th>
            </tr>
        </thead>
        <tbody>
            @php $done = $doneResults->values(); @endphp
            @foreach($done as $i => $row)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $row['aipt_ref'] }}</td>
                    <td>{{ $row['country'] }}</td>
                    <td>{{ $row['method'] }}</td>
                    <td>{{ $row['filing_type'] }}</td>
                    <td>{{ $row['filing_date'] }}</td>
                    <td>{{ $row['filing_no'] }}</td>
                    <td>{{ $row['deadline_value'] }}</td>
                    <td>{{ $row['deadline_date'] }}</td>
                    <td>
                        @if($row['remaining_days'] < 0)
                            <span class="badge bg-danger">{{ $row['remaining_days'] }} days</span>
                        @else
                            <span class="badge bg-success">{{ $row['remaining_days'] }} days</span>
                        @endif
                    </td>
                    <td>
                        <input type="checkbox" checked disabled>
                    </td>
                    <td>
                        {{ \App\Models\User::find($row['done_by'])->name ?? 'Unknown' }}
                    </td>
                    <td>
                        <a href="{{ route('patent.applications.country-details.edit', $row['id']) }}" class="btn btn-sm btn-warning">{{ __('Edit') }}</a>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
