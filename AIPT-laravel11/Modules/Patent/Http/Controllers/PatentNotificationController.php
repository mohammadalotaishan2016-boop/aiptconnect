<?php

namespace Modules\Patent\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Patent\Services\PatentNotificationReadService;

class PatentNotificationController extends Controller
{
    public function __construct(
        protected PatentNotificationReadService $readService
    ) {
    }

    public function index(Request $request)
    {
        $canViewReads = $this->readService->canViewReadReceipts($request->user());
        $notifications = $this->readService->getUserNotifications($request->user()->id, 25);

        $readsByEvent = $canViewReads
            ? $this->readService->getReadsByEventGroupedByRole(collect($notifications->items())->pluck('id'))
            : [];

        return view('patent::notifications.index', compact('notifications', 'readsByEvent', 'canViewReads'));
    }

    public function show(Request $request, int $id)
    {
        $event = $this->readService->findEvent($id);
        abort_if(! $event, 404);

        $this->readService->recordRead($id, $request->user());

        $canViewReads = $this->readService->canViewReadReceipts($request->user());
        $readsByRole = $canViewReads ? $this->readService->getReadsGroupedByRole($id) : [];

        return view('patent::notifications.show', compact('event', 'readsByRole', 'canViewReads'));
    }

    public function open(Request $request, int $id)
    {
        $url = $this->readService->openEvent($id, $request->user());

        if ($url) {
            return redirect()->to($url);
        }

        return redirect()->route('patent.notifications.index');
    }

    public function unreadCount(Request $request)
    {
        return response()->json([
            'count' => $this->readService->getUnreadCount($request->user()->id),
        ]);
    }

    public function markAllRead(Request $request)
    {
        $this->readService->markAllRead($request->user()->id);

        return back()->with('success', __('All notifications marked as read.'));
    }
}
