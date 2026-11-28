<?php

namespace Modules\ClientPortal\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Modules\ClientPortal\Entities\PortalClientUpdate;
use Modules\ClientPortal\Entities\PortalClientUpdateAcknowledgement;

class UpdatesController extends Controller
{
    public function index()
    {
        $client = Auth::guard('client')->user();

        $updates = PortalClientUpdate::query()
            ->published()
            ->visibleTo($client)
            ->with(['acknowledgements' => function ($q) use ($client) {
                $q->where('portal_client_id', $client->id);
            }])
            ->orderByDesc('published_at')
            ->paginate(15);

        return view('clientportal::updates.index', compact('updates'));
    }

    public function show(PortalClientUpdate $update)
    {
        $client = Auth::guard('client')->user();
        abort_unless($update->isVisibleTo($client), 404);

        $acknowledgement = $update->acknowledgements()
            ->where('portal_client_id', $client->id)
            ->first();

        return view('clientportal::updates.show', compact('update', 'acknowledgement'));
    }

    public function acknowledge(Request $request, PortalClientUpdate $update)
    {
        $client = Auth::guard('client')->user();

        $request->validate([
            'understood' => 'accepted',
        ], [
            'understood.accepted' => __('clientportal::portal.update_must_confirm'),
        ]);

        if (! $update->isVisibleTo($client)) {
            return redirect()->route('client.updates.index')
                ->with('error', __('clientportal::portal.update_unavailable'));
        }

        PortalClientUpdateAcknowledgement::firstOrCreate(
            [
                'portal_client_update_id' => $update->id,
                'portal_client_id' => $client->id,
            ],
            [
                'acknowledged_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
            ]
        );

        Log::info('Portal client update acknowledged', [
            'update_id' => $update->id,
            'portal_client_id' => $client->id,
        ]);

        return redirect()
            ->back()
            ->with('success', __('clientportal::portal.update_thanks'));
    }
}
