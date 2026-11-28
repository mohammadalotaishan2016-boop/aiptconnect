@extends('hr::layouts.app')

@section('title', 'Audit Log Details')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title">
                        <i class="fas fa-history"></i>
                        Audit Log Details
                    </h3>
                    <div class="card-tools">
                        <a href="{{ route('hr.audit-logs.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left"></i>
                            Back to Audit Logs
                        </a>
                    </div>
                </div>

                <div class="card-body">
                    <div class="row">
                        <!-- Basic Information -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">
                                        <i class="fas fa-info-circle"></i>
                                        Basic Information
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>Log ID:</strong></td>
                                            <td>{{ $auditLog->id }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Event:</strong></td>
                                            <td>
                                                <span class="badge badge-{{ $auditLog->event === 'created' ? 'success' : ($auditLog->event === 'updated' ? 'warning' : ($auditLog->event === 'deleted' ? 'danger' : 'info')) }}">
                                                    {{ $auditLog->formatted_event }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Model:</strong></td>
                                            <td>
                                                <strong>{{ class_basename($auditLog->auditable_type) }}</strong>
                                                @if($auditLog->auditable_id)
                                                    <br><small class="text-muted">ID: {{ $auditLog->auditable_id }}</small>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>User:</strong></td>
                                            <td>
                                                @if($auditLog->user)
                                                    {{ $auditLog->user->name }}
                                                    <br><small class="text-muted">{{ $auditLog->user->email }}</small>
                                                @else
                                                    <span class="text-muted">System</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Date/Time:</strong></td>
                                            <td>
                                                {{ $auditLog->created_at->format('M d, Y H:i:s') }}
                                                <br><small class="text-muted">{{ $auditLog->created_at->diffForHumans() }}</small>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Changes:</strong></td>
                                            <td>
                                                <span class="badge badge-secondary">{{ $auditLog->changes_count }} changes</span>
                                                <br><small class="text-muted">{{ $auditLog->change_summary }}</small>
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <!-- Request Information -->
                        <div class="col-md-6">
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="card-title">
                                        <i class="fas fa-globe"></i>
                                        Request Information
                                    </h5>
                                </div>
                                <div class="card-body">
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>IP Address:</strong></td>
                                            <td>
                                                @if($auditLog->ip_address)
                                                    <code>{{ $auditLog->ip_address }}</code>
                                                @else
                                                    <span class="text-muted">Not available</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Method:</strong></td>
                                            <td>
                                                @if($auditLog->method)
                                                    <span class="badge badge-{{ $auditLog->method === 'GET' ? 'info' : ($auditLog->method === 'POST' ? 'success' : ($auditLog->method === 'PUT' ? 'warning' : ($auditLog->method === 'DELETE' ? 'danger' : 'secondary'))) }}">
                                                        {{ $auditLog->method }}
                                                    </span>
                                                @else
                                                    <span class="text-muted">Not available</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>URL:</strong></td>
                                            <td>
                                                @if($auditLog->url)
                                                    <small class="text-break">{{ $auditLog->url }}</small>
                                                @else
                                                    <span class="text-muted">Not available</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>User Agent:</strong></td>
                                            <td>
                                                @if($auditLog->user_agent)
                                                    <small class="text-break">{{ $auditLog->user_agent }}</small>
                                                @else
                                                    <span class="text-muted">Not available</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Tags:</strong></td>
                                            <td>
                                                @if($auditLog->tags && count($auditLog->tags) > 0)
                                                    @foreach($auditLog->tags as $tag)
                                                        <span class="badge badge-light">{{ $tag }}</span>
                                                    @endforeach
                                                @else
                                                    <span class="text-muted">None</span>
                                                @endif
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Changes Details -->
                    @if($auditLog->event === 'updated' && $auditLog->changed_fields)
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title">
                                            <i class="fas fa-exchange-alt"></i>
                                            Changes Details
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive">
                                            <table class="table table-sm">
                                                <thead>
                                                    <tr>
                                                        <th>Field</th>
                                                        <th>Old Value</th>
                                                        <th>New Value</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($auditLog->changed_fields as $field)
                                                        <tr>
                                                            <td><strong>{{ $field }}</strong></td>
                                                            <td>
                                                                @if(isset($auditLog->old_values[$field]))
                                                                    <code class="text-danger">{{ is_array($auditLog->old_values[$field]) ? json_encode($auditLog->old_values[$field]) : $auditLog->old_values[$field] }}</code>
                                                                @else
                                                                    <span class="text-muted">-</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if(isset($auditLog->new_values[$field]))
                                                                    <code class="text-success">{{ is_array($auditLog->new_values[$field]) ? json_encode($auditLog->new_values[$field]) : $auditLog->new_values[$field] }}</code>
                                                                @else
                                                                    <span class="text-muted">-</span>
                                                                @endif
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Data Values -->
                    @if($auditLog->event === 'created' || $auditLog->event === 'deleted')
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title">
                                            <i class="fas fa-database"></i>
                                            {{ $auditLog->event === 'created' ? 'Created Data' : 'Deleted Data' }}
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        @if($auditLog->event === 'created' && $auditLog->new_values)
                                            <pre class="bg-light p-3 rounded"><code>{{ json_encode($auditLog->new_values, JSON_PRETTY_PRINT) }}</code></pre>
                                        @elseif($auditLog->event === 'deleted' && $auditLog->old_values)
                                            <pre class="bg-light p-3 rounded"><code>{{ json_encode($auditLog->old_values, JSON_PRETTY_PRINT) }}</code></pre>
                                        @else
                                            <span class="text-muted">No data available</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Notes -->
                    @if($auditLog->notes)
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="card">
                                    <div class="card-header">
                                        <h5 class="card-title">
                                            <i class="fas fa-sticky-note"></i>
                                            Notes
                                        </h5>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-0">{{ $auditLog->notes }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
