@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Edit template #{{ $template->id }}</strong>
                <form method="post" action="{{ route('companytasks.templates.apply', $template) }}">
                    @csrf
                    <button class="btn btn-sm btn-outline-primary">Create ticket from template</button>
                </form>
            </div>
            <div class="card-body">
                <form method="post" action="{{ route('companytasks.templates.update', $template) }}">
                    @csrf
                    @method('PUT')
                    <div class="form-group">
                        <label>Name</label>
                        <input class="form-control" name="name" required value="{{ old('name', $template->name) }}">
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" rows="3">{{ old('description', $template->description) }}</textarea>
                    </div>
                    <button class="btn btn-primary">Save</button>
                </form>

                <hr>

                <div class="row">
                    <div class="col-md-6">
                        <h6>Steps</h6>
                        <ul class="list-group">
                            @forelse($template->steps as $s)
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>{{ $s->title }}</span>
                                    <span class="text-muted">#{{ $s->position }}</span>
                                </li>
                            @empty
                                <li class="list-group-item text-muted">No steps.</li>
                            @endforelse
                        </ul>
                    </div>
                    <div class="col-md-6">
                        <h6>Checklist</h6>
                        <ul class="list-group">
                            @forelse($template->checklists as $c)
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>{{ $c->label }}</span>
                                    <span class="text-muted">#{{ $c->position }}</span>
                                </li>
                            @empty
                                <li class="list-group-item text-muted">No checklist items.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

