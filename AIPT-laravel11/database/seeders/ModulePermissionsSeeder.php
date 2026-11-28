<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

class ModulePermissionsSeeder extends Seeder
{
    /**
     * Run the database seeder.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        echo "\n=== Creating Module Permissions ===\n\n";

        // Define all module permissions
        $modulePermissions = [
            'HR Module' => $this->getHRPermissions(),
            'Patent Module' => $this->getPatentPermissions(),
            'Trademark Module' => $this->getTrademarkPermissions(),
            'Litigation Module' => $this->getLitigationPermissions(),
            'Accounting Module' => $this->getAccountingPermissions(),
            'Fee Management Module' => $this->getFeeManagementPermissions(),
            'Secretary Module' => $this->getSecretaryPermissions(),
            'TeamWatch Module' => $this->getTeamWatchPermissions(),
            'Translation Module' => $this->getTranslationPermissions(),
            'Client Portal Module' => $this->getClientPortalPermissions(),
            'Tasks Module' => $this->getTasksPermissions(),
        ];

        $totalCreated = 0;
        $totalSkipped = 0;

        foreach ($modulePermissions as $moduleName => $permissions) {
            echo "📦 {$moduleName}:\n";
            
            foreach ($permissions as $permission) {
                try {
                    $existing = Permission::where('name', $permission['name'])->first();
                    
                    if (!$existing) {
                        Permission::create([
                            'name' => $permission['name'],
                            'guard_name' => 'web',
                        ]);
                        echo "   ✅ Created: {$permission['name']}\n";
                        $totalCreated++;
                    } else {
                        echo "   ⏭️  Exists: {$permission['name']}\n";
                        $totalSkipped++;
                    }
                } catch (\Exception $e) {
                    echo "   ❌ Error creating {$permission['name']}: {$e->getMessage()}\n";
                }
            }
            echo "\n";
        }

        echo "=== Summary ===\n";
        echo "✅ Created: {$totalCreated} permissions\n";
        echo "⏭️  Skipped: {$totalSkipped} permissions (already exist)\n";
        echo "📊 Total: " . ($totalCreated + $totalSkipped) . " permissions\n\n";

        // Optionally assign all permissions to Super Admin role
        $this->assignPermissionsToRoles();
    }

    /**
     * HR Module Permissions
     */
    private function getHRPermissions(): array
    {
        return [
            // Dashboard
            ['name' => 'hr.dashboard.view', 'description' => 'View HR dashboard'],
            ['name' => 'hr.dashboard.hr-team', 'description' => 'Access HR team dashboard'],
            ['name' => 'hr.dashboard.manager', 'description' => 'Access manager dashboard'],
            ['name' => 'hr.dashboard.employee', 'description' => 'Access employee dashboard'],
            
            // Employees
            ['name' => 'hr.employees.view', 'description' => 'View employees list'],
            ['name' => 'hr.employees.create', 'description' => 'Create new employee'],
            ['name' => 'hr.employees.edit', 'description' => 'Edit employee'],
            ['name' => 'hr.employees.delete', 'description' => 'Delete employee'],
            ['name' => 'hr.employees.show', 'description' => 'View employee details'],
            ['name' => 'hr.employees.profile', 'description' => 'View employee profile'],
            ['name' => 'hr.employees.documents', 'description' => 'View employee documents'],
            ['name' => 'hr.employees.performance', 'description' => 'View employee performance'],
            ['name' => 'hr.employees.attendance', 'description' => 'View employee attendance'],
            ['name' => 'hr.employees.leaves', 'description' => 'View employee leaves'],
            ['name' => 'hr.employees.training', 'description' => 'View employee training'],
            
            // Departments
            ['name' => 'hr.departments.view', 'description' => 'View departments list'],
            ['name' => 'hr.departments.create', 'description' => 'Create department'],
            ['name' => 'hr.departments.edit', 'description' => 'Edit department'],
            ['name' => 'hr.departments.delete', 'description' => 'Delete department'],
            ['name' => 'hr.departments.show', 'description' => 'View department details'],
            ['name' => 'hr.departments.employees', 'description' => 'View department employees'],
            ['name' => 'hr.departments.structure', 'description' => 'View department structure'],
            ['name' => 'hr.departments.budget', 'description' => 'View department budget'],
            
            // Positions
            ['name' => 'hr.positions.view', 'description' => 'View positions list'],
            ['name' => 'hr.positions.create', 'description' => 'Create position'],
            ['name' => 'hr.positions.edit', 'description' => 'Edit position'],
            ['name' => 'hr.positions.delete', 'description' => 'Delete position'],
            ['name' => 'hr.positions.show', 'description' => 'View position details'],
            
            // Branches
            ['name' => 'hr.branches.view', 'description' => 'View branches list'],
            ['name' => 'hr.branches.create', 'description' => 'Create branch'],
            ['name' => 'hr.branches.edit', 'description' => 'Edit branch'],
            ['name' => 'hr.branches.delete', 'description' => 'Delete branch'],
            ['name' => 'hr.branches.show', 'description' => 'View branch details'],
            ['name' => 'hr.branches.toggle-status', 'description' => 'Toggle branch status'],
            ['name' => 'hr.branches.set-head-office', 'description' => 'Set branch as head office'],
            
            // Leaves
            ['name' => 'hr.leaves.view', 'description' => 'View leaves list'],
            ['name' => 'hr.leaves.create', 'description' => 'Create leave request'],
            ['name' => 'hr.leaves.edit', 'description' => 'Edit leave request'],
            ['name' => 'hr.leaves.delete', 'description' => 'Delete leave request'],
            ['name' => 'hr.leaves.show', 'description' => 'View leave details'],
            ['name' => 'hr.leaves.approve', 'description' => 'Approve leave request'],
            ['name' => 'hr.leaves.reject', 'description' => 'Reject leave request'],
            ['name' => 'hr.leaves.cancel', 'description' => 'Cancel leave request'],
            ['name' => 'hr.leaves.calendar', 'description' => 'View leave calendar'],
            ['name' => 'hr.leaves.balance', 'description' => 'View leave balance'],
            ['name' => 'hr.leaves.export', 'description' => 'Export leaves data'],
            
            // Attendance
            ['name' => 'hr.attendances.view', 'description' => 'View attendance records'],
            ['name' => 'hr.attendances.create', 'description' => 'Create attendance record'],
            ['name' => 'hr.attendances.edit', 'description' => 'Edit attendance record'],
            ['name' => 'hr.attendances.delete', 'description' => 'Delete attendance record'],
            ['name' => 'hr.attendances.show', 'description' => 'View attendance details'],
            ['name' => 'hr.attendances.timesheet', 'description' => 'View timesheet'],
            ['name' => 'hr.attendances.report', 'description' => 'View attendance report'],
            
            // Performance
            ['name' => 'hr.performances.view', 'description' => 'View performance reviews'],
            ['name' => 'hr.performances.create', 'description' => 'Create performance review'],
            ['name' => 'hr.performances.edit', 'description' => 'Edit performance review'],
            ['name' => 'hr.performances.delete', 'description' => 'Delete performance review'],
            ['name' => 'hr.performances.show', 'description' => 'View performance details'],
            ['name' => 'hr.performances.submit', 'description' => 'Submit performance review'],
            ['name' => 'hr.performances.approve', 'description' => 'Approve performance review'],
            
            // Training
            ['name' => 'hr.trainings.view', 'description' => 'View trainings list'],
            ['name' => 'hr.trainings.create', 'description' => 'Create training'],
            ['name' => 'hr.trainings.edit', 'description' => 'Edit training'],
            ['name' => 'hr.trainings.delete', 'description' => 'Delete training'],
            ['name' => 'hr.trainings.show', 'description' => 'View training details'],
            ['name' => 'hr.trainings.enroll', 'description' => 'Enroll in training'],
            
            // Recruitment
            ['name' => 'hr.recruitments.view', 'description' => 'View recruitments list'],
            ['name' => 'hr.recruitments.create', 'description' => 'Create recruitment'],
            ['name' => 'hr.recruitments.edit', 'description' => 'Edit recruitment'],
            ['name' => 'hr.recruitments.delete', 'description' => 'Delete recruitment'],
            ['name' => 'hr.recruitments.show', 'description' => 'View recruitment details'],
            
            // Onboarding
            ['name' => 'hr.onboardings.view', 'description' => 'View onboardings list'],
            ['name' => 'hr.onboardings.create', 'description' => 'Create onboarding'],
            ['name' => 'hr.onboardings.edit', 'description' => 'Edit onboarding'],
            ['name' => 'hr.onboardings.delete', 'description' => 'Delete onboarding'],
            ['name' => 'hr.onboardings.show', 'description' => 'View onboarding details'],
            
            // Excuses
            ['name' => 'hr.excuses.view', 'description' => 'View excuses list'],
            ['name' => 'hr.excuses.create', 'description' => 'Create excuse'],
            ['name' => 'hr.excuses.edit', 'description' => 'Edit excuse'],
            ['name' => 'hr.excuses.delete', 'description' => 'Delete excuse'],
            ['name' => 'hr.excuses.show', 'description' => 'View excuse details'],
            ['name' => 'hr.excuses.approve', 'description' => 'Approve excuse'],
            ['name' => 'hr.excuses.reject', 'description' => 'Reject excuse'],
            ['name' => 'hr.excuses.monthly-limit', 'description' => 'View monthly limit'],
            
            // Salary Confirmations
            ['name' => 'hr.salary-confirmations.view', 'description' => 'View salary confirmations'],
            ['name' => 'hr.salary-confirmations.create', 'description' => 'Create salary confirmation'],
            ['name' => 'hr.salary-confirmations.edit', 'description' => 'Edit salary confirmation'],
            ['name' => 'hr.salary-confirmations.delete', 'description' => 'Delete salary confirmation'],
            ['name' => 'hr.salary-confirmations.show', 'description' => 'View salary confirmation'],
            ['name' => 'hr.salary-confirmations.confirm', 'description' => 'Confirm salary'],
            ['name' => 'hr.salary-confirmations.dispute', 'description' => 'Dispute salary'],
            ['name' => 'hr.salary-confirmations.monthly', 'description' => 'View monthly confirmations'],
            ['name' => 'hr.salary-confirmations.generate-monthly', 'description' => 'Generate monthly confirmations'],
            
            // Compensations
            ['name' => 'hr.compensations.view', 'description' => 'View compensations list'],
            ['name' => 'hr.compensations.create', 'description' => 'Create compensation'],
            ['name' => 'hr.compensations.edit', 'description' => 'Edit compensation'],
            ['name' => 'hr.compensations.delete', 'description' => 'Delete compensation'],
            ['name' => 'hr.compensations.show', 'description' => 'View compensation details'],
            
            // Documents
            ['name' => 'hr.documents.view', 'description' => 'View documents list'],
            ['name' => 'hr.documents.create', 'description' => 'Create document'],
            ['name' => 'hr.documents.edit', 'description' => 'Edit document'],
            ['name' => 'hr.documents.delete', 'description' => 'Delete document'],
            ['name' => 'hr.documents.show', 'description' => 'View document details'],
            ['name' => 'hr.documents.download', 'description' => 'Download document'],
            ['name' => 'hr.documents.preview', 'description' => 'Preview document'],
            
            // Payroll
            ['name' => 'hr.payrolls.view', 'description' => 'View payrolls list'],
            ['name' => 'hr.payrolls.create', 'description' => 'Create payroll'],
            ['name' => 'hr.payrolls.edit', 'description' => 'Edit payroll'],
            ['name' => 'hr.payrolls.delete', 'description' => 'Delete payroll'],
            ['name' => 'hr.payrolls.show', 'description' => 'View payroll details'],
            ['name' => 'hr.payrolls.process', 'description' => 'Process payroll'],
            ['name' => 'hr.payrolls.approve', 'description' => 'Approve payroll'],
            
            // Benefits
            ['name' => 'hr.benefits.view', 'description' => 'View benefits list'],
            ['name' => 'hr.benefits.create', 'description' => 'Create benefit'],
            ['name' => 'hr.benefits.edit', 'description' => 'Edit benefit'],
            ['name' => 'hr.benefits.delete', 'description' => 'Delete benefit'],
            ['name' => 'hr.benefits.show', 'description' => 'View benefit details'],
            
            // Work Schedules
            ['name' => 'hr.work-schedules.view', 'description' => 'View work schedules'],
            ['name' => 'hr.work-schedules.create', 'description' => 'Create work schedule'],
            ['name' => 'hr.work-schedules.edit', 'description' => 'Edit work schedule'],
            ['name' => 'hr.work-schedules.delete', 'description' => 'Delete work schedule'],
            ['name' => 'hr.work-schedules.show', 'description' => 'View work schedule'],
            
            // Contracts
            ['name' => 'hr.contracts.view', 'description' => 'View contracts list'],
            ['name' => 'hr.contracts.create', 'description' => 'Create contract'],
            ['name' => 'hr.contracts.edit', 'description' => 'Edit contract'],
            ['name' => 'hr.contracts.delete', 'description' => 'Delete contract'],
            ['name' => 'hr.contracts.show', 'description' => 'View contract details'],
            ['name' => 'hr.contracts.approve', 'description' => 'Approve contract'],
            ['name' => 'hr.contracts.reject', 'description' => 'Reject contract'],
            ['name' => 'hr.contracts.renew', 'description' => 'Renew contract'],
            ['name' => 'hr.contracts.terminate', 'description' => 'Terminate contract'],
            ['name' => 'hr.contracts.download', 'description' => 'Download contract'],
            
            // Reports
            ['name' => 'hr.reports.view', 'description' => 'View HR reports'],
            ['name' => 'hr.reports.employees', 'description' => 'Employee reports'],
            ['name' => 'hr.reports.attendance', 'description' => 'Attendance reports'],
            ['name' => 'hr.reports.leaves', 'description' => 'Leave reports'],
            ['name' => 'hr.reports.performance', 'description' => 'Performance reports'],
            ['name' => 'hr.reports.payroll', 'description' => 'Payroll reports'],
            ['name' => 'hr.reports.training', 'description' => 'Training reports'],
            ['name' => 'hr.reports.recruitment', 'description' => 'Recruitment reports'],
            ['name' => 'hr.reports.export', 'description' => 'Export reports'],
        ];
    }

