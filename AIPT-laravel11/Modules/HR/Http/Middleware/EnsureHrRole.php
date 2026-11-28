<?php

namespace Modules\HR\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\HR\Support\HrRole;
use Symfony\Component\HttpFoundation\Response;

/**
 * Outer gate for /hr routes: hr.role:<min_role>.
 *
 * Requires an active HR employee (not missing, soft-deleted, or terminated)
 * whose role is at least the given minimum. Record ownership and department
 * scope stay in the controllers.
 *
 * Users with an admin role (HrRole::ADMIN_ROLES) are treated as HR team on
 * this request only, and that role is never written back.
 */
class EnsureHrRole
{
    public function handle(Request $request, Closure $next, string $minimum = HrRole::EMPLOYEE): Response
    {
        if (! in_array($minimum, HrRole::ALL, true)) {
            abort(500, 'Unknown HR role gate.');
        }

        $user = Auth::user();
        $employee = $user?->hrEmployee;

        if (! $this->isActive($employee)) {
            abort(403, 'You do not have an active HR employee record. Please contact HR.');
        }

        if (HrRole::isAdminUser($user)) {
            $employee->setRawAttributes(array_merge($employee->getAttributes(), ['hr_role' => HrRole::HR_TEAM]), true);
            $employee->actsAsAdmin = true;
        }

        if (! HrRole::isAtLeast($employee->hr_role, $minimum)) {
            abort(403, 'Access denied.');
        }

        return $next($request);
    }

    private function isActive($employee): bool
    {
        if (! $employee || $employee->trashed() || $employee->termination_date) {
            return false;
        }

        return ($employee->getAttributes()['employment_status'] ?? null) !== 'terminated';
    }
}
