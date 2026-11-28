<?php

use Illuminate\Support\Facades\Route;
use Modules\HR\Http\Controllers\HRController;
use Modules\HR\Http\Controllers\EmployeeController;
use Modules\HR\Http\Controllers\DepartmentController;
use Modules\HR\Http\Controllers\PositionController;
use Modules\HR\Http\Controllers\LeaveController;
use Modules\HR\Http\Controllers\AttendanceController;
use Modules\HR\Http\Controllers\PerformanceController;
use Modules\HR\Http\Controllers\TrainingController;
use Modules\HR\Http\Controllers\RecruitmentController;
use Modules\HR\Http\Controllers\OnboardingController;
use Modules\HR\Http\Controllers\ExcuseController;
use Modules\HR\Http\Controllers\SalaryConfirmationController;
use Modules\HR\Http\Controllers\CompensationController;
use Modules\HR\Http\Controllers\DocumentController;
use Modules\HR\Http\Controllers\PayrollController;
use Modules\HR\Http\Controllers\BenefitController;
use Modules\HR\Http\Controllers\WorkScheduleController;
use Modules\HR\Http\Controllers\ReportController;
use Modules\HR\Http\Controllers\ContractController;
use Modules\HR\Http\Controllers\BranchController;
use Modules\HR\Http\Controllers\LeaveBalanceController;
use Modules\HR\Http\Controllers\LeaveTypeController;
use Modules\HR\Http\Controllers\OfficialHolidayController;
use App\Http\Controllers\AuditLogController;

/*
|--------------------------------------------------------------------------
| HR Module Routes
|--------------------------------------------------------------------------
|
| Every route carries hr.role:<minimum>. Higher roles pass a lower gate.
| Ownership and department scope stay in the controllers.
|
|   employee   self-service (own records, and lists the controller already scopes)
|   manager    team operations a plain employee cannot open
|   director   organization-wide reads a manager cannot open
|   hr_team    administration
|
*/

