<?php

namespace Modules\Litigation\Http\Controllers;

use App\Models\User;
use App\Models\TradeMarkTicket;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Modules\Litigation\Entities\LiCases;
use Modules\Litigation\Entities\LiOpponentTrademark;
use Modules\Litigation\Entities\LiOpponentTrademarkHistory;
use Modules\Litigation\Services\ReportFilter;


class OpponentTrademarkController extends Controller
{
    /**
     * Report columns that are not edited on the opponent trademark itself: they are read from the
     * linked case, falling back to the opponent's own (legacy) column when there is no case.
     */
    private const REPORT_COLUMNS = [
        'client'    => 'COALESCE(c.client_id, ot.client_id)',
        'user'      => 'COALESCE(c.attorney_id, ot.assigned_to)',
        'country'   => 'COALESCE(c.country_id, ot.country_id)',
        'methode'   => 'COALESCE(c.methode_id, ot.methode_id)',
        'procedure' => 'COALESCE(c.procedure_id, ot.procedure_id)',
        'associate' => 'COALESCE(c.associate_id, ot.associate_id)',
    ];

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:litigation-opponent-trademarks-list|litigation-opponent-trademarks-view', ['only' => ['index', 'show', 'trashed', 'reportSelect', 'reportResult']]);
        $this->middleware('permission:litigation-opponent-trademarks-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:litigation-opponent-trademarks-edit', ['only' => ['edit', 'update', 'storeHistory']]);
        $this->middleware('permission:litigation-opponent-trademarks-create|litigation-opponent-trademarks-edit', ['only' => ['trademarkSearch']]);
        $this->middleware('permission:litigation-opponent-trademarks-delete', ['only' => ['destroy', 'restore', 'forceDelete']]);
    }

    public function index(Request $request)
    {
        $query = LiOpponentTrademark::with(['case', 'relatedTrademark', 'client', 'methode', 'procedure', 'country', 'assignee']);

        if ($search = $request->get('search')) {
            $query->where(function ($sub) use ($search) {
                $sub->where('opponent_name', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('filing_no', 'like', "%{$search}%");
            });
        }

        $caseFilter = null;
        if ($caseId = $request->get('case_id')) {
            $query->where('case_id', $caseId);
            $caseFilter = LiCases::select('id', 'title')->find($caseId);
        }

        $trademarks = $query->latest()->paginate(15);

        return view('litigation::opponent-trademarks.index', [
            'trademarks'   => $trademarks,
            'showTrashed'  => false,
            'caseFilter'   => $caseFilter,
        ]);
    }

    public function trashed(Request $request)
    {
        $query = LiOpponentTrademark::onlyTrashed()->with(['case', 'relatedTrademark', 'client', 'methode', 'procedure', 'country', 'assignee']);

        if ($search = $request->get('search')) {
            $query->where(function ($sub) use ($search) {
                $sub->where('opponent_name', 'like', "%{$search}%")
                    ->orWhere('reference', 'like', "%{$search}%")
                    ->orWhere('filing_no', 'like', "%{$search}%");
            });
        }

        $caseFilter = null;
        if ($caseId = $request->get('case_id')) {
            $query->where('case_id', $caseId);
            $caseFilter = LiCases::select('id', 'title')->find($caseId);
        }

        $trademarks = $query->latest()->paginate(15);

        return view('litigation::opponent-trademarks.index', [
            'trademarks'  => $trademarks,
            'showTrashed' => true,
            'caseFilter'  => $caseFilter,
        ]);
    }

    public function create(Request $request)
    {
        return view(
            'litigation::opponent-trademarks.create',
            $this->formData($request->get('case_id'))
        );
    }

    /**
     * Fields editable from the opponent trademark form. Client, status, country, procedure and
     * assignee come from the linked case (see reportResult), so they are not edited here.
     */
    protected static function allowedOpponentTrademarkFields(): array
    {
        return [
            'reference', 'filing_no', 'filing_date', 'opponent_name', 'opponent_representative', 'case_id', 'class',
            'logo_path', 'document_link', 'related_trademark_id', 'description', 'client_comments', 'meta',
        ];
    }

    public function store(Request $request)
    {
        $data = $this->validateRequest($request);
        $data['meta'] = $request->input('meta', []);

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $this->storeLogoToPublic($request->file('logo'));
        }

        if ($request->hasFile('document')) {
            $data['document_link'] = $request->file('document')->store('opponent-trademarks/documents', 'public');
        }

        $data = array_intersect_key($data, array_flip(self::allowedOpponentTrademarkFields()));
        $trademark = LiOpponentTrademark::create($data);
        Log::info('Opponent trademark created', ['id' => $trademark->id, 'user' => auth()->id()]);

        return redirect()->route('litigation.opponent-trademarks.edit', $trademark->id)
            ->with('success', 'Opponent trademark created successfully');
    }

    public function show($id)
    {
        $relations = ['case', 'client', 'methode', 'procedure', 'country', 'assignee'];
        if (Schema::hasTable('li_opponent_trademark_histories')) {
            $relations[] = 'histories.author';
        }

        $opponentTrademark = LiOpponentTrademark::with($relations)->findOrFail($id);
        $histories = Schema::hasTable('li_opponent_trademark_histories')
            ? $opponentTrademark->histories()->with('author')->latest()->get()
            : collect();

        return view('litigation::opponent-trademarks.show', array_merge(
            [
                'opponentTrademark' => $opponentTrademark,
                'histories' => $histories,
            ],
            $this->formData($opponentTrademark->case_id, $opponentTrademark->related_trademark_id)
        ));
    }

    public function edit($id)
    {
        $relations = ['case', 'client', 'methode', 'procedure', 'country', 'assignee'];
        if (Schema::hasTable('li_opponent_trademark_histories')) {
            $relations[] = 'histories.author';
        }

        $opponentTrademark = LiOpponentTrademark::with($relations)->findOrFail($id);
        $histories = Schema::hasTable('li_opponent_trademark_histories')
            ? $opponentTrademark->histories()->with('author')->latest()->get()
            : collect();

        return view('litigation::opponent-trademarks.edit', array_merge(
            [
                'opponentTrademark' => $opponentTrademark,
                'histories' => $histories,
            ],
            $this->formData($opponentTrademark->case_id, $opponentTrademark->related_trademark_id)
        ));
    }

    public function update(Request $request, $id)
    {
        $trademark = LiOpponentTrademark::findOrFail($id);
        $data = $this->validateRequest($request, $trademark->id);
        $data['meta'] = $request->input('meta', []);

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $this->storeLogoToPublic($request->file('logo'), $trademark->logo_path);
        }

        if ($request->hasFile('document')) {
            if ($trademark->document_link) {
                Storage::disk('public')->delete($trademark->document_link);
            }
            $data['document_link'] = $request->file('document')->store('opponent-trademarks/documents', 'public');
        }

        $data = array_intersect_key($data, array_flip(self::allowedOpponentTrademarkFields()));
        $trademark->update($data);
        Log::info('Opponent trademark updated', ['id' => $trademark->id, 'user' => auth()->id()]);

        return redirect()->route('litigation.opponent-trademarks.edit', $trademark->id)
            ->with('success', 'Opponent trademark updated successfully');
    }

    public function destroy($id)
    {
        $trademark = LiOpponentTrademark::findOrFail($id);
        $trademark->delete();

        return redirect()->route('litigation.opponent-trademarks.index')
            ->with('success', 'Opponent trademark moved to trash');
    }

    public function restore($id)
    {
        $trademark = LiOpponentTrademark::onlyTrashed()->findOrFail($id);
        $trademark->restore();

        return redirect()->route('litigation.opponent-trademarks.index')
            ->with('success', 'Opponent trademark restored successfully');
    }

    public function forceDelete($id)
    {
        $trademark = LiOpponentTrademark::withTrashed()->findOrFail($id);

        if ($trademark->logo_path) {
            $this->deletePublicLogo($trademark->logo_path);
        }

        if ($trademark->document_link) {
            Storage::disk('public')->delete($trademark->document_link);
        }

        $trademark->forceDelete();

        return redirect()->route('litigation.opponent-trademarks.trashed')
            ->with('success', 'Opponent trademark permanently deleted');
    }

    public function storeHistory(Request $request, $id)
    {
        $trademark = LiOpponentTrademark::findOrFail($id);

        $data = $request->validate([
            'type'      => ['nullable', 'string', 'max:255'],
            'status'    => ['nullable', 'string', 'max:255'],
            'comment'   => ['nullable', 'string'],
            'attachment'=> ['nullable', 'file', 'max:5120'],
        ]);

        $historyData = [
            'opponent_trademark_id' => $trademark->id,
            'type'                  => $data['type'] ?? null,
            'status'                => $data['status'] ?? null,
            'comment'               => $data['comment'] ?? null,
            'added_by'              => auth()->id(),
        ];

        if ($request->hasFile('attachment')) {
            $historyData['file_path'] = $request->file('attachment')->store('opponent-trademarks/histories', 'public');
        }

        LiOpponentTrademarkHistory::create($historyData);

        return redirect()->route('litigation.opponent-trademarks.edit', $trademark->id)
            ->with('success', 'History entry added successfully');
    }

    protected function validateRequest(Request $request, $id = null): array
    {
        return $request->validate([
            'reference'              => ['nullable', 'string', 'max:255'],
            'opponent_name'          => ['required', 'string', 'max:255'],
            'opponent_representative'=> ['nullable', 'string', 'max:255'],
            'case_id'                => ['nullable', 'exists:li_cases,id'],
            'class'                  => ['nullable', 'string', 'max:255'],
            'filing_no'              => ['nullable', 'string', 'max:255'],
            'filing_date'            => ['nullable', 'date'],
            'logo'                   => ['nullable', 'image', 'max:2048'],
            'document'               => ['nullable', 'file', 'max:5120'],
            'related_trademark_id'   => ['nullable', 'exists:trade_mark_tickets,id'],
            'description'            => ['nullable', 'string'],
            'client_comments'        => ['nullable', 'string'],
        ]);
    }

    /**
     * Trademarks are searched over AJAX (see trademarkSearch), so only the selected one is loaded here.
     */
    protected function formData($prefillCaseId = null, $relatedTrademarkId = null): array
    {
        $selectedTrademarkId = old('related_trademark_id', $relatedTrademarkId);

        return [
            'cases'             => LiCases::orderBy('title')->get(['id', 'title']),
            'selectedTrademark' => $selectedTrademarkId
                ? TradeMarkTicket::find($selectedTrademarkId, ['id', 'trademark_name', 'aiptref'])
                : null,
            'prefillCaseId'     => $prefillCaseId,
        ];
    }

    /**
     * Select2 AJAX source for the "Related Trademark" field.
     */
    public function trademarkSearch(Request $request)
    {
        $term = trim((string) $request->get('q', ''));

        $trademarks = TradeMarkTicket::query()
            ->when($term !== '', function ($query) use ($term) {
                $query->where(function ($sub) use ($term) {
                    $sub->where('trademark_name', 'like', "%{$term}%")
                        ->orWhere('aiptref', 'like', "%{$term}%");
                });
            })
            ->orderBy('trademark_name')
            ->simplePaginate(20, ['id', 'trademark_name', 'aiptref'], 'page', max(1, (int) $request->get('page', 1)));

        return response()->json([
            'results' => $trademarks->getCollection()->map(fn ($trademark) => [
                'id'   => $trademark->id,
                'text' => $trademark->trademark_name . ' (' . $trademark->aiptref . ')',
            ])->values(),
            'pagination' => ['more' => $trademarks->hasMorePages()],
        ]);
    }

    protected function storeLogoToPublic($file, $existingFile = null)
    {
        // Use relative path like TradeMarksController for production compatibility
        $directory = 'public/OpponentImages';
        
        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        if ($existingFile) {
            $this->deletePublicLogo($existingFile);
        }

        $ext = $file->guessExtension() ?: 'jpg';
        $uniq = uniqid();
        $width = '';
        $height = '';
        $path = $file->getRealPath();
        if ($path && @getimagesize($path)) {
            $info = getimagesize($path);
            if (!empty($info[0]) && !empty($info[1])) {
                $width = (int) $info[0];
                $height = (int) $info[1];
            }
        }
        $filename = $width !== '' && $height !== ''
            ? $uniq . '_' . $width . '_' . $height . '.' . $ext
            : $uniq . '.' . $ext;
        $file->move($directory, $filename);

        return $filename;
    }

    protected function deletePublicLogo($filename)
    {
        // Use relative paths like TradeMarksController for production compatibility
        $base = basename($filename);
        $paths = [
            'public/OpponentImages/' . $base,
            'public/TradeMarksLogo/' . $base,
        ];

        foreach ($paths as $path) {
            if (File::exists($path)) {
                File::delete($path);
            }
        }
    }

    /**
     * Show the report selection page
     */
    public function reportSelect()
    {
        $countries = DB::table('li_countries')->get(['id', 'name']);
        $clients = DB::table('li_clients')->get(['id', 'client_name']);
        $methodes = DB::table('li_methodes')->get(['id', '_methode_name']);
        $users = User::withTrashed()->litigationAttorneys()->get(['id', 'name']);
        $procedures = DB::table('li_procedures')->get(['id', 'procedure_name']);
        $cases = DB::table('li_cases')->whereNull('deleted_at')->get(['id', 'title', 'aiptref']);

        return view('litigation::opponent-trademarks.report-select', compact(
            'countries', 'clients', 'methodes', 'users', 'procedures', 'cases'
        ));
    }

    /**
     * Generate the opponent trademarks report
     */
    public function reportResult(Request $request)
    {
        $query = DB::table('li_opponent_trademarks as ot')
            ->leftJoin('li_cases as c', 'ot.case_id', '=', 'c.id')
            ->leftJoin('li_clients as cl', 'cl.id', '=', DB::raw(self::REPORT_COLUMNS['client']))
            ->leftJoin('users as u', 'u.id', '=', DB::raw(self::REPORT_COLUMNS['user']))
            ->leftJoin('li_countries as co', 'co.id', '=', DB::raw(self::REPORT_COLUMNS['country']))
            ->leftJoin('li_methodes as m', 'm.id', '=', DB::raw(self::REPORT_COLUMNS['methode']))
            ->leftJoin('li_procedures as p', 'p.id', '=', DB::raw(self::REPORT_COLUMNS['procedure']))
            ->leftJoin('li_associates as a', 'a.id', '=', DB::raw(self::REPORT_COLUMNS['associate']))
            ->select(
                'ot.id',
                'ot.reference',
                'ot.opponent_name',
                'ot.opponent_representative',
                'ot.class',
                'ot.filing_no',
                'ot.filing_date',
                'ot.next_hearing_date',
                'ot.renewal_date',
                'ot.status_note',
                'ot.logo_path',
                'c.id as case_id',
                'c.title as case_title',
                'c.aiptref as case_aiptref',
                'cl.client_name',
                'u.name as assigned_to_name',
                'co.name as country_name',
                'm._methode_name as methode_name',
                'm.color as methode_color',
                'p.procedure_name',
                'a.associate_name'
            );

        // Apply filters
        (new ReportFilter([
            'country' => self::REPORT_COLUMNS['country'],
            'methode' => self::REPORT_COLUMNS['methode'],
            'client' => self::REPORT_COLUMNS['client'],
            'user' => self::REPORT_COLUMNS['user'],
            'procedure' => self::REPORT_COLUMNS['procedure'],
            'case' => 'ot.case_id',
            'date' => 'ot.filing_date',
            'created' => 'ot.created_at',
        ], ['1' => 'ot.opponent_name', '2' => 'ot.reference', '3' => 'ot.filing_no'], '1'))->apply($query, $request);


        // Order by filing date
        $query->orderBy('ot.filing_date', 'desc');

        // Get count before pagination
        $totalCount = $query->count();

        // Paginate results
        $trademarks = $query->paginate(15)->appends($request->query());

        return view('litigation::opponent-trademarks.report-result', compact('trademarks', 'totalCount'));
    }
}

