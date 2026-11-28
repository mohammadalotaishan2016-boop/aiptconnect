@extends('patent::layouts.master')

@section('title', __('Application Details'))

@section('content')
<div class="container mt-4">
    <div class="card shadow rounded">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="mb-0">{{ __('Patent Application Details') }}</h4>
            <a href="{{ route('patent.applications.index') }}" class="btn btn-secondary btn-sm">← Back</a>
        </div>

        <div class="card-body">
            @if($data)
                <table class="table table-bordered mb-4">
                    <tbody>
                        <tr>
                            <th width="25%">{{ __('Title') }}</th>
                            <td>{{ $data->application_title }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('AIPT Ref') }}</th>
                            <td>{{ $data->aipt_ref }}</td>
                        </tr>
               
                        <tr>
                            <th>{{ __('Status') }}</th>
                            <td>{{ $data->methodsName }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('PCT Date') }}</th>
                            <td>{{ $data->pct_date }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('Clients') }}</th>
                            <td>{{ $data->clients }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('Applicants') }}</th>
                            <td>{{ $data->applicants }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('Countries') }}</th>
                            <td>{{ $data->countries }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('Services') }}</th>
                            <td>{{ $data->services }}</td>
                        </tr>
                        <tr>
                  <tr>
                            <th>{{ __('Created At') }}</th>
                            <td>{{ $data->created_at }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('Updated At') }}</th>
                            <td>{{ $data->updated_at }}</td>
                        </tr>
                    </tbody>
                </table>

            
            @endif
        </div>



    </div>
</div>
@endsection
