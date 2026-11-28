<?php

namespace Modules\TaskOps\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\TaskOps\Entities\TaskTemplate;
use Modules\TaskOps\Entities\WorkItem;
use Modules\TaskOps\Entities\WorkItemChecklistItem;
use Modules\TaskOps\Entities\WorkItemComment;
use Modules\TaskOps\Entities\WorkItemCommentAttachment;
use Modules\TaskOps\Entities\WorkItemReview;
use Modules\TaskOps\Events\WorkItemUpdated;
use Modules\TaskOps\Http\Requests\AssignWorkItemRequest;
use Modules\TaskOps\Http\Requests\StoreWorkItemCommentRequest;
use Modules\TaskOps\Http\Requests\StoreWorkItemRequest;
use Modules\TaskOps\Http\Requests\StoreWorkItemReviewRequest;
use Modules\TaskOps\Http\Requests\TransitionWorkItemRequest;
use Modules\TaskOps\Http\Requests\UpdateWorkItemRequest;
use Modules\TaskOps\Notifications\WorkItemActivityNotification;
use Modules\TaskOps\Notifications\WorkItemAssignedNotification;
use Modules\TaskOps\Notifications\WorkItemStatusNotification;
use Modules\TaskOps\Support\TaskOpsNotificationRecipients;
use Modules\TaskOps\Services\SubjectResolver;
use Modules\TaskOps\Services\TaskOpsOutboundNotifier;
use Modules\TaskOps\Services\TaskOpsService;
use Modules\TaskOps\Services\TaskOpsTimerService;
use Modules\TaskOps\Services\WorkDomainResolver;
use Modules\TaskOps\Support\SubjectLinkPresenter;
use Modules\TaskOps\Services\TaskOpsHrEmployeeStats;
use Modules\TaskOps\Services\TaskOpsHubAnalytics;

class WorkItemController extends Controller
{
    public function __construct(
        protected TaskOpsService $taskOpsService,
        protected TaskOpsOutboundNotifier $outboundNotifier
    ) {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:taskops-work-item-view', ['only' => ['goByReference', 'myWork']]);
        $this->middleware('permission:taskops-work-item-assign', ['only' => ['assign']]);
        $this->middleware('permission:taskops-work-item-edit', ['only' => ['toggleChecklistItem', 'toggleWorkDomain']]);
        $this->middleware('permission:taskops-work-item-comment', ['only' => ['storeComment', 'downloadCommentAttachment']]);
        $this->middleware('permission:taskops-work-item-review', ['only' => ['storeReview']]);
        $this->middleware('permission:taskops-work-item-transition', ['only' => ['transition']]);

        $this->middleware('permission:taskops-work-item-list')->only(['index', 'kanban']);
        $this->middleware('permission:taskops-dashboard-view')->only(['hub', 'myInsights']);
        $this->middleware('permission:taskops-work-item-create')->only(['create', 'store']);
        $this->middleware('permission:taskops-work-item-view')->only(['show']);
        $this->middleware('permission:taskops-work-item-edit')->only(['edit', 'update']);
        $this->middleware('permission:taskops-work-item-delete')->only(['destroy']);
    }

    public function hub(Request $request)
    {
        $base = WorkItem::query()->forDomain($request->get('domain'));

        $stats = [
            'total_open' => (clone $base)->open()->count(),
            'overdue' => (clone $base)->overdue()->count(),
            'urgent' => (clone $base)->open()->where('priority', 'urgent')->count(),
            'in_review' => (clone $base)->where('status', 'review')->count(),
        ];

        $workload = (clone $base)
            ->open()
            ->select('assignee_id', DB::raw('count(*) as c'))
            ->groupBy('assignee_id')
            ->orderByDesc('c')
            ->limit(10)
            ->get();

        $ids = $workload->pluck('assignee_id')->filter()->values();
        $users = $ids->isNotEmpty()
            ? User::query()->whereIn('id', $ids->all())->get()->keyBy('id')
            : collect();

        $workDomains = config('taskops.work_domains', []);
        $selectedDomain = $request->get('domain', 'all');

        $atRiskItems = (clone $base)
            ->open()
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now()->copy()->addHours(72))
            ->with(['assignee', 'workDomains'])
            ->orderByRaw('CASE WHEN due_at < ? THEN 0 ELSE 1 END', [now()])
            ->orderBy('due_at')
            ->limit(15)
            ->get();

