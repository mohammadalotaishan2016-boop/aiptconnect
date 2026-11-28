@extends('patent::layouts.master')

@section('title', __('Design Details'))

@section('content')
<div class="container-fluid px-4">
    <div class="card shadow rounded-4 border-0">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h4 class="mb-0">
                <i class="fas fa-file-alt"></i> {{ __('Design Details') }}
            </h4>
            <div>
                <a href="{{ route('patent.design.edit', $data->id) }}" class="btn btn-light btn-sm me-2">
                    <i class="fas fa-edit"></i> {{ __('Edit') }}
                </a>
                <a href="{{ route('patent.design.transactions', $data->id) }}" class="btn btn-success btn-sm me-2">
                    <i class="fas fa-dollar-sign"></i> {{ __('Transactions') }}
                </a>
                <a href="{{ route('patent.design.index') }}" class="btn btn-secondary btn-sm">
                    <i class="fas fa-arrow-left"></i> {{ __('Back') }}
                </a>
            </div>
        </div>

        <div class="card-body">
            <div class="row">
                <div class="col-md-6">
                    <h5 class="border-bottom pb-2 mb-3">{{ __('Basic Information') }}</h5>
                    <table class="table table-bordered">
                        <tr>
                            <th width="40%">Design Title:</th>
                            <td>{{ $data->design_title ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('Client Ref:') }}</th>
                            <td>{{ $data->client_ref ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>{{ __('AIPT Ref:') }}</th>
                            <td>{{ $data->aipt_ref ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Filing No:</th>
                            <td>{{ $data->filing_no ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Filing Date:</th>
                            <td>{{ $data->filing_date ? date('Y-m-d', strtotime($data->filing_date)) : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Registration No (Granting No.):</th>
                            <td>{{ $data->registration_no ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Registration Date (Granting Date):</th>
                            <td>{{ $data->registration_date ? date('Y-m-d', strtotime($data->registration_date)) : '-' }}</td>
                        </tr>
                        <tr>
                            <th>Application Status:</th>
                            <td>
                                @php
                                    $statusColors = [
                                        'Active' => 'success',
                                        'Closed' => 'secondary',
                                        'Under filing' => 'primary',
                                        'Transferred' => 'info',
                                        'Rejected' => 'danger',
                                        'Inactive' => 'dark',
                                        'Abandon' => 'warning',
                                        'Inquiry' => 'light',
                                        '*****' => 'light'
                                    ];
                                    $color = $statusColors[$data->application_status ?? ''] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $color }}">{{ $data->application_status ?? '-' }}</span>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="col-md-6">
                    <h5 class="border-bottom pb-2 mb-3">{{ __('Relationships') }}</h5>
                    <table class="table table-bordered">
                        <tr>
                            <th width="40%">Clients:</th>
                            <td>{{ $data->clients ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Applicants:</th>
                            <td>{{ $data->applicants ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Countries:</th>
                            <td>{{ $data->countries ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Service Types:</th>
                            <td>{{ $data->services ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Assigned Users:</th>
                            <td>{{ $data->assigneds ?? '-' }}</td>
                        </tr>
                        <tr>
                            <th>Method:</th>
                            <td>{{ $data->methodsName ?? '-' }}</td>
                        </tr>
                    </table>
                </div>
            </div>

            @if(isset($results) && count($results) > 0)
            <div class="mt-4">
                <h5 class="border-bottom pb-2 mb-3">{{ __('Deadlines') }}</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>{{ __('Method') }}</th>
                                <th>{{ __('Country') }}</th>
                                <th>{{ __('Filing Type') }}</th>
                                <th>{{ __('Filing Date') }}</th>
                                <th>{{ __('Deadline Value') }}</th>
                                <th>{{ __('Deadline Date') }}</th>
                                <th>{{ __('Remaining Days') }}</th>
                                <th>{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($results as $index => $result)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $result['method'] }}</td>
                                <td>{{ $result['country'] }}</td>
                                <td>{{ $result['filing_type'] }}</td>
                                <td>{{ $result['filing_date'] }}</td>
                                <td>{{ $result['deadline_value'] }}</td>
                                <td>{{ $result['deadline_date'] }}</td>
                                <td>
                                    @if($result['remaining_days'] < 0)
                                        <span class="text-danger">{{ abs($result['remaining_days']) }} days ago</span>
                                    @elseif($result['remaining_days'] === 0)
                                        <span class="text-warning">{{ __('Today') }}</span>
                                    @else
                                        <span class="text-success">{{ $result['remaining_days'] }} days left</span>
                                    @endif
                                </td>
                                <td>
                                    @if($result['is_done'] ?? false)
                                        <span class="badge bg-success">{{ __('Done') }}</span>
                                    @else
                                        <span class="badge bg-warning">{{ __('Pending') }}</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

