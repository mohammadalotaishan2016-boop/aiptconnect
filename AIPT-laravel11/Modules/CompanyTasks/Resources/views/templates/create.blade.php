@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header"><strong>New template</strong></div>
            <div class="card-body">
                <form method="post" action="{{ route('companytasks.templates.store') }}">
                    @csrf
                    <div class="form-group">
                        <label>Name</label>
                        <input class="form-control" name="name" required value="{{ old('name') }}">
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" rows="3">{{ old('description') }}</textarea>
                    </div>

                    <div class="alert alert-light border">
                        <div class="small text-muted">Steps/checklists can be added later (advanced UI); you can also provide them as arrays via request if you integrate a richer form.</div>
                    </div>

                    <button class="btn btn-primary">Create</button>
                </form>
            </div>
        </div>
    </div>
@endsection

