<?php

namespace App\Http\Controllers;

use App\Models\AccessControlAllowedIp;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AccessControlAllowedIpController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:access-control-manage', ['only' => ['index', 'store', 'destroy']]);
        $this->middleware('auth');
    }

    public function index(): View
    {
        $rules = AccessControlAllowedIp::query()
            ->orderBy('ip_rule')
            ->get();

        return view('access_control.allowed_ips.index', compact('rules'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ip_rule' => ['required', 'string', 'max:64'],
        ]);

        $rule = trim($validated['ip_rule']);
        if (! $this->isValidIpRule($rule)) {
            return back()->withErrors(['ip_rule' => 'Invalid IP or CIDR rule.'])->withInput();
        }

        AccessControlAllowedIp::query()->firstOrCreate(
            ['ip_rule' => $rule],
            ['created_by' => auth()->id()]
        );

        Cache::forget('access_control.allowed_ips.v2');
        Cache::forget('access_control.allowed_ips');

        return back()->with('success', 'Allowed IP added successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $rule = AccessControlAllowedIp::query()->findOrFail($id);
        $rule->delete();
        Cache::forget('access_control.allowed_ips.v2');
        Cache::forget('access_control.allowed_ips');

        return back()->with('success', 'Allowed IP removed successfully.');
    }

    private function isValidIpRule(string $rule): bool
    {
        if (filter_var($rule, FILTER_VALIDATE_IP)) {
            return true;
        }

        if (! str_contains($rule, '/')) {
            return false;
        }

        [$subnet, $mask] = explode('/', $rule, 2);
        if (! filter_var($subnet, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        if (! ctype_digit($mask)) {
            return false;
        }

        $maskBits = (int) $mask;
        return $maskBits >= 0 && $maskBits <= 32;
    }
}

