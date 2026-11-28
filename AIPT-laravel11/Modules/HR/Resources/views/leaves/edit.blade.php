@extends('hr::layouts.app')

@section('title', 'Edit Leave Request')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-edit"></i>
                            Edit Leave Request
                        </h5>
                        <div>
                            <a href="{{ route('hr.leaves.show', $leave) }}" class="btn btn-info">
                                <i class="fas fa-eye"></i>
                                View Details
                            </a>
                            @if(auth()->user()->hrEmployee && auth()->user()->hrEmployee->hr_role === 'employee')
                                <a href="{{ route('hr.employee.leaves') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Back to My Leaves
                                </a>
                            @else
                                <a href="{{ route('hr.leaves.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-arrow-left"></i>
                                    Back to Leaves
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <form action="{{ route('hr.leaves.update', $leave) }}" method="POST" enctype="multipart/form-data" id="leaveEditForm">
                        @csrf
                        @method('PUT')

                        @include('hr::leaves._form', ['leave' => $leave])

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i>
                                Update Leave Request
                            </button>
                            <a href="{{ route('hr.leaves.show', $leave) }}" class="btn btn-secondary">
                                <i class="fas fa-times"></i>
                                Cancel
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