        $hubAnalytics = app(TaskOpsHubAnalytics::class);
        $hubStoryLines = $hubAnalytics->storyLines(clone $base);
        $hubHeatWeek = $hubAnalytics->heatWeek(clone $base);
        $stuckItems = $hubAnalytics->stuckItems(clone $base);
        $churnItems = $hubAnalytics->highChurnItems(clone $base);

        return view('taskops::hub', compact(
            'stats',
            'workload',
            'users',
            'workDomains',
            'selectedDomain',
            'atRiskItems',
            'hubStoryLines',
            'hubHeatWeek',
            'stuckItems',
            'churnItems'
        ));
    }

    public function myInsights(Request $request, TaskOpsHrEmployeeStats $hrStats)
    {
        $taskopsStats = $hrStats->forUser(auth()->id());
        $workDomains = config('taskops.work_domains', []);
        $selectedDomain = $request->get('domain', 'all');

        $uid = (int) auth()->id();
        $focusBase = WorkItem::query()->forDomain($request->get('domain'))->where('assignee_id', $uid)->open();
        $focusOpen = (clone $focusBase)->count();
        $focusStirred = $focusOpen > 0
            ? (clone $focusBase)->where('updated_at', '>=', now()->subDays(7))->count()
            : 0;
        $focusScorePct = $focusOpen > 0 ? (int) round(100 * $focusStirred / $focusOpen) : null;

        return view('taskops::my-insights', compact(
            'taskopsStats',
            'workDomains',
            'selectedDomain',
            'focusOpen',
            'focusStirred',
            'focusScorePct'
        ));
    }

    public function goByReference(Request $request)
    {
        $ref = trim((string) $request->get('ref', ''));
        $domain = $request->get('domain');
        $domainParam = ($domain !== null && $domain !== '' && $domain !== 'all') ? ['domain' => $domain] : [];
        $fallback = route('taskops.hub', $domainParam);

        if ($ref === '') {
            return redirect()->to($fallback)->withErrors(['ref' => 'Enter a work item reference.']);
        }

        $intent = strtolower($ref);
        if (in_array($intent, ['assign:me', 'mine', 'my tasks'], true)) {
            return redirect()->route('taskops.work-items.index', array_merge(['assignee_id' => auth()->id()], $domainParam));
        }
        if (str_starts_with($intent, 'domain:')) {
            $d = trim(substr($ref, strlen('domain:')));

            return redirect()->route('taskops.hub', array_filter(['domain' => $d !== '' ? $d : 'all']));
        }
        if (in_array($intent, ['due:today', 'due today', 'today'], true)) {
            return redirect()->route('taskops.work-items.index', array_merge(['due_today' => 1], $domainParam));
        }

        $workItem = WorkItem::query()->where('reference', $ref)->first();
        if (! $workItem) {
            return redirect()->to($fallback)->withErrors(['ref' => 'No work item found for that reference.']);
        }

        $this->authorize('view', $workItem);

        return redirect()->route('taskops.work-items.show', $workItem);
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', WorkItem::class);

        $query = WorkItem::with(['assignee', 'creator', 'subject', 'workDomains'])
            ->forDomain($request->get('domain'))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->priority, fn ($q, $p) => $q->where('priority', $p))
            ->when($request->assignee_id, fn ($q, $id) => $q->where('assignee_id', $id))
            ->when($request->boolean('unassigned'), fn ($q) => $q->whereNull('assignee_id'))
            ->when($request->boolean('overdue'), fn ($q) => $q->overdue())
            ->when($request->boolean('due_today'), fn ($q) => $q->whereDate('due_at', now()->toDateString()))
            ->when($request->q, fn ($q, $term) => $q->where(function ($qq) use ($term) {
                $like = '%'.$term.'%';
                $qq->where('title', 'like', $like)
                    ->orWhere('reference', 'like', $like);
            }));

        $items = $query->orderByDesc('updated_at')->paginate(25)->withQueryString();

        $workDomains = config('taskops.work_domains', []);

        return view('taskops::work-items.index', compact('items', 'workDomains'));
    }

    public function myWork(Request $request)
    {
        $userId = auth()->id();
        $items = WorkItem::with(['creator', 'subject'])
            ->forDomain($request->get('domain'))
            ->where('assignee_id', $userId)
            ->open()
            ->orderByRaw('CASE priority WHEN "urgent" THEN 1 WHEN "high" THEN 2 WHEN "medium" THEN 3 ELSE 4 END')
            ->orderBy('due_at')
            ->paginate(30)
            ->withQueryString();

        $workDomains = config('taskops.work_domains', []);

        return view('taskops::work-items.my-work', compact('items', 'workDomains'));
    }

    public function kanban(Request $request)
    {
        $statuses = config('taskops.statuses', []);
        $columns = [];
        foreach ($statuses as $status) {
            $columns[$status] = WorkItem::with(['assignee', 'creator', 'subject', 'workDomains'])
                ->forDomain($request->get('domain'))
                ->where('status', $status)
                ->orderByRaw('CASE priority WHEN "urgent" THEN 1 WHEN "high" THEN 2 WHEN "medium" THEN 3 ELSE 4 END')
                ->orderBy('due_at')
                ->limit(200)
                ->get();
        }

        $workDomains = config('taskops.work_domains', []);
        $selectedDomain = $request->get('domain', 'all');
        $kanbanWipSoftLimit = (int) config('taskops.kanban_column_soft_limit', 25);

        return view('taskops::work-items.kanban', compact('columns', 'statuses', 'workDomains', 'selectedDomain', 'kanbanWipSoftLimit'));
    }

    public function create(Request $request)
    {
        $this->authorize('create', WorkItem::class);

        $subjectType = $request->get('subject_type');
        $subjectId = $request->get('subject_id');
        $domainKeys = array_keys(config('taskops.work_domains', []));

        $workDomainsPreset = $request->input('work_domains');
        if (! is_array($workDomainsPreset)) {
            $workDomainsPreset = [];
        }
        $legacy = $request->input('work_domain');
        if (is_string($legacy) && $legacy !== '' && in_array($legacy, $domainKeys, true)) {
            $workDomainsPreset[] = $legacy;
        }
        $listFilterDomain = $request->get('domain');
        if (
            $workDomainsPreset === []
            && $listFilterDomain !== null && $listFilterDomain !== '' && $listFilterDomain !== 'all'
            && in_array($listFilterDomain, $domainKeys, true)
        ) {
            $workDomainsPreset[] = $listFilterDomain;
        }
        $fromSubject = WorkDomainResolver::domainFromSubjectType($subjectType);
        if ($fromSubject !== null && in_array($fromSubject, $domainKeys, true)) {
            $workDomainsPreset[] = $fromSubject;
        }
        $workDomainsPreset = array_values(array_unique(array_filter(
            $workDomainsPreset,
            fn ($k) => is_string($k) && in_array($k, $domainKeys, true)
        )));
        if ($workDomainsPreset === []) {
            $workDomainsPreset = ['general'];
        }
        $templates = \Modules\TaskOps\Entities\ChecklistTemplate::orderBy('name')->get();
        $workDomains = config('taskops.work_domains', []);

        $taskTemplates = TaskTemplate::query()
            ->with(['department', 'checklistLines'])
            ->forWorkItemCreateForm(auth()->user())
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        $taskTemplatesPayload = $taskTemplates->mapWithKeys(function (TaskTemplate $t) {
            return [
                $t->id => [
                    'default_title' => $t->default_title,
                    'default_description' => $t->default_description,
                    'default_priority' => $t->default_priority,
                    'default_work_domain' => $t->default_work_domain,
                    'due_relative_minutes' => $t->due_relative_minutes,
                    'expected_duration_minutes' => $t->expected_duration_minutes,
                    'require_assignee' => (bool) $t->require_assignee,
                    'checklist_template_id' => $t->checklist_template_id,
                    'dynamic_checklist_labels' => $t->checklistLines->pluck('label')->values()->all(),
                ],
            ];
        });

        return view('taskops::work-items.create', compact(
            'subjectType',
            'subjectId',
            'workDomainsPreset',
            'templates',
            'workDomains',
            'taskTemplates',
            'taskTemplatesPayload'
        ));
    }

    public function store(StoreWorkItemRequest $request)
    {
        [$subjectClass, $subjectId] = SubjectResolver::resolve(
            $request->input('subject_type'),
            $request->input('subject_id')
        );

        $status = $request->input('status', 'triage');

        $item = DB::transaction(function () use ($request, $subjectClass, $subjectId, $status) {
            $ref = $this->taskOpsService->generateReference();

            $expectedMinutes = $request->input('expected_duration_minutes');
            if (($expectedMinutes === null || $expectedMinutes === '') && $request->filled('task_template_id')) {
                $tplForExpected = TaskTemplate::find($request->integer('task_template_id'));
                $expectedMinutes = $tplForExpected?->expected_duration_minutes;
            }
            $expectedMinutes = ($expectedMinutes !== null && $expectedMinutes !== '')
                ? (int) $expectedMinutes
                : null;

            $data = [
                'reference' => $ref,
                'title' => $request->title,
                'description' => $request->description,
                'status' => $status,
                'priority' => $request->priority,
                'assignee_id' => $request->assignee_id,
                'created_by' => auth()->id(),
                'due_at' => $request->due_at,
                'expected_duration_minutes' => $expectedMinutes,
                'checklist_template_id' => $request->checklist_template_id,
                'task_template_id' => $request->filled('task_template_id') ? $request->integer('task_template_id') : null,
            ];

            $morphKey = null;
            if ($subjectClass && $subjectId) {
                $key = array_search($subjectClass, \Illuminate\Database\Eloquent\Relations\Relation::morphMap(), true);
                if ($key !== false) {
                    $data['subject_type'] = $key;
                    $data['subject_id'] = $subjectId;
                    $morphKey = $key;
                }
            }

            $domainKeysResolved = WorkDomainResolver::resolveMany($morphKey, $request->input('work_domains'));

            $workItem = WorkItem::create($data);

            $this->taskOpsService->syncWorkDomains($workItem, $domainKeysResolved);

            $this->taskOpsService->logActivity(
                $workItem,
                'created',
                'Work item created',
                null,
                ['reference' => $ref, 'status' => $status, 'work_domains' => $domainKeysResolved],
                auth()->id()
            );

            $this->taskOpsService->applyChecklistTemplate($workItem, $request->integer('checklist_template_id') ?: null);

            if ($request->filled('task_template_id')) {
                $taskTemplate = TaskTemplate::with('checklistLines')->find($request->integer('task_template_id'));
                if ($taskTemplate && $taskTemplate->checklistLines->isNotEmpty()) {
                    $this->taskOpsService->applyTaskTemplateChecklistLines($workItem, $taskTemplate);
                }
            }

            $this->taskOpsService->applyAdhocChecklistLines($workItem, $request->input('checklist_extra_lines'));

            if ($workItem->assignee_id) {
                $this->notifyAssignmentAware($workItem);
                $this->outboundNotifier->notifyAssigneeIfConfigured($workItem);
            }

            $this->dispatchWorkItemUpdated($workItem);

            return $workItem;
        });

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'work_item' => $item]);
        }

        return redirect()->route('taskops.work-items.show', $item)
            ->with('success', 'Work item created.');
    }

    public function show(WorkItem $workItem)
    {
        $this->authorize('view', $workItem);

        $workItem->load([
            'assignee',
            'creator',
            'subject',
            'taskTemplate',
            'recurringSeries',
            'workDomains',
            'checklistItems.doneByUser',
            'reviews.reviewer',
            'comments' => fn ($q) => $q->orderBy('created_at')->with(['user', 'attachments']),
            'activities' => fn ($q) => $q->orderByDesc('created_at')->with('performer'),
        ]);

        $subjectLink = SubjectLinkPresenter::present($workItem->subject);

        $timerService = app(TaskOpsTimerService::class);
        $activeTimer = $timerService->activeEntryForUserOnWorkItem((int) auth()->id(), $workItem);
        $timeEntries = $workItem->timeEntries()
            ->with('user')
            ->whereNotNull('ended_at')
            ->orderByDesc('ended_at')
            ->limit(30)
            ->get();
        $totalTimeSpentSeconds = $workItem->totalTimeSpentSeconds();

        $activityAssigneeIds = $workItem->activities->flatMap(function ($a) {
            $ids = [];
            foreach (['old_values', 'new_values'] as $prop) {
                $v = $a->{$prop};
                if (! is_array($v) || empty($v['assignee_id'])) {
                    continue;
                }
                $ids[] = (int) $v['assignee_id'];
            }

            return $ids;
        })->unique()->filter()->values();

        $activityAssigneeNames = $activityAssigneeIds->isEmpty()
            ? collect()
            : User::query()->whereIn('id', $activityAssigneeIds->all())->pluck('name', 'id');

        return view('taskops::work-items.show', compact(
            'workItem',
            'subjectLink',
            'activeTimer',
            'timeEntries',
            'totalTimeSpentSeconds',
            'activityAssigneeNames'
        ));
    }

    public function edit(WorkItem $workItem)
    {
        $this->authorize('update', $workItem);

        $workItem->load('workDomains');
        $templates = \Modules\TaskOps\Entities\ChecklistTemplate::orderBy('name')->get();
        $workDomains = config('taskops.work_domains', []);

        return view('taskops::work-items.edit', compact('workItem', 'templates', 'workDomains'));
    }

    public function update(UpdateWorkItemRequest $request, WorkItem $workItem)
    {
        [$subjectClass, $subjectId] = SubjectResolver::resolve(
            $request->input('subject_type'),
            $request->input('subject_id')
        );

        DB::transaction(function () use ($request, $workItem, $subjectClass, $subjectId) {
            $oldAssignee = $workItem->assignee_id;

            $workItem->load('workDomains');

            $payload = $request->only(['title', 'description', 'priority', 'assignee_id', 'due_at']);
            if ($request->has('expected_duration_minutes')) {
                $payload['expected_duration_minutes'] = $request->filled('expected_duration_minutes')
                    ? (int) $request->input('expected_duration_minutes')
                    : null;
            }

            if ($request->has('subject_type') || $request->has('subject_id')) {
                if ($subjectClass && $subjectId) {
                    $key = array_search($subjectClass, \Illuminate\Database\Eloquent\Relations\Relation::morphMap(), true);
                    if ($key !== false) {
                        $payload['subject_type'] = $key;
                        $payload['subject_id'] = $subjectId;
                    }
                } else {
                    $payload['subject_type'] = null;
                    $payload['subject_id'] = null;
                }
            }

            $effectiveMorph = array_key_exists('subject_type', $payload)
                ? $payload['subject_type']
                : $workItem->subject_type;

            $domainKeysResolved = WorkDomainResolver::resolveForUpdateMany(
                $effectiveMorph,
                $request->input('work_domains'),
                $workItem
            );

            $workItem->update($payload);
            $workItem->refresh();

            $this->taskOpsService->syncWorkDomains($workItem, $domainKeysResolved);

            $payloadForLog = array_merge($payload, ['work_domains' => $domainKeysResolved]);

            $this->taskOpsService->logActivity(
                $workItem,
                'updated',
                'Work item updated',
                null,
                $payloadForLog,
                auth()->id()
            );

            if ($workItem->assignee_id !== $oldAssignee && $workItem->assignee_id) {
                $this->notifyAssignmentAware($workItem);
                $this->outboundNotifier->notifyAssigneeIfConfigured($workItem);
            }

            $this->dispatchWorkItemUpdated($workItem);
        });

        if ($request->wantsJson()) {
            return response()->json(['success' => true]);
        }

        return redirect()->route('taskops.work-items.show', $workItem)
            ->with('success', 'Saved.');
    }

    public function destroy(WorkItem $workItem)
    {
        $this->authorize('delete', $workItem);
        $workItem->delete();

        return redirect()->route('taskops.work-items.index')
            ->with('success', 'Work item deleted.');
    }

    public function transition(TransitionWorkItemRequest $request, WorkItem $workItem)
    {
        $old = $workItem->status;
        $item = $this->taskOpsService->transition(
            $workItem,
            $request->input('status'),
            auth()->id(),
            $request->input('note')
        );

        $this->notifyStatusWatchers($item, $old, $request->input('status'));

        $this->dispatchWorkItemUpdated($item);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'status' => $item->status]);
        }

        return back()->with('success', 'Status updated.');
    }

    public function assign(AssignWorkItemRequest $request, WorkItem $workItem)
    {
        $old = $workItem->assignee_id;
        $item = $this->taskOpsService->assign(
            $workItem,
            $request->integer('assignee_id') ?: null,
            auth()->id(),
            $request->input('handoff_note')
        );

        if ($item->assignee_id && $item->assignee_id !== $old) {
            $this->notifyAssignmentAware($item);
            $this->outboundNotifier->notifyAssigneeIfConfigured($item);
        }

        $this->dispatchWorkItemUpdated($item);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'assignee_id' => $item->assignee_id]);
        }

        return back()->with('success', 'Assignee updated.');
    }

    public function storeComment(StoreWorkItemCommentRequest $request, WorkItem $workItem)
    {
        DB::transaction(function () use ($request, $workItem) {
            $comment = WorkItemComment::create([
                'work_item_id' => $workItem->id,
                'user_id' => auth()->id(),
                'body' => $request->input('body') ?: null,
            ]);

            $disk = 'taskops';
            $storeFile = function ($file, bool $isVoice) use ($comment, $disk) {
                if (! $file || ! $file->isValid()) {
                    return;
                }
                $path = $file->store('comments/'.$comment->id, $disk);
                WorkItemCommentAttachment::create([
                    'comment_id' => $comment->id,
                    'disk' => $disk,
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName() ?: 'file',
                    'mime_type' => $file->getMimeType(),
                    'size_bytes' => $file->getSize(),
                    'is_voice' => $isVoice,
                ]);
            };

            foreach ($request->file('attachments', []) ?: [] as $file) {
                $storeFile($file, false);
            }
            foreach ($request->file('voice_recordings', []) ?: [] as $file) {
                $storeFile($file, true);
            }

            $this->taskOpsService->logActivity(
                $workItem,
                'comment',
                'Comment or attachment added',
                null,
                null,
                auth()->id()
            );

            $this->dispatchWorkItemUpdated($workItem);
        });

        $workItem->refresh();
        $this->notifyAssigneeStakeholdersActivity(
            $workItem,
            auth()->user()->name.' added activity on '.$workItem->reference.' (message or files)'
        );

        return back()->with('success', 'Message sent.');
    }

    public function downloadCommentAttachment(
        WorkItem $workItem,
        WorkItemComment $comment,
        WorkItemCommentAttachment $attachment
    ) {
        $this->authorize('view', $workItem);

        abort_unless((int) $comment->work_item_id === (int) $workItem->id, 404);
        abort_unless((int) $attachment->comment_id === (int) $comment->id, 404);

        return Storage::disk($attachment->disk)->response($attachment->path, $attachment->original_name, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    public function storeReview(StoreWorkItemReviewRequest $request, WorkItem $workItem)
    {
        WorkItemReview::create([
            'work_item_id' => $workItem->id,
            'reviewer_id' => auth()->id(),
            'score' => $request->input('score'),
            'comment' => $request->input('comment'),
        ]);

        $this->taskOpsService->logActivity(
            $workItem,
            'review',
            'Review submitted',
            null,
            ['score' => $request->input('score')],
            auth()->id()
        );

        $this->dispatchWorkItemUpdated($workItem);

        $workItem->refresh();
        $this->notifyAssigneeStakeholdersActivity(
            $workItem,
            auth()->user()->name.' submitted a review on '.$workItem->reference
        );

        return back()->with('success', 'Review saved.');
    }

    public function toggleChecklistItem(Request $request, WorkItem $workItem, WorkItemChecklistItem $checklistItem)
    {
        $this->authorize('toggleChecklist', $workItem);

        if ($checklistItem->work_item_id !== $workItem->id) {
            abort(404);
        }

        $this->taskOpsService->toggleChecklistItem($checklistItem, auth()->id());

        $this->dispatchWorkItemUpdated($workItem);

        $workItem->refresh();
        $label = $checklistItem->fresh()->label ?? 'item';
        $this->notifyAssigneeStakeholdersActivity(
            $workItem,
            auth()->user()->name.' updated checklist on '.$workItem->reference.': '.$label
        );

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'done' => (bool) $checklistItem->fresh()->done_at]);
        }

        return back();
    }

    public function toggleWorkDomain(Request $request, WorkItem $workItem)
    {
        $this->authorize('toggleWorkDomain', $workItem);

        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:48'],
        ]);

        $key = $validated['domain'];
        $allowed = array_keys(config('taskops.work_domains', []));
        if (! in_array($key, $allowed, true)) {
            return back()->withErrors(['domain' => 'Invalid domain.']);
        }

        $wd = $workItem->workDomains()->where('domain', $key)->first();
        if (! $wd) {
            return back()->withErrors(['domain' => 'This task is not linked to that domain.']);
        }

        if ($wd->done_at) {
            $wd->update(['done_at' => null]);
        } else {
            $wd->update(['done_at' => now()]);
        }

        $this->dispatchWorkItemUpdated($workItem);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'domain' => $key,
                'done' => (bool) $wd->fresh()->done_at,
            ]);
        }

        return back()->with('success', 'Work domain progress updated.');
    }

    protected function dispatchWorkItemUpdated(WorkItem $workItem): void
    {
        try {
            event(new WorkItemUpdated($workItem));
        } catch (\Throwable $e) {
            // Broadcasting is optional; do not fail core workflow when websocket server is down.
            Log::warning('TaskOps WorkItemUpdated broadcast failed', [
                'work_item_id' => $workItem->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    protected function notifyAssignmentAware(WorkItem $item): void
    {
        if (! $item->assignee_id) {
            return;
        }

        $assignee = User::query()->find($item->assignee_id);
        if (! $assignee) {
            return;
        }

        if ((int) $assignee->id !== (int) auth()->id()) {
            $assignee->notify(new WorkItemAssignedNotification($item));
        }

        if ($assignee->manger_id) {
            $manager = User::query()->find($assignee->manger_id);
            if ($manager && (int) $manager->id !== (int) auth()->id()) {
                $manager->notify(new WorkItemAssignedNotification(
                    $item,
                    $assignee->name.' was assigned '.$item->reference.' — '.$item->title
                ));
            }
        }
    }

    protected function notifyAssigneeStakeholdersActivity(WorkItem $workItem, string $message): void
    {
        if (! $workItem->assignee_id) {
            return;
        }

        $ids = TaskOpsNotificationRecipients::assigneeAndManagerIds($workItem->assignee_id);
        $ids = TaskOpsNotificationRecipients::excludingActor($ids, auth()->id());

        foreach ($ids as $uid) {
            $u = User::query()->find($uid);
            if ($u) {
                $u->notify(new WorkItemActivityNotification($workItem, $message));
            }
        }
    }

    protected function notifyStatusWatchers(WorkItem $item, string $oldStatus, string $newStatus): void
    {
        $assignee = $item->assignee_id ? User::query()->find($item->assignee_id) : null;

        $candidateIds = array_unique(array_filter([
            $item->created_by,
            $item->assignee_id,
            $assignee && $assignee->manger_id ? (int) $assignee->manger_id : null,
        ]));

        foreach ($candidateIds as $uid) {
            if ((int) $uid === (int) auth()->id()) {
                continue;
            }

            $user = User::query()->find($uid);
            if (! $user) {
                continue;
            }

            if ($assignee && (int) $uid === (int) $assignee->manger_id) {
                $user->notify(new WorkItemStatusNotification(
                    $item,
                    $oldStatus,
                    $newStatus,
                    $assignee->name.'\'s task '.$item->reference.': status '.$oldStatus.' → '.$newStatus
                ));

                continue;
            }

            $user->notify(new WorkItemStatusNotification($item, $oldStatus, $newStatus));
        }
    }
}