    /**
     * Patent Module Permissions
     */
    private function getPatentPermissions(): array
    {
        return [
            // Dashboard
            ['name' => 'patent.dashboard.view', 'description' => 'View patent dashboard'],
            
            // Applications
            ['name' => 'patent.applications.view', 'description' => 'View patent applications'],
            ['name' => 'patent.applications.create', 'description' => 'Create patent application'],
            ['name' => 'patent.applications.edit', 'description' => 'Edit patent application'],
            ['name' => 'patent.applications.delete', 'description' => 'Delete patent application'],
            ['name' => 'patent.applications.show', 'description' => 'View patent application'],
            ['name' => 'patent.applications.search', 'description' => 'Search patent applications'],
            
            // Annual Fees
            ['name' => 'patent.annual-fees.view', 'description' => 'View annual fees'],
            ['name' => 'patent.annual-fees.create', 'description' => 'Create annual fee'],
            ['name' => 'patent.annual-fees.edit', 'description' => 'Edit annual fee'],
            ['name' => 'patent.annual-fees.delete', 'description' => 'Delete annual fee'],
            ['name' => 'patent.annual-fees.process', 'description' => 'Process annual fee'],
            ['name' => 'patent.annual-fees.deadlines', 'description' => 'View deadlines'],
            
            // Clients
            ['name' => 'patent.clients.view', 'description' => 'View patent clients'],
            ['name' => 'patent.clients.create', 'description' => 'Create patent client'],
            ['name' => 'patent.clients.edit', 'description' => 'Edit patent client'],
            ['name' => 'patent.clients.delete', 'description' => 'Delete patent client'],
            
            // Associates
            ['name' => 'patent.associates.view', 'description' => 'View patent associates'],
            ['name' => 'patent.associates.create', 'description' => 'Create patent associate'],
            ['name' => 'patent.associates.edit', 'description' => 'Edit patent associate'],
            ['name' => 'patent.associates.delete', 'description' => 'Delete patent associate'],
            
            // Transactions
            ['name' => 'patent.transactions.view', 'description' => 'View patent transactions'],
            ['name' => 'patent.transactions.create', 'description' => 'Create patent transaction'],
            ['name' => 'patent.transactions.edit', 'description' => 'Edit patent transaction'],
            ['name' => 'patent.transactions.approve', 'description' => 'Approve patent transaction'],
            ['name' => 'patent.transactions.delete', 'description' => 'Delete patent transaction'],
        ];
    }

