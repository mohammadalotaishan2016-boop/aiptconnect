<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use App\Models\User;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Modules\Accounting\Services\AuditLogService;

class AccountingManagerController extends Controller
{
    /**
     * Spatie permission middleware (see AccountingSpatiePermissionsSeeder).
     */
    public function __construct()
    {
        $this->middleware('permission:accounting.manager.dashboard.view', ['only' => ['dashboard']]);
        $this->middleware(
            'permission:accounting.manager.employees.view',
            ['only' => ['employees', 'showEmployee', 'employeePerformance']]
        );
        $this->middleware('permission:accounting.manager.employees.create', ['only' => ['createEmployee', 'storeEmployee']]);
        $this->middleware('permission:accounting.manager.employees.edit', ['only' => ['editEmployee', 'updateEmployee']]);
        $this->middleware('permission:accounting.manager.employees.assign', ['only' => ['assignEmployee', 'unassignEmployee']]);
        $this->middleware('permission:accounting.manager.approvals.view', ['only' => ['approvalQueue']]);
        $this->middleware('permission:accounting.manager.approvals.process', ['only' => ['approveTransaction']]);
    }

    /**
     * Display the manager dashboard
     */
    public function dashboard(): View
    {
        $manager = auth()->user();
        
        // Get employees under this manager
        $employees = User::where('manger_id', $manager->id)
            ->whereHas('roles', function($query) {
                $query->whereIn('name', ['Accounting Employee', 'Accounting Assistant']);
            })
            ->with(['roles', 'auditLogs'])
            ->get();

        // Get recent activities
        $recentActivities = AuditLogService::getRecentActivities($manager->id, 10);

        // Get statistics
        $stats = [
            'total_employees' => $employees->count(),
            'active_employees' => $employees->where('status', 'active')->count(),
            'pending_approvals' => $this->getPendingApprovalsCount($manager->id),
            'total_transactions' => $this->getTotalTransactionsCount($manager->id),
        ];

        return view('accounting::manager.dashboard', compact('employees', 'recentActivities', 'stats'));
    }

    /**
     * Display employee management page
     */
    public function employees(): View
    {
        $manager = auth()->user();
        
        $employees = User::where('manger_id', $manager->id)
            ->whereHas('roles', function($query) {
                $query->whereIn('name', ['Accounting Employee', 'Accounting Assistant']);
            })
            ->with(['roles', 'auditLogs'])
            ->paginate(15);

        $availableRoles = Role::whereIn('name', ['Accounting Employee', 'Accounting Assistant'])->get();

        // Get unassigned employees (not assigned to any manager)
        $unassignedEmployees = User::whereNull('manger_id')
            ->whereDoesntHave('roles', function($query) {
                $query->whereIn('name', ['Accounting Manager']);
            })
            ->get();

        return view('accounting::manager.employees', compact('employees', 'availableRoles', 'unassignedEmployees'));
    }

    /**
     * Show employee details
     */
    public function showEmployee(User $employee): View
    {
        $this->checkManagerAccess($employee);
        
        $employee->load(['roles', 'auditLogs' => function($query) {
            $query->latest()->take(20);
        }]);

        // Get employee's recent work
        $recentWork = $this->getEmployeeRecentWork($employee->id);

        return view('accounting::manager.employee.show', compact('employee', 'recentWork'));
    }

    /**
     * Show form to add new employee
     */
    public function createEmployee(): View
    {
        $roles = Role::whereIn('name', ['Accounting Employee', 'Accounting Assistant'])->get();
        $departments = \App\Models\Department::all();
        
        return view('accounting::manager.employee.create', compact('roles', 'departments'));
    }

