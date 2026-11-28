<?php

use Illuminate\Support\Facades\Route;
use Modules\Tasks\Http\Controllers\BoardController;
use Modules\Tasks\Http\Controllers\CalendarController;
use Modules\Tasks\Http\Controllers\ChatController;
use Modules\Tasks\Http\Controllers\DashboardController;
use Modules\Tasks\Http\Controllers\DepartmentApproversPerformanceController;
use Modules\Tasks\Http\Controllers\EmployeesPerformanceController;
use Modules\Tasks\Http\Controllers\GanttController;
use Modules\Tasks\Http\Controllers\ListController;
use Modules\Tasks\Http\Controllers\NotificationController;
use Modules\Tasks\Http\Controllers\SyncController;
use Modules\Tasks\Http\Controllers\TaskController;
use Modules\Tasks\Http\Controllers\TaskTimerController;
use Modules\Tasks\Http\Controllers\TaskTemplateController;
use Modules\Tasks\Http\Controllers\TimelineController;
use Modules\Tasks\Http\Controllers\WorkspaceController;

Route::middleware(['web', 'auth'])
    ->prefix('tasks')
    ->name('tasks.')
    ->group(function () {

        // Dashboard (analytics)
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard.alt');

        // Department approvers performance (analytics)
        Route::get('/performance/department-approvers', [DepartmentApproversPerformanceController::class, 'index'])->name('performance.department-approvers');
        Route::get('/performance/employees', [EmployeesPerformanceController::class, 'index'])->name('performance.employees');

        // Workspaces (top-level grouping)
        Route::get('/workspaces',                [WorkspaceController::class, 'index'])->name('workspaces.index');
        Route::get('/workspaces/create',         [WorkspaceController::class, 'create'])->name('workspaces.create');
        Route::post('/workspaces',               [WorkspaceController::class, 'store'])->name('workspaces.store');
        Route::get('/workspaces/{workspace}',    [WorkspaceController::class, 'show'])->name('workspaces.show');
        Route::get('/workspaces/{workspace}/edit', [WorkspaceController::class, 'edit'])->name('workspaces.edit');
        Route::put('/workspaces/{workspace}',    [WorkspaceController::class, 'update'])->name('workspaces.update');
        Route::delete('/workspaces/{workspace}', [WorkspaceController::class, 'destroy'])->name('workspaces.destroy');
        Route::post('/workspaces/{workspace}/members', [WorkspaceController::class, 'addMember'])->name('workspaces.members.add');
        Route::delete('/workspaces/{workspace}/members/{userId}', [WorkspaceController::class, 'removeMember'])->name('workspaces.members.remove');
        Route::post('/workspaces/{workspace}/columns', [WorkspaceController::class, 'addColumn'])->name('workspaces.columns.add');
        Route::patch('/workspaces/{workspace}/columns/{column}', [WorkspaceController::class, 'updateColumn'])->name('workspaces.columns.update');
        Route::post('/workspaces/{workspace}/department-flow', [WorkspaceController::class, 'saveDepartmentFlow'])->name('workspaces.department-flow.save');
        Route::post('/workspaces/{workspace}/wip', [WorkspaceController::class, 'saveWipLimit'])->name('workspaces.wip.save');

        // Task templates (admin) — register before /{workspace}/… so slugs never shadow this path
        Route::resource('task-templates', TaskTemplateController::class)
            ->parameters(['task-templates' => 'taskTemplate'])
            ->except(['show']);

        // Workspace-scoped routes (prevents cross-workspace binding leaks)
        Route::scopeBindings()->group(function () {
            // Views per workspace
            Route::get('/{workspace}/board',     [BoardController::class, 'index'])->name('board');
            Route::post('/{workspace}/board/move', [BoardController::class, 'move'])->name('board.move');

            Route::get('/{workspace}/list',      [ListController::class, 'index'])->name('list');

            Route::get('/{workspace}/calendar',  [CalendarController::class, 'index'])->name('calendar');
            Route::get('/{workspace}/calendar/feed', [CalendarController::class, 'feed'])->name('calendar.feed');

            Route::get('/{workspace}/gantt',     [GanttController::class, 'index'])->name('gantt');
            Route::get('/{workspace}/gantt/feed', [GanttController::class, 'feed'])->name('gantt.feed');

            Route::get('/{workspace}/timeline',  [TimelineController::class, 'index'])->name('timeline');
            Route::get('/{workspace}/timeline/feed', [TimelineController::class, 'feed'])->name('timeline.feed');

            // Task CRUD (group already prepends "tasks." — keep inner names short)
            Route::get('/{workspace}/tasks/create',   [TaskController::class, 'create'])->name('create');
            Route::post('/{workspace}/tasks',         [TaskController::class, 'store'])->name('store');
            Route::get('/{workspace}/tasks/{task}',   [TaskController::class, 'show'])->name('show');
            Route::put('/{workspace}/tasks/{task}',   [TaskController::class, 'update'])->name('update');
            Route::patch('/{workspace}/tasks/{task}', [TaskController::class, 'update'])->name('patch');
            Route::delete('/{workspace}/tasks/{task}',[TaskController::class, 'destroy'])->name('destroy');
            Route::get('/{workspace}/tasks/{task}/history', [TaskController::class, 'history'])->name('history');

            // Comments
            Route::post('/{workspace}/tasks/{task}/comments', [TaskController::class, 'storeComment'])->name('comments.store');
            Route::get('/{workspace}/tasks/{task}/comments/{comment}/attachments/{attachment}/download', [TaskController::class, 'downloadCommentAttachment'])->name('comments.attachments.download');

            // Task-level attachments
            Route::post('/{workspace}/tasks/{task}/attachments', [TaskController::class, 'storeAttachment'])->name('attachments.store');
            Route::get('/{workspace}/tasks/{task}/attachments/{attachment}/download', [TaskController::class, 'downloadAttachment'])->name('attachments.download');

            // Time tracking
            Route::post('/{workspace}/tasks/{task}/time', [TaskController::class, 'logTime'])->name('time.log');
            Route::post('/{workspace}/tasks/{task}/timer/start', [TaskTimerController::class, 'start'])->name('timer.start');
            Route::post('/{workspace}/tasks/{task}/timer/stop', [TaskTimerController::class, 'stop'])->name('timer.stop');

            // Checklists
            Route::post('/{workspace}/tasks/{task}/checklists', [TaskController::class, 'addChecklist'])->name('checklists.store');
            Route::post('/{workspace}/tasks/{task}/checklists/{checklist}/items', [TaskController::class, 'addChecklistItem'])->name('checklists.items.store');
            Route::patch('/{workspace}/tasks/{task}/checklists/{checklist}/items/{item}/toggle', [TaskController::class, 'toggleChecklistItem'])->name('checklists.items.toggle');

            // Dependencies
            Route::post('/{workspace}/tasks/{task}/dependencies', [TaskController::class, 'addDependency'])->name('dependencies.store');
            Route::delete('/{workspace}/tasks/{task}/dependencies/{dependency}', [TaskController::class, 'removeDependency'])->name('dependencies.destroy');

        // Department approval flow
        Route::post('/{workspace}/tasks/{task}/department-flow/approve', [TaskController::class, 'approveDepartmentStep'])->name('department-flow.approve');
        Route::post('/{workspace}/tasks/{task}/department-flow/complete', [TaskController::class, 'completeDepartmentFlow'])->name('department-flow.complete');

            // Sync (link / spawn / unlink)
            Route::get('/sync/fields/{module}', [SyncController::class, 'fields'])->name('sync.fields');
            Route::post('/{workspace}/tasks/{task}/sync/spawn', [SyncController::class, 'spawn'])->name('sync.spawn');
            Route::post('/{workspace}/tasks/{task}/sync/link',  [SyncController::class, 'link'])->name('sync.link');
            Route::delete('/{workspace}/tasks/{task}/sync/{link}', [SyncController::class, 'unlink'])->name('sync.unlink');
        });

        // Chat
        Route::get('/chat',                          [ChatController::class, 'index'])->name('chat.index');
        Route::get('/chat/dm/{user}',                [ChatController::class, 'openDirectMessage'])->name('chat.dm.open');
        Route::get('/chat/{thread}',                 [ChatController::class, 'show'])->name('chat.show');
        Route::get('/chat/{thread}/participants',    [ChatController::class, 'participants'])->name('chat.participants.index');
        Route::get('/chat/{thread}/messages',        [ChatController::class, 'messages'])->name('chat.messages.index');
        Route::patch('/chat/{thread}/read',          [ChatController::class, 'markRead'])->name('chat.read');
        Route::get('/chat/{thread}/stream',          [ChatController::class, 'stream'])->middleware('throttle:30,1')->name('chat.stream');
        Route::post('/chat/{thread}/messages',       [ChatController::class, 'send'])->middleware('throttle:20,1')->name('chat.messages.send');
        Route::post('/chat/{thread}/participants',   [ChatController::class, 'addParticipants'])->middleware('throttle:10,1')->name('chat.participants.add');
        Route::delete('/chat/{thread}/participants/{userId}', [ChatController::class, 'removeParticipant'])->middleware('throttle:10,1')->name('chat.participants.remove');
        Route::get('/chat/{thread}/messages/{message}/attachments/{attachment}/download', [ChatController::class, 'downloadAttachment'])->name('chat.attachments.download');
        Route::post('/{workspace}/tasks/{task}/chat/open', [ChatController::class, 'openTaskThread'])->name('chat.task.open');

        // Notifications
        Route::get('/notifications',                 [NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/notifications/unread-count',    [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
        Route::post('/notifications/{id}/read',      [NotificationController::class, 'markRead'])->name('notifications.read');
        Route::post('/notifications/read-all',       [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
        Route::get('/notifications/prefs',           [NotificationController::class, 'prefs'])->name('notifications.prefs');
        Route::post('/notifications/prefs',          [NotificationController::class, 'savePrefs'])->name('notifications.prefs.save');
    });