    /**
     * Trademark Module Permissions
     */
    private function getTrademarkPermissions(): array
    {
        return [
            // Dashboard
            ['name' => 'trademark.dashboard.view', 'description' => 'View trademark dashboard'],
            
            // Tickets
            ['name' => 'trademark.tickets.view', 'description' => 'View trademark tickets'],
            ['name' => 'trademark.tickets.create', 'description' => 'Create trademark ticket'],
            ['name' => 'trademark.tickets.edit', 'description' => 'Edit trademark ticket'],
            ['name' => 'trademark.tickets.delete', 'description' => 'Delete trademark ticket'],
            ['name' => 'trademark.tickets.show', 'description' => 'View trademark ticket'],
            ['name' => 'trademark.tickets.search', 'description' => 'Search trademark tickets'],
            
            // Clients
            ['name' => 'trademark.clients.view', 'description' => 'View trademark clients'],
            ['name' => 'trademark.clients.create', 'description' => 'Create trademark client'],
            ['name' => 'trademark.clients.edit', 'description' => 'Edit trademark client'],
            ['name' => 'trademark.clients.delete', 'description' => 'Delete trademark client'],
            
            // Associates
            ['name' => 'trademark.associates.view', 'description' => 'View trademark associates'],
            ['name' => 'trademark.associates.create', 'description' => 'Create trademark associate'],
            ['name' => 'trademark.associates.edit', 'description' => 'Edit trademark associate'],
            ['name' => 'trademark.associates.delete', 'description' => 'Delete trademark associate'],
        ];
    }

