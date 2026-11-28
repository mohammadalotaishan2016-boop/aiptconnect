<?php

use Illuminate\Support\Facades\Route;
use Modules\TaskOps\Http\Controllers\TaskOpsAssistantController;
use Modules\TaskOps\Http\Controllers\TaskOpsNotificationController;
use Modules\TaskOps\Http\Controllers\TaskOpsReportController;
use Modules\TaskOps\Http\Controllers\TaskTemplateController;
use Modules\TaskOps\Http\Controllers\WorkItemController;
use Modules\TaskOps\Http\Controllers\WorkItemTimerController;
use Modules\TaskOps\Http\Controllers\EmployeeResponsibilityController;
use Modules\TaskOps\Http\Controllers\TaskOpsTeamController;
use Modules\TaskOps\Http\Controllers\TaskOpsEmployeeDirectoryController;
use Modules\TaskOps\Http\Controllers\ChatController;

Route::prefix('task-ops')->name('taskops.')->middleware(['auth', 'web'])->group(function () {
    Route::get('/notifications', [TaskOpsNotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/stream', [TaskOpsNotificationController::class, 'stream'])->name('notifications.stream');

    Route::get('/reports', [TaskOpsReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [TaskOpsReportController::class, 'exportCsv'])->name('reports.export');

    Route::resource('task-templates', TaskTemplateController::class)->except(['show']);

    Route::get('/hub', [WorkItemController::class, 'hub'])->name('hub');
    Route::get('/my-insights', [WorkItemController::class, 'myInsights'])->name('my-insights');
    Route::get('/go', [WorkItemController::class, 'goByReference'])->name('go');

    Route::middleware(['taskops.assistant'])->group(function () {
        Route::get('/assistant', [TaskOpsAssistantController::class, 'index'])->name('assistant.index');
        Route::post('/assistant/chat', [TaskOpsAssistantController::class, 'chat'])
            ->middleware('throttle:20,1')
            ->name('assistant.chat');
    });

    Route::get('/my-work', [WorkItemController::class, 'myWork'])->name('my-work');
    Route::get('/kanban', [WorkItemController::class, 'kanban'])->name('kanban');

    Route::get('/employees', [TaskOpsEmployeeDirectoryController::class, 'index'])->name('employees.index');
    Route::get('/team', [TaskOpsTeamController::class, 'index'])->name('team.index');

    // Employee chat (DM + group)
    Route::get('/chat', [ChatController::class, 'index'])->name('chat.index');
    Route::get('/chat/create', [ChatController::class, 'create'])->name('chat.create');
    Route::post('/chat', [ChatController::class, 'store'])->name('chat.store');
    Route::get('/chat/{thread}', [ChatController::class, 'show'])->name('chat.show');
    Route::patch('/chat/{thread}', [ChatController::class, 'updateGroup'])->name('chat.group.update');
    Route::post('/chat/{thread}/participants', [ChatController::class, 'addParticipants'])->name('chat.participants.add');
    Route::delete('/chat/{thread}/participants/{user}', [ChatController::class, 'removeParticipant'])->name('chat.participants.remove');
    Route::get('/chat/{thread}/stream', [ChatController::class, 'stream'])->name('chat.stream');
    Route::post('/chat/{thread}/messages', [ChatController::class, 'send'])->name('chat.messages.send');
    Route::get('/chat/{thread}/messages/{message}/attachments/{attachment}/download', [ChatController::class, 'downloadAttachment'])
        ->name('chat.attachments.download');

    // Employee responsibilities (TaskOps module)
    Route::get('/employees/{user}/responsibilities', [EmployeeResponsibilityController::class, 'index'])->name('responsibilities.index');
    Route::post('/employees/{user}/responsibilities', [EmployeeResponsibilityController::class, 'store'])->name('responsibilities.store');
    Route::put('/employees/{user}/responsibilities/{responsibility}', [EmployeeResponsibilityController::class, 'update'])->name('responsibilities.update');
    Route::delete('/employees/{user}/responsibilities/{responsibility}', [EmployeeResponsibilityController::class, 'destroy'])->name('responsibilities.destroy');

    // Manager weekly evaluation (direct reports only)
    Route::get('/team/{user}/responsibilities', [EmployeeResponsibilityController::class, 'weekly'])->name('responsibilities.weekly');
    Route::post('/team/{user}/responsibilities', [EmployeeResponsibilityController::class, 'weeklyStore'])->name('responsibilities.weekly.store');
    Route::get('/team/{user}/responsibilities/history', [EmployeeResponsibilityController::class, 'history'])->name('responsibilities.history');

    Route::get('/work-items/create', [WorkItemController::class, 'create'])->name('work-items.create');
    Route::post('/work-items', [WorkItemController::class, 'store'])->name('work-items.store');
    Route::get('/work-items', [WorkItemController::class, 'index'])->name('work-items.index');
    Route::get('/work-items/{workItem}', [WorkItemController::class, 'show'])->name('work-items.show');
    Route::get('/work-items/{workItem}/edit', [WorkItemController::class, 'edit'])->name('work-items.edit');
    Route::put('/work-items/{workItem}', [WorkItemController::class, 'update'])->name('work-items.update');
    Route::delete('/work-items/{workItem}', [WorkItemController::class, 'destroy'])->name('work-items.destroy');

    Route::post('/work-items/{workItem}/transition', [WorkItemController::class, 'transition'])->name('work-items.transition');
    Route::post('/work-items/{workItem}/assign', [WorkItemController::class, 'assign'])->name('work-items.assign');
    Route::get('/work-items/{workItem}/comments/{comment}/attachments/{attachment}/download', [WorkItemController::class, 'downloadCommentAttachment'])
        ->name('work-items.comments.attachments.download');
    Route::post('/work-items/{workItem}/comments', [WorkItemController::class, 'storeComment'])->name('work-items.comments.store');
    Route::post('/work-items/{workItem}/reviews', [WorkItemController::class, 'storeReview'])->name('work-items.reviews.store');
    Route::patch('/work-items/{workItem}/checklist/{checklistItem}', [WorkItemController::class, 'toggleChecklistItem'])->name('work-items.checklist.toggle');
    Route::patch('/work-items/{workItem}/work-domains', [WorkItemController::class, 'toggleWorkDomain'])->name('work-items.work-domains.toggle');

    Route::post('/work-items/{workItem}/timer/start', [WorkItemTimerController::class, 'start'])->name('work-items.timer.start');
    Route::post('/work-items/{workItem}/timer/stop', [WorkItemTimerController::class, 'stop'])->name('work-items.timer.stop');
});
