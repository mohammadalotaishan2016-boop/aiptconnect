@extends('tasks::layouts.app')

@section('title', 'New task template')

@section('content')
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('tasks.task-templates.index') }}" class="text-muted me-3"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="mb-0">New task template</h2>
    </div>

    <form method="post" action="{{ route('tasks.task-templates.store') }}" class="tk-card tk-card-padded">
        @csrf
        @include('tasks::task-templates._form', ['taskTemplate' => null])
        <div class="mt-4 d-flex justify-content-end gap-2">
            <a href="{{ route('tasks.task-templates.index') }}" class="btn-tk-ghost">Cancel</a>
            <button type="submit" class="btn-tk">Save template</button>
        </div>
    </form>
@endsection
