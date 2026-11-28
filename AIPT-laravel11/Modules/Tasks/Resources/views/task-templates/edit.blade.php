@extends('tasks::layouts.app')

@section('title', 'Edit task template')

@section('content')
    <div class="d-flex align-items-center mb-4">
        <a href="{{ route('tasks.task-templates.index') }}" class="text-muted me-3"><i class="fa-solid fa-arrow-left"></i></a>
        <h2 class="mb-0">Edit template <span class="text-muted small">{{ $taskTemplate->name }}</span></h2>
    </div>

    <form method="post" action="{{ route('tasks.task-templates.update', $taskTemplate) }}" class="tk-card tk-card-padded">
        @csrf
        @method('PUT')
        @include('tasks::task-templates._form', ['taskTemplate' => $taskTemplate])
        <div class="mt-4 d-flex justify-content-end gap-2">
            <a href="{{ route('tasks.task-templates.index') }}" class="btn-tk-ghost">Back</a>
            <button type="submit" class="btn-tk">Update template</button>
        </div>
    </form>
@endsection