Route::prefix('hr')->name('hr.')->middleware(['web', 'auth'])->group(function () {

    /*
    | Administration. HR team only.
    */
    Route::middleware('hr.role:hr_team')->group(function () {

        // Organization-wide figures. Directors reach the same view through /hr, which
        // calls directorDashboard(). This URL is HR team only.
        Route::get('/dashboard/hr-team', [HRController::class, 'hrTeamDashboard'])->name('dashboard.hr-team');

        Route::prefix('employees')->name('employees.')->group(function () {
            Route::get('/create', [EmployeeController::class, 'create'])->name('create');
            Route::post('/', [EmployeeController::class, 'store'])->name('store');
            Route::get('/import', [EmployeeController::class, 'import'])->name('import');
            Route::get('/import/template', [EmployeeController::class, 'downloadTemplate'])->name('import.template');
            Route::post('/import', [EmployeeController::class, 'importStore'])->name('importStore');
            Route::delete('/{employee}', [EmployeeController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('departments')->name('departments.')->group(function () {
            Route::get('/', [DepartmentController::class, 'index'])->name('index');
            Route::get('/create', [DepartmentController::class, 'create'])->name('create');
            Route::post('/', [DepartmentController::class, 'store'])->name('store');
            Route::get('/{department}', [DepartmentController::class, 'show'])->name('show');
            Route::get('/{department}/edit', [DepartmentController::class, 'edit'])->name('edit');
            Route::put('/{department}', [DepartmentController::class, 'update'])->name('update');
            Route::delete('/{department}', [DepartmentController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('positions')->name('positions.')->group(function () {
            Route::get('/create', [PositionController::class, 'create'])->name('create');
            Route::post('/', [PositionController::class, 'store'])->name('store');
            Route::get('/{position}/edit', [PositionController::class, 'edit'])->name('edit');
            Route::put('/{position}', [PositionController::class, 'update'])->name('update');
            Route::delete('/{position}', [PositionController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('branches')->name('branches.')->group(function () {
            Route::get('/create', [BranchController::class, 'create'])->name('create');
            Route::post('/', [BranchController::class, 'store'])->name('store');
            Route::get('/{branch}/edit', [BranchController::class, 'edit'])->name('edit');
            Route::put('/{branch}', [BranchController::class, 'update'])->name('update');
            Route::delete('/{branch}', [BranchController::class, 'destroy'])->name('destroy');
            Route::post('/{branch}/toggle-status', [BranchController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{branch}/set-head-office', [BranchController::class, 'setHeadOffice'])->name('set-head-office');
        });

        Route::prefix('leave-balances')->name('leave-balances.')->group(function () {
            Route::get('/create', [LeaveBalanceController::class, 'create'])->name('create');
            Route::post('/', [LeaveBalanceController::class, 'store'])->name('store');
            Route::get('/report', [LeaveBalanceController::class, 'report'])->name('report');
            Route::get('/export', [LeaveBalanceController::class, 'export'])->name('export');
            Route::get('/{leaveBalance}/edit', [LeaveBalanceController::class, 'edit'])->name('edit');
            Route::put('/{leaveBalance}', [LeaveBalanceController::class, 'update'])->name('update');
            Route::delete('/{leaveBalance}', [LeaveBalanceController::class, 'destroy'])->name('destroy');
            Route::post('/reset-for-new-year', [LeaveBalanceController::class, 'resetForNewYear'])->name('reset-for-new-year');
            Route::post('/bulk-add', [LeaveBalanceController::class, 'bulkAdd'])->name('bulk-add');
        });

        Route::prefix('leave-types')->name('leave-types.')->group(function () {
            Route::get('/{leaveType}/edit', [LeaveTypeController::class, 'edit'])->name('edit');
            Route::put('/{leaveType}', [LeaveTypeController::class, 'update'])->name('update');
        });

        Route::prefix('official-holidays')->name('official-holidays.')->group(function () {
            Route::post('/', [OfficialHolidayController::class, 'store'])->name('store');
            Route::get('/{officialHoliday}/edit', [OfficialHolidayController::class, 'edit'])->name('edit');
            Route::put('/{officialHoliday}', [OfficialHolidayController::class, 'update'])->name('update');
            Route::delete('/{officialHoliday}', [OfficialHolidayController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('attendances')->name('attendances.')->group(function () {
            Route::get('/report', [AttendanceController::class, 'report'])->name('report');
            Route::get('/import', [AttendanceController::class, 'importForm'])->name('import');
            Route::get('/import/template', [AttendanceController::class, 'downloadTemplate'])->name('import.template');
            Route::post('/import/process', [AttendanceController::class, 'processImport'])->name('import.process');
            Route::delete('/{attendance}', [AttendanceController::class, 'destroy'])->name('destroy');
        });

        Route::delete('performances/{performance}', [PerformanceController::class, 'destroy'])->name('performances.destroy');
        Route::delete('trainings/{training}', [TrainingController::class, 'destroy'])->name('trainings.destroy');
        Route::delete('recruitments/{recruitment}', [RecruitmentController::class, 'destroy'])->name('recruitments.destroy');
        Route::delete('onboardings/{onboarding}', [OnboardingController::class, 'destroy'])->name('onboardings.destroy');

        Route::prefix('salary-confirmations')->name('salary-confirmations.')->group(function () {
            Route::get('/create', [SalaryConfirmationController::class, 'create'])->name('create');
            Route::post('/', [SalaryConfirmationController::class, 'store'])->name('store');
            Route::post('/generate-monthly', [SalaryConfirmationController::class, 'generateMonthly'])->name('generate-monthly');
            Route::get('/{salaryConfirmation}/edit', [SalaryConfirmationController::class, 'edit'])->name('edit');
            Route::put('/{salaryConfirmation}', [SalaryConfirmationController::class, 'update'])->name('update');
            Route::delete('/{salaryConfirmation}', [SalaryConfirmationController::class, 'destroy'])->name('destroy');
            Route::post('/{salaryConfirmation}/mark-set', [SalaryConfirmationController::class, 'markSet'])->name('mark-set');
        });

        Route::delete('compensations/{compensation}', [CompensationController::class, 'destroy'])->name('compensations.destroy');

        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

        Route::prefix('payrolls')->name('payrolls.')->group(function () {
            Route::get('/create', [PayrollController::class, 'create'])->name('create');
            Route::post('/', [PayrollController::class, 'store'])->name('store');
            Route::get('/{payroll}/edit', [PayrollController::class, 'edit'])->name('edit');
            Route::put('/{payroll}', [PayrollController::class, 'update'])->name('update');
            Route::delete('/{payroll}', [PayrollController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('benefits')->name('benefits.')->group(function () {
            Route::get('/create', [BenefitController::class, 'create'])->name('create');
            Route::post('/', [BenefitController::class, 'store'])->name('store');
            Route::get('/{benefit}/edit', [BenefitController::class, 'edit'])->name('edit');
            Route::put('/{benefit}', [BenefitController::class, 'update'])->name('update');
            Route::delete('/{benefit}', [BenefitController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('work-schedules')->name('work-schedules.')->group(function () {
            Route::get('/create', [WorkScheduleController::class, 'create'])->name('create');
            Route::post('/', [WorkScheduleController::class, 'store'])->name('store');
            Route::get('/{workSchedule}/edit', [WorkScheduleController::class, 'edit'])->name('edit');
            Route::put('/{workSchedule}', [WorkScheduleController::class, 'update'])->name('update');
            Route::delete('/{workSchedule}', [WorkScheduleController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('contracts')->name('contracts.')->group(function () {
            Route::get('/create', [ContractController::class, 'create'])->name('create');
            Route::post('/', [ContractController::class, 'store'])->name('store');
            Route::get('/{contract}/edit', [ContractController::class, 'edit'])->name('edit');
            Route::put('/{contract}', [ContractController::class, 'update'])->name('update');
            Route::delete('/{contract}', [ContractController::class, 'destroy'])->name('destroy');
            Route::post('/{contract}/approve', [ContractController::class, 'approve'])->name('approve');
            Route::post('/{contract}/reject', [ContractController::class, 'reject'])->name('reject');
            Route::post('/{contract}/renew', [ContractController::class, 'renew'])->name('renew');
            Route::post('/{contract}/terminate', [ContractController::class, 'terminate'])->name('terminate');
        });

        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/employees', [ReportController::class, 'employees'])->name('employees');
            Route::get('/attendance', [ReportController::class, 'attendance'])->name('attendance');
            Route::get('/leaves', [ReportController::class, 'leaves'])->name('leaves');
            Route::get('/performance', [ReportController::class, 'performance'])->name('performance');
            Route::get('/payroll', [ReportController::class, 'payroll'])->name('payroll');
            Route::get('/training', [ReportController::class, 'training'])->name('training');
            Route::get('/recruitment', [ReportController::class, 'recruitment'])->name('recruitment');
            Route::get('/export/{type}', [ReportController::class, 'export'])->name('export');
        });

        Route::prefix('audit-logs')->name('audit-logs.')->group(function () {
            Route::get('/', [AuditLogController::class, 'index'])->name('index');
            Route::get('/dashboard', function () { return view('hr::audit-logs.dashboard'); })->name('dashboard');
            Route::get('/statistics', [AuditLogController::class, 'statistics'])->name('statistics');
            Route::get('/export', [AuditLogController::class, 'export'])->name('export');
            Route::get('/model/{modelType}/{modelId}', [AuditLogController::class, 'forModel'])->whereNumber('modelId')->name('model');
            Route::get('/user/{user}', [AuditLogController::class, 'forUser'])->name('user');
            // Numeric ids only, so /statistics, /export and /dashboard can never be taken for a log id.
            // There is no delete route: old logs are pruned with `php artisan audit:prune`.
            Route::get('/{auditLog}', [AuditLogController::class, 'show'])->whereNumber('auditLog')->name('show');
        });
    });

    /*
    | Organization. Director and HR team.
    */
    Route::middleware('hr.role:director')->group(function () {
        Route::get('employees/export', [EmployeeController::class, 'export'])->name('employees.export');
        Route::get('branches/{branch}', [BranchController::class, 'show'])->name('branches.show');
    });

    /*
    | Team. Manager and above. Directors pass this gate; controllers that
    | still require the exact manager role keep that check.
    */
    Route::middleware('hr.role:manager')->group(function () {

        Route::get('dashboard/manager', [HRController::class, 'managerDashboard'])->name('dashboard.manager');

        Route::get('employees', [EmployeeController::class, 'index'])->name('employees.index');

        Route::prefix('manager/employees')->name('manager.employees.')->group(function () {
            Route::get('/', [EmployeeController::class, 'teamIndex'])->name('index');
            Route::get('/{employee}', [EmployeeController::class, 'teamEmployeeShow'])->name('show');
            Route::get('/{employee}/performance', [EmployeeController::class, 'teamEmployeePerformance'])->name('performance');
            Route::get('/{employee}/attendance', [EmployeeController::class, 'teamEmployeeAttendance'])->name('attendance');
            Route::get('/{employee}/leaves', [EmployeeController::class, 'teamEmployeeLeaves'])->name('leaves');
        });

        Route::get('departments/{department}/budget', [DepartmentController::class, 'budget'])->name('departments.budget');

        Route::prefix('leaves')->name('leaves.')->group(function () {
            Route::post('/{leave}/approve', [LeaveController::class, 'approve'])->name('approve');
            Route::post('/{leave}/reject', [LeaveController::class, 'reject'])->name('reject');
        });

        Route::post('leave-balances/{leaveBalance}/update-used-days', [LeaveBalanceController::class, 'updateUsedDays'])->name('leave-balances.update-used-days');

        Route::prefix('attendances')->name('attendances.')->group(function () {
            Route::get('/create', [AttendanceController::class, 'create'])->name('create');
            Route::post('/', [AttendanceController::class, 'store'])->name('store');
            Route::get('/{attendance}/edit', [AttendanceController::class, 'edit'])->name('edit');
            Route::put('/{attendance}', [AttendanceController::class, 'update'])->name('update');
        });

        Route::prefix('performances')->name('performances.')->group(function () {
            Route::get('/create', [PerformanceController::class, 'create'])->name('create');
            Route::post('/', [PerformanceController::class, 'store'])->name('store');
            Route::get('/{performance}/edit', [PerformanceController::class, 'edit'])->name('edit');
            Route::put('/{performance}', [PerformanceController::class, 'update'])->name('update');
            Route::post('/{performance}/submit', [PerformanceController::class, 'submit'])->name('submit');
            Route::post('/{performance}/approve', [PerformanceController::class, 'approve'])->name('approve');
            Route::post('/{performance}/reject', [PerformanceController::class, 'reject'])->name('reject');
        });

        Route::prefix('trainings')->name('trainings.')->group(function () {
            Route::get('/create', [TrainingController::class, 'create'])->name('create');
            Route::post('/', [TrainingController::class, 'store'])->name('store');
            Route::get('/{training}/edit', [TrainingController::class, 'edit'])->name('edit');
            Route::put('/{training}', [TrainingController::class, 'update'])->name('update');
            Route::post('/{training}/enroll', [TrainingController::class, 'enroll'])->name('enroll');
        });

        Route::prefix('recruitments')->name('recruitments.')->group(function () {
            Route::get('/create', [RecruitmentController::class, 'create'])->name('create');
            Route::post('/', [RecruitmentController::class, 'store'])->name('store');
            Route::get('/{recruitment}/edit', [RecruitmentController::class, 'edit'])->name('edit');
            Route::put('/{recruitment}', [RecruitmentController::class, 'update'])->name('update');
        });

        Route::prefix('onboardings')->name('onboardings.')->group(function () {
            Route::get('/create', [OnboardingController::class, 'create'])->name('create');
            Route::post('/', [OnboardingController::class, 'store'])->name('store');
            Route::get('/{onboarding}/edit', [OnboardingController::class, 'edit'])->name('edit');
            Route::put('/{onboarding}', [OnboardingController::class, 'update'])->name('update');
        });

        Route::prefix('excuses')->name('excuses.')->group(function () {
            Route::post('/{excuse}/approve', [ExcuseController::class, 'approve'])->name('approve');
            Route::post('/{excuse}/reject', [ExcuseController::class, 'reject'])->name('reject');
        });

        Route::prefix('compensations')->name('compensations.')->group(function () {
            Route::get('/create', [CompensationController::class, 'create'])->name('create');
            Route::post('/', [CompensationController::class, 'store'])->name('store');
            Route::get('/{compensation}/edit', [CompensationController::class, 'edit'])->name('edit');
            Route::put('/{compensation}', [CompensationController::class, 'update'])->name('update');
        });

        Route::prefix('documents')->name('documents.')->group(function () {
            Route::get('/create', [DocumentController::class, 'create'])->name('create');
            Route::post('/', [DocumentController::class, 'store'])->name('store');
            Route::get('/{document}/edit', [DocumentController::class, 'edit'])->name('edit');
            Route::put('/{document}', [DocumentController::class, 'update'])->name('update');
        });

        Route::prefix('payrolls')->name('payrolls.')->group(function () {
            Route::post('/{payroll}/process', [PayrollController::class, 'process'])->name('process');
            Route::post('/{payroll}/approve', [PayrollController::class, 'approve'])->name('approve');
        });

        Route::get('contracts', [ContractController::class, 'index'])->name('contracts.index');

        Route::prefix('manager')->name('manager.')->group(function () {
            Route::get('/approvals', [LeaveController::class, 'pendingApprovals'])->name('approvals');
            Route::post('/approvals/{leave}/approve', [LeaveController::class, 'approve'])->name('approvals.approve');
            Route::post('/approvals/{leave}/reject', [LeaveController::class, 'reject'])->name('approvals.reject');
        });
    });

    /*
    | Self-service. Any active HR employee.
    */
    Route::middleware('hr.role:employee')->group(function () {

        Route::get('/', [HRController::class, 'index'])->name('dashboard');

        Route::get('/dashboard/employee', [HRController::class, 'employeeDashboard'])->name('dashboard.employee');

        Route::prefix('employee')->name('employee.')->group(function () {
            Route::get('/profile', [EmployeeController::class, 'myProfile'])->name('profile');
            Route::get('/documents', [EmployeeController::class, 'myDocuments'])->name('documents');
            Route::get('/performance', [EmployeeController::class, 'myPerformance'])->name('performance');
            Route::get('/attendance', [EmployeeController::class, 'myAttendance'])->name('attendance');
            Route::get('/leaves', [EmployeeController::class, 'myLeaves'])->name('leaves');
            Route::get('/training', [EmployeeController::class, 'myTraining'])->name('training');
            Route::get('/salary', [EmployeeController::class, 'mySalary'])->name('salary');
        });

        // Own record and the pages a colleague is already blocked from in the controller.
        Route::prefix('employees')->name('employees.')->group(function () {
            Route::get('/{employee}', [EmployeeController::class, 'show'])->name('show');
            Route::get('/{employee}/edit', [EmployeeController::class, 'edit'])->name('edit');
            Route::put('/{employee}', [EmployeeController::class, 'update'])->name('update');
            Route::get('/{employee}/profile', [EmployeeController::class, 'profile'])->name('profile');
            Route::get('/{employee}/documents', [EmployeeController::class, 'documents'])->name('documents');
            Route::get('/{employee}/performance', [EmployeeController::class, 'performance'])->name('performance');
            Route::get('/{employee}/attendance', [EmployeeController::class, 'attendance'])->name('attendance');
            Route::get('/{employee}/leaves', [EmployeeController::class, 'leaves'])->name('leaves');
            Route::get('/{employee}/training', [EmployeeController::class, 'training'])->name('training');
        });

        Route::prefix('departments')->name('departments.')->group(function () {
            Route::get('/{department}/employees', [DepartmentController::class, 'employees'])->name('employees');
            Route::get('/{department}/structure', [DepartmentController::class, 'structure'])->name('structure');
        });

        Route::prefix('positions')->name('positions.')->group(function () {
            Route::get('/', [PositionController::class, 'index'])->name('index');
            Route::get('/{position}', [PositionController::class, 'show'])->name('show');
        });

        Route::prefix('branches')->name('branches.')->group(function () {
            Route::get('/', [BranchController::class, 'index'])->name('index');
            Route::get('/api/branches', [BranchController::class, 'getBranches'])->name('api.branches');
        });

        Route::prefix('leaves')->name('leaves.')->group(function () {
            Route::get('/', [LeaveController::class, 'index'])->name('index');
            Route::get('/create', [LeaveController::class, 'create'])->name('create');
            Route::post('/', [LeaveController::class, 'store'])->name('store');
            Route::get('/calendar', [LeaveController::class, 'calendar'])->name('calendar');
            Route::get('/balance', [LeaveController::class, 'balance'])->name('balance');
            Route::get('/export', [LeaveController::class, 'export'])->name('export');
            Route::get('/{leave}', [LeaveController::class, 'show'])->name('show');
            Route::get('/{leave}/edit', [LeaveController::class, 'edit'])->name('edit');
            Route::put('/{leave}', [LeaveController::class, 'update'])->name('update');
            Route::delete('/{leave}', [LeaveController::class, 'destroy'])->name('destroy');
            Route::post('/{leave}/cancel', [LeaveController::class, 'cancel'])->name('cancel');
            Route::get('/{leave}/attachments/{index}', [LeaveController::class, 'attachment'])->whereNumber('index')->name('attachment');
        });

        Route::prefix('leave-balances')->name('leave-balances.')->group(function () {
            Route::get('/', [LeaveBalanceController::class, 'index'])->name('index');
            Route::get('/dashboard', [LeaveBalanceController::class, 'dashboard'])->name('dashboard');
            Route::get('/{leaveBalance}', [LeaveBalanceController::class, 'show'])->name('show');
        });

        Route::prefix('leave-types')->name('leave-types.')->group(function () {
            Route::get('/', [LeaveTypeController::class, 'index'])->name('index');
        });

        Route::prefix('official-holidays')->name('official-holidays.')->group(function () {
            Route::get('/', [OfficialHolidayController::class, 'index'])->name('index');
        });

        Route::prefix('vacation-requests')->name('vacation-requests.')->group(function () {
            Route::get('/{leave}', [LeaveController::class, 'show'])->name('show');
        });

        Route::prefix('attendances')->name('attendances.')->group(function () {
            Route::get('/', [AttendanceController::class, 'index'])->name('index');
            Route::get('/timesheet', [EmployeeController::class, 'myAttendance'])->name('timesheet');
            Route::get('/{attendance}', [AttendanceController::class, 'show'])->name('show');
        });

        Route::prefix('performances')->name('performances.')->group(function () {
            Route::get('/', [PerformanceController::class, 'index'])->name('index');
            Route::get('/{performance}', [PerformanceController::class, 'show'])->name('show');
        });

        Route::prefix('trainings')->name('trainings.')->group(function () {
            Route::get('/', [TrainingController::class, 'index'])->name('index');
            Route::get('/{training}', [TrainingController::class, 'show'])->name('show');
        });

        Route::prefix('recruitments')->name('recruitments.')->group(function () {
            Route::get('/', [RecruitmentController::class, 'index'])->name('index');
            Route::get('/{recruitment}', [RecruitmentController::class, 'show'])->name('show');
        });

        Route::prefix('onboardings')->name('onboardings.')->group(function () {
            Route::get('/', [OnboardingController::class, 'index'])->name('index');
            Route::get('/{onboarding}', [OnboardingController::class, 'show'])->name('show');
        });

        Route::prefix('excuses')->name('excuses.')->group(function () {
            Route::get('/', [ExcuseController::class, 'index'])->name('index');
            Route::get('/create', [ExcuseController::class, 'create'])->name('create');
            Route::post('/', [ExcuseController::class, 'store'])->name('store');
            Route::get('/monthly-limit', [ExcuseController::class, 'monthlyLimit'])->name('monthly-limit');
            Route::get('/{excuse}', [ExcuseController::class, 'show'])->name('show');
            Route::get('/{excuse}/edit', [ExcuseController::class, 'edit'])->name('edit');
            Route::put('/{excuse}', [ExcuseController::class, 'update'])->name('update');
            Route::delete('/{excuse}', [ExcuseController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('salary-confirmations')->name('salary-confirmations.')->group(function () {
            Route::get('/', [SalaryConfirmationController::class, 'index'])->name('index');
            Route::get('/monthly', [SalaryConfirmationController::class, 'monthly'])->name('monthly');
            Route::get('/{salaryConfirmation}', [SalaryConfirmationController::class, 'show'])->name('show');
            Route::post('/{salaryConfirmation}/confirm', [SalaryConfirmationController::class, 'confirm'])->name('confirm');
            Route::post('/{salaryConfirmation}/dispute', [SalaryConfirmationController::class, 'dispute'])->name('dispute');
        });

        Route::prefix('compensations')->name('compensations.')->group(function () {
            Route::get('/', [CompensationController::class, 'index'])->name('index');
            Route::get('/{compensation}', [CompensationController::class, 'show'])->name('show');
        });

        Route::prefix('documents')->name('documents.')->group(function () {
            Route::get('/', [DocumentController::class, 'index'])->name('index');
            Route::get('/templates', [DocumentController::class, 'templates'])->name('templates');
            Route::get('/{document}', [DocumentController::class, 'show'])->name('show');
            Route::get('/{document}/download', [DocumentController::class, 'download'])->name('download');
            Route::get('/{document}/preview', [DocumentController::class, 'preview'])->name('preview');
        });

        Route::prefix('payrolls')->name('payrolls.')->group(function () {
            Route::get('/', [PayrollController::class, 'index'])->name('index');
            Route::get('/{payroll}', [PayrollController::class, 'show'])->name('show');
        });

        Route::prefix('benefits')->name('benefits.')->group(function () {
            Route::get('/', [BenefitController::class, 'index'])->name('index');
            Route::get('/{benefit}', [BenefitController::class, 'show'])->name('show');
        });

        Route::prefix('work-schedules')->name('work-schedules.')->group(function () {
            Route::get('/', [WorkScheduleController::class, 'index'])->name('index');
            Route::get('/{workSchedule}', [WorkScheduleController::class, 'show'])->name('show');
        });

        Route::prefix('contracts')->name('contracts.')->group(function () {
            Route::get('/api/contracts', [ContractController::class, 'apiContracts'])->name('api.contracts');
            Route::get('/api/statistics', [ContractController::class, 'statistics'])->name('api.statistics');
            Route::get('/{contract}', [ContractController::class, 'show'])->name('show');
            Route::get('/{contract}/download', [ContractController::class, 'download'])->name('download');
        });
    });
});
