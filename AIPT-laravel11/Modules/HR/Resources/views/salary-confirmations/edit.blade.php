@extends('hr::layouts.app')

@section('title', 'Edit Salary Confirmation')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-edit text-primary me-2"></i>
                        Edit Salary Confirmation
                    </h1>
                    <p class="text-muted mb-0">
                        @if(auth()->user()->hrEmployee)
                            @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                                Update salary confirmation information for {{ $salaryConfirmation->employee->first_name ?? 'Unknown' }} {{ $salaryConfirmation->employee->last_name ?? 'Employee' }}
                            @endif
                        @else
                            Update salary confirmation information
                        @endif
                    </p>
                </div>
                <div class="d-flex gap-2">
                    @if(auth()->user()->hrEmployee)
                        @if(auth()->user()->hrEmployee->hr_role === 'hr_team')
                            <a href="{{ route('hr.dashboard.hr-team') }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-2"></i>
                                Back to Dashboard
                            </a>
                        @endif
                    @endif
                    <a href="{{ route('hr.salary-confirmations.show', $salaryConfirmation) }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to Details
                    </a>
                    <a href="{{ route('hr.salary-confirmations.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>
                        Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="card-title">
                        <i class="fas fa-money-bill-wave me-2"></i>
                        Salary Confirmation Information
                    </h4>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('hr.salary-confirmations.update', $salaryConfirmation) }}" id="salaryConfirmationForm">
                        @csrf
                        @method('PUT')
                        
                        <div class="row">
                            <!-- Employee Selection -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="employee_id" class="form-label">Employee <span class="text-danger">*</span></label>
                                    <select class="form-control @error('employee_id') is-invalid @enderror" 
                                            id="employee_id" name="employee_id" required>
                                        <option value="">Select Employee</option>
                                        @foreach($employees as $employee)
                                            <option value="{{ $employee->id }}" 
                                                {{ old('employee_id', $salaryConfirmation->employee_id) == $employee->id ? 'selected' : '' }}>
                                                {{ $employee->first_name }} {{ $employee->last_name }} 
                                                ({{ $employee->position->title ?? 'N/A' }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('employee_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Month/Year -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="month_year" class="form-label">Month/Year <span class="text-danger">*</span></label>
                                    <select class="form-control @error('month_year') is-invalid @enderror" 
                                            id="month_year" name="month_year" required>
                                        <option value="">Select Month/Year</option>
                                        @foreach($months as $month)
                                            <option value="{{ $month }}" 
                                                {{ old('month_year', $salaryConfirmation->month_year) == $month ? 'selected' : '' }}>
                                                {{ \Carbon\Carbon::parse($month)->format('F Y') }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('month_year')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Salary Amount -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="salary_amount" class="form-label">Salary Amount <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="number" step="0.01" min="0" 
                                               class="form-control @error('salary_amount') is-invalid @enderror" 
                                               id="salary_amount" name="salary_amount" 
                                               value="{{ old('salary_amount', $salaryConfirmation->salary_amount) }}" 
                                               placeholder="0.00" required>
                                        <select class="form-control @error('currency') is-invalid @enderror" 
                                                id="currency" name="currency" required>
                                            <option value="">Currency</option>
                                            <option value="USD" {{ old('currency', $salaryConfirmation->currency) == 'USD' ? 'selected' : '' }}>USD</option>
                                            <option value="EUR" {{ old('currency', $salaryConfirmation->currency) == 'EUR' ? 'selected' : '' }}>EUR</option>
                                            <option value="GBP" {{ old('currency', $salaryConfirmation->currency) == 'GBP' ? 'selected' : '' }}>GBP</option>
                                            <option value="JPY" {{ old('currency', $salaryConfirmation->currency) == 'JPY' ? 'selected' : '' }}>JPY</option>
                                            <option value="CAD" {{ old('currency', $salaryConfirmation->currency) == 'CAD' ? 'selected' : '' }}>CAD</option>
                                            <option value="AUD" {{ old('currency', $salaryConfirmation->currency) == 'AUD' ? 'selected' : '' }}>AUD</option>
                                        </select>
                                    </div>
                                    @error('salary_amount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    @error('currency')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Payment Method -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="payment_method" class="form-label">Payment Method <span class="text-danger">*</span></label>
                                    <select class="form-control @error('payment_method') is-invalid @enderror" 
                                            id="payment_method" name="payment_method" required>
                                        <option value="">Select Payment Method</option>
                                        <option value="bank_transfer" {{ old('payment_method', $salaryConfirmation->payment_method) == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                        <option value="check" {{ old('payment_method', $salaryConfirmation->payment_method) == 'check' ? 'selected' : '' }}>Check</option>
                                        <option value="cash" {{ old('payment_method', $salaryConfirmation->payment_method) == 'cash' ? 'selected' : '' }}>Cash</option>
                                        <option value="other" {{ old('payment_method', $salaryConfirmation->payment_method) == 'other' ? 'selected' : '' }}>Other</option>
                                    </select>
                                    @error('payment_method')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Payment Date -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="payment_date" class="form-label">Payment Date</label>
                                    <input type="date" class="form-control @error('payment_date') is-invalid @enderror" 
                                           id="payment_date" name="payment_date" 
                                           value="{{ old('payment_date', $salaryConfirmation->payment_date ? $salaryConfirmation->payment_date->format('Y-m-d') : '') }}">
                                    @error('payment_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <!-- Bank Transaction ID -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bank_transaction_id" class="form-label">Bank Transaction ID</label>
                                    <input type="text" class="form-control @error('bank_transaction_id') is-invalid @enderror" 
                                           id="bank_transaction_id" name="bank_transaction_id" 
                                           value="{{ old('bank_transaction_id', $salaryConfirmation->bank_transaction_id) }}" 
                                           placeholder="e.g., TXN123456789">
                                    @error('bank_transaction_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Salary Breakdown -->
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Salary Breakdown</label>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <label for="base_salary" class="form-label">Base Salary</label>
                                            <input type="number" step="0.01" min="0" class="form-control" 
                                                   id="base_salary" name="salary_breakdown[base_salary]" 
                                                   value="{{ old('salary_breakdown.base_salary', $salaryConfirmation->salary_breakdown['base_salary'] ?? 0) }}" 
                                                   placeholder="0.00">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="overtime_pay" class="form-label">Overtime Pay</label>
                                            <input type="number" step="0.01" min="0" class="form-control" 
                                                   id="overtime_pay" name="salary_breakdown[overtime_pay]" 
                                                   value="{{ old('salary_breakdown.overtime_pay', $salaryConfirmation->salary_breakdown['overtime_pay'] ?? 0) }}" 
                                                   placeholder="0.00">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="bonus_pay" class="form-label">Bonus Pay</label>
                                            <input type="number" step="0.01" min="0" class="form-control" 
                                                   id="bonus_pay" name="salary_breakdown[bonus_pay]" 
                                                   value="{{ old('salary_breakdown.bonus_pay', $salaryConfirmation->salary_breakdown['bonus_pay'] ?? 0) }}" 
                                                   placeholder="0.00">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Deductions -->
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Deductions</label>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <label for="tax_deduction" class="form-label">Tax Deduction</label>
                                            <input type="number" step="0.01" min="0" class="form-control" 
                                                   id="tax_deduction" name="deductions[tax]" 
                                                   value="{{ old('deductions.tax', $salaryConfirmation->deductions['tax'] ?? 0) }}" 
                                                   placeholder="0.00">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="insurance_deduction" class="form-label">Insurance</label>
                                            <input type="number" step="0.01" min="0" class="form-control" 
                                                   id="insurance_deduction" name="deductions[insurance]" 
                                                   value="{{ old('deductions.insurance', $salaryConfirmation->deductions['insurance'] ?? 0) }}" 
                                                   placeholder="0.00">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="other_deduction" class="form-label">Other Deductions</label>
                                            <input type="number" step="0.01" min="0" class="form-control" 
                                                   id="other_deduction" name="deductions[other]" 
                                                   value="{{ old('deductions.other', $salaryConfirmation->deductions['other'] ?? 0) }}" 
                                                   placeholder="0.00">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Bonuses -->
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label class="form-label">Bonuses & Allowances</label>
                                    <div class="row">
                                        <div class="col-md-4">
                                            <label for="performance_bonus" class="form-label">Performance Bonus</label>
                                            <input type="number" step="0.01" min="0" class="form-control" 
                                                   id="performance_bonus" name="bonuses[performance]" 
                                                   value="{{ old('bonuses.performance', $salaryConfirmation->bonuses['performance'] ?? 0) }}" 
                                                   placeholder="0.00">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="housing_allowance" class="form-label">Housing Allowance</label>
                                            <input type="number" step="0.01" min="0" class="form-control" 
                                                   id="housing_allowance" name="bonuses[housing]" 
                                                   value="{{ old('bonuses.housing', $salaryConfirmation->bonuses['housing'] ?? 0) }}" 
                                                   placeholder="0.00">
                                        </div>
                                        <div class="col-md-4">
                                            <label for="transport_allowance" class="form-label">Transport Allowance</label>
                                            <input type="number" step="0.01" min="0" class="form-control" 
                                                   id="transport_allowance" name="bonuses[transport]" 
                                                   value="{{ old('bonuses.transport', $salaryConfirmation->bonuses['transport'] ?? 0) }}" 
                                                   placeholder="0.00">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div class="row">
                            <div class="col-12">
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control @error('notes') is-invalid @enderror" 
                                              id="notes" name="notes" rows="3" 
                                              placeholder="Additional notes about this salary confirmation...">{{ old('notes', $salaryConfirmation->notes) }}</textarea>
                                    @error('notes')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div class="row">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="{{ route('hr.salary-confirmations.show', $salaryConfirmation) }}" class="btn btn-secondary">
                                        <i class="fas fa-times me-2"></i>
                                        Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>
                                        Update Salary Confirmation
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Auto-calculate total salary from breakdown
    function calculateTotalSalary() {
        let total = 0;
        
        // Add salary breakdown
        const baseSalary = parseFloat($('#base_salary').val()) || 0;
        const overtimePay = parseFloat($('#overtime_pay').val()) || 0;
        const bonusPay = parseFloat($('#bonus_pay').val()) || 0;
        
        total = baseSalary + overtimePay + bonusPay;
        
        // Add bonuses
        const performanceBonus = parseFloat($('#performance_bonus').val()) || 0;
        const housingAllowance = parseFloat($('#housing_allowance').val()) || 0;
        const transportAllowance = parseFloat($('#transport_allowance').val()) || 0;
        
        total += performanceBonus + housingAllowance + transportAllowance;
        
        // Subtract deductions
        const taxDeduction = parseFloat($('#tax_deduction').val()) || 0;
        const insuranceDeduction = parseFloat($('#insurance_deduction').val()) || 0;
        const otherDeduction = parseFloat($('#other_deduction').val()) || 0;
        
        total -= (taxDeduction + insuranceDeduction + otherDeduction);
        
        // Update salary amount field
        $('#salary_amount').val(total.toFixed(2));
    }
    
    // Bind calculation to input changes
    $('#base_salary, #overtime_pay, #bonus_pay, #performance_bonus, #housing_allowance, #transport_allowance, #tax_deduction, #insurance_deduction, #other_deduction').on('input', calculateTotalSalary);
    
    // Form validation
    $('#salaryConfirmationForm').on('submit', function(e) {
        const employeeId = $('#employee_id').val();
        const monthYear = $('#month_year').val();
        const salaryAmount = $('#salary_amount').val();
        const currency = $('#currency').val();
        const paymentMethod = $('#payment_method').val();
        
        if (!employeeId || !monthYear || !salaryAmount || !currency || !paymentMethod) {
            e.preventDefault();
            alert('Please fill in all required fields.');
            return false;
        }
        
        if (parseFloat(salaryAmount) <= 0) {
            e.preventDefault();
            alert('Salary amount must be greater than 0.');
            return false;
        }
    });
    
    // Initialize calculation on page load
    calculateTotalSalary();
});
</script>
@endpush
































