@extends('feemanagement::layouts.master')

@section('title', 'Fee Schedules')

@section('content')
<div class="page-header">
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h2 class="mb-1"><i class="bi bi-calendar-check"></i> Fee Schedules</h2>
            <p class="text-muted mb-0">Manage batch fee configurations</p>
        </div>
        <div>
            <a href="{{ route('feemanagement.schedules.create') }}" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Create Schedule
            </a>
        </div>
    </div>
</div>

<!-- Fee Schedules List -->
<div class="card">
    <div class="card-body">
        @if($schedules->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Code</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Valid Period</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($schedules as $schedule)
                        <tr>
                            <td>
                                <strong>{{ $schedule->name }}</strong>
                                @if($schedule->description)
                                    <br><small class="text-muted">{{ Str::limit($schedule->description, 50) }}</small>
                                @endif
                            </td>
                            <td><span class="badge bg-secondary">{{ $schedule->code }}</span></td>
                            <td>
                                <span class="badge bg-info">{{ ucfirst($schedule->schedule_type) }}</span>
                            </td>
                            <td>{{ $schedule->category->name ?? 'All' }}</td>
                            <td>
                                <small>{{ $schedule->valid_from->format('Y-m-d') }}</small>
                                @if($schedule->valid_to)
                                    <br><small>to {{ $schedule->valid_to->format('Y-m-d') }}</small>
                                @else
                                    <br><small class="text-muted">No end date</small>
                                @endif
                            </td>
                            <td>
                                @if($schedule->is_active)
                                    @if($schedule->is_current)
                                        <span class="badge bg-success">Current</span>
                                    @elseif($schedule->is_future)
                                        <span class="badge bg-info">Future</span>
                                    @else
                                        <span class="badge bg-warning">Expired</span>
                                    @endif
                                @else
                                    <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('feemanagement.schedules.show', $schedule->id) }}" class="btn btn-outline-primary" title="View">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <a href="{{ route('feemanagement.schedules.edit', $schedule->id) }}" class="btn btn-outline-warning" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $schedules->links() }}
            </div>
        @else
            <div class="text-center py-5">
                <i class="bi bi-inbox" style="font-size: 3rem; opacity: 0.3;"></i>
                <p class="text-muted mt-3">No fee schedules found.</p>
                <a href="{{ route('feemanagement.schedules.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-circle"></i> Create First Schedule
                </a>
            </div>
        @endif
    </div>
</div>
@endsection

