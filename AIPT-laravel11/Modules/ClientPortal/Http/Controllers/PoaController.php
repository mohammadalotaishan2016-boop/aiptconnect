<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Modules\ClientPortal\Entities\PortalActivityLog;
use Modules\ClientPortal\Entities\PortalClient;
use Modules\POA\Entities\POADocument;
use Modules\POA\Http\Controllers\POATemplateController;
use Modules\POA\Http\Controllers\POAWizardController;
use Modules\POA\Http\Requests\StorePOADocumentRequest;
use Modules\POA\Rules\ValidPoaSignatureData;
use Modules\POA\Services\POAApplicantLookupService;
use Modules\POA\Services\POADocumentDisplayService;
use Modules\POA\Services\POADocumentService;
use Modules\POA\Services\POAPdfRenderer;

class PoaController extends Controller
{
    public function __construct(
        protected POADocumentService $documentService,
        protected POAWizardController $wizard,
        protected POAPdfRenderer $pdfRenderer,
        protected POADocumentDisplayService $displayService
    ) {
        $this->middleware('auth:client');
        $this->middleware(function ($request, $next) {
            $client = Auth::guard('client')->user();
            if ($client) {
                $request->merge($this->partyFromProfile($client));
            }

            return $next($request);
        });
    }

    public function create(Request $request)
    {
        $client = Auth::guard('client')->user();
        PortalActivityLog::logActivity($client->id, 'view_poa_create', 'Opened POA create');

        $data = $this->wizard->formData($request);
        $data['sourceModule'] = $this->sourceModule($client);
        $data['prefill']['client_id'] = $this->defaultClientId($client);

        return view('clientportal::poa.create', $data);
    }

    public function templates(Request $request)
    {
        return app(POATemplateController::class)->listForWizard($request);
    }

    public function preview(Request $request)
    {
        $client = Auth::guard('client')->user();
        $request->merge([
            'applicant_mode' => 'new',
            'applicant_id' => null,
            'source_module' => $this->sourceModule($client),
            'client_id' => $this->defaultClientId($client),
        ]);

        return response()->json($this->wizard->buildPreview($request));
    }

    public function store(StorePOADocumentRequest $request)
    {
        $client = Auth::guard('client')->user();
        $request->validate([
            'representative_name' => 'required|string|max:255',
            'representative_title' => 'required|string|max:255',
        ]);

        $data = $request->validated();
        $data = array_merge($data, $this->partyFromProfile($client));
        $data['applicant_mode'] = 'new';
        $data['applicant_id'] = null;
        $data['source_module'] = $this->sourceModule($client);
        $data['client_id'] = $this->defaultClientId($client);
        $data['portal_client_id'] = $client->id;
        $data['created_by'] = null;

        $document = $this->documentService->create($data, (bool) $request->boolean('save_as_draft'));

        PortalActivityLog::logActivity(
            $client->id,
            'create_poa',
            'Created POA '.$document->reference,
            'poa',
            $document->id
        );

        return redirect()
            ->route('client.poa.created', $document->reference)
            ->with('success', __('clientportal::portal.poa_created_success'));
    }

    public function created(string $reference)
    {
        $document = $this->ownDocument($reference, [
            'type', 'template', 'signature', 'agents', 'actions', 'subjectMatters', 'legalPowers', 'countries', 'durationType',
        ]);

        return view('clientportal::poa.created', [
            'document' => $document,
            'documentSheet' => $this->displayService->renderSheet(
                $document,
                $document->signature,
                POADocumentDisplayService::LANG_BOTH,
                $this->displayService->defaultSignatureMode($document->signature),
                true
            ),
            'hasArabic' => $this->displayService->hasArabicContent($document),
            'canSign' => $this->canSign($document),
        ]);
    }

