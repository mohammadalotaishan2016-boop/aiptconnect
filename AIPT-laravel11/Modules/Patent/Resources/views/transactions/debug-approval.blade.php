<!DOCTYPE html>
<html>
<head>
    <title>{{ __('Debug Approval Workflow') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-4">
        <h1>{{ __('Debug Approval Workflow') }}</h1>
        
        <div class="alert alert-info">
            <strong>Transaction ID:</strong> {{ $transaction->id }}<br>
            <strong>Reference:</strong> {{ $transaction->reference_no }}<br>
            <strong>Patent ID:</strong> {{ $patentId }}<br>
            <strong>Transaction ID:</strong> {{ $transactionId }}
        </div>

        <div class="row">
            <div class="col-md-6">
                <h3>{{ __('Raw Data') }}</h3>
                <pre>{{ json_encode($transaction->role_ranks, JSON_PRETTY_PRINT) }}</pre>
            </div>
            <div class="col-md-6">
                <h3>{{ __('Approval Sequence') }}</h3>
                <pre>{{ json_encode($transaction->approval_sequence ?? [], JSON_PRETTY_PRINT) }}</pre>
            </div>
        </div>

        <div class="mt-4">
            <h3>{{ __('Approval Workflow Display') }}</h3>
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">{{ __('Approval Workflow Sequence') }}</h5>
                </div>
                <div class="card-body">
                    @if(isset($transaction->approval_sequence) && count($transaction->approval_sequence) > 0)
                        <div class="d-flex align-items-center">
                            @foreach($transaction->approval_sequence as $index => $step)
                                @php
                                    $status = $step['status'] ?? 'F';
                                    $isDone = $status === 'T';
                                    $isCurrent = $index === $transaction->approval_index;
                                    
                                    if ($isDone) {
                                        $badgeClass = 'bg-success text-white';
                                        $icon = '✅';
                                        $statusText = 'Approved';
                                    } elseif ($isCurrent) {
                                        $badgeClass = 'bg-warning text-dark';
                                        $icon = '⏳';
                                        $statusText = 'Current Step';
                                    } else {
                                        $badgeClass = 'bg-secondary text-white';
                                        $icon = '⏸️';
                                        $statusText = 'Waiting';
                                    }
                                @endphp

                                <div class="text-center me-3">
                                    <span class="badge {{ $badgeClass }} px-3 py-2">
                                        {{ $icon }} {{ $step['name'] }}
                                    </span>
                                    <div class="small text-muted">{{ $statusText }}</div>
                                </div>
                                
                                @if(!$loop->last)
                                    <i class="fas fa-arrow-right text-muted me-3"></i>
                                @endif
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-info-circle fa-2x text-muted mb-3"></i>
                            <h6 class="text-muted">{{ __('No Approval Workflow Configured') }}</h6>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="mt-4">
            <a href="{{ route('patent.transactions.edit', [$patentId, $transactionId]) }}" class="btn btn-primary">
                {{ __('Go to Edit Page') }}
            </a>
        </div>
    </div>
</body>
</html>
