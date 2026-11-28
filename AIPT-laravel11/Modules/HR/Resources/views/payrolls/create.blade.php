@extends("hr::layouts.app")

@section('title', 'Add Payroll Record')

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-plus me-2"></i>
                        Add Payroll Record
                    </h1>
                    <p class="text-muted mb-0">Create a new payroll record for an employee</p>
                </div>
                <div>
                    <a href="{{ route('hr.payrolls.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Back to List
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Form -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{ route('hr.payrolls.store') }}" method="POST">
                        @csrf
                        
                        <!-- Basic Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-info-circle me-2"></i>Basic Information
                                </h5>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="employee_id" class="form-label">Employee *</label>
                                    <select class="form-control @error('employee_id') is-invalid @enderror" 
                                            id="employee_id" name="employee_id" required>
                                        <option value="">Select Employee</option>
                                        @foreach($employees as $employee)
                                            <option value="{{ $employee->id }}" {{ old('employee_id') == $employee->id ? 'selected' : '' }}>
                                                {{ $employee->first_name }} {{ $employee->last_name }} ({{ $employee->employee_id }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('employee_id')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="month_year" class="form-label">Payroll Period *</label>
                                    <select class="form-control @error('month_year') is-invalid @enderror" 
                                            id="month_year" name="month_year" required>
                                        <option value="">Select Period</option>
                                        @foreach($payrollPeriods as $key => $period)
                                            <option value="{{ $key }}" {{ old('month_year') == $key ? 'selected' : '' }}>
                                                {{ $period }}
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
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="pay_date" class="form-label">Pay Date *</label>
                                    <input type="date" 
                                           class="form-control @error('pay_date') is-invalid @enderror" 
                                           id="pay_date" name="pay_date" value="{{ old('pay_date') }}" required>
                                    @error('pay_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="currency" class="form-label">Currency *</label>
                                    <select class="form-control @error('currency') is-invalid @enderror" 
                                            id="currency" name="currency" required>
                                        <option value="">Select Currency</option>
                                        <option value="USD" {{ old('currency') == 'USD' ? 'selected' : '' }}>USD</option>
                                        <option value="EUR" {{ old('currency') == 'EUR' ? 'selected' : '' }}>EUR</option>
                                        <option value="GBP" {{ old('currency') == 'GBP' ? 'selected' : '' }}>GBP</option>
                                        <option value="EGP" {{ old('currency') == 'EGP' ? 'selected' : '' }}>EGP</option>
                                    </select>
                                    @error('currency')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Salary Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-money-bill-wave me-2"></i>Salary Information
                                </h5>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="basic_salary" class="form-label">Basic Salary *</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('basic_salary') is-invalid @enderror" 
                                           id="basic_salary" name="basic_salary" value="{{ old('basic_salary') }}" required>
                                    @error('basic_salary')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="net_salary" class="form-label">Net Salary *</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('net_salary') is-invalid @enderror" 
                                           id="net_salary" name="net_salary" value="{{ old('net_salary') }}" required>
                                    @error('net_salary')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Allowances and Bonuses -->
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="allowances" class="form-label">Allowances</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('allowances') is-invalid @enderror" 
                                           id="allowances" name="allowances" value="{{ old('allowances', 0) }}">
                                    @error('allowances')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="overtime_pay" class="form-label">Overtime Pay</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('overtime_pay') is-invalid @enderror" 
                                           id="overtime_pay" name="overtime_pay" value="{{ old('overtime_pay', 0) }}">
                                    @error('overtime_pay')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="bonus" class="form-label">Bonus</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('bonus') is-invalid @enderror" 
                                           id="bonus" name="bonus" value="{{ old('bonus', 0) }}">
                                    @error('bonus')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="commission" class="form-label">Commission</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('commission') is-invalid @enderror" 
                                           id="commission" name="commission" value="{{ old('commission', 0) }}">
                                    @error('commission')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Deductions -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-minus-circle me-2"></i>Deductions
                                </h5>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="deductions" class="form-label">Total Deductions</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('deductions') is-invalid @enderror" 
                                           id="deductions" name="deductions" value="{{ old('deductions', 0) }}">
                                    @error('deductions')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="tax_amount" class="form-label">Tax Amount</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('tax_amount') is-invalid @enderror" 
                                           id="tax_amount" name="tax_amount" value="{{ old('tax_amount', 0) }}">
                                    @error('tax_amount')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="insurance_deduction" class="form-label">Insurance Deduction</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('insurance_deduction') is-invalid @enderror" 
                                           id="insurance_deduction" name="insurance_deduction" value="{{ old('insurance_deduction', 0) }}">
                                    @error('insurance_deduction')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="loan_deduction" class="form-label">Loan Deduction</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('loan_deduction') is-invalid @enderror" 
                                           id="loan_deduction" name="loan_deduction" value="{{ old('loan_deduction', 0) }}">
                                    @error('loan_deduction')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="other_deductions" class="form-label">Other Deductions</label>
                                    <input type="number" step="0.01" min="0" 
                                           class="form-control @error('other_deductions') is-invalid @enderror" 
                                           id="other_deductions" name="other_deductions" value="{{ old('other_deductions', 0) }}">
                                    @error('other_deductions')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Work Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-clock me-2"></i>Work Information
                                </h5>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="working_days" class="form-label">Working Days *</label>
                                    <input type="number" min="1" max="31" 
                                           class="form-control @error('working_days') is-invalid @enderror" 
                                           id="working_days" name="working_days" value="{{ old('working_days', 22) }}" required>
                                    @error('working_days')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="overtime_hours" class="form-label">Overtime Hours</label>
                                    <input type="number" step="0.5" min="0" 
                                           class="form-control @error('overtime_hours') is-invalid @enderror" 
                                           id="overtime_hours" name="overtime_hours" value="{{ old('overtime_hours', 0) }}">
                                    @error('overtime_hours')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="leave_days" class="form-label">Leave Days</label>
                                    <input type="number" min="0" 
                                           class="form-control @error('leave_days') is-invalid @enderror" 
                                           id="leave_days" name="leave_days" value="{{ old('leave_days', 0) }}">
                                    @error('leave_days')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label for="late_days" class="form-label">Late Days</label>
                                    <input type="number" min="0" 
                                           class="form-control @error('late_days') is-invalid @enderror" 
                                           id="late_days" name="late_days" value="{{ old('late_days', 0) }}">
                                    @error('late_days')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Payment Information -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-credit-card me-2"></i>Payment Information
                                </h5>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="payment_method" class="form-label">Payment Method *</label>
                                    <select class="form-control @error('payment_method') is-invalid @enderror" 
                                            id="payment_method" name="payment_method" required>
                                        <option value="">Select Method</option>
                                        <option value="bank_transfer" {{ old('payment_method') == 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                                        <option value="cash" {{ old('payment_method') == 'cash' ? 'selected' : '' }}>Cash</option>
                                        <option value="check" {{ old('payment_method') == 'check' ? 'selected' : '' }}>Check</option>
                                        <option value="digital_wallet" {{ old('payment_method') == 'digital_wallet' ? 'selected' : '' }}>Digital Wallet</option>
                                    </select>
                                    @error('payment_method')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="bank_account" class="form-label">Bank Account</label>
                                    <input type="text" 
                                           class="form-control @error('bank_account') is-invalid @enderror" 
                                           id="bank_account" name="bank_account" value="{{ old('bank_account') }}">
                                    @error('bank_account')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Status and Notes -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="status" class="form-label">Status *</label>
                                    <select class="form-control @error('status') is-invalid @enderror" 
                                            id="status" name="status" required>
                                        <option value="">Select Status</option>
                                        @foreach($statuses as $status)
                                            <option value="{{ $status }}" {{ old('status') == $status ? 'selected' : '' }}>
                                                {{ ucfirst($status) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('status')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="notes" class="form-label">Notes</label>
                                    <textarea class="form-control @error('notes') is-invalid @enderror" 
                                              id="notes" name="notes" rows="3">{{ old('notes') }}</textarea>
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
                                    <a href="{{ route('hr.payrolls.index') }}" class="btn btn-outline-secondary">
                                        <i class="fas fa-times me-2"></i>Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-save me-2"></i>Create Payroll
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

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-calculate net salary when basic salary or deductions change
        function calculateNetSalary() {
            const basicSalary = parseFloat(document.getElementById('basic_salary').value) || 0;
            const allowances = parseFloat(document.getElementById('allowances').value) || 0;
            const overtimePay = parseFloat(document.getElementById('overtime_pay').value) || 0;
            const bonus = parseFloat(document.getElementById('bonus').value) || 0;
            const commission = parseFloat(document.getElementById('commission').value) || 0;
            const deductions = parseFloat(document.getElementById('deductions').value) || 0;
            
            const grossSalary = basicSalary + allowances + overtimePay + bonus + commission;
            const netSalary = grossSalary - deductions;
            
            document.getElementById('net_salary').value = netSalary.toFixed(2);
        }

        // Add event listeners
        const calculationFields = ['basic_salary', 'allowances', 'overtime_pay', 'bonus', 'commission', 'deductions'];
        calculationFields.forEach(fieldId => {
            document.getElementById(fieldId).addEventListener('input', calculateNetSalary);
        });

        // Set default pay date to today
        if (!document.getElementById('pay_date').value) {
            document.getElementById('pay_date').value = new Date().toISOString().split('T')[0];
        }
    });
</script>
@endpush
@endsection