    /**
     * Litigation Module Permissions
     */
    private function getLitigationPermissions(): array
    {
        return [
            // Dashboard
            ['name' => 'litigation.dashboard.view', 'description' => 'View litigation dashboard'],
            
            // Cases
            ['name' => 'litigation.cases.view', 'description' => 'View litigation cases'],
            ['name' => 'litigation.cases.create', 'description' => 'Create litigation case'],
            ['name' => 'litigation.cases.edit', 'description' => 'Edit litigation case'],
            ['name' => 'litigation.cases.delete', 'description' => 'Delete litigation case'],
            ['name' => 'litigation.cases.show', 'description' => 'View litigation case'],
            
            // Procedures
            ['name' => 'litigation.procedures.view', 'description' => 'View procedures'],
            ['name' => 'litigation.procedures.create', 'description' => 'Create procedure'],
            ['name' => 'litigation.procedures.edit', 'description' => 'Edit procedure'],
            ['name' => 'litigation.procedures.delete', 'description' => 'Delete procedure'],
            ['name' => 'litigation.procedures.mark-done', 'description' => 'Mark procedure as done'],
            
            // Documents
            ['name' => 'litigation.documents.view', 'description' => 'View litigation documents'],
            ['name' => 'litigation.documents.upload', 'description' => 'Upload litigation document'],
            ['name' => 'litigation.documents.download', 'description' => 'Download litigation document'],

            // Opponent Trademarks
            ['name' => 'litigation-opponent-trademarks-list', 'description' => 'List opponent trademarks'],
            ['name' => 'litigation-opponent-trademarks-view', 'description' => 'View opponent trademark'],
            ['name' => 'litigation-opponent-trademarks-create', 'description' => 'Create opponent trademark'],
            ['name' => 'litigation-opponent-trademarks-edit', 'description' => 'Edit opponent trademark'],
            ['name' => 'litigation-opponent-trademarks-delete', 'description' => 'Delete opponent trademark'],
        ];
    }

