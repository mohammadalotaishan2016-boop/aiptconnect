<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\POA\Entities\POADraft;
use Modules\POA\Http\Requests\StorePOADraftRequest;

class POADraftController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:poa-template-list|poa-template-view|poa-admin-manage', ['only' => ['index', 'show']]);
        $this->middleware('permission:poa-template-create|poa-admin-manage', ['only' => ['create', 'store']]);
        $this->middleware('permission:poa-template-edit|poa-admin-manage', ['only' => ['edit', 'update']]);
        $this->middleware('permission:poa-template-delete|poa-admin-manage', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        $drafts = POADraft::with('countries')
            ->when($request->filled('country_id'), function ($query) use ($request) {
                $query->whereHas('countries', fn ($countries) => $countries->where('countries.id', $request->input('country_id')));
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('poa::admin.drafts.index', [
            'drafts' => $drafts,
            'countries' => $this->countries(),
            'countryId' => $request->input('country_id'),
        ]);
    }

    public function create()
    {
        return view('poa::admin.drafts.form', [
            'draft' => new POADraft(['is_active' => true]),
            'countries' => $this->countries(),
            'selectedCountryIds' => [],
        ]);
    }

    public function store(StorePOADraftRequest $request)
    {
        $draft = POADraft::create($this->payload($request) + ['added_by' => $request->user()->id]);
        $this->syncCountries($draft, $request->input('country_ids', []));

        return redirect()
            ->route('poa.admin.drafts.show', $draft->id)
            ->with('success', 'Draft POA saved.');
    }

    public function show(int $id)
    {
        $draft = POADraft::with('countries')->findOrFail($id);

        return view('poa::admin.drafts.show', compact('draft'));
    }

    public function edit(int $id)
    {
        $draft = POADraft::with('countries')->findOrFail($id);

        return view('poa::admin.drafts.form', [
            'draft' => $draft,
            'countries' => $this->countries(),
            'selectedCountryIds' => $draft->countries->pluck('id')->all(),
        ]);
    }

    public function update(StorePOADraftRequest $request, int $id)
    {
        $draft = POADraft::findOrFail($id);
        $draft->update($this->payload($request));
        $this->syncCountries($draft, $request->input('country_ids', []));

        return redirect()
            ->route('poa.admin.drafts.show', $draft->id)
            ->with('success', 'Draft POA updated.');
    }

    public function destroy(int $id)
    {
        POADraft::findOrFail($id)->delete();

        return redirect()
            ->route('poa.admin.drafts.index')
            ->with('success', 'Draft POA deleted.');
    }

    /**
     * @param  array<int, mixed>  $countryIds
     */
    protected function syncCountries(POADraft $draft, array $countryIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $countryIds)));
        DB::table('poa_draft_countries')
            ->whereIn('country_id', $ids)
            ->where('draft_id', '!=', $draft->id)
            ->delete();
        $draft->countries()->sync($ids);
    }

    protected function sanitize(string $html): string
    {
        $html = trim($html);
        $plain = trim(html_entity_decode(strip_tags(str_ireplace(['<br>', '<br/>', '<br />'], ' ', $html))));
        $plain = str_replace("\xc2\xa0", '', $plain);
        if (trim($plain) === '') {
            return '';
        }

        $allowed = '<p><br><br/><strong><b><em><i><u><s><ul><ol><li><table><thead><tbody><tr><td><th>'
            .'<h1><h2><h3><h4><span><hr><sub><sup><blockquote><pre><a><img><div>';
        $html = strip_tags($html, $allowed);
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\')/iu', '', $html) ?? $html;
        $html = preg_replace('/\s(href|src)\s*=\s*(["\'])\s*javascript:[^"\']*\2/iu', ' $1=$2#$2', $html) ?? $html;

        return $html;
    }

    protected function payload(StorePOADraftRequest $request): array
    {
        $bodyEn = $this->sanitize((string) $request->input('body_en'));
        if ($bodyEn === '') {
            throw ValidationException::withMessages([
                'body_en' => 'Write the English draft. The Word editor cannot be empty.',
            ]);
        }

        return [
            'title' => $request->input('title'),
            'body_en' => $bodyEn,
            'body_ar' => $this->sanitize((string) $request->input('body_ar')),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    protected function countries()
    {
        return DB::table('countries')
            ->whereNull('deleted_at')
            ->orderBy('country_name')
            ->get(['id', 'country_name']);
    }
}
