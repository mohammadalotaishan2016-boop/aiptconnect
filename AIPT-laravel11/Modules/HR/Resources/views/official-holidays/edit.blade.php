@extends('hr::layouts.app')

@section('title', 'Edit Official Holiday')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="page-title-box">
                <div class="page-title-right">
                    <ol class="breadcrumb m-0">
                        <li class="breadcrumb-item"><a href="{{ route('hr.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="{{ route('hr.official-holidays.index') }}">Official Holidays</a></li>
                        <li class="breadcrumb-item active">Edit</li>
                    </ol>
                </div>
                <h4 class="page-title">Edit Official Holiday</h4>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    @include('hr::official-holidays._form', ['holiday' => $holiday, 'action' => route('hr.official-holidays.update', $holiday), 'method' => 'PUT'])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
