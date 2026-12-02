<?php
/**
 * =================================================================
 * AIPT API Integration — Diagnose & Fix (browser-accessible)
 * =================================================================
 * Upload this file to: Laravel public/ folder
 * Access via: https://aipterp.com/fix-integration.php
 * DELETE THIS FILE after fixing the issue.
 * =================================================================
 */

header('Content-Type: text/html; charset=utf-8');

// Bootstrap Laravel
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

$results = [];
$fixes_applied = [];
$action = $_GET['action'] ?? 'diagnose';

// ─── 1. Database connection check ───
try {
    $dbName = DB::connection()->getDatabaseName();
    $results[] = ['✅', 'Database connected', "DB_DATABASE = <b>{$dbName}</b>"];
} catch (\Throwable $e) {
    $results[] = ['❌', 'Database connection FAILED', $e->getMessage()];
}

// ─── 2. api_integrations table ───
try {
    $rows = DB::table('api_integrations')->get();
    if ($rows->isEmpty()) {
        $results[] = ['❌', 'api_integrations table is EMPTY', 'No rows found — the API key has nowhere to match'];
    } else {
        foreach ($rows as $row) {
            $keyLen = strlen($row->api_key ?? '');
            $keyHex = bin2hex($row->api_key ?? '');
            $keyPreview = substr($row->api_key, 0, 8) . '...' . substr($row->api_key, -4);
            $pubKeyLen = strlen($row->public_key ?? '');

            $results[] = ['ℹ️', "Row #{$row->id}: {$row->name}", "api_key = <code>{$keyPreview}</code> ({$keyLen} chars)"];
            $results[] = [$row->is_active ? '✅' : '❌', "is_active", $row->is_active ? 'YES (1)' : '<b>NO (0) — THIS IS THE PROBLEM</b>'];
            $results[] = [$pubKeyLen > 50 ? '✅' : '❌', "public_key", $pubKeyLen > 50 ? "SET ({$pubKeyLen} chars)" : 'MISSING or TOO SHORT'];
            $results[] = ['ℹ️', "allowed_ips", empty(trim($row->allowed_ips ?? '')) ? 'NULL (allows all — correct)' : "<b>{$row->allowed_ips}</b> — may block Supabase"];
            $results[] = ['ℹ️', "last_used_at", $row->last_used_at ?? '<b>never</b> — middleware never matched this key'];

            // Check for invisible characters
            if ($keyLen !== 64) {
                $results[] = ['❌', 'API key length wrong', "Expected 64 chars, got {$keyLen}. HEX dump: <code>{$keyHex}</code>"];
            }
            // Check for trailing whitespace/newlines
            if ($row->api_key !== trim($row->api_key)) {
                $results[] = ['❌', 'API key has trailing whitespace!', 'Key contains spaces or newlines that prevent matching'];
            }
        }
    }
} catch (\Throwable $e) {
    $results[] = ['❌', 'Cannot read api_integrations', $e->getMessage()];
}

// ─── 3. Test the exact query the middleware runs ───
$testKey = 'd4fd7945e0403ae699a8f4cd47921e1ae9f2d9b52d8fb10eaeda68bda449cce7';
try {
    $match = DB::table('api_integrations')
        ->where('api_key', $testKey)
        ->where('is_active', true)
        ->first();

    if ($match) {
        $results[] = ['✅', 'Middleware query test', "Key matches row #{$match->id} (<b>{$match->name}</b>) — middleware SHOULD accept this key"];
    } else {
        // Try without is_active filter
        $matchAny = DB::table('api_integrations')
            ->where('api_key', $testKey)
            ->first();

        if ($matchAny) {
            $results[] = ['❌', 'Middleware query test', "Key found but <b>is_active = {$matchAny->is_active}</b> — middleware requires is_active = 1"];
        } else {
            // Try LIKE match
            $likeMatch = DB::table('api_integrations')
                ->where('api_key', 'LIKE', '%d4fd7945%')
                ->first();

            if ($likeMatch) {
                $storedHex = bin2hex($likeMatch->api_key);
                $results[] = ['❌', 'Middleware query test', "Key prefix found but <b>doesn't exactly match</b>. Stored key HEX: <code>{$storedHex}</code> (len=" . strlen($likeMatch->api_key) . ")"];
            } else {
                $results[] = ['❌', 'Middleware query test', "No row matches this key at all in database <b>{$dbName}</b>"];
            }
        }
    }
} catch (\Throwable $e) {
    $results[] = ['❌', 'Middleware query test failed', $e->getMessage()];
}

// ─── 4. Routes check ───
try {
    $extRoutes = collect(Route::getRoutes())->filter(fn($r) => str_contains($r->uri(), 'external'));
    if ($extRoutes->isEmpty()) {
        $results[] = ['❌', 'External routes', 'No routes with "external" found — route cache may be stale'];
    } else {
        foreach ($extRoutes as $r) {
            $middleware = implode(', ', $r->middleware() ?? []);
            $results[] = ['✅', "Route: {$r->methods()[0]} /{$r->uri()}", "Middleware: {$middleware}"];
        }
    }
} catch (\Throwable $e) {
    $results[] = ['❌', 'Route check failed', $e->getMessage()];
}