    /**
     * Accounting Module Permissions
     */
    private function getAccountingPermissions(): array
    {
        return [
            // Dashboard
            ['name' => 'accounting.dashboard.view', 'description' => 'View accounting dashboard'],
            
            // Invoices
            ['name' => 'accounting.invoices.view', 'description' => 'View invoices list'],
            ['name' => 'accounting.invoices.create', 'description' => 'Create invoice'],
            ['name' => 'accounting.invoices.edit', 'description' => 'Edit invoice'],
            ['name' => 'accounting.invoices.delete', 'description' => 'Delete invoice'],
            ['name' => 'accounting.invoices.show', 'description' => 'View invoice details'],
            ['name' => 'accounting.invoices.approve', 'description' => 'Approve invoice'],
            ['name' => 'accounting.invoices.send', 'description' => 'Send invoice'],
            ['name' => 'accounting.invoices.download', 'description' => 'Download invoice PDF'],
            
            // Payments
            ['name' => 'accounting.payments.view', 'description' => 'View payments'],
            ['name' => 'accounting.payments.create', 'description' => 'Create payment'],
            ['name' => 'accounting.payments.edit', 'description' => 'Edit payment'],
            ['name' => 'accounting.payments.delete', 'description' => 'Delete payment'],
            
            // Clients
            ['name' => 'accounting.clients.view', 'description' => 'View accounting clients'],
            ['name' => 'accounting.clients.create', 'description' => 'Create accounting client'],
            ['name' => 'accounting.clients.edit', 'description' => 'Edit accounting client'],
            ['name' => 'accounting.clients.credits', 'description' => 'View client credits'],
            
            // Statements
            ['name' => 'accounting.statements.view', 'description' => 'View statements'],
            ['name' => 'accounting.statements.create', 'description' => 'Create statement'],
            ['name' => 'accounting.statements.download', 'description' => 'Download statement'],
            
            // Reports
            ['name' => 'accounting.reports.view', 'description' => 'View accounting reports'],
            ['name' => 'accounting.reports.revenue', 'description' => 'Revenue reports'],
            ['name' => 'accounting.reports.expenses', 'description' => 'Expense reports'],
            ['name' => 'accounting.reports.profit-loss', 'description' => 'Profit & Loss reports'],

            // Module pages (settings, users, audit inside accounting UI)
            ['name' => 'accounting.module.settings.view', 'description' => 'View accounting module settings'],
            ['name' => 'accounting.module.users.manage', 'description' => 'Manage users in accounting module'],
            ['name' => 'accounting.module.audit.view', 'description' => 'View accounting module audit log'],
            ['name' => 'accounting.analytics.dashboard.view', 'description' => 'View accounting analytics dashboard'],

            // GL / financial report screens
            ['name' => 'accounting.financial-reports.view', 'description' => 'View financial & GL reports'],

            // Chart of accounts / sections / config
            ['name' => 'accounting.sections.view', 'description' => 'View sections'],
            ['name' => 'accounting.sections.create', 'description' => 'Create sections'],
            ['name' => 'accounting.sections.edit', 'description' => 'Edit sections'],
            ['name' => 'accounting.sections.delete', 'description' => 'Delete sections'],

            ['name' => 'accounting.issuer-branches.view', 'description' => 'View issuer branches'],
            ['name' => 'accounting.issuer-branches.create', 'description' => 'Create issuer branches'],
            ['name' => 'accounting.issuer-branches.edit', 'description' => 'Edit issuer branches'],
            ['name' => 'accounting.issuer-branches.delete', 'description' => 'Delete issuer branches'],

            ['name' => 'accounting.journal-entries.view', 'description' => 'View journal entries'],
            ['name' => 'accounting.journal-entries.create', 'description' => 'Create journal entries'],

            ['name' => 'accounting.services.view', 'description' => 'View services'],
            ['name' => 'accounting.services.create', 'description' => 'Create services'],
            ['name' => 'accounting.services.edit', 'description' => 'Edit services'],
            ['name' => 'accounting.services.delete', 'description' => 'Delete services'],

            ['name' => 'accounting.official-fees.view', 'description' => 'View official fees'],
            ['name' => 'accounting.official-fees.create', 'description' => 'Create official fees'],
            ['name' => 'accounting.official-fees.edit', 'description' => 'Edit official fees'],
            ['name' => 'accounting.official-fees.delete', 'description' => 'Delete official fees'],

            ['name' => 'accounting.service-fees.view', 'description' => 'View attorney / service fees'],
            ['name' => 'accounting.service-fees.create', 'description' => 'Create attorney / service fees'],
            ['name' => 'accounting.service-fees.edit', 'description' => 'Edit attorney / service fees'],
            ['name' => 'accounting.service-fees.delete', 'description' => 'Delete attorney / service fees'],

            ['name' => 'accounting.invoice-items.view', 'description' => 'View invoice line items'],
            ['name' => 'accounting.invoice-items.create', 'description' => 'Create invoice line items'],
            ['name' => 'accounting.invoice-items.edit', 'description' => 'Edit invoice line items'],
            ['name' => 'accounting.invoice-items.delete', 'description' => 'Delete invoice line items'],

            ['name' => 'accounting.invoice-adders.view', 'description' => 'View invoice adders'],
            ['name' => 'accounting.invoice-adders.create', 'description' => 'Create invoice adders'],
            ['name' => 'accounting.invoice-adders.edit', 'description' => 'Edit invoice adders'],
            ['name' => 'accounting.invoice-adders.delete', 'description' => 'Delete invoice adders'],

            ['name' => 'accounting.invoices.restore', 'description' => 'Restore deleted invoices'],
            ['name' => 'accounting.invoices.status.manage', 'description' => 'Change invoice status / issue / pay / cancel'],

            ['name' => 'accounting.payments.restore', 'description' => 'Restore deleted payments'],
            ['name' => 'accounting.payments.export', 'description' => 'Export payments'],

            ['name' => 'accounting.attachments.view', 'description' => 'View attachments'],
            ['name' => 'accounting.attachments.manage', 'description' => 'Upload or delete attachments'],

            ['name' => 'accounting.statements.edit', 'description' => 'Edit statements'],
            ['name' => 'accounting.statements.delete', 'description' => 'Delete statements'],
            ['name' => 'accounting.statements.export', 'description' => 'Export statements'],

            ['name' => 'accounting.statement-lines.view', 'description' => 'View statement lines'],
            ['name' => 'accounting.statement-lines.create', 'description' => 'Create statement lines'],
            ['name' => 'accounting.statement-lines.edit', 'description' => 'Edit statement lines'],
            ['name' => 'accounting.statement-lines.delete', 'description' => 'Delete statement lines'],

            ['name' => 'accounting.banks.view', 'description' => 'View banks'],
            ['name' => 'accounting.banks.create', 'description' => 'Create banks'],
            ['name' => 'accounting.banks.edit', 'description' => 'Edit banks'],
            ['name' => 'accounting.banks.delete', 'description' => 'Delete banks'],

            ['name' => 'accounting.clients.delete', 'description' => 'Delete accounting clients'],
            ['name' => 'accounting.clients.restore', 'description' => 'Restore accounting clients'],
            ['name' => 'accounting.clients.import', 'description' => 'Import clients'],

            // Associate AP
            ['name' => 'accounting.associate-bills.view', 'description' => 'View associate bills'],
            ['name' => 'accounting.associate-bills.create', 'description' => 'Create associate bills'],
            ['name' => 'accounting.associate-bills.edit', 'description' => 'Edit associate bills'],
            ['name' => 'accounting.associate-bills.delete', 'description' => 'Delete associate bills'],

            ['name' => 'accounting.associate-payments.view', 'description' => 'View associate payments'],
            ['name' => 'accounting.associate-payments.create', 'description' => 'Create associate payments'],

            // Manager (team / approvals) — routes under accounting/manager/*
            ['name' => 'accounting.manager.dashboard.view', 'description' => 'View accounting manager dashboard'],
            ['name' => 'accounting.manager.employees.view', 'description' => 'View team employees list, profile, performance'],
            ['name' => 'accounting.manager.employees.create', 'description' => 'Create employees under manager'],
            ['name' => 'accounting.manager.employees.edit', 'description' => 'Edit employees under manager'],
            ['name' => 'accounting.manager.employees.assign', 'description' => 'Assign or unassign employees to manager'],
            ['name' => 'accounting.manager.approvals.view', 'description' => 'View approval queue'],
            ['name' => 'accounting.manager.approvals.process', 'description' => 'Approve or reject transactions in queue'],

            // Permission console — routes under accounting/permissions/*
            ['name' => 'accounting.permissions.console.view', 'description' => 'View accounting permission dashboard'],
            ['name' => 'accounting.permissions.roles.manage', 'description' => 'Manage accounting roles and role permissions'],
            ['name' => 'accounting.permissions.users.manage', 'description' => 'Manage accounting users and user roles'],
            ['name' => 'accounting.permissions.analytics.view', 'description' => 'View permission analytics'],
            ['name' => 'accounting.permissions.audit.view', 'description' => 'View permission audit log'],
            ['name' => 'accounting.permissions.employee-directory.view', 'description' => 'View employee directory (Spatie roles UI)'],
            ['name' => 'accounting.permissions.employee-directory.create', 'description' => 'Create users from employee directory'],
            ['name' => 'accounting.permissions.employees.roles-update', 'description' => 'Update user roles from employee directory'],
            ['name' => 'accounting.permissions.access-requests.manage', 'description' => 'Approve or reject access requests'],
        ];
    }

