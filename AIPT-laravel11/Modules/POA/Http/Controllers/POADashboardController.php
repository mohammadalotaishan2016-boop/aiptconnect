<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Routing\Controller;
use Modules\POA\Entities\POAAgent;
use Modules\POA\Entities\POAAction;
use Modules\POA\Entities\POAClause;
use Modules\POA\Entities\POADocument;
use Modules\POA\Entities\POASubjectMatter;
use Modules\POA\Entities\POATemplate;
use Modules\POA\Entities\POAType;
use Modules\POA\Services\POADocumentAccessService;

class POADashboardController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected POADocumentAccessService $accessService
    ) {
        $this->middleware('auth');
        $this->middleware('permission:'.implode('|', \Modules\POA\Policies\POADocumentPolicy::ENTRY_PERMISSIONS), ['only' => ['index']]);
        $this->middleware('permission:poa-action-list|poa-admin-manage', ['only' => ['adminActions']]);
        $this->middleware('permission:poa-subject-list|poa-admin-manage', ['only' => ['adminSubjects']]);
    }

    public function index()
    {
        
        $this->authorize('viewAny', POADocument::class);

        $documentScope = $this->accessService->scopeForUser(POADocument::query());

        return view('poa::dashboard', [
            'stats' => [
                'documents' => (clone $documentScope)->count(),
                'signed' => (clone $documentScope)->where('status', 'signed')->count(),
                'agents' => POAAgent::where('is_active', true)->count(),
                'templates' => POATemplate::where('is_active', true)->count(),
            ],
            'types' => POAType::active()->get(),
        ]);
    }

    public function adminActions()
    {
        return view('poa::admin.actions', [
            'actions' => POAAction::withCount('subjectMatters')->orderBy('sort_order')->paginate(20),
        ]);
    }

    public function adminSubjects()
    {
        return view('poa::admin.subjects', [
            'subjects' => POASubjectMatter::withCount('actions')->orderBy('sort_order')->paginate(20),
        ]);
    }

  
}
