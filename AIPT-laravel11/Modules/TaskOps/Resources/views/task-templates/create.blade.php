@extends('taskops::layouts.master')

@section('title', 'New task template')

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <h1 class="h3 font-weight-bold mb-4">New task template</h1>
        <form method="post" action="{{ route('taskops.task-templates.store') }}" class="taskops-card p-4">
            @csrf
            @include('taskops::task-templates._form', ['taskTemplate' => null])
            <button type="submit" class="btn btn-light font-weight-bold">Save</button>
            <a href="{{ route('taskops.task-templates.index') }}" class="btn btn-link text-ops-muted">Cancel</a>
        </form>
    </div>
</div>
@endsection