    /**
     * Fee Management Module Permissions
     */
    private function getFeeManagementPermissions(): array
    {
        return [
            // Dashboard
            ['name' => 'feemanagement.dashboard.view', 'description' => 'View fee management dashboard'],
            
            // Official Fees
            ['name' => 'feemanagement.official-fees.view', 'description' => 'View official fees'],
            ['name' => 'feemanagement.official-fees.create', 'description' => 'Create official fee'],
            ['name' => 'feemanagement.official-fees.edit', 'description' => 'Edit official fee'],
            ['name' => 'feemanagement.official-fees.delete', 'description' => 'Delete official fee'],
            ['name' => 'feemanagement.official-fees.import', 'description' => 'Import official fees'],
            ['name' => 'feemanagement.official-fees.export', 'description' => 'Export official fees'],
            
            // Attorney Fees
            ['name' => 'feemanagement.attorney-fees.view', 'description' => 'View attorney fees'],
            ['name' => 'feemanagement.attorney-fees.create', 'description' => 'Create attorney fee'],
            ['name' => 'feemanagement.attorney-fees.edit', 'description' => 'Edit attorney fee'],
            ['name' => 'feemanagement.attorney-fees.delete', 'description' => 'Delete attorney fee'],
            ['name' => 'feemanagement.attorney-fees.import', 'description' => 'Import attorney fees'],
            ['name' => 'feemanagement.attorney-fees.export', 'description' => 'Export attorney fees'],
            
            // Reports
            ['name' => 'feemanagement.reports.view', 'description' => 'View fee reports'],
            ['name' => 'feemanagement.reports.country', 'description' => 'Country fee reports'],
            ['name' => 'feemanagement.reports.service', 'description' => 'Service fee reports'],
        ];
    }

