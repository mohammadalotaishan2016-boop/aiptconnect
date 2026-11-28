<?php

namespace Modules\POA\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\POA\Entities\POAAction;
use Modules\POA\Entities\POASubjectMatter;

class POAScopeAdminController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:poa-action-create|poa-admin-manage', ['only' => ['createAction', 'storeAction']]);
        $this->middleware('permission:poa-action-edit|poa-admin-manage', ['only' => ['editAction', 'updateAction']]);
        $this->middleware('permission:poa-action-delete|poa-admin-manage', ['only' => ['destroyAction']]);
        $this->middleware('permission:poa-subject-edit|poa-admin-manage', ['only' => ['editSubject', 'updateSubject']]);
    }

    public function createAction()
    {
        return view('poa::admin.scope.action-form', [
            'action' => new POAAction([
                'is_active' => true,
                'sort_order' => ((int) POAAction::max('sort_order')) + 1,
            ]),
            'subjects' => POASubjectMatter::orderBy('sort_order')->get(),
            'selectedSubjectIds' => [],
        ]);
    }

    public function storeAction(Request $request)
    {
        $data = $request->validate([
            'code' => 'nullable|string|max:80',
            'label_en' => 'required|string|max:255',
            'label_ar' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0|max:65535',
            'is_active' => 'nullable|boolean',
            'subject_matter_ids' => 'nullable|array',
            'subject_matter_ids.*' => 'exists:poa_subject_matters,id',
        ]);

        $code = $this->uniqueActionCode($data['code'] ?? '', $data['label_en']);

        $action = POAAction::create([
            'code' => $code,
            'label_en' => $data['label_en'],
            'label_ar' => $data['label_ar'] ?? null,
            'sort_order' => $data['sort_order'] ?? (((int) POAAction::max('sort_order')) + 1),
            'is_active' => $request->boolean('is_active', true),
        ]);
        $action->subjectMatters()->sync($request->input('subject_matter_ids', []));

        return redirect()->route('poa.admin.actions')->with('success', 'Action added.');
    }

    public function destroyAction(int $id)
    {
        $action = POAAction::findOrFail($id);

        if (DB::table('poa_document_actions')->where('action_id', $id)->exists()) {
            return redirect()
                ->route('poa.admin.actions')
                ->with('error', 'Cannot delete: this action is used in existing POA documents.');
        }

        $action->delete();

        return redirect()->route('poa.admin.actions')->with('success', 'Action deleted.');
    }

    protected function uniqueActionCode(string $code, string $label): string
    {
        $base = Str::slug(trim($code) !== '' ? $code : $label, '_');
        $base = $base !== '' ? substr($base, 0, 70) : 'action';
        $candidate = $base;
        $suffix = 2;

        while (POAAction::where('code', $candidate)->exists()) {
            $candidate = substr($base, 0, 70).'_'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    public function editAction(int $id)
    {
        $action = POAAction::with('subjectMatters')->findOrFail($id);

        return view('poa::admin.scope.action-form', [
            'action' => $action,
            'subjects' => POASubjectMatter::orderBy('sort_order')->get(),
            'selectedSubjectIds' => $action->subjectMatters->pluck('id')->all(),
        ]);
    }

    public function updateAction(Request $request, int $id)
    {
        $request->validate([
            'label_en' => 'required|string|max:255',
            'label_ar' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'subject_matter_ids' => 'nullable|array',
            'subject_matter_ids.*' => 'exists:poa_subject_matters,id',
        ]);

        $action = POAAction::findOrFail($id);
        $action->update([
            'label_en' => $request->input('label_en'),
            'label_ar' => $request->input('label_ar'),
            'is_active' => $request->boolean('is_active', true),
        ]);
        $action->subjectMatters()->sync($request->input('subject_matter_ids', []));

        return redirect()->route('poa.admin.actions')->with('success', 'Action updated.');
    }

    public function editSubject(int $id)
    {
        $subject = POASubjectMatter::with('actions')->findOrFail($id);

        return view('poa::admin.scope.subject-form', [
            'subject' => $subject,
            'actions' => POAAction::orderBy('sort_order')->get(),
            'selectedActionIds' => $subject->actions->pluck('id')->all(),
        ]);
    }

    public function updateSubject(Request $request, int $id)
    {
        $request->validate([
            'label_en' => 'required|string|max:255',
            'label_ar' => 'nullable|string|max:255',
            'is_active' => 'nullable|boolean',
            'action_ids' => 'nullable|array',
            'action_ids.*' => 'exists:poa_actions,id',
        ]);

        $subject = POASubjectMatter::findOrFail($id);
        $subject->update([
            'label_en' => $request->input('label_en'),
            'label_ar' => $request->input('label_ar'),
            'is_active' => $request->boolean('is_active', true),
        ]);
        $subject->actions()->sync($request->input('action_ids', []));

        return redirect()->route('poa.admin.subjects')->with('success', 'Subject matter updated.');
    }
}
