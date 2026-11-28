@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header d-flex justify-content-between align-items-center">
                <strong>Templates</strong>
                <a href="{{ route('companytasks.templates.create') }}" class="btn btn-sm btn-primary">New template</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0 table-hover">
                        <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>Name</th>
                            <th>Created</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        @forelse($templates as $tpl)
                            <tr>
                                <td>{{ $tpl->id }}</td>
                                <td>{{ $tpl->name }}</td>
                                <td class="text-muted">{{ $tpl->created_at?->format('Y-m-d') }}</td>
                                <td class="text-right">
                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('companytasks.templates.edit', $tpl) }}">Edit</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted p-3">No templates.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer">{{ $templates->links() }}</div>
        </div>
    </div>
@endsection

