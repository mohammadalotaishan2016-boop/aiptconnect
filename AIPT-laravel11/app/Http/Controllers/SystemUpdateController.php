<?php

namespace App\Http\Controllers;

use App\Models\SystemUpdate;
use App\Models\SystemUpdateAcknowledgement;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SystemUpdateController extends Controller
{
    public function __construct()
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:system-updates.manage', ['only' => ['store', 'create', 'manage', 'update', 'destroy', 'acknowledgements', 'edit', 'publish', 'unpublish']]);

        $this->middleware('auth');
    }

    private function canManage(): bool
    {
        $user = auth()->user();
        if (!$user) {
            return false;
        }

        if ((int) $user->role_id === 1) {
            return true;
        }

        try {
            if ($user->can('system-updates.manage')) {
                return true;
            }
        } catch (\Throwable $e) {
            // permission may not exist yet
        }

        return method_exists($user, 'canViaLegacyRole')
            && $user->canViaLegacyRole('system-updates.manage');
    }

    private function abortUnlessCanManage(): void
    {
        if (!$this->canManage()) {
            abort(403, 'You are not allowed to manage system updates.');
        }
    }

    /** User-facing list of published updates */
    public function index()
    {
        $updates = SystemUpdate::query()
            ->published()
            ->with(['acknowledgements' => function ($q) {
                $q->where('user_id', auth()->id());
            }])
            ->orderByDesc('published_at')
            ->paginate(15);

        return view('system-updates.index', compact('updates'));
    }

    public function show(SystemUpdate $systemUpdate)
    {
        if (!$systemUpdate->is_published && !$this->canManage()) {
            abort(404);
        }

        $acknowledged = $systemUpdate->isAcknowledgedBy(auth()->user());

        return view('system-updates.show', compact('systemUpdate', 'acknowledged'));
    }

    public function acknowledge(Request $request, SystemUpdate $systemUpdate)
    {
        $request->validate([
            'understood' => 'accepted',
        ], [
            'understood.accepted' => 'Please confirm that you understand this update.',
        ]);

        if (!$systemUpdate->is_published || !$systemUpdate->published_at || $systemUpdate->published_at->isFuture()) {
            return redirect()->back()->with('error', 'This update is not available.');
        }

        SystemUpdateAcknowledgement::firstOrCreate(
            [
                'system_update_id' => $systemUpdate->id,
                'user_id' => auth()->id(),
            ],
            [
                'acknowledged_at' => now(),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
            ]
        );

        Log::info('System update acknowledged', [
            'update_id' => $systemUpdate->id,
            'user_id' => auth()->id(),
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json(['ok' => true]);
        }

        return redirect()
            ->back()
            ->with('success', 'Thank you. Your confirmation has been recorded.');
    }

    /** Admin list */
    public function manage()
    {
        $this->abortUnlessCanManage();

        $updates = SystemUpdate::query()
            ->withCount('acknowledgements')
            ->with('creator')
            ->orderByDesc('id')
            ->paginate(20);

        $activeUsers = User::query()->whereNull('deleted_at')->count();

        return view('system-updates.manage', compact('updates', 'activeUsers'));
    }

    public function create()
    {
        $this->abortUnlessCanManage();

        $moduleOptions = SystemUpdate::availableModuleOptions();

        return view('system-updates.create', compact('moduleOptions'));
    }

    public function store(Request $request)
    {
        $this->abortUnlessCanManage();

        $data = $this->validated($request);
        $data['module_label'] = array_values(array_filter(
            array_map('trim', $request->input('module_label', []) ?: []),
            fn ($v) => $v !== ''
        ));
        if (empty($data['module_label'])) {
            $data['module_label'] = null;
        }
        $data['created_by'] = auth()->id();
        $data['requires_acknowledgement'] = $request->boolean('requires_acknowledgement');
        $data['is_published'] = $request->boolean('is_published');
        $data['published_at'] = $data['is_published'] ? ($data['published_at'] ?? now()) : null;

        $update = SystemUpdate::create($data);

        return redirect()
            ->route('system-updates.manage')
            ->with('success', 'System update created' . ($update->is_published ? ' and published.' : '.'));
    }

    public function edit(SystemUpdate $systemUpdate)
    {
        $this->abortUnlessCanManage();

        $moduleOptions = SystemUpdate::availableModuleOptions();

        return view('system-updates.edit', compact('systemUpdate', 'moduleOptions'));
    }

    public function update(Request $request, SystemUpdate $systemUpdate)
    {
        $this->abortUnlessCanManage();

        $data = $this->validated($request);
        $data['module_label'] = array_values(array_filter(
            array_map('trim', $request->input('module_label', []) ?: []),
            fn ($v) => $v !== ''
        ));
        if (empty($data['module_label'])) {
            $data['module_label'] = null;
        }
        $data['requires_acknowledgement'] = $request->boolean('requires_acknowledgement');
        $wasPublished = $systemUpdate->is_published;
        $data['is_published'] = $request->boolean('is_published');

        if ($data['is_published']) {
            $data['published_at'] = $data['published_at']
                ?? $systemUpdate->published_at
                ?? now();
        } else {
            $data['published_at'] = null;
        }

        $systemUpdate->update($data);

        $msg = 'System update saved.';
        if (!$wasPublished && $systemUpdate->is_published) {
            $msg = 'System update published. Users will be asked to confirm.';
        }

        return redirect()
            ->route('system-updates.manage')
            ->with('success', $msg);
    }

    public function destroy(SystemUpdate $systemUpdate)
    {
        $this->abortUnlessCanManage();
        $systemUpdate->delete();

        return redirect()
            ->route('system-updates.manage')
            ->with('success', 'System update deleted.');
    }

    public function publish(SystemUpdate $systemUpdate)
    {
        $this->abortUnlessCanManage();

        $systemUpdate->update([
            'is_published' => true,
            'published_at' => $systemUpdate->published_at ?? now(),
        ]);

        return redirect()->back()->with('success', 'Update published.');
    }

    public function unpublish(SystemUpdate $systemUpdate)
    {
        $this->abortUnlessCanManage();

        $systemUpdate->update([
            'is_published' => false,
            'published_at' => null,
        ]);

        return redirect()->back()->with('success', 'Update unpublished.');
    }

    /** Who confirmed / who did not */
    public function acknowledgements(SystemUpdate $systemUpdate)
    {
        $this->abortUnlessCanManage();

        $acks = $systemUpdate->acknowledgements()
            ->with('user')
            ->orderByDesc('acknowledged_at')
            ->get();

        $ackedUserIds = $acks->pluck('user_id')->all();

        $pendingUsers = User::query()
            ->whereNull('deleted_at')
            ->when(!empty($ackedUserIds), fn ($q) => $q->whereNotIn('id', $ackedUserIds))
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email', 'role_id']);

        return view('system-updates.acknowledgements', compact('systemUpdate', 'acks', 'pendingUsers'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => 'required|string|max:255',
            'summary' => 'required|string|max:500',
            'body' => 'required|string|max:20000',
            'module_label' => 'nullable|array',
            'module_label.*' => 'string|max:100',
            'published_at' => 'nullable|date',
        ]);
    }
}
