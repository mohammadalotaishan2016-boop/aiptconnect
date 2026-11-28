<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\POA\Entities\POADocument;
use Modules\POA\Services\POADocumentAccessService;
use Modules\POA\Services\POADocumentDisplayService;
use Modules\POA\Services\POAPdfRenderer;

class POADocumentController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected POAPdfRenderer $pdfRenderer,
        protected POADocumentDisplayService $displayService,
        protected POADocumentAccessService $accessService
    ) {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:poa-document-edit', ['only' => ['destroy']]);

        $this->middleware('auth');
        $this->middleware('permission:'.implode('|', \Modules\POA\Policies\POADocumentPolicy::ENTRY_PERMISSIONS), ['only' => ['index']]);
        $this->middleware('permission:poa-document-view|poa-document-view-all', ['only' => ['show']]);
        $this->middleware('permission:poa-document-edit|poa-document-create|poa-document-view-all|poa-admin-manage', ['only' => ['updateContent']]);
        $this->middleware('permission:poa-document-download|poa-document-view|poa-document-view-all', ['only' => ['download']]);
    }

    public function index()
    {
        $this->authorize('viewAny', POADocument::class);

        $documents = $this->accessService->scopeForUser(
            POADocument::with(['type', 'creator', 'countries'])
        )
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('poa::documents.index', compact('documents'));
    }

    public function destroy(string $reference)
    {
        $document = $this->accessService->findByReference($reference);
        $this->authorize('delete', $document);

        if (Schema::hasTable('poa_batch_items')) {
            DB::table('poa_batch_items')->where('document_id', $document->id)->update(['document_id' => null]);
        }

        $document->delete();

        return redirect()
            ->route('poa.documents.index')
            ->with('success', 'POA document deleted.');
    }

    public function show(string $reference)
    {
        $document = $this->accessService->findAccessibleByReference($reference, [
            'type', 'template', 'agents', 'actions', 'subjectMatters', 'legalPowers', 'countries',
            'durationType', 'creator', 'signature',
        ]);

        $documentSheet = $this->displayService->renderSheet(
            $document,
            $document->signature,
            POADocumentDisplayService::LANG_BOTH,
            $this->displayService->defaultSignatureMode($document->signature),
            true
        );
        $hasArabic = $this->displayService->hasArabicContent($document);
        $defaultSignatureMode = $this->displayService->defaultSignatureMode($document->signature);
        $usesBilingualLayout = $document->isLegalized()
            || ($document->template?->layout === 'bilingual_table');
        $canEdit = auth()->user()?->can('update', $document) ?? false;
        $isEdited = is_string($document->rendered_html_snapshot)
            && str_contains($document->rendered_html_snapshot, 'data-poa-user-edited');
        $notesPage = $this->displayService->notesPageHtml(
            $document->countries->pluck('id')->all(),
            POADocumentDisplayService::LANG_BOTH,
            ! $usesBilingualLayout
        );

        return view('poa::documents.show', compact(
            'document',
            'documentSheet',
            'hasArabic',
            'defaultSignatureMode',
            'usesBilingualLayout',
            'canEdit',
            'isEdited',
            'notesPage'
        ));
    }

    public function updateContent(Request $request, string $reference)
    {
        $document = $this->accessService->findAccessibleByReference($reference);
        $this->authorize('update', $document);

        $data = $request->validate([
            'html' => 'required|string|max:500000',
            'reset' => 'nullable|boolean',
        ]);

        if ($request->boolean('reset')) {
            $document->update(['rendered_html_snapshot' => null]);
            $fresh = $document->fresh([
                'type', 'template', 'agents', 'actions', 'subjectMatters', 'legalPowers',
                'countries', 'durationType', 'signature',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Document restored to generated content.',
                'html' => $this->displayService->renderSheet(
                    $fresh,
                    $fresh->signature,
                    POADocumentDisplayService::LANG_BOTH,
                    $this->displayService->defaultSignatureMode($fresh->signature),
                    true
                ),
            ]);
        }

        $html = $this->sanitizeDocumentHtml($data['html']);
        if (! str_contains($html, 'data-poa-user-edited')) {
            if (preg_match('/<article\b[^>]*>/i', $html)) {
                $html = preg_replace('/<article\b/i', '<article data-poa-user-edited="1"', $html, 1) ?? $html;
            } else {
                $html = '<div data-poa-user-edited="1">'.$html.'</div>';
            }
        }

        $document->update([
            'rendered_html_snapshot' => $html,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Document content saved.',
            'html' => $document->rendered_html_snapshot,
        ]);
    }

    protected function sanitizeDocumentHtml(string $html): string
    {
        $allowed = '<article><header><footer><section><div><p><br><br/><strong><b><em><i><u><s>'
            .'<ul><ol><li><table><thead><tbody><tfoot><tr><td><th><colgroup><col>'
            .'<h1><h2><h3><h4><span><img><hr><sub><sup><blockquote><pre><code><a>';

        $html = strip_tags($html, $allowed);
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\')/iu', '', $html) ?? $html;
        $html = preg_replace('/\s(href|src)\s*=\s*("|\' )\s*javascript:/iu', ' $1=$2#', $html) ?? $html;

        return $html;
    }

    public function download(Request $request, string $reference)
    {
        $document = $this->accessService->findAccessibleByReference($reference, [
            'type', 'template', 'signature', 'agents', 'actions', 'subjectMatters', 'legalPowers', 'countries', 'durationType',
        ]);

        $this->authorize('download', $document);

        $hasArabic = $this->displayService->hasArabicContent($document);
        $languageMode = $this->displayService->resolveLanguageModeFromRequest(
            $request->input('language'),
            $request->has('include_english') ? $request->boolean('include_english') : null,
            $hasArabic
        );
        $signatureMode = $this->displayService->resolveSignatureModeFromRequest(
            $request->input('signature_mode'),
            $document->signature
        );
        $textAlign = $this->displayService->resolveTextAlignFromRequest(
            $request->input('align')
        );

        return $this->pdfRenderer->downloadResponse(
            $document,
            $document->signature,
            $languageMode,
            $signatureMode,
            $textAlign
        );
    }
}
