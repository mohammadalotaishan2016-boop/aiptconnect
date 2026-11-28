<?php

namespace App\Http\Middleware;

use Closure;
use App\Models\AccessControlAllowedIp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Restricts the application to:
 *   - requests coming from approved IPs / CIDR ranges (the office network)
 *   - approved device classes (phones blocked by default)
 *
 * All behaviour is driven by config/access_control.php which reads from .env,
 * so IT can adjust IPs / toggle the rule without code changes.
 */
class RestrictAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $enabled = (bool) config('access_control.enabled', true);
        // #region agent log
        try {
            file_put_contents('/opt/lampp/htdocs/AIPT/.cursor/debug-0730e3.log', json_encode([
                'sessionId' => '0730e3',
                'runId' => 'pre-fix',
                'hypothesisId' => 'H1',
                'location' => 'RestrictAccess.php:handle:enabled_check',
                'message' => 'access control enabled flag evaluated',
                'data' => [
                    'enabled' => $enabled,
                    'path' => $request->path(),
                ],
                'timestamp' => (int) (microtime(true) * 1000),
            ]) . "\n", FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
        }
        // #endregion
        if (! $enabled) {
            return $next($request);
        }

        foreach ((array) config('access_control.except_paths', []) as $pattern) {
            if ($pattern !== '' && $request->is($pattern)) {
                return $next($request);
            }
        }

        $clientIp  = $this->resolveClientIp($request);
        $userAgent = (string) $request->userAgent();
        // #region agent log
        try {
            file_put_contents('/opt/lampp/htdocs/AIPT/.cursor/debug-0730e3.log', json_encode([
                'sessionId' => '0730e3',
                'runId' => 'pre-fix',
                'hypothesisId' => 'H2',
                'location' => 'RestrictAccess.php:handle:resolved_ip',
                'message' => 'request ip resolved',
                'data' => [
                    'ip' => $clientIp,
                    'xff' => (string) $request->header('X-Forwarded-For'),
                ],
                'timestamp' => (int) (microtime(true) * 1000),
            ]) . "\n", FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
        }
        // #endregion

        // A local proxy (ngrok agent, nginx) that is not in TRUSTED_PROXIES makes every
        // visitor look like the proxy, and 127.0.0.1 / ::1 are allow-listed. Fail closed.
        $untrustedProxy = $this->viaUntrustedLocalProxy($request);
        if ($untrustedProxy) {
            Log::error('RestrictAccess: X-Forwarded-For from a local proxy that is not trusted. Set TRUSTED_PROXIES.', [
                'peer' => $request->server('REMOTE_ADDR'),
            ]);
        }

        $ipAllowed     = ! $untrustedProxy && $this->ipAllowed($clientIp);
        $deviceAllowed = $this->deviceAllowed($userAgent);
        // #region agent log
        try {
            file_put_contents('/opt/lampp/htdocs/AIPT/.cursor/debug-0730e3.log', json_encode([
                'sessionId' => '0730e3',
                'runId' => 'pre-fix',
                'hypothesisId' => 'H3_H4',
                'location' => 'RestrictAccess.php:handle:decision',
                'message' => 'access decision inputs',
                'data' => [
                    'ipAllowed' => $ipAllowed,
                    'deviceAllowed' => $deviceAllowed,
                ],
                'timestamp' => (int) (microtime(true) * 1000),
            ]) . "\n", FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
        }
        // #endregion

        if ($ipAllowed && $deviceAllowed) {
            return $next($request);
        }

        $reason = ! $ipAllowed ? 'ip' : 'device';

        Log::warning('Access denied by RestrictAccess middleware', [
            'reason'     => $reason,
            'ip'         => $clientIp,
            'user_agent' => $userAgent,
            'url'        => $request->fullUrl(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Access denied: this application is restricted to company devices on the office network.',
                'reason'  => $reason,
            ], 403);
        }

        return response()->view('errors.restricted', [
            'reason' => $reason,
            'ip'     => $clientIp,
        ], 403);
    }

    /**
     * Client IP. X-Forwarded-For is honoured only when the peer is in TRUSTED_PROXIES
     * (TrustProxies), so a visitor cannot claim an allowed IP by sending the header.
     */
    protected function resolveClientIp(Request $request): string
    {
        return (string) $request->ip();
    }

    protected function viaUntrustedLocalProxy(Request $request): bool
    {
        $peer = (string) $request->server('REMOTE_ADDR');

        return $request->headers->has('X-Forwarded-For')
            && ! $request->isFromTrustedProxy()
            && filter_var($peer, FILTER_VALIDATE_IP)
            && IpUtils::isPrivateIp($peer);
    }

    protected function ipAllowed(string $ip): bool
    {
        if ($ip === '') {
            return false;
        }

        foreach ($this->allowedRules() as $rule) {
            if ($rule !== '' && $this->ipMatches($ip, $rule)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<int, string>
     */
    protected function allowedRules(): array
    {
        if (! Schema::hasTable('access_control_allowed_ips')) {
            $fallback = (array) config('access_control.allowed_ips', []);
            // #region agent log
            try {
                file_put_contents('/opt/lampp/htdocs/AIPT/.cursor/debug-0730e3.log', json_encode([
                    'sessionId' => '0730e3',
                    'runId' => 'pre-fix',
                    'hypothesisId' => 'H4',
                    'location' => 'RestrictAccess.php:allowedRules:no_table',
                    'message' => 'using fallback rules because table missing',
                    'data' => [
                        'rules' => $fallback,
                    ],
                    'timestamp' => (int) (microtime(true) * 1000),
                ]) . "\n", FILE_APPEND | LOCK_EX);
            } catch (\Throwable $e) {
            }
            // #endregion
            return $fallback;
        }

        $cacheKey = 'access_control.allowed_ips.v2';
        $rules = Cache::remember($cacheKey, 300, function (): array {
            $rules = AccessControlAllowedIp::query()
                ->orderBy('ip_rule')
                ->pluck('ip_rule')
                ->filter(fn ($value) => is_string($value) && $value !== '')
                ->values()
                ->all();

            return $rules;
        });

        // If a stale empty cache exists after migration/seed, refresh once from DB.
        if (empty($rules)) {
            Cache::forget($cacheKey);
            $rules = AccessControlAllowedIp::query()
                ->orderBy('ip_rule')
                ->pluck('ip_rule')
                ->filter(fn ($value) => is_string($value) && $value !== '')
                ->values()
                ->all();

            Cache::put($cacheKey, $rules, 300);

            // #region agent log
            try {
                file_put_contents('/opt/lampp/htdocs/AIPT/.cursor/debug-0730e3.log', json_encode([
                    'sessionId' => '0730e3',
                    'runId' => 'post-fix',
                    'hypothesisId' => 'H5',
                    'location' => 'RestrictAccess.php:allowedRules:cache_refresh',
                    'message' => 'stale empty cache refreshed from db',
                    'data' => [
                        'rules' => $rules,
                        'rules_count' => count($rules),
                    ],
                    'timestamp' => (int) (microtime(true) * 1000),
                ]) . "\n", FILE_APPEND | LOCK_EX);
            } catch (\Throwable $e) {
            }
            // #endregion
        }

        // #region agent log
        try {
            file_put_contents('/opt/lampp/htdocs/AIPT/.cursor/debug-0730e3.log', json_encode([
                'sessionId' => '0730e3',
                'runId' => 'post-fix',
                'hypothesisId' => 'H4',
                'location' => 'RestrictAccess.php:allowedRules:db_strict',
                'message' => 'using strict DB rules only',
                'data' => [
                    'rules' => $rules,
                    'rules_count' => count($rules),
                ],
                'timestamp' => (int) (microtime(true) * 1000),
            ]) . "\n", FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
        }
        // #endregion

        // Strict mode: when table exists, only DB-defined rules are allowed.
        return $rules;
    }

    protected function ipMatches(string $ip, string $rule): bool
    {
        if ($ip === $rule) {
            return true;
        }

        if (! str_contains($rule, '/')) {
            return false;
        }

        [$subnet, $mask] = explode('/', $rule, 2);
        $ipLong     = ip2long($ip);
        $subnetLong = ip2long($subnet);

        if ($ipLong === false || $subnetLong === false) {
            return false;
        }

        $maskBits = (int) $mask;
        if ($maskBits < 0 || $maskBits > 32) {
            return false;
        }
        if ($maskBits === 0) {
            return true;
        }

        $maskLong = -1 << (32 - $maskBits);
        return ($ipLong & $maskLong) === ($subnetLong & $maskLong);
    }

    protected function deviceAllowed(string $userAgent): bool
    {
        $blockPhones  = (bool) config('access_control.block_phones', true);
        $blockTablets = (bool) config('access_control.block_tablets', false);

        if (! $blockPhones && ! $blockTablets) {
            return true;
        }

        $isTablet = $this->isTablet($userAgent);
        $isPhone  = $this->isPhone($userAgent);

        if ($isTablet && $blockTablets) {
            return false;
        }

        if ($isPhone && ! $isTablet && $blockPhones) {
            return false;
        }

        return true;
    }

    protected function isTablet(string $ua): bool
    {
        if ($ua === '') {
            return false;
        }
        if (stripos($ua, 'iPad') !== false) {
            return true;
        }
        if (stripos($ua, 'Tablet') !== false) {
            return true;
        }
        if (stripos($ua, 'Android') !== false && stripos($ua, 'Mobile') === false) {
            return true;
        }
        return false;
    }

    protected function isPhone(string $ua): bool
    {
        if ($ua === '' || $this->isTablet($ua)) {
            return false;
        }
        if (stripos($ua, 'iPhone') !== false) {
            return true;
        }
        if (stripos($ua, 'iPod') !== false) {
            return true;
        }
        if (stripos($ua, 'Windows Phone') !== false) {
            return true;
        }
        if (stripos($ua, 'BlackBerry') !== false) {
            return true;
        }
        if (stripos($ua, 'Android') !== false && stripos($ua, 'Mobile') !== false) {
            return true;
        }
        if (stripos($ua, 'Mobi') !== false) {
            return true;
        }
        return false;
    }
}