    public function download(Request $request, string $reference)
    {
        $client = Auth::guard('client')->user();
        $document = $this->ownDocument($reference, [
            'type', 'template', 'signature', 'agents', 'actions', 'subjectMatters', 'legalPowers', 'countries', 'durationType',
        ]);

        PortalActivityLog::logActivity(
            $client->id,
            'download_poa',
            'Downloaded POA '.$document->reference,
            'general',
            $document->id
        );

        $hasArabic = $this->displayService->hasArabicContent($document);
        $languageMode = $this->displayService->resolveLanguageModeFromRequest(
            $request->input('language'),
            null,
            $hasArabic
        );

        return $this->pdfRenderer->downloadResponse(
            $document,
            $document->signature,
            $languageMode,
            $this->displayService->resolveSignatureModeFromRequest(
                $request->input('signature_mode'),
                $document->signature
            ),
            $this->displayService->resolveTextAlignFromRequest($request->input('align', 'justify'))
        );
    }

    public function signForm(string $reference)
    {
        $document = $this->ownDocument($reference, ['type']);

        if (! $this->canSign($document)) {
            return redirect()
                ->route('client.poa.created', $document->reference)
                ->with('error', $document->isSigned()
                    ? __('clientportal::portal.poa_already_signed')
                    : __('clientportal::portal.poa_cannot_sign'));
        }

        return view('clientportal::poa.sign', [
            'document' => $document,
            'client' => Auth::guard('client')->user(),
        ]);
    }

    public function signStore(Request $request, string $reference)
    {
        $client = Auth::guard('client')->user();
        $document = $this->ownDocument($reference, ['type']);

        if (! $this->canSign($document)) {
            return response()->json([
                'message' => $document->isSigned()
                    ? __('clientportal::portal.poa_already_signed')
                    : __('clientportal::portal.poa_cannot_sign'),
            ], 422);
        }

        $data = $request->validate([
            'signature_data' => ['required', 'string', new ValidPoaSignatureData],
            'signer_name' => 'required|string|max:255',
            'signer_email' => 'nullable|email|max:255',
        ]);

        $signature = $this->documentService->sign($document, $data + [
            'signer_ip' => $request->ip(),
            'signer_user_agent' => $request->userAgent(),
            'signed_by' => null,
        ]);

        PortalActivityLog::logActivity(
            $client->id,
            'sign_poa',
            'Signed POA '.$document->reference,
            'general',
            $document->id
        );

        return response()->json([
            'success' => true,
            'verification_code' => $signature->verification_code,
            'redirect' => route('client.poa.created', $document->reference),
        ]);
    }

    protected function ownDocument(string $reference, array $with = ['type']): POADocument
    {
        $client = Auth::guard('client')->user();

        return POADocument::with($with)
            ->where('reference', $reference)
            ->where('portal_client_id', $client->id)
            ->firstOrFail();
    }

    protected function canSign(POADocument $document): bool
    {
        return ! $document->isSigned() && $document->type && $document->type->code !== 'draft';
    }

    protected function partyFromProfile(PortalClient $client): array
    {
        return [
            'applicant_mode' => 'new',
            'applicant_id' => null,
            'applicant_name' => $client->applicant_name,
            'applicant_name_en' => $client->applicant_name,
            'applicant_address' => $client->applicant_address,
            'applicant_address_en' => $client->applicant_address,
            'applicant_name_ar' => null,
            'applicant_address_ar' => null,
            'representative_name' => $client->representative_name,
            'representative_title' => $client->representative_title,
        ];
    }

    protected function sourceModule(PortalClient $client): string
    {
        if ($client->hasAccessTo('trademark')) {
            return POAApplicantLookupService::MODULE_TRADEMARKS;
        }
        if ($client->hasAccessTo('patent')) {
            return POAApplicantLookupService::MODULE_PATENT;
        }

        return POAApplicantLookupService::MODULE_LITIGATION;
    }

    protected function defaultClientId(PortalClient $client): ?int
    {
        $id = $client->trademarkAccess()->value('department_client_id')
            ?? $client->patentAccess()->value('department_client_id')
            ?? $client->litigationAccess()->value('department_client_id');

        return $id ? (int) $id : null;
    }
}
