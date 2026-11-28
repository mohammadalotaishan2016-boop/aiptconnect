<?php

namespace Modules\Accounting\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountingPermissionMiddleware
{
    /**
     * Legacy slug (e.g. accounting-clients-create) → Spatie permission name.
     *
     * @var array<string, string>
     */
    private const LEGACY_TO_SPATIE = [
        'accounting-clients-create' => 'accounting.clients.create',
        'accounting-clients-edit' => 'accounting.clients.edit',
        'accounting-clients-delete' => 'accounting.clients.delete',
        'accounting-clients-restore' => 'accounting.clients.restore',
        'accounting-invoices-create' => 'accounting.invoices.create',
        'accounting-invoices-edit' => 'accounting.invoices.edit',
        'accounting-invoices-delete' => 'accounting.invoices.delete',
        'accounting-invoices-restore' => 'accounting.invoices.restore',
        'accounting-payments-create' => 'accounting.payments.create',
        'accounting-payments-edit' => 'accounting.payments.edit',
        'accounting-payments-delete' => 'accounting.payments.delete',
    ];

    /**
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  $permission  Spatie name (accounting.*) or legacy slug
     */
    public function handle(Request $request, Closure $next, string $permission)
    {
        $user = Auth::user();
        if (! $user) {
            abort(401);
        }

        $spatie = self::LEGACY_TO_SPATIE[$permission] ?? $permission;

        if (! $user->can($spatie)) {
            abort(403, 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
