<?php

namespace Modules\ClientPortal\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Modules\ClientPortal\Entities\PortalClient;
use Modules\ClientPortal\Entities\PortalClientUpdate;
use Modules\ClientPortal\Support\ArabicCountryNames;
use Modules\ClientPortal\Support\ClientUpdateBulletin;
use Symfony\Component\HttpFoundation\Response;

class ClientUpdateController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:client-portal-admin-dashboard|client-portal-clients-list|client-portal-clients-view|client-portal-clients-edit|client-portal-notifications-send');
    }

    public function index()
    {
        $updates = PortalClientUpdate::query()
            ->withCount(['acknowledgements', 'targets'])
            ->with('creator')
            ->orderByRaw('published_at IS NULL')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(20);

        $clientCount = PortalClient::query()->count();

        return view('clientportal::admin.updates.index', compact('updates', 'clientCount'));
    }

    public function create(Request $request)
    {
        $clients = $this->clientOptions();
        $countries = $this->countryOptions();
        $selectedIds = array_map('intval', (array) $request->input('clients', []));

        return view('clientportal::admin.updates.create', compact('clients', 'countries', 'selectedIds'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = auth()->id();
        $data['requires_acknowledgement'] = $request->boolean('requires_acknowledgement');
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published'] ? ($data['published_at'] ?? now()) : null;

        $update = PortalClientUpdate::create($data);
        $this->syncTargets($update, $request);

        return redirect()
            ->route('admin.client-portal.updates.index')
            ->with('success', 'Client update created' . ($update->is_published ? ' and published.' : '.'));
    }

    public function show(PortalClientUpdate $update)
    {
        $update->load(['creator', 'targets.client'])->loadCount('acknowledgements');

        $recipientCount = $update->audience === 'selected'
            ? $update->targets->count()
            : PortalClient::query()->count();

        return view('clientportal::admin.updates.show', compact('update', 'recipientCount'));
    }

    public function pdf(Request $request, PortalClientUpdate $update): Response
    {
        $update->load('country');
        $includeDetails = $request->query('content') !== 'summary';

        return ClientUpdateBulletin::download($update, $includeDetails);
    }

    public function pdfSummary(Request $request): Response
    {
        $ids = collect((array) $request->input('ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return redirect()
                ->route('admin.client-portal.updates.index')
                ->with('error', 'Select at least one update to download the summary PDF.');
        }

        $found = PortalClientUpdate::query()
            ->with('country')
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        $updates = $ids
            ->map(fn ($id) => $found->get($id))
            ->filter()
            ->values();

        if ($updates->isEmpty()) {
            return redirect()
                ->route('admin.client-portal.updates.index')
                ->with('error', 'Those updates could not be found.');
        }

        return ClientUpdateBulletin::downloadMany($updates, false);
    }

    public function edit(PortalClientUpdate $update)
    {
        $clients = $this->clientOptions();
        $countries = $this->countryOptions();
        $selectedIds = $update->targets()->pluck('portal_client_id')->map(fn ($id) => (int) $id)->all();

        return view('clientportal::admin.updates.edit', compact('update', 'clients', 'countries', 'selectedIds'));
    }

    public function update(Request $request, PortalClientUpdate $update)
    {
        $data = $this->validated($request);
        $data['requires_acknowledgement'] = $request->boolean('requires_acknowledgement');
        $wasPublished = $update->is_published;
        $data['is_published'] = $request->boolean('is_published');

        if ($data['is_published']) {
            $data['published_at'] = $data['published_at'] ?? $update->published_at ?? now();
        } else {
            $data['published_at'] = null;
        }

        $update->update($data);
        $this->syncTargets($update, $request);

        $message = 'Client update saved.';
        if (! $wasPublished && $update->is_published) {
            $message = 'Client update published. The selected clients will be asked to confirm.';
        }

        return redirect()
            ->route('admin.client-portal.updates.index')
            ->with('success', $message);
    }

    public function destroy(PortalClientUpdate $update)
    {
        $update->delete();

        return redirect()
            ->route('admin.client-portal.updates.index')
            ->with('success', 'Client update deleted.');
    }

    public function publish(PortalClientUpdate $update)
    {
        $update->update([
            'is_published' => true,
            'published_at' => $update->published_at ?? now(),
        ]);

        return redirect()->back()->with('success', 'Update published.');
    }

    public function unpublish(PortalClientUpdate $update)
    {
        $update->update([
            'is_published' => false,
            'published_at' => null,
        ]);

        return redirect()->back()->with('success', 'Update unpublished.');
    }

    public function acknowledgements(PortalClientUpdate $update)
    {
        $acks = $update->acknowledgements()
            ->with('client')
            ->orderByDesc('acknowledged_at')
            ->get();

        $ackedIds = $acks->pluck('portal_client_id')->all();

        $pendingQuery = $update->audience === 'selected'
            ? PortalClient::query()->whereIn('id', $update->targets()->pluck('portal_client_id'))
            : PortalClient::query();

        $pendingClients = $pendingQuery
            ->when($ackedIds !== [], fn ($q) => $q->whereNotIn('id', $ackedIds))
            ->orderBy('company_name')
            ->orderBy('username')
            ->get(['id', 'username', 'email', 'company_name', 'status']);

        return view('clientportal::admin.updates.acknowledgements', compact('update', 'acks', 'pendingClients'));
    }

    private function countryOptions()
    {
        return DB::table('countries')
            ->whereNull('deleted_at')
            ->orderBy('country_name')
            ->get(['id', 'country_name', 'code'])
            ->map(function ($country) {
                $arabic = ArabicCountryNames::label($country->country_name);
                $country->bulletin_label = $arabic
                    ? $arabic.' — '.$country->country_name
                    : $country->country_name;

                return $country;
            })
            ->sortBy('bulletin_label')
            ->values();
    }

    private function clientOptions()
    {
        return PortalClient::query()
            ->orderBy('company_name')
            ->orderBy('username')
            ->get(['id', 'username', 'email', 'company_name', 'contact_person', 'status']);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'section_label' => 'nullable|string|max:255',
            'country_id' => 'nullable|integer|exists:countries,id',
            'summary' => 'required|string|max:500',
            'body' => 'required|string|max:20000',
            'audience' => 'required|in:all,selected',
            'client_ids' => 'exclude_unless:audience,selected|required|array|min:1',
            'client_ids.*' => ['integer', Rule::exists('portal_clients', 'id')->whereNull('deleted_at')],
            'published_at' => 'nullable|date',
        ]);

        unset($data['client_ids']);

        return $data;
    }

    private function syncTargets(PortalClientUpdate $update, Request $request): void
    {
        if ($update->audience !== 'selected') {
            $update->targets()->delete();

            return;
        }

        $ids = array_values(array_unique(array_map('intval', (array) $request->input('client_ids', []))));
        $update->targets()->whereNotIn('portal_client_id', $ids)->delete();

        $existing = $update->targets()->pluck('portal_client_id')->map(fn ($id) => (int) $id)->all();
        foreach (array_diff($ids, $existing) as $id) {
            $update->targets()->create(['portal_client_id' => $id]);
        }
    }
}
