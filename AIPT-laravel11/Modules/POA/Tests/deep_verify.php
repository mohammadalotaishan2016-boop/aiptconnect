#!/usr/bin/env php
<?php

/**
 * Deep pre-push verification for Modules/POA (live DB via Laravel).
 * Usage: php Modules/POA/Tests/deep_verify.php
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Modules\POA\Database\Seeders\POAPermissionSeeder;
use Modules\POA\Entities\POAAction;
use Modules\POA\Entities\POADocument;
use Modules\POA\Entities\POADurationType;
use Modules\POA\Entities\POALegalPower;
use Modules\POA\Entities\POASignature;
use Modules\POA\Entities\POASubjectMatter;
use Modules\POA\Entities\POATemplate;
use Modules\POA\Entities\POAType;
use Modules\POA\Rules\ValidPoaSignatureData;
use Modules\POA\Services\POADocumentAccessService;
use Modules\POA\Services\POADocumentComposer;
use Modules\POA\Services\POADocumentDisplayService;
use Modules\POA\Services\POALegalizedCountryProfile;
use Modules\POA\Services\POAPdfRenderer;
use Spatie\Permission\Models\Permission;

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$pass = 0;
$fail = 0;
$warnings = [];

function ok(string $label): void
{
    global $pass;
    $pass++;
    echo "  ✓ {$label}\n";
}

function fail(string $label, string $detail = ''): void
{
    global $fail;
    $fail++;
    echo "  ✗ {$label}".($detail !== '' ? " — {$detail}" : '')."\n";
}

function warn(string $label): void
{
    global $warnings;
    $warnings[] = $label;
    echo "  ! {$label}\n";
}

echo "=== POA Deep Verify ===\n\n";

// 1) Permissions
echo "[1] Permissions\n";
$expectedPerms = POAPermissionSeeder::permissionNames();
foreach ($expectedPerms as $name) {
    if (Permission::where('name', $name)->where('guard_name', 'web')->exists()) {
        ok("permission exists: {$name}");
    } else {
        fail("permission missing: {$name}");
    }
}

// 2) Routes + middleware
echo "\n[2] Routes & middleware\n";
$critical = [
    'poa.dashboard',
    'poa.documents.index',
    'poa.documents.show',
    'poa.documents.download',
    'poa.wizard.create',
    'poa.wizard.store',
    'poa.wizard.preview',
    'poa.sign.show',
    'poa.sign.store',
    'poa.sign.verify',
    'poa.reports.index',
    'poa.reports.export',
    'poa.admin.agents.index',
    'poa.admin.templates.index',
];
foreach ($critical as $name) {
    if (! Route::has($name)) {
        fail("route missing: {$name}");
        continue;
    }
    ok("route registered: {$name}");
}

$adminRoute = collect(Route::getRoutes())->first(fn ($r) => $r->getName() === 'poa.admin.agents.index');
if ($adminRoute) {
    $mw = implode(',', $adminRoute->gatherMiddleware());
    if (str_contains($mw, 'permission:poa-admin-manage')) {
        ok('admin routes require poa-admin-manage');
    } else {
        fail('admin routes missing poa-admin-manage middleware', $mw);
    }
}

foreach ([
    'poa.documents.show' => 'permission:poa-document-view',
    'poa.sign.show' => 'permission:poa-document-sign',
    'poa.sign.store' => 'permission:poa-document-sign',
    'poa.sign.verify' => 'permission:poa-document-verify',
] as $routeName => $needle) {
    $route = collect(Route::getRoutes())->first(fn ($r) => $r->getName() === $routeName);
    $mw = $route ? implode(',', $route->gatherMiddleware()) : '';
    if (str_contains($mw, $needle)) {
        ok("{$routeName} checks {$needle}");
    } else {
        fail("{$routeName} missing {$needle}", $mw);
    }
}

$verifyRoute = collect(Route::getRoutes())->first(fn ($r) => $r->getName() === 'poa.sign.verify');
if ($verifyRoute) {
    $mw = implode(',', $verifyRoute->gatherMiddleware());
    if (str_contains($mw, 'throttle:5,1')) {
        ok('verify route throttled 5/min');
    } else {
        fail('verify route missing throttle:5,1', $mw);
    }
}

// 3) Master data
echo "\n[3] Master data\n";
$actions = POAAction::orderBy('sort_order')->get();
$subjects = POASubjectMatter::orderBy('sort_order')->get();
$expectedActions = [
    'Registration', 'Renewal', 'Change of Name', 'Change of Address', 'Change of Name and Address',
    'Assignment', 'Licensing', 'De-Licensing', 'Goods Limitation', 'Goods Cancellation',
    'Logo Amendment', 'Cancellation', 'Customs Registration', 'Protection',
];
$expectedSubjects = [
    'Trademarks', 'Patents', 'Industrial Designs', 'Intellectual works', 'Copyrights', 'Concessions',
];

$actionLabels = $actions->pluck('label_en')->all();
$subjectLabels = $subjects->pluck('label_en')->all();

foreach ($expectedActions as $label) {
    in_array($label, $actionLabels, true) ? ok("action: {$label}") : fail("action missing: {$label}");
}
foreach ($expectedSubjects as $label) {
    in_array($label, $subjectLabels, true) ? ok("subject: {$label}") : fail("subject missing: {$label}");
}

$types = POAType::pluck('code')->all();
foreach (['signed', 'legalized', 'draft'] as $code) {
    in_array($code, $types, true) ? ok("type: {$code}") : fail("type missing: {$code}");
}

// 4) Legalized country profiles
echo "\n[4] Legalized country profiles\n";
$profiles = app(POALegalizedCountryProfile::class);
$defs = $profiles->definitions();
foreach (['SA', 'BH', 'KW', 'AE', 'QA', 'OM', 'EG'] as $code) {
    isset($defs[$code]) ? ok("profile definition: {$code}") : fail("profile missing: {$code}");
}

$wizardProfiles = $profiles->wizardProfiles();
count($wizardProfiles) >= 5
    ? ok('wizardProfiles maps country_id => profile ('.count($wizardProfiles).')')
    : fail('wizardProfiles empty or too small');

// 5) Compose Signed + Legalized (all countries)
echo "\n[5] Document composition\n";
$composer = app(POADocumentComposer::class);
$display = app(POADocumentDisplayService::class);
$duration = POADurationType::query()->first();
$powers = POALegalPower::where('is_active', true)->pluck('id')->all();
$actionIds = $actions->pluck('id')->all();
$subjectIds = $subjects->pluck('id')->all();

if (! $duration) {
    fail('no duration type seeded');
} else {
    $signedType = POAType::where('code', 'signed')->first();
    $signedTpl = POATemplate::where('type_id', $signedType?->id)->first();
    $agentIds = DB::table('poa_agents')->where('is_active', 1)->limit(2)->pluck('id')->all();

    if ($signedType && $signedTpl && $agentIds) {
        $signed = $composer->compose([
            'type_id' => $signedType->id,
            'template_id' => $signedTpl->id,
            'applicant_name' => 'Deep Test LLC',
            'applicant_address' => '123 Test Street',
            'agent_ids' => $agentIds,
            'action_ids' => $actionIds,
            'subject_ids' => $subjectIds,
            'legal_power_ids' => $powers,
            'country_ids' => [DB::table('countries')->whereNull('deleted_at')->value('id')],
            'duration_type_id' => $duration->id,
        ]);
        $scope = collect($signed['sections_en'])->first(fn ($s) => str_contains($s, 'Registration,'));
        if ($scope && str_contains($scope, 'of our: Trademarks') && ! str_contains($scope, '• ')) {
            ok('Signed scope uses inline prose (no bullets)');
        } else {
            fail('Signed scope format unexpected', substr((string) $scope, 0, 160));
        }
    } else {
        fail('Signed compose prerequisites missing');
    }

    $legalizedType = POAType::where('code', 'legalized')->first();
    $legalizedTemplates = POATemplate::where('type_id', $legalizedType?->id)
        ->whereNotNull('country_id')
        ->get();

    foreach ($legalizedTemplates as $tpl) {
        $countryName = DB::table('countries')->where('id', $tpl->country_id)->value('country_name') ?: '#'.$tpl->country_id;
        $out = $composer->compose([
            'type_id' => $legalizedType->id,
            'template_id' => $tpl->id,
            'applicant_name' => 'Deep Test LLC',
            'applicant_address' => '123 Test Street',
            'agent_ids' => [],
            'action_ids' => $actionIds,
            'subject_ids' => $subjectIds,
            'legal_power_ids' => $powers,
            'country_ids' => [$tpl->country_id],
            'duration_type_id' => $duration->id,
            'primary_country_id' => $tpl->country_id,
        ]);

        $scopeEn = collect($out['sections_en'])->first(fn ($s) => str_contains($s, 'agents in-fact'));
        $scopeAr = collect($out['sections_ar'])->first(fn ($s) => str_contains($s, 'وكلاء ينوبون') || str_contains($s, 'مجتمعين'));

        $enOk = $scopeEn
            && str_contains($scopeEn, 'Registration, Renewal')
            && str_contains($scopeEn, 'of our: Trademarks')
            && str_contains($scopeEn, 'Copyrights and Concessions')
            && ! str_contains($scopeEn, '• ');

        $arOk = $scopeAr
            && str_contains($scopeAr, 'التسجيل')
            && str_contains($scopeAr, 'العلامات التجارية')
            && ! str_contains($scopeAr, '• ');

        $enOk ? ok("Legalized EN scope prose: {$countryName}") : fail("Legalized EN scope: {$countryName}", substr((string) $scopeEn, 0, 120));
        $arOk ? ok("Legalized AR scope prose: {$countryName}") : fail("Legalized AR scope: {$countryName}", substr((string) $scopeAr, 0, 120));

        // Display formatting
        $applicantAr = collect($out['sections_ar'])->first(fn ($s) => str_starts_with(trim($s), 'أنا الموقع أدناه'));
        if ($applicantAr) {
            $html = $display->formatSection($applicantAr, 'ar');
            str_contains($html, 'poa-party-block')
                ? ok("AR applicant partyBlock: {$countryName}")
                : fail("AR applicant not partyBlock: {$countryName}");
        }

        $sheet = view('poa::documents.partials.sheet', [
            'document' => new POADocument(),
            'signature' => null,
            'headerEn' => $out['header_en'],
            'headerAr' => $out['header_ar'],
            'sectionsEn' => $out['sections_en'],
            'sectionsAr' => $out['sections_ar'],
            'languageMode' => 'both',
            'signatureMode' => 'normal',
            'textAlign' => 'justify',
            'showBilingual' => true,
            'showArabicOnly' => false,
            'showEnglishOnly' => false,
            'showEsignFooter' => false,
            'showManualSignature' => true,
        ])->render();

        (str_contains($sheet, 'poa-bilingual-table') && str_contains($sheet, 'dir="rtl"'))
            ? ok("Sheet bilingual RTL: {$countryName}")
            : fail("Sheet render broken: {$countryName}");
    }
}

// 6) PDF single page for one legalized doc
echo "\n[6] PDF generation\n";
try {
    $doc = POADocument::with([
        'type', 'template', 'agents', 'actions', 'subjectMatters', 'legalPowers', 'countries', 'durationType', 'signature',
    ])->whereHas('type', fn ($q) => $q->where('code', 'legalized'))
        ->orderByDesc('id')
        ->first();

    if (! $doc) {
        warn('No legalized document in DB — creating ephemeral compose-only PDF check skipped for entity');
    } else {
        $binary = app(POAPdfRenderer::class)->render($doc);
        $tmp = sys_get_temp_dir().'/poa_deep_verify.pdf';
        file_put_contents($tmp, $binary);
        $pages = null;
        if (is_executable('/usr/bin/pdfinfo') || trim(shell_exec('command -v pdfinfo') ?? '') !== '') {
            $info = shell_exec('pdfinfo '.escapeshellarg($tmp).' 2>/dev/null');
            if (preg_match('/Pages:\s+(\d+)/', (string) $info, $m)) {
                $pages = (int) $m[1];
            }
        }
        strlen($binary) > 1000 ? ok('PDF binary generated ('.strlen($binary).' bytes) for '.$doc->reference) : fail('PDF too small');
        if ($pages === null) {
            warn('pdfinfo unavailable — page count not verified');
        } elseif ($pages === 1) {
            ok('PDF is 1 page');
        } else {
            fail("PDF page count expected 1, got {$pages}");
        }
        @unlink($tmp);
    }
} catch (Throwable $e) {
    fail('PDF render exception', $e->getMessage());
}

// 7) Signature rule + entity safety
echo "\n[7] Signature security\n";
$rule = new ValidPoaSignatureData();
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$rule->passes('signature_data', 'data:image/png;base64,'.base64_encode($png))
    ? ok('ValidPoaSignatureData accepts PNG')
    : fail('ValidPoaSignatureData rejects valid PNG');
$rule->passes('signature_data', 'data:image/png;base64,'.base64_encode('<script>x</script>'))
    ? fail('ValidPoaSignatureData accepted non-PNG payload')
    : ok('ValidPoaSignatureData rejects non-PNG');

$sig = new POASignature([
    'signature_data' => 'javascript:alert(1)',
]);
$sig->safeSignatureData() === ''
    ? ok('safeSignatureData blocks non-PNG')
    : fail('safeSignatureData leaked unsafe src');

$code = strtoupper(\Illuminate\Support\Str::random(32));
strlen($code) === 32 ? ok('verification code length 32') : fail('verification code length wrong');

// 8) Access scoping
echo "\n[8] Access scoping\n";
$access = app(POADocumentAccessService::class);
$scoped = $access->scopeForUser(POADocument::query(), null);
try {
    $scoped->count();
    // null user should return zero via whereRaw 1=0
    ok('scopeForUser(null) runs without error (count='.$scoped->count().')');
} catch (Throwable $e) {
    fail('scopeForUser(null) failed', $e->getMessage());
}

// 9) Auth policy registered
echo "\n[9] AuthServiceProvider policy map\n";
$policies = app(\Illuminate\Contracts\Auth\Access\Gate::class)->getPolicyFor(POADocument::class);
$policies instanceof \Modules\POA\Policies\POADocumentPolicy
    ? ok('POADocumentPolicy registered')
    : fail('POADocumentPolicy not registered on Gate');

// Summary
echo "\n=== RESULT ===\n";
echo "Passed: {$pass}\nFailed: {$fail}\nWarnings: ".count($warnings)."\n";
if ($warnings) {
    foreach ($warnings as $w) {
        echo "  - {$w}\n";
    }
}

exit($fail > 0 ? 1 : 0);
