@extends('hr::layouts.app')

@section('title', 'Access Denied')

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <div class="card">
                <div class="card-body text-center p-5">
                    <div class="mb-4">
                        <i class="fas fa-exclamation-triangle fa-5x text-warning"></i>
                    </div>
                    
                    <h2 class="text-danger mb-3">Access Denied</h2>
                    
                    <p class="text-muted mb-4">
                        You don't have permission to access the HR module. 
                        Please contact your system administrator to grant you the necessary permissions.
                    </p>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <a href="{{ url('/') }}" class="btn btn-primary w-100">
                                <i class="fas fa-home me-2"></i>
                                Go to Home
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="{{ route('login') }}" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-sign-in-alt me-2"></i>
                                Login Again
                            </a>
                        </div>
                    </div>
                    
                    <hr class="my-4">
                    
                    <div class="text-start">
                        <h6 class="text-muted">Required Permissions:</h6>
                        <ul class="text-muted small">
                            <li>HR Team Member</li>
                            <li>Manager</li>
                            <li>Employee with HR access</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.card {
    border: none;
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    border-radius: 1rem;
}

.fa-exclamation-triangle {
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        transform: scale(1);
    }
    50% {
        transform: scale(1.1);
    }
    100% {
        transform: scale(1);
    }
}
</style>
@endsection
