// ─── 5. Middleware alias check ───
try {
    $middlewares = app('router')->getMiddleware();
    if (isset($middlewares['api.integration'])) {
        $results[] = ['✅', 'api.integration middleware', $middlewares['api.integration']];
    } else {
        $results[] = ['❌', 'api.integration middleware', 'Alias NOT registered — middleware never runs'];
    }
} catch (\Throwable $e) {
    $results[] = ['⚠️', 'Middleware check', $e->getMessage()];
}

// ─── 6. Apply fixes if requested ───
if ($action === 'fix') {
    try {
        Artisan::call('cache:clear');
        $fixes_applied[] = 'cache:clear — ' . trim(Artisan::output());
    } catch (\Throwable $e) {
        $fixes_applied[] = 'cache:clear FAILED: ' . $e->getMessage();
    }

    try {
        Artisan::call('config:clear');
        $fixes_applied[] = 'config:clear — ' . trim(Artisan::output());
    } catch (\Throwable $e) {
        $fixes_applied[] = 'config:clear FAILED: ' . $e->getMessage();
    }

    try {
        Artisan::call('route:clear');
        $fixes_applied[] = 'route:clear — ' . trim(Artisan::output());
    } catch (\Throwable $e) {
        $fixes_applied[] = 'route:clear FAILED: ' . $e->getMessage();
    }

    try {
        Artisan::call('optimize:clear');
        $fixes_applied[] = 'optimize:clear — ' . trim(Artisan::output());
    } catch (\Throwable $e) {
        $fixes_applied[] = 'optimize:clear FAILED: ' . $e->getMessage();
    }

    // Clear OPcache if available
    if (function_exists('opcache_reset')) {
        opcache_reset();
        $fixes_applied[] = 'opcache_reset — cleared';
    }
}

// ─── Render HTML ───
?>
<!DOCTYPE html>
<html>
<head>
    <title>AIPT API Integration — Diagnose & Fix</title>
    <style>
        body { font-family: 'Times New Roman', serif; max-width: 900px; margin: 40px auto; padding: 0 20px; background: #f8f9fa; }
        h1 { color: #17a2b8; border-bottom: 3px solid #17a2b8; padding-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        th { background: #17a2b8; color: #fff; padding: 12px; text-align: left; }
        td { padding: 10px 12px; border-bottom: 1px solid #e0e0e0; }
        code { background: #e8e8e8; padding: 2px 6px; border-radius: 3px; font-size: 0.9em; }
        .fix-btn { display: inline-block; margin: 20px 0; padding: 14px 32px; background: #17a2b8; color: #fff; text-decoration: none; border-radius: 6px; font-size: 1.1rem; font-family: inherit; }
        .fix-btn:hover { background: #138496; }
        .warning { background: #fff3cd; border: 1px solid #ffc107; padding: 16px; border-radius: 6px; margin: 20px 0; }
        .success { background: #d4edda; border: 1px solid #28a745; padding: 16px; border-radius: 6px; margin: 20px 0; }
        .danger { background: #f8d7da; border: 1px solid #dc3545; padding: 16px; border-radius: 6px; margin: 20px 0; }
    </style>
</head>
<body>

<h1>AIPT API Integration — Diagnose & Fix</h1>

<?php if (!empty($fixes_applied)): ?>
<div class="success">
    <strong>Fixes applied:</strong>
    <ul>
        <?php foreach ($fixes_applied as $f): ?>
            <li><?= htmlspecialchars($f) ?></li>
        <?php endforeach; ?>
    </ul>
    <p>Now <a href="?action=diagnose">re-run diagnosis</a> to verify.</p>
</div>
<?php endif; ?>

<table>
    <thead>
        <tr><th style="width:40px">Status</th><th style="width:250px">Check</th><th>Detail</th></tr>
    </thead>
    <tbody>
        <?php foreach ($results as [$icon, $label, $detail]): ?>
        <tr>
            <td><?= $icon ?></td>
            <td><strong><?= htmlspecialchars($label) ?></strong></td>
            <td><?= $detail ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if ($action !== 'fix'): ?>
<a href="?action=fix" class="fix-btn" onclick="return confirm('This will clear all Laravel caches. Continue?')">
    Clear All Caches & Fix
</a>
<p style="color:#666; font-size:0.9em;">Runs: cache:clear, config:clear, route:clear, optimize:clear, opcache_reset</p>
<?php endif; ?>

<div class="warning">
    <strong>⚠️ Delete this file after use!</strong> It exposes database diagnostics publicly.<br>
    File location: <code>public/fix-integration.php</code>
</div>

</body>
</html>
