@extends('patent::layouts.master')

@section('title', __('Teams Management'))

@push('styles')
<!-- DataTables CSS -->
<link href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="container mt-4">
    <div class="card shadow rounded-3">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">{{ __('Teams List') }}</h4>
            <a href="{{ route('patent.teams.create') }}" class="btn btn-light btn-sm">+ Create Team</a>
        </div>

        <div class="card-body">
            <table id="teamsTable" class="table table-bordered table-hover">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>{{ __('Team Name') }}</th>
                        <th>{{ __('Members') }}</th>
                        <th>{{ __('Filters') }}</th>
                       <th>{{ __('Table Type') }}</th> {{-- ✅ الجديد --}}
                        <th>{{ __('Actions') }}</th>
                    </tr>
                </thead>
                <tbody>
             <tbody>
@foreach($teams as $index => $team)
    <tr>
        <td>{{ $index + 1 }}</td>
        <td>{{ $team->name }}</td>

        {{-- Team Members --}}
        <td>
            @foreach($teamUsers[$team->id] ?? [] as $user)
                <span class="badge bg-secondary">{{ $user->name }}</span>
            @endforeach
        </td>

        {{-- Filters --}}
        <td>
            @foreach($teamFilters[$team->id] ?? [] as $filter)
                <div class="mb-1">
                    <span class="badge bg-info">{{ $filter->method_name ?? '-' }}</span>
                    <span class="badge bg-success">{{ $filter->country_name ?? '-' }}</span>
                </div>
            @endforeach
        </td>
<td>
    @php
        $tableTypes = [
            'pt_patent_tkts' => 'Patents',
            'pt_copyright_tkts' => 'Copyrights',
            'pt_utility_model_tkts' => 'Utility Models',
            'pt_design_tkts' => 'Designs',
        ];
    @endphp
    <span class="badge bg-dark">
        {{ $tableTypes[$team->table_type] ?? $team->table_type }}
    </span>
</td>
        <td>
             <a href="{{ route('patent.teams.edit', $team->id) }}" class="btn btn-sm btn-warning">
                    <i class="fa fa-edit"></i> {{ __('Edit') }}
                </a>
      
            <form action="{{ route('patent.teams.destroy', $team->id) }}" method="POST" style="display:inline-block" onsubmit="return confirm('Are you sure?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-sm btn-outline-danger">{{ __('Delete') }}</button>
            </form>
        </td>
    </tr>
@endforeach
</tbody>

                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script>
    $(document).ready(function () {
        $('#teamsTable').DataTable({
            responsive: true
        });
    });
</script>
@endpush
