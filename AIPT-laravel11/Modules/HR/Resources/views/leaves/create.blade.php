@extends('hr::layouts.app')

@section('title', 'Request Leave')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-calendar-plus"></i>
                            Request Leave
                        </h5>
                        <div>
                            <a href="{{ route('hr.leave-types.index') }}" class="btn btn-outline-info">
                                <i class="fas fa-book"></i>
                                Leave Guide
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
                    <form action="{{ route('hr.leaves.store') }}" method="POST" enctype="multipart/form-data" id="leaveRequestForm"
                          onsubmit="return confirm('Are you sure you want to submit this leave request?');">
                        @csrf

                        @include('hr::leaves._form')

                        <div class="text-center mt-4">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-paper-plane"></i>
                                Submit Leave Request
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
