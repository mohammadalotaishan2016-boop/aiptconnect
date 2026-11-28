@extends('taskops::layouts.master')

@section('title', 'Edit '.$taskTemplate->name)

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-9">
        <h1 class="h3 font-weight-bold mb-4">Edit template</h1>
        <form method="post" action="{{ route('taskops.task-templates.update', $taskTemplate) }}" class="taskops-card p-4">
            @csrf
            @method('PUT')
            @include('taskops::task-templates._form', ['taskTemplate' => $taskTemplate])
            <button type="submit" class="btn btn-light font-weight-bold">Save</button>
            <a href="{{ route('taskops.task-templates.index') }}" class="btn btn-link text-ops-muted">Back</a>
        </form>
    </div>
</div>
@endsection
