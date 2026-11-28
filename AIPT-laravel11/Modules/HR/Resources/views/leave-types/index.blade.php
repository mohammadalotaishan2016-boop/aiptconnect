@extends('hr::layouts.app')

@section('title', 'Leave Types & Allowance Guide')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Leave Types</li>
                    </ol>
                </div>
                <h4 class="page-title">Leave Types & Allowance Guide | دليل أنواع ومدد الإجازات</h4>
            </div>
        </div>
    </div>

    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i>
        Annual leave is earned month by month from the start of service: <strong>1.25</strong> days (first year of work),
        <strong>1.75</strong> days (after the first year, or insured for a full year before joining), <strong>2.5</strong> days (10 years of service or age 50+).
        Casual leave (7 days) is part of the annual balance. Unused days carry over and do not expire.
        Leave counts calendar days; only working-day types (marriage leave) skip Fridays and <a href="{{ route('hr.official-holidays.index') }}">official holidays</a>.
    </div>

    @foreach(\Modules\HR\Entities\LeaveType::CATEGORIES as $category => $categoryName)
        @continue(!isset($leaveTypes[$category]))
        <div class="card mb-4">
            <div class="card-header">
                <h5 class="card-title mb-0">{{ $categoryName['en'] }} | {{ $categoryName['ar'] }}</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-striped table-hover mb-0 align-middle">
                        <thead>
                            <tr>
                                <th>Type</th>
                                <th>النوع</th>
                                <th>Allowance</th>
                                <th>Rules</th>
                                <th>Details / التفاصيل</th>
                                @if($canManage)
                                    <th class="text-end">Actions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($leaveTypes[$category] as $type)
                                <tr class="{{ $type->is_active ? '' : 'text-muted' }}">
                                    <td>
                                        <strong>{{ $type->name_en }}</strong>
                                        @unless($type->is_active)
                                            <span class="badge bg-secondary">Inactive</span>
                                        @endunless
                                    </td>
                                    <td dir="rtl">{{ $type->name_ar }}</td>
                                    <td>{{ $type->allowance_text }}</td>
                                    <td>
                                        <span class="badge bg-{{ $type->is_paid ? 'success' : 'secondary' }}">{{ $type->is_paid ? 'Paid' : 'Unpaid' }}</span>
                                        <span class="badge bg-light text-dark">{{ $type->day_count === 'working' ? 'Working days' : 'Calendar days' }}</span>
                                        @if($type->requires_attachment)
                                            <span class="badge bg-warning text-dark">Attachment required</span>
                                        @endif
                                        @if($type->once_per_service)
                                            <span class="badge bg-info text-dark">Once per service</span>
                                        @endif
                                        @if($type->min_service_years)
                                            <span class="badge bg-info text-dark">After {{ $type->min_service_years }} years</span>
                                        @endif
                                        @if($type->gender)
                                            <span class="badge bg-light text-dark">{{ ucfirst($type->gender) }} only</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div>{{ $type->description_en }}</div>
                                        <div dir="rtl" class="text-muted small">{{ $type->description_ar }}</div>
                                    </td>
                                    @if($canManage)
                                        <td class="text-end">
                                            <a href="{{ route('hr.leave-types.edit', $type) }}" class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-edit"></i> Edit
                                            </a>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
