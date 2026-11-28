#!/usr/bin/env php
<?php

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use Modules\POA\Entities\POADocument;

function hit($kernel, User $user, string $uri, string $method = 'GET'): int
{
    auth()->login($user);
    $req = Illuminate\Http\Request::create($uri, $method);
    $req->setUserResolver(fn () => $user);
    $res = $kernel->handle($req);
    $code = $res->getStatusCode();
    $kernel->terminate($req, $res);

    return $code;
}

$admin = User::whereHas('roles', fn ($q) => $q->where('name', 'SuperAdmin'))->first()
    ?: User::find(1);

if (! $admin) {
    echo "FAIL: no admin user\n";
    exit(1);
}

$fail = 0;
$pass = 0;

function check(string $label, bool $ok): void
{
    global $pass, $fail;
    if ($ok) {
        $pass++;
        echo "  ✓ {$label}\n";
    } else {
        $fail++;
        echo "  ✗ {$label}\n";
    }
}

echo "=== HTTP Smoke ===\n";
echo "Admin: {$admin->name} (#{$admin->id})\n";

$code = hit($kernel, $admin, '/poa/create');
check("admin GET /poa/create => {$code} (expect 200)", $code === 200);

$code = hit($kernel, $admin, '/poa/admin/agents');
check("admin GET /poa/admin/agents => {$code} (expect 200)", $code === 200);

$code = hit($kernel, $admin, '/poa/documents');
check("admin GET /poa/documents => {$code} (expect 200)", $code === 200);

$doc = POADocument::orderByDesc('id')->first();
if ($doc) {
    $code = hit($kernel, $admin, '/poa/documents/'.$doc->reference);
    check("admin GET document show => {$code} (expect 200)", $code === 200);

    $code = hit($kernel, $admin, '/poa/documents/'.$doc->reference.'/download');
    check("admin GET download => {$code} (expect 200)", $code === 200);
} else {
    echo "  ! no documents for show/download smoke\n";
}

$denied = User::query()
    ->where('id', '!=', $admin->id)
    ->limit(50)
    ->get()
    ->first(fn (User $u) => ! $u->can('poa-document-create') && ! $u->can('poa-admin-manage'));

if ($denied) {
    echo "Denied user: {$denied->name} (#{$denied->id})\n";
    $code = hit($kernel, $denied, '/poa/create');
    check("denied GET /poa/create => {$code} (expect 403)", $code === 403);

    $code = hit($kernel, $denied, '/poa/admin/agents');
    check("denied GET /poa/admin/agents => {$code} (expect 403)", $code === 403);
} else {
    echo "  ! no denied user found — skip negative HTTP checks\n";
}

echo "\nPassed: {$pass}\nFailed: {$fail}\n";
exit($fail > 0 ? 1 : 0);
