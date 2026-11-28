<?php

use Illuminate\Support\Facades\Route;
use Modules\CompanyTasks\Http\Controllers\DashboardController;
use Modules\CompanyTasks\Http\Controllers\TicketController;
use Modules\CompanyTasks\Http\Controllers\KanbanController;
use Modules\CompanyTasks\Http\Controllers\TemplateController;
use Modules\CompanyTasks\Http\Controllers\ChatController;
use Modules\CompanyTasks\Http\Controllers\AdminLogController;
use Modules\CompanyTasks\Http\Controllers\RecurringRuleController;
use Modules\CompanyTasks\Http\Controllers\TeamController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::prefix('companytasks')->name('companytasks.')->middleware(['auth', 'web'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])
        ->middleware('permission:companytasks-dashboard-view')
        ->name('dashboard');

    // Teams (department -> teams -> employees)
    Route::get('/teams', [TeamController::class, 'index'])
        ->middleware('permission:companytasks-teams-manage')
        ->name('teams.index');
    Route::get('/teams/create', [TeamController::class, 'create'])
        ->middleware('permission:companytasks-teams-manage')
        ->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])
        ->middleware('permission:companytasks-teams-manage')
        ->name('teams.store');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])
        ->middleware('permission:companytasks-teams-manage')
        ->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])
        ->middleware('permission:companytasks-teams-manage')
        ->name('teams.update');

    // Tickets
    Route::get('/tickets', [TicketController::class, 'index'])
        ->middleware('permission:companytasks-ticket-list')
        ->name('tickets.index');
    Route::get('/tickets/create', [TicketController::class, 'create'])
        ->middleware('permission:companytasks-ticket-create')
        ->name('tickets.create');
    Route::post('/tickets', [TicketController::class, 'store'])
        ->middleware('permission:companytasks-ticket-create')
        ->name('tickets.store');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])
        ->middleware('permission:companytasks-ticket-view')
        ->name('tickets.show');
    Route::get('/tickets/{ticket}/edit', [TicketController::class, 'edit'])
        ->middleware('permission:companytasks-ticket-edit')
        ->name('tickets.edit');
    Route::put('/tickets/{ticket}', [TicketController::class, 'update'])
        ->middleware('permission:companytasks-ticket-edit')
        ->name('tickets.update');
    Route::delete('/tickets/{ticket}', [TicketController::class, 'destroy'])
        ->middleware('permission:companytasks-ticket-delete')
        ->name('tickets.destroy');

    // Subtickets
    Route::post('/tickets/{ticket}/subtickets', [TicketController::class, 'storeSubticket'])
        ->middleware('permission:companytasks-ticket-create')
        ->name('tickets.subtickets.store');

    // Assignment + responsibilities + review
    Route::post('/tickets/{ticket}/assign', [TicketController::class, 'assign'])
        ->middleware('permission:companytasks-ticket-assign')
        ->name('tickets.assign');
    Route::post('/tickets/{ticket}/responsibilities', [TicketController::class, 'addResponsibility'])
        ->middleware('permission:companytasks-responsibility-manage')
        ->name('tickets.responsibilities.store');
    Route::delete('/tickets/{ticket}/responsibilities/{responsibility}', [TicketController::class, 'removeResponsibility'])
        ->middleware('permission:companytasks-responsibility-manage')
        ->name('tickets.responsibilities.destroy');
    Route::post('/tickets/{ticket}/review', [TicketController::class, 'review'])
        ->middleware('permission:companytasks-review')
        ->name('tickets.review');

    // Kanban
    Route::get('/kanban', [KanbanController::class, 'index'])
        ->middleware('permission:companytasks-ticket-list')
        ->name('kanban');
    Route::post('/kanban/tickets/{ticket}/move', [KanbanController::class, 'move'])
        ->middleware('permission:companytasks-ticket-kanban-move')
        ->name('kanban.move');

    // Templates
    Route::get('/templates', [TemplateController::class, 'index'])
        ->middleware('permission:companytasks-template-manage')
        ->name('templates.index');
    Route::get('/templates/create', [TemplateController::class, 'create'])
        ->middleware('permission:companytasks-template-manage')
        ->name('templates.create');
    Route::post('/templates', [TemplateController::class, 'store'])
        ->middleware('permission:companytasks-template-manage')
        ->name('templates.store');
    Route::get('/templates/{template}/edit', [TemplateController::class, 'edit'])
        ->middleware('permission:companytasks-template-manage')
        ->name('templates.edit');
    Route::put('/templates/{template}', [TemplateController::class, 'update'])
        ->middleware('permission:companytasks-template-manage')
        ->name('templates.update');
    Route::post('/templates/{template}/apply', [TemplateController::class, 'applyToNewTicket'])
        ->middleware('permission:companytasks-ticket-create')
        ->name('templates.apply');

    // Chat
    Route::get('/chat', [ChatController::class, 'index'])
        ->middleware('permission:companytasks-chat-use')
        ->name('chat.index');
    Route::get('/chat/{thread}', [ChatController::class, 'show'])
        ->middleware('permission:companytasks-chat-use')
        ->name('chat.show');
    Route::post('/chat/{thread}/messages', [ChatController::class, 'send'])
        ->middleware('permission:companytasks-chat-use')
        ->name('chat.messages.send');
    Route::get('/chat/{thread}/messages/{message}/attachments/{attachment}/download', [ChatController::class, 'downloadAttachment'])
        ->middleware('permission:companytasks-chat-use')
        ->name('chat.attachments.download');

    // Recurring
    Route::get('/recurring', [RecurringRuleController::class, 'index'])
        ->middleware('permission:companytasks-recurring-manage')
        ->name('recurring.index');
    Route::get('/recurring/create', [RecurringRuleController::class, 'create'])
        ->middleware('permission:companytasks-recurring-manage')
        ->name('recurring.create');
    Route::post('/recurring', [RecurringRuleController::class, 'store'])
        ->middleware('permission:companytasks-recurring-manage')
        ->name('recurring.store');

    // Admin logs
    Route::get('/admin/logs', [AdminLogController::class, 'index'])
        ->middleware('permission:companytasks-audit-view')
        ->name('admin.logs');
});
