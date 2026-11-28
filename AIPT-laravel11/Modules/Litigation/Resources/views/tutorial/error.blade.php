@extends('litigation::layouts.app')

@section('title', 'Tutorial Error')

@section('content')
<div class="tutorial-error-container">
    <div class="container-fluid">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="error-card">
                    <div class="error-icon">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <h2 class="error-title">Tutorial Unavailable</h2>
                    <p class="error-message">{{ $error ?? 'An unexpected error occurred while loading the tutorial.' }}</p>
                    
                    @if(isset($error_code))
                    <div class="error-code">
                        <small>Error Code: {{ $error_code }}</small>
                    </div>
                    @endif

                    <div class="error-actions">
                        <a href="{{ route('litigation') }}" class="btn btn-primary">
                            <i class="fas fa-arrow-left mr-2"></i>Back to Dashboard
                        </a>
                        <button onclick="location.reload()" class="btn btn-outline-primary">
                            <i class="fas fa-redo mr-2"></i>Try Again
                        </button>
                    </div>

                    <div class="error-help">
                        <h5>Need Help?</h5>
                        <ul>
                            <li>Check your internet connection</li>
                            <li>Try refreshing the page</li>
                            <li>Contact support if the problem persists</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.tutorial-error-container {
    min-height: 100vh;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    padding: 2rem 0;
}

.error-card {
    background: white;
    border-radius: 15px;
    padding: 3rem;
    text-align: center;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
}

.error-icon {
    font-size: 4rem;
    color: #ff6b6b;
    margin-bottom: 1.5rem;
}

.error-title {
    color: #2c3e50;
    font-weight: 700;
    margin-bottom: 1rem;
}

.error-message {
    color: #7f8c8d;
    font-size: 1.1rem;
    margin-bottom: 1.5rem;
    line-height: 1.6;
}

.error-code {
    background: #f8f9fa;
    border: 1px solid #e9ecef;
    border-radius: 5px;
    padding: 0.5rem 1rem;
    margin-bottom: 2rem;
    display: inline-block;
}

.error-actions {
    margin-bottom: 2rem;
}

.error-actions .btn {
    margin: 0 0.5rem;
    min-width: 150px;
}

.error-help {
    background: #f8f9fa;
    border-radius: 8px;
    padding: 1.5rem;
    text-align: left;
}

.error-help h5 {
    color: #2c3e50;
    margin-bottom: 1rem;
}

.error-help ul {
    margin: 0;
    padding-left: 1.5rem;
}

.error-help li {
    color: #7f8c8d;
    margin-bottom: 0.5rem;
}

@media (max-width: 768px) {
    .error-card {
        padding: 2rem;
    }
    
    .error-actions .btn {
        display: block;
        width: 100%;
        margin: 0.5rem 0;
    }
}
</style>
@endsection
