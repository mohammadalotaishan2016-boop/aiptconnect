<?php

namespace Modules\CompanyTasks\Http\Controllers;

use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Modules\CompanyTasks\Entities\Ticket;
use Modules\CompanyTasks\Entities\TicketTemplate;
use Modules\CompanyTasks\Entities\TicketTemplateChecklist;
use Modules\CompanyTasks\Entities\TicketTemplateStep;
use Modules\CompanyTasks\Services\AuditLogger;

class TemplateController extends Controller
{
    public function index(): Renderable
    {
        $templates = TicketTemplate::query()
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('companytasks::templates.index', [
            'templates' => $templates,
        ]);
    }

    public function create(): Renderable
    {
        return view('companytasks::templates.create');
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'steps' => ['array'],
            'steps.*.title' => ['required', 'string', 'max:255'],
            'steps.*.description' => ['nullable', 'string'],
            'checklists' => ['array'],
            'checklists.*.label' => ['required', 'string', 'max:255'],
        ]);

        $tpl = DB::transaction(function () use ($data, $audit) {
            $tpl = TicketTemplate::create([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'department_id' => null,
                'created_by' => auth()->id(),
            ]);

            foreach (($data['steps'] ?? []) as $i => $step) {
                TicketTemplateStep::create([
                    'template_id' => $tpl->id,
                    'title' => $step['title'],
                    'description' => $step['description'] ?? null,
                    'position' => ($i + 1) * 10,
                ]);
            }

            foreach (($data['checklists'] ?? []) as $i => $cl) {
                TicketTemplateChecklist::create([
                    'template_id' => $tpl->id,
                    'label' => $cl['label'],
                    'position' => ($i + 1) * 10,
                ]);
            }

            $audit->system('template_created', TicketTemplate::class, $tpl->id, null, $tpl->toArray());

            return $tpl;
        });

        return redirect()
            ->route('companytasks.templates.edit', $tpl)
            ->with('success', 'Template created.');
    }

    public function edit(TicketTemplate $template): Renderable
    {
        $template->load(['steps', 'checklists']);

        return view('companytasks::templates.edit', [
            'template' => $template,
        ]);
    }

    public function update(Request $request, TicketTemplate $template, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $old = $template->only(['name', 'description']);
        $template->update($data);
        $audit->system('template_updated', TicketTemplate::class, $template->id, $old, $template->only(array_keys($old)));

        return redirect()
            ->route('companytasks.templates.edit', $template)
            ->with('success', 'Template updated.');
    }

    public function applyToNewTicket(Request $request, TicketTemplate $template, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
        ]);

        $ticket = Ticket::create([
            'template_id' => $template->id,
            'created_by' => auth()->id(),
            'title' => $data['title'] ?: $template->name,
            'description' => $template->description,
            'priority' => 'medium',
            'status' => 'open',
        ]);

        $audit->ticket($ticket, 'created_from_template', null, ['template_id' => $template->id]);

        return redirect()
            ->route('companytasks.tickets.show', $ticket)
            ->with('success', 'Ticket created from template.');
    }
}

