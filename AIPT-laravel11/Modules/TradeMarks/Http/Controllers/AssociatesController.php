<?php

namespace Modules\TradeMarks\Http\Controllers;

use App\Support\IdentityMasker;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\TradeMarks\Services\AssociateManagementService;

class AssociatesController extends Controller
{
    public function __construct(private AssociateManagementService $associateService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:associate-edit', ['only' => ['consolidate']]);

        $this->middleware('auth');
        $this->middleware('permission:associate-list|associate-create|associate-edit|associate-delete', ['only' => ['index', 'show']]);
        $this->middleware('permission:associate-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:associate-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:associate-delete', ['only' => ['destroy', 'trashed', 'restore', 'forceDelete']]);
        $this->middleware('permission:associate-consolidate', ['only' => ['showConsolidationForm']]);
    }

    public function index(Request $request)
    {
        $data = $this->associateService->getListing($request->all());
        $associates = $data['associates'];
        $countries = $data['countries'];

        return view('trademarks::associates.index', compact('associates', 'countries'));
    }

    public function create()
    {
        $countries = $this->associateService->getCountries();

        return view('trademarks::associates.add', compact('countries'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|unique:associates,associate_name',
            'code' => 'nullable|string|max:32|unique:associates,code',
            'img_path' => 'nullable|image|mimes:jpg,png,jpeg|max:2048',
            'country' => 'required|exists:countries,id',
        ]);

        $this->associateService->create(
            $validated,
            $request->file('img_path'),
            (int) $request->user()->id,
            (string) $request->user()->name,
            $request->all()
        );

        return redirect()->route('associates.index')
            ->with('success', 'Associate created successfully');
    }

    public function show($id)
    {
        $countries = $this->associateService->getCountries();
        $users = $this->associateService->getUsers();
        $associate = $this->associateService->findActive((int) $id);

        if (empty($associate)) {
            return redirect()->route('associates.index')
                ->with('error', 'Associate not found or has been deleted.');
        }

        return view('trademarks::associates.show', compact('countries', 'users', 'associate'));
    }

    public function edit($id)
    {
        $countries = $this->associateService->getCountries();
        $users = $this->associateService->getUsers();
        $associate = $this->associateService->findActive((int) $id);

        if (empty($associate)) {
            return redirect()->route('associates.index')
                ->with('error', 'Associate not found or has been deleted.');
        }

        return view('trademarks::associates.edit', compact('countries', 'users', 'associate'));
    }

    public function update(Request $request, $id)
    {
        $canEditName = IdentityMasker::canSee(IdentityMasker::TYPE_ASSOCIATE);
        $validated = $request->validate([
            'name' => $canEditName ? 'required' : 'nullable',
            'code' => 'nullable|string|max:32|unique:associates,code,' . $id,
            'img_path' => 'nullable|image|mimes:jpg,png,jpeg|max:2048',
            'country' => 'required|exists:countries,id',
        ]);

        $this->associateService->update(
            (int) $id,
            $validated,
            $request->file('img_path'),
            $canEditName,
            (int) $request->user()->id,
            (string) $request->user()->name,
            $request->all()
        );

        return redirect()->route('associates.index')
            ->with('success', 'Associate updated successfully');
    }

    public function destroy($id)
    {
        if (!$this->associateService->delete((int) $id, (string) request()->user()->name)) {
            return redirect()->route('associates.index')->with('error', 'Associate not found.');
        }

        return redirect()->route('associates.index')->with('success', 'Associate deleted successfully');
    }

    public function showConsolidationForm()
    {
        $associates = $this->associateService->getConsolidationOptions();

        return view('trademarks::associates.consolidate', compact('associates'));
    }

    public function consolidate(Request $request)
    {
        $validated = $request->validate([
            'target_associate_id' => 'required|exists:associates,id',
            'source_associate_ids' => 'required|array|min:1',
            'source_associate_ids.*' => 'exists:associates,id',
        ]);

        try {
            $result = $this->associateService->consolidate(
                (int) $validated['target_associate_id'],
                $validated['source_associate_ids'],
                (string) $request->user()->name
            );

            return redirect()->route('associates.index')->with(
                'success',
                "Successfully consolidated {$result['source_count']} associates into '{$result['target_name']}'. " .
                "Updated {$result['updated_tickets']} trademark tickets and {$result['updated_clients']} clients. Source associates were preserved."
            );
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Associate consolidation failed', [
                'error' => $e->getMessage(),
                'user' => $request->user()->name,
            ]);

            return redirect()->back()->with('error', 'Consolidation failed: ' . $e->getMessage());
        }
    }

    public function trashed(Request $request)
    {
        $data = $this->associateService->getListing($request->all(), true);
        $associates = $data['associates'];
        $countries = $data['countries'];

        return view('trademarks::associates.trashed', compact('associates', 'countries'));
    }

    public function restore($id)
    {
        $result = $this->associateService->restore((int) $id, (string) request()->user()->name);
        if ($result !== 'restored') {
            $message = $result === 'not_found' ? 'Associate not found.' : 'Associate is not deleted.';

            return redirect()->route('associates.trashed')->with('error', $message);
        }

        return redirect()->route('associates.trashed')->with('success', 'Associate restored successfully');
    }

    public function forceDelete($id)
    {
        $result = $this->associateService->forceDelete((int) $id, (string) request()->user()->name);
        if ($result !== 'deleted') {
            $message = $result === 'not_found' ? 'Associate not found.' : 'Associate is not deleted.';

            return redirect()->route('associates.trashed')->with('error', $message);
        }

        return redirect()->route('associates.trashed')->with('success', 'Associate permanently deleted');
    }
}