    /**
     * Secretary Module Permissions
     */
    private function getSecretaryPermissions(): array
    {
        return [
            // Dashboard
            ['name' => 'secretary.dashboard.view', 'description' => 'View secretary dashboard'],
            
            // Correspondence
            ['name' => 'secretary.correspondence.view', 'description' => 'View correspondence'],
            ['name' => 'secretary.correspondence.create', 'description' => 'Create correspondence'],
            ['name' => 'secretary.correspondence.edit', 'description' => 'Edit correspondence'],
            ['name' => 'secretary.correspondence.delete', 'description' => 'Delete correspondence'],
            
            // Meetings
            ['name' => 'secretary.meetings.view', 'description' => 'View meetings'],
            ['name' => 'secretary.meetings.create', 'description' => 'Create meeting'],
            ['name' => 'secretary.meetings.edit', 'description' => 'Edit meeting'],
            ['name' => 'secretary.meetings.cancel', 'description' => 'Cancel meeting'],
            
            // Statistics
            ['name' => 'secretary.statistics.view', 'description' => 'View secretary statistics'],
        ];
    }

    /**
     * TeamWatch Module Permissions
     */
    private function getTeamWatchPermissions(): array
    {
        return [
            ['name' => 'teamwatch.dashboard.view', 'description' => 'View team watch dashboard'],
            ['name' => 'teamwatch.teams.view', 'description' => 'View teams'],
            ['name' => 'teamwatch.teams.manage', 'description' => 'Manage teams'],
            ['name' => 'teamwatch.performance.view', 'description' => 'View team performance'],
        ];
    }

    /**
     * Translation Module Permissions
     */
    private function getTranslationPermissions(): array
    {
        return [
            ['name' => 'translation.requests.view', 'description' => 'View translation requests'],
            ['name' => 'translation.requests.create', 'description' => 'Create translation request'],
            ['name' => 'translation.requests.assign', 'description' => 'Assign translation request'],
            ['name' => 'translation.requests.complete', 'description' => 'Complete translation request'],
        ];
    }

    /**
     * Tasks Module Permissions (AIPT task management at /tasks)
     */
    private function getTasksPermissions(): array
    {
        $names = [
            'tasks-access',
            'tasks-workspace-create',
            'tasks-workspace-edit',
            'tasks-workspace-delete',
            'tasks-task-create',
            'tasks-task-edit',
            'tasks-task-delete',
            'tasks-task-assign',
            'tasks-comment-create',
            'tasks-attachment-upload',
            'tasks-time-log',
            'tasks-sync-spawn',
            'tasks-sync-link',
            'tasks-chat-use',
            'tasks-notifications-manage',
            'tasks-dashboard-view',
            'tasks-task-template-manage',
        ];

        return array_map(
            fn (string $name) => ['name' => $name, 'description' => 'Tasks module: ' . $name],
            $names
        );
    }

