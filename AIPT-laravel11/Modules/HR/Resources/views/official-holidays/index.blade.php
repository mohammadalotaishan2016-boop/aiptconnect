@extends('hr::layouts.app')

@section('title', 'Official Holidays')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Official Holidays</li>
                    </ol>
                </div>
                <h4 class="page-title">Official Holidays | العطلات الرسمية</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="{{ $canManage ? 'col-lg-8' : 'col-12' }}">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Holidays in {{ $year }}</h5>
                    <form method="GET" class="d-flex gap-2">
                        <select name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                            @foreach($years as $y)
                                <option value="{{ $y }}" {{ $y == $year ? 'selected' : '' }}>{{ $y }}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="card-body p-0">
                    <p class="text-muted small px-3 pt-3 mb-2">
                        Fully paid. Working-day leave types (annual, casual, marriage...) do not count these days.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-striped mb-0 align-middle">
                            <thead>
                                <tr>
                                    <th>Holiday</th>
                                    <th>العطلة</th>
                                    <th>From</th>
                                    <th>To</th>
                                    <th>Days</th>
                                    @if($canManage)
                                        <th class="text-end">Actions</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($holidays as $holiday)
                                    <tr class="{{ $holiday->is_active ? '' : 'text-muted' }}">
                                        <td>
                                            {{ $holiday->name_en }}
                                            @unless($holiday->is_active)
                                                <span class="badge bg-secondary">Inactive</span>
                                            @endunless
                                        </td>
                                        <td dir="rtl">{{ $holiday->name_ar }}</td>
                                        <td>{{ $holiday->start_date->format('D, M d, Y') }}</td>
                                        <td>{{ $holiday->end_date->format('D, M d, Y') }}</td>
                                        <td>{{ $holiday->days_count }}</td>
                                        @if($canManage)
                                            <td class="text-end text-nowrap">
                                                <a href="{{ route('hr.official-holidays.edit', $holiday) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <form action="{{ route('hr.official-holidays.destroy', $holiday) }}" method="POST" class="d-inline"
                                                      onsubmit="return confirm('Delete this holiday?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $canManage ? 6 : 5 }}" class="text-center text-muted py-4">No official holidays recorded for {{ $year }}.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        @if($canManage)
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><i class="fas fa-plus"></i> Add Holiday</h5>
                    </div>
                    <div class="card-body">
                        @include('hr::official-holidays._form', ['holiday' => null, 'action' => route('hr.official-holidays.store'), 'method' => 'POST'])
                    </div>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