    /**
     * Store new employee
     */
    public function storeEmployee(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'username' => 'required|string|unique:users,username',
            'password' => 'required|string|min:8|confirmed',
            'role_id' => 'required|exists:roles,id',
            'department_id' => 'nullable|exists:departments,id',
            'status' => 'required|in:active,inactive',
        ]);

        $manager = auth()->user();
        
        DB::beginTransaction();
        try {
            $employee = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'username' => $validated['username'],
                'password' => Hash::make($validated['password']),
                'manger_id' => $manager->id,
                'department_id' => $validated['department_id'],
                'status' => $validated['status'],
            ]);

            // Assign role
            $role = Role::find($validated['role_id']);
            $employee->assignRole($role);

            // Log the action
            AuditLogService::logCreate('employee', $employee->id, $manager->id, "Created employee: {$employee->name}");

            DB::commit();

            return redirect()->route('accounting.manager.employees')
                ->with('success', 'Employee created successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to create employee: ' . $e->getMessage()]);
        }
    }

    /**
     * Show form to edit employee
     */
    public function editEmployee(User $employee): View
    {
        $this->checkManagerAccess($employee);
        
        $roles = Role::whereIn('name', ['Accounting Employee', 'Accounting Assistant'])->get();
        $departments = \App\Models\Department::all();
        
        return view('accounting::manager.employee.edit', compact('employee', 'roles', 'departments'));
    }

    /**
     * Update employee
     */
    public function updateEmployee(Request $request, User $employee): RedirectResponse
    {
        $this->checkManagerAccess($employee);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $employee->id,
            'username' => 'required|string|unique:users,username,' . $employee->id,
            'role_id' => 'required|exists:roles,id',
            'department_id' => 'nullable|exists:departments,id',
            'status' => 'required|in:active,inactive',
        ]);

        $manager = auth()->user();
        
        DB::beginTransaction();
        try {
            $employee->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'username' => $validated['username'],
                'department_id' => $validated['department_id'],
                'status' => $validated['status'],
            ]);

            // Update role
            $role = Role::find($validated['role_id']);
            $employee->syncRoles([$role]);

            // Log the action
            AuditLogService::logUpdate('employee', $employee->id, $manager->id, "Updated employee: {$employee->name}");

            DB::commit();

            return redirect()->route('accounting.manager.employees')
                ->with('success', 'Employee updated successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to update employee: ' . $e->getMessage()]);
        }
    }

    /**
     * Assign employee to manager
     */
    public function assignEmployee(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => 'required|exists:users,id',
            'role_id' => 'required|exists:roles,id',
        ]);

        $manager = auth()->user();
        
        $employee = User::find($validated['employee_id']);
        $role = Role::find($validated['role_id']);

        // Check if employee is already assigned to another manager
        if ($employee->manger_id && $employee->manger_id !== $manager->id) {
            return back()->withErrors(['error' => 'Employee is already assigned to another manager']);
        }

        DB::beginTransaction();
        try {
            $employee->update(['manger_id' => $manager->id]);
            $employee->syncRoles([$role]);

            // Log the action
            AuditLogService::logCreate('employee_assignment', $employee->id, $manager->id, "Assigned employee: {$employee->name}");

            DB::commit();

            return back()->with('success', 'Employee assigned successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to assign employee: ' . $e->getMessage()]);
        }
    }

    /**
     * Unassign employee from manager
     */
    public function unassignEmployee(User $employee): RedirectResponse
    {
        $this->checkManagerAccess($employee);
        
        $manager = auth()->user();
        
        DB::beginTransaction();
        try {
            $employee->update(['manger_id' => null]);
            $employee->syncRoles([]);

            // Log the action
            AuditLogService::logDelete('employee_assignment', $employee->id, $manager->id, "Unassigned employee: {$employee->name}");

            DB::commit();

            return back()->with('success', 'Employee unassigned successfully!');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withErrors(['error' => 'Failed to unassign employee: ' . $e->getMessage()]);
        }
    }

    /**
     * Show employee performance report
     */
    public function employeePerformance(User $employee): View
    {
        $this->checkManagerAccess($employee);
        
        $performance = $this->getEmployeePerformance($employee->id);
        
        return view('accounting::manager.employee.performance', compact('employee', 'performance'));
    }

    /**
     * Show approval queue
     */
    public function approvalQueue(): View
    {
        $manager = auth()->user();
        
        $pendingApprovals = $this->getPendingApprovals($manager->id);
        
        return view('accounting::manager.approval-queue', compact('pendingApprovals'));
    }

    /**
     * Approve transaction
     */
    public function approveTransaction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'transaction_id' => 'required',
            'transaction_type' => 'required|in:invoice,payment,statement',
            'approval_notes' => 'nullable|string',
        ]);

        $manager = auth()->user();
        
        // Handle approval logic based on transaction type
        $result = $this->processApproval($validated['transaction_type'], $validated['transaction_id'], $manager->id, $validated['approval_notes'] ?? '');
        
        if ($result['success']) {
            return back()->with('success', $result['message']);
        } else {
            return back()->withErrors(['error' => $result['message']]);
        }
    }

    /**
     * Check if manager has access to employee
     */
    private function checkManagerAccess(User $employee): void
    {
        $manager = auth()->user();
        
        if ($employee->manger_id !== $manager->id) {
            abort(403, 'You do not have access to this employee.');
        }
    }

    /**
     * Get pending approvals count
     */
    private function getPendingApprovalsCount(int $managerId): int
    {
        // This would be implemented based on your approval system
        return 0; // Placeholder
    }

    /**
     * Get total transactions count
     */
    private function getTotalTransactionsCount(int $managerId): int
    {
        // This would be implemented based on your transaction system
        return 0; // Placeholder
    }

    /**
     * Get employee recent work
     */
    private function getEmployeeRecentWork(int $employeeId): array
    {
        // This would be implemented based on your audit system
        return []; // Placeholder
    }

    /**
     * Get employee performance data
     */
    private function getEmployeePerformance(int $employeeId): array
    {
        // For demonstration purposes, return sample performance data
        // In a real implementation, this would query actual performance metrics
        
        return [
            'total_transactions' => rand(50, 200),
            'total_amount' => number_format(rand(50000, 500000), 2),
            'accuracy_rate' => rand(85, 99),
            'recent_activity' => [
                [
                    'date' => now()->subDays(1)->format('M d, Y'),
                    'type' => 'invoice',
                    'description' => 'Invoice for Client A',
                    'amount' => '$2,500.00',
                    'status' => 'completed'
                ],
                [
                    'date' => now()->subDays(2)->format('M d, Y'),
                    'type' => 'payment',
                    'description' => 'Payment received from Client B',
                    'amount' => '$1,800.00',
                    'status' => 'completed'
                ],
                [
                    'date' => now()->subDays(3)->format('M d, Y'),
                    'type' => 'statement',
                    'description' => 'Monthly statement for Client C',
                    'amount' => '$5,200.00',
                    'status' => 'completed'
                ],
                [
                    'date' => now()->subDays(4)->format('M d, Y'),
                    'type' => 'invoice',
                    'description' => 'Invoice for Client D',
                    'amount' => '$3,100.00',
                    'status' => 'pending'
                ],
                [
                    'date' => now()->subDays(5)->format('M d, Y'),
                    'type' => 'payment',
                    'description' => 'Payment received from Client E',
                    'amount' => '$4,200.00',
                    'status' => 'completed'
                ]
            ]
        ];
    }

    /**
     * Get pending approvals
     */
    private function getPendingApprovals(int $managerId): array
    {
        // For demonstration purposes, return sample data
        // In a real implementation, this would query actual pending transactions
        $employees = User::where('manger_id', $managerId)->get();
        
        $pendingApprovals = collect();
        
        // Sample invoice approvals
        foreach ($employees->take(3) as $employee) {
            $pendingApprovals->push((object) [
                'id' => rand(1000, 9999),
                'type' => 'invoice',
                'reference' => 'INV-' . date('Y') . '-' . rand(1000, 9999),
                'description' => 'Invoice for client services',
                'amount' => rand(1000, 50000),
                'currency' => 'USD',
                'status' => 'pending',
                'created_at' => now()->subDays(rand(1, 7)),
                'employee' => (object) [
                    'name' => $employee->name,
                    'position' => 'Accountant',
                    'avatar' => $employee->img_path,
                ]
            ]);
        }
        
        // Sample payment approvals
        foreach ($employees->take(2) as $employee) {
            $pendingApprovals->push((object) [
                'id' => rand(1000, 9999),
                'type' => 'payment',
                'reference' => 'PAY-' . date('Y') . '-' . rand(1000, 9999),
                'description' => 'Payment received from client',
                'amount' => rand(500, 15000),
                'currency' => 'USD',
                'status' => 'pending',
                'created_at' => now()->subDays(rand(1, 5)),
                'employee' => (object) [
                    'name' => $employee->name,
                    'position' => 'Accountant',
                    'avatar' => $employee->img_path,
                ]
            ]);
        }
        
        // Sample statement approvals
        foreach ($employees->take(1) as $employee) {
            $pendingApprovals->push((object) [
                'id' => rand(1000, 9999),
                'type' => 'statement',
                'reference' => 'STMT-' . date('Y') . '-' . rand(1000, 9999),
                'description' => 'Monthly financial statement',
                'amount' => rand(5000, 25000),
                'currency' => 'USD',
                'status' => 'pending',
                'created_at' => now()->subDays(rand(1, 3)),
                'employee' => (object) [
                    'name' => $employee->name,
                    'position' => 'Senior Accountant',
                    'avatar' => $employee->img_path,
                ]
            ]);
        }
        
        return $pendingApprovals->toArray();
    }

    /**
     * Process approval
     */
    private function processApproval(string $type, int $id, int $managerId, string $notes): array
    {
        try {
            // For demonstration purposes, we'll simulate approval processing
            // In a real implementation, this would update the actual transaction status
            
            $action = request('action', 'approve');
            
            if ($action === 'approve') {
                // Simulate approval processing
                \Log::info("Transaction approved", [
                    'type' => $type,
                    'id' => $id,
                    'manager_id' => $managerId,
                    'notes' => $notes
                ]);
                
                return [
                    'success' => true,
                    'message' => ucfirst($type) . ' approved successfully!'
                ];
            } else {
                // Simulate rejection processing
                $rejectionReason = request('rejection_reason', 'No reason provided');
                
                \Log::info("Transaction rejected", [
                    'type' => $type,
                    'id' => $id,
                    'manager_id' => $managerId,
                    'reason' => $rejectionReason
                ]);
                
                return [
                    'success' => true,
                    'message' => ucfirst($type) . ' rejected successfully!'
                ];
            }
            
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to process approval: ' . $e->getMessage()
            ];
        }
    }
} 