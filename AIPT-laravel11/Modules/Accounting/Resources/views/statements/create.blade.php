@extends('accounting::layouts.app')

@section('title', 'Create Statement')

@section('header-buttons')
    <a href="{{ route('accounting.statements.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-2"></i>Back to Statements
    </a>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card">
            <div class="card-header">
                <h5 class="mb-0">
                    <i class="fas fa-plus me-2"></i>
                    Create New Statement
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('accounting.statements.store') }}" method="POST">
                    @csrf
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="client_id" class="form-label">Client *</label>
                                <select class="form-select select2 @error('client_id') is-invalid @enderror" 
                                        id="client_id" 
                                        name="client_id" style="width:100%" required>
                                    <option value="">Select Client</option>
                                    @foreach($clients as $client)
                                        <option value="{{ $client->id }}" 
                                                {{ old('client_id', request('client_id')) == $client->id ? 'selected' : '' }}>
                                            {{ $client->name }} ({{ $client->reference }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('client_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="country_id" class="form-label">Country *</label>
                                <select class="form-select select2 @error('country_id') is-invalid @enderror" 
                                        id="country_id" 
                                        name="country_id" style="width:100%" required>
                                    <option value="">Select Country</option>
                                    @foreach($countries as $country)
                                        <option value="{{ $country->id }}" 
                                                {{ old('country_id') == $country->id ? 'selected' : '' }}>
                                            {{ $country->country_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('country_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="period_start" class="form-label">Period Start *</label>
                                <input type="date" 
                                       class="form-control @error('period_start') is-invalid @enderror" 
                                       id="period_start" 
                                       name="period_start" 
                                       value="{{ old('period_start') }}" 
                                       required>
                                @error('period_start')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="period_end" class="form-label">Period End</label>
                                <input type="date" 
                                       class="form-control @error('period_end') is-invalid @enderror" 
                                       id="period_end" 
                                       name="period_end" 
                                       value="{{ old('period_end') }}">
                                @error('period_end')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="opening_balance_usd" class="form-label">Opening Balance (USD)</label>
                                <div class="input-group">
                                    <span class="input-group-text">$</span>
                                    <input type="number" 
                                           class="form-control @error('opening_balance_usd') is-invalid @enderror" 
                                           id="opening_balance_usd" 
                                           name="opening_balance_usd" 
                                           value="{{ old('opening_balance_usd', 0) }}" 
                                           step="0.01">
                                </div>
                                @error('opening_balance_usd')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="opening_balance_sar" class="form-label">Opening Balance (SAR)</label>
                                <div class="input-group">
                                    <span class="input-group-text">SAR</span>
                                    <input type="number" 
                                           class="form-control @error('opening_balance_sar') is-invalid @enderror" 
                                           id="opening_balance_sar" 
                                           name="opening_balance_sar" 
                                           value="{{ old('opening_balance_sar', 0) }}" 
                                           step="0.01">
                                </div>
                                @error('opening_balance_sar')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                        <a href="{{ route('accounting.statements.index') }}" class="btn btn-secondary me-md-2">
                            <i class="fas fa-times me-2"></i>Cancel
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save me-2"></i>Create Statement
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Ensure period end is not before period start
    const periodStartInput = document.getElementById('period_start');
    const periodEndInput = document.getElementById('period_end');
    
    periodStartInput.addEventListener('change', function() {
        periodEndInput.min = this.value;
    });
    
    periodEndInput.addEventListener('change', function() {
        if (this.value && this.value < periodStartInput.value) {
            alert('Period end cannot be before period start');
            this.value = '';
        }
    });
    
    // Set default values for opening balances if they're empty
    const openingBalanceUsd = document.getElementById('opening_balance_usd');
    const openingBalanceSar = document.getElementById('opening_balance_sar');
    
    if (!openingBalanceUsd.value) {
        openingBalanceUsd.value = '0.00';
    }
    
    if (!openingBalanceSar.value) {
        openingBalanceSar.value = '0.00';
    }
});
</script>
@endsection
