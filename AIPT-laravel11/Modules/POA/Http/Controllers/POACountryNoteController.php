<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\POA\Entities\POACountryNote;
use Modules\POA\Http\Requests\StorePOACountryNoteRequest;
use Modules\POA\Http\Requests\UpdatePOACountryNoteRequest;

class POACountryNoteController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:poa-note-list|poa-note-view|poa-admin-manage', ['only' => ['index', 'show']]);
        $this->middleware('permission:poa-note-create|poa-admin-manage', ['only' => ['create', 'store']]);
        $this->middleware('permission:poa-note-edit|poa-admin-manage', ['only' => ['edit', 'update']]);
        $this->middleware('permission:poa-note-delete|poa-admin-manage', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        $notes = POACountryNote::with('country')
            ->when($request->filled('country_id'), function ($query) use ($request) {
                $query->where('country_id', $request->input('country_id'));
            })
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('poa::admin.notes.index', [
            'notes' => $notes,
            'countries' => $this->countries(),
            'countryId' => $request->input('country_id'),
        ]);
    }

    public function create()
    {
        return view('poa::admin.notes.form', [
            'note' => new POACountryNote([
                'is_active' => true,
                'sort_order' => (int) POACountryNote::max('sort_order') + 1,
            ]),
            'countries' => $this->countries(),
        ]);
    }

    public function store(StorePOACountryNoteRequest $request)
    {
        $note = POACountryNote::create($this->payload($request));

        return redirect()
            ->route('poa.admin.notes.show', $note->id)
            ->with('success', 'Note created successfully.');
    }

    public function show(int $id)
    {
        $note = POACountryNote::with('country')->findOrFail($id);

        return view('poa::admin.notes.show', compact('note'));
    }

    public function edit(int $id)
    {
        $note = POACountryNote::findOrFail($id);

        return view('poa::admin.notes.form', [
            'note' => $note,
            'countries' => $this->countries(),
        ]);
    }

    public function update(UpdatePOACountryNoteRequest $request, int $id)
    {
        $note = POACountryNote::findOrFail($id);
        $note->update($this->payload($request));

        return redirect()
            ->route('poa.admin.notes.show', $note->id)
            ->with('success', 'Note updated successfully.');
    }

    public function destroy(int $id)
    {
        $note = POACountryNote::findOrFail($id);
        $note->delete();

        return redirect()
            ->route('poa.admin.notes.index')
            ->with('success', 'Note deleted successfully.');
    }

    protected function payload(StorePOACountryNoteRequest $request): array
    {
        return [
            'country_id' => $request->input('country_id'),
            'title_en' => $request->input('title_en'),
            'title_ar' => $request->input('title_ar'),
            'body_en' => $this->sanitizeNoteHtml((string) $request->input('body_en')),
            'body_ar' => $this->sanitizeNoteHtml((string) $request->input('body_ar')),
            'sort_order' => $request->input('sort_order', 0),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    protected function sanitizeNoteHtml(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }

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

    protected function countries()
    {
        return DB::table('countries')
            ->whereNull('deleted_at')
            ->orderBy('country_name')
            ->get(['id', 'country_name']);
    }
};
