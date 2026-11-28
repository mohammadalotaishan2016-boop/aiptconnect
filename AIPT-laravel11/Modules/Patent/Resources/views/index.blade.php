@extends('patent::layouts.master')

@section('content')
    <h1>{{ __('Hello World') }}</h1>

    <p>
        This view is loaded from module: {!! config('patent.name') !!}
    </p>
@endsection
