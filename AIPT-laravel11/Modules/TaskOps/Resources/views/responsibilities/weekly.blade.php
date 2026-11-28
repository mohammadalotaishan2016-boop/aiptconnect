@extends('taskops::layouts.master')

@section('title', 'Weekly evaluation')

@section('content')
<div class="content-wrapper" style="background: transparent;">
    <section class="content pt-3">
        <div class="container-fluid">
            <div class="d-flex align-items-center justify-content-between mb-3">
                <div>
                    <h1 class="h4 mb-1">Weekly evaluation</h1>
                    <div class="text-ops-muted small">
                        {{ $employeeUser->name }} — Week starting {{ \Carbon\Carbon::parse($weekStart)->format('M d, Y') }}
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <a href="{{ route('taskops.responsibilities.index', $employeeUser) }}" class="btn btn-sm btn-outline-light">
                        <i class="fas fa-arrow-left me-1"></i> Back
                    </a>
                </div>
            </div>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if(!empty($locked))
                <div class="alert alert-warning">
                    This week is locked for editing. (Admins can override.)
                </div>
            @endif

            <div class="card taskops-card">
                <div class="card-header d-flex align-items-center justify-content-between">
                    <strong>Responsibilities</strong>
                    <form method="GET" action="{{ route('taskops.responsibilities.weekly', $employeeUser) }}" class="d-flex gap-2 align-items-end">
                        <div>
                            <label class="mb-0 small text-ops-muted">Week start</label>
                            <input type="date" name="week_start_date" class="form-control form-control-sm" value="{{ $weekStart }}">
                        </div>
                        <button class="btn btn-sm btn-outline-info">Go</button>
                    </form>
                </div>
                <div class="card-body">
                    @if($responsibilities->count() === 0)
                        <div class="text-ops-muted">No active responsibilities defined.</div>
                    @else
                        <form method="POST" action="{{ route('taskops.responsibilities.weekly.store', $employeeUser) }}">
                            @csrf
                            <input type="hidden" name="week_start_date" value="{{ $weekStart }}">

                            <div class="table-responsive">
                                <table class="table table-sm table-dark align-middle">
                                    <thead>
                                        <tr>
                                            <th>Responsibility</th>
                                            <th class="text-center" style="width:140px;">Score (1-5)</th>
                                            <th>Manager notes</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($responsibilities as $idx => $r)
                                            @php($ev = $evaluations->get($r->id))
                                            <tr>
                                                <td>
                                                    <strong>{{ $r->title }}</strong>
                                                    @if($r->weight)
                                                        <span class="badge badge-secondary ml-2">W: {{ $r->weight }}</span>
                                                    @endif
                                                    @if($r->description)
                                                        <div class="text-ops-muted small">{{ $r->description }}</div>
                                                    @endif
                                                    <input type="hidden" name="items[{{ $idx }}][responsibility_id]" value="{{ $r->id }}">
                                                </td>
                                                <td class="text-center">
                                                    <select class="form-control form-control-sm" name="items[{{ $idx }}][score]">
                                                        <option value="">-</option>
                                                        @for($s = 1; $s <= 5; $s++)
                                                            <option value="{{ $s }}" {{ (string)($ev?->score) === (string)$s ? 'selected' : '' }}>{{ $s }}</option>
                                                        @endfor
                                                    </select>
                                                </td>
                                                <td>
                                                    <textarea class="form-control form-control-sm" name="items[{{ $idx }}][comment]" rows="2" placeholder="Optional notes...">{{ $ev?->comment }}</textarea>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <button class="btn btn-primary btn-sm">
                                <i class="fas fa-save me-1"></i> Save
                            </button>
                        </form>
                        <div class="mt-3">
                            <a class="btn btn-sm btn-outline-light" href="{{ route('taskops.responsibilities.history', $employeeUser) }}">
                                View history
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>
</div>
@endsection

