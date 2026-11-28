<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POABatch;
use Modules\POA\Entities\POADocument;
use Modules\POA\Http\Requests\StorePOABatchRequest;
use Modules\POA\Services\POABatchService;
use Modules\POA\Services\POADocumentDisplayService;

class POABatchController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected POABatchService $batches,
        protected POADocumentDisplayService $display
    ) {
        $this->middleware('auth');
        $this->middleware('permission:poa-document-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:poa-document-view|poa-document-view-all|poa-document-create', ['only' => ['show', 'print']]);
    }

    public function create()
    {
        return view('poa::batches.create', [
            'countries' => DB::table('countries')->whereNull('deleted_at')->orderBy('country_name')->get(['id', 'country_name']),
            'modules' => app(\Modules\POA\Services\POAApplicantLookupService::class)->modules(),
        ]);
    }

    public function store(StorePOABatchRequest $request)
    {
        $batch = $this->batches->create($request->validated());

        return redirect()
            ->route('poa.batches.show', $batch->id)
            ->with('success', 'Each country was sent to its POA type.');
    }

    public function show(int $id)
    {
        $batch = $this->batches->ensureDocuments($this->findBatch($id));

        return view('poa::batches.show', [
            'batch' => $batch,
        ]);
    }

    public function print(Request $request, int $id)
    {
        $batch = $this->batches->ensureDocuments($this->findBatch($id));
        $readyIds = $batch->items->pluck('document_id')->filter()->map(fn ($id) => (int) $id)->all();

        $selected = $request->boolean('all')
            ? $readyIds
            : array_values(array_intersect(
                array_map('intval', (array) $request->input('document_ids', [])),
                $readyIds
            ));

        if ($selected === []) {
            return redirect()
                ->route('poa.batches.show', $batch->id)
                ->with('error', 'Select at least one ready document to print.');
        }

        $sheets = [];
        foreach (POADocument::with(['type', 'signature', 'countries', 'durationType'])->whereIn('id', $selected)->get() as $document) {
            $this->authorize('view', $document);
            $sheets[] = [
                'reference' => $document->reference,
                'country' => $document->countries->pluck('country_name')->implode(', '),
                'html' => $this->display->renderSheet($document, $document->signature),
            ];
        }

        return view('poa::batches.print', [
            'batch' => $batch,
            'sheets' => $sheets,
        ]);
    }

    protected function findBatch(int $id): POABatch
    {
        $batch = POABatch::with(['items.country', 'items.type', 'items.document'])->findOrFail($id);
        $user = auth()->user();
        $owns = $user && (int) $batch->created_by === (int) $user->id;
        $seesAll = $user && ($user->can('poa-document-view-all') || $user->can('poa-document-list-all'));

        if (! $owns && ! $seesAll) {
            abort(403, 'You are not allowed to open this POA set.');
        }

        return $batch;
    }
}
