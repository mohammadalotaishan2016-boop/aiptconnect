@extends('patent::layouts.master')

@section('title', __('Requests'))

@section('content')
<div class="container">
    <h3 class="mb-4">{{ __('All Requests') }}</h3>

    <a href="{{ route('patent.requests.create') }}" class="btn btn-success mb-3">{{ __('Add New Request') }}</a>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <table class="table table-bordered table-hover">
 
       <thead class="table-light">
    <tr>
        <th>#</th>
        <th>{{ __('AIPTREF') }}</th> {{-- NEW --}}
        <th>{{ __('Type') }}</th>
        <th>{{ __('Name') }}</th>
        <th>{{ __('Phone') }}</th>
        <th>{{ __('Status') }}</th>
        <th>{{ __('Created At') }}</th>
        <th>{{ __('Actions') }}</th>
    </tr>
</thead>
<tbody>
    @foreach($requests as $req)
        <tr>
            <td>{{ $req->id }}</td>
            <td>{{ $req->aipt_ref ?? '-' }}</td> {{-- NEW --}}
            <td>{{ $req->type }}</td>
            <td>{{ $req->name }}</td>
            <td>{{ $req->phone }}</td>
            <td>
                @if($req->answred)
                    <span class="badge bg-success">{{ __('Answered') }}</span>
                @else
                    <span class="badge bg-warning text-dark">{{ __('Pending') }}</span>
                @endif
            </td>
            <td>{{ $req->created_at }}</td>
            <td>
                {{-- <a href="{{ route('patent.requests.show', $req->id) }}" class="btn btn-sm btn-info">{{ __('View') }}</a> --}}
                <a href="{{ route('patent.requests.edit', $req->id) }}" class="btn btn-sm btn-primary">{{ __('Edit') }}</a>
                <form action="{{ route('patent.requests.destroy', $req->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Are you sure you want to delete this request?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-danger">{{ __('Delete') }}</button>
                </form>
            </td>
        </tr>
    @endforeach
</tbody>
    </table>
</div>
@endsection