    /**
     * Client Portal Module Permissions
     */
    private function getClientPortalPermissions(): array
    {
        return [
            // Admin Dashboard
            ['name' => 'client-portal-admin-dashboard', 'description' => 'Access Client Portal Admin Dashboard'],
            
            // Client Management (CRUD)
            ['name' => 'client-portal-clients-list', 'description' => 'View Portal Clients List'],
            ['name' => 'client-portal-clients-view', 'description' => 'View Portal Client Details'],
            ['name' => 'client-portal-clients-create', 'description' => 'Create Portal Clients'],
            ['name' => 'client-portal-clients-edit', 'description' => 'Edit Portal Clients'],
            ['name' => 'client-portal-clients-delete', 'description' => 'Delete Portal Clients'],
            
            // Department Access Control
            ['name' => 'client-portal-access-grant', 'description' => 'Grant Department Access to Clients'],
            ['name' => 'client-portal-access-revoke', 'description' => 'Revoke Department Access from Clients'],
            ['name' => 'client-portal-access-manage', 'description' => 'Manage Client Department Access'],
            
            // Client Notes Management
            ['name' => 'client-portal-notes-view', 'description' => 'View Client Notes'],
            ['name' => 'client-portal-notes-resolve', 'description' => 'Resolve Client Notes'],
            ['name' => 'client-portal-notes-response', 'description' => 'Respond to Client Notes'],
            ['name' => 'client-portal-notes-delete', 'description' => 'Delete Client Notes'],
            
            // Activity Logs
            ['name' => 'client-portal-activity-logs-view', 'description' => 'View Client Activity Logs'],
            ['name' => 'client-portal-activity-logs-export', 'description' => 'Export Activity Logs'],
            
            // Notifications
            ['name' => 'client-portal-notifications-send', 'description' => 'Send Notifications to Clients'],
            ['name' => 'client-portal-notifications-manage', 'description' => 'Manage Client Notifications'],
            
            // WhatsApp Configuration
            ['name' => 'client-portal-whatsapp-configure', 'description' => 'Configure WhatsApp Settings for Clients'],
            
            // Reports & Analytics
            ['name' => 'client-portal-reports-view', 'description' => 'View Client Portal Reports'],
            ['name' => 'client-portal-analytics-view', 'description' => 'View Portal Analytics'],
        ];
    }

    /**
     * Assign permissions to roles
     */
    private function assignPermissionsToRoles(): void
    {
        echo "\n=== Assigning Permissions to Roles ===\n\n";

        // Create or get roles
        $roles = [
            'Super Admin' => ['guard_name' => 'web'],
            'HR Team' => ['guard_name' => 'web'],
            'Manager' => ['guard_name' => 'web'],
            'Employee' => ['guard_name' => 'web'],
            'Accountant' => ['guard_name' => 'web'],
            'Secretary' => ['guard_name' => 'web'],
        ];

        foreach ($roles as $roleName => $attributes) {
            $role = Role::firstOrCreate(['name' => $roleName], $attributes);
            echo "✅ Role: {$roleName}\n";
        }

        // Assign permissions to Super Admin (all permissions)
        $superAdmin = Role::where('name', 'Super Admin')->first();
        if ($superAdmin) {
            $allPermissions = Permission::all();
            $superAdmin->syncPermissions($allPermissions);
            echo "\n✅ Super Admin: Assigned all {$allPermissions->count()} permissions\n";
        }

        // Assign HR permissions to HR Team role
        $hrTeam = Role::where('name', 'HR Team')->first();
        if ($hrTeam) {
            $hrPermissions = Permission::where('name', 'like', 'hr.%')->get();
            $hrTeam->syncPermissions($hrPermissions);
            echo "✅ HR Team: Assigned {$hrPermissions->count()} HR permissions\n";
        }

        // Assign limited HR permissions to Employee role
        $employee = Role::where('name', 'Employee')->first();
        if ($employee) {
            $employeePermissions = Permission::whereIn('name', [
                'hr.dashboard.employee',
                'hr.employee.profile',
                'hr.leaves.create',
                'hr.leaves.view',
                'hr.excuses.create',
                'hr.excuses.view',
                'hr.trainings.view',
                'hr.trainings.enroll',
            ])->get();
            $employee->syncPermissions($employeePermissions);
            echo "✅ Employee: Assigned {$employeePermissions->count()} employee permissions\n";
        }

        // Assign accounting permissions to Accountant role (exclude manager tools & permission console)
        $accountant = Role::where('name', 'Accountant')->first();
        if ($accountant) {
            $accPermissions = Permission::where('name', 'like', 'accounting.%')
                ->where('name', 'not like', 'accounting.manager.%')
                ->where('name', 'not like', 'accounting.permissions.%')
                ->get();
            $accountant->syncPermissions($accPermissions);
            echo "✅ Accountant: Assigned {$accPermissions->count()} accounting permissions\n";
        }

        // Assign secretary permissions to Secretary role
        $secretary = Role::where('name', 'Secretary')->first();
        if ($secretary) {
            $secPermissions = Permission::where('name', 'like', 'secretary.%')->get();
            $secretary->syncPermissions($secPermissions);
            echo "✅ Secretary: Assigned {$secPermissions->count()} secretary permissions\n";
        }

        echo "\n=== Role Assignments Complete ===\n";
    }
}

