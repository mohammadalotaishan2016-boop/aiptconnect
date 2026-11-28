<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\POA\Entities\POASignature;
use Modules\POA\Rules\ValidPoaSignatureData;
use Modules\POA\Services\POADocumentAccessService;
use Modules\POA\Services\POADocumentService;

class POASignatureController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected POADocumentService $documentService,
        protected POADocumentAccessService $accessService
    ) {
        $this->middleware('auth');
        $this->middleware('permission:poa-document-sign|poa-document-create', ['only' => ['show', 'store']]);
        $this->middleware('permission:poa-document-verify', ['only' => ['verify']]);
    }

    public function show(string $reference)
    {
        $document = $this->accessService->findAccessibleByReference($reference, ['type']);

        if ($document->isSigned()) {
            return redirect()->route('poa.documents.show', $reference)
                ->with('info', 'This document is already signed.');
        }

        $this->authorize('sign', $document);

        return view('poa::documents.sign', compact('document'));
    }

    public function store(Request $request, string $reference)
    {
        $request->validate([
            'signature_data' => ['required', 'string', new ValidPoaSignatureData],
            'signer_name' => 'required|string|max:255',
            'signer_email' => 'nullable|email|max:255',
            'signature_notes' => 'nullable|string|max:1000',
        ]);

        $document = $this->accessService->findAccessibleByReference($reference);

        if ($document->isSigned()) {
            return response()->json(['success' => false, 'message' => 'Already signed.'], 422);
        }

        $this->authorize('sign', $document);

        $signature = $this->documentService->sign($document, $request->only([
            'signature_data', 'signer_name', 'signer_email', 'signature_notes',
        ]) + [
            'signer_ip' => $request->ip(),
            'signer_user_agent' => $request->userAgent(),
        ]);

        return response()->json([
            'success' => true,
            'reference' => $document->reference,
            'verification_code' => $signature->verification_code,
            'redirect' => route('poa.documents.show', $document->reference),
        ]);
    }

    public function verify(Request $request, string $reference)
    {
        $request->validate(['verification_code' => 'required|string|max:64']);

        $document = $this->accessService->findAccessibleByReference($reference);
        $signature = POASignature::where('document_reference', $reference)->firstOrFail();

        if ($signature->verify($request->verification_code)) {
            return response()->json(['success' => true, 'message' => 'Signature verified.']);
        }

        return response()->json(['success' => false, 'message' => 'Invalid verification code.'], 400);
    }
}
