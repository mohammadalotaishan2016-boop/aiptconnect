<?php

namespace Modules\TradeMarks\Http\Controllers;

use App\Models\Applicant;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Modules\TradeMarks\Services\ApplicantManagementService;

class ApplicantController extends Controller
{
    public function __construct(private ApplicantManagementService $applicantService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:applicant-edit', ['only' => ['consolidateApplicants', 'trashed']]);

        $this->middleware('auth');
        $this->middleware('permission:applicant-list|applicant-create|applicant-edit|applicant-delete', ['only' => ['index', 'show']]);
        $this->middleware('permission:applicant-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:applicant-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:applicant-delete', ['only' => ['destroy', 'restore', 'forceDelete']]);
        $this->middleware('permission:applicant-consolidate', ['only' => ['showConsolidationForm']]);
    }

    public function index(Request $request)
    {
        $data = $this->applicantService->getListing($request->all());
        $applicants = $data['applicants'];
        $countries = $data['countries'];

        return view('trademarks::applicants.index', compact('applicants', 'countries'));
    }

    public function create()
    {
        $countries = $this->applicantService->getCountries();

        return view('trademarks::applicants.create', compact('countries'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name_en' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'address_en' => 'nullable|string|max:1000',
            'address_ar' => 'nullable|string|max:1000',
            'country' => 'nullable|exists:countries,id',
            'code' => 'nullable|string|max:32|unique:applicants,code',
        ]);

        $applicant = $this->applicantService->create(
            $validated,
            (int) $request->user()->id,
            (string) $request->user()->name,
            $request->all()
        );

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'Applicant created',
                'id' => $applicant->id,
            ]);
        }

        return redirect()
            ->route('trademarks.applicants.index')
            ->with('success', 'Applicant has been created successfully.')
            ->with('applicant_id', $applicant->id);
    }

    public function show(Applicant $applicant)
    {
        if ($applicant->trashed()) {
            return redirect()->route('trademarks.applicants.index')
                ->with('error', 'Applicant not found or has been deleted.');
        }

        return view('trademarks::applicants.show', compact('applicant'));
    }

    public function edit(Applicant $applicant)
    {
        if ($applicant->trashed()) {
            return redirect()->route('trademarks.applicants.index')
                ->with('error', 'Applicant not found or has been deleted.');
        }

        $countries = $this->applicantService->getCountries();

        return view('trademarks::applicants.edit', compact('applicant', 'countries'));
    }

    public function update(Request $request, Applicant $applicant)
    {
        $validated = $request->validate([
            'country_id' => 'nullable|exists:countries,id',
            'code' => 'nullable|string|max:32|unique:applicants,code,' . $applicant->id,
            'name_en' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'address_en' => 'nullable|string|max:1000',
            'address_ar' => 'nullable|string|max:1000',
        ]);

        $applicant = $this->applicantService->update(
            $applicant,
            $validated,
            $request->all(),
            (string) $request->user()->name
        );

        if ($request->wantsJson()) {
            return response()->json([
                'id' => $applicant->id,
                'applicant' => $applicant,
            ]);
        }

        return redirect()->route('trademarks.applicants.index')
            ->with('success', 'Applicant Has Been updated successfully');
    }

    public function destroy(Applicant $applicant)
    {
        if ($applicant->trashed()) {
            return redirect()->route('trademarks.applicants.index')
                ->with('error', 'Applicant is already deleted.');
        }

        $this->applicantService->delete($applicant, (string) request()->user()->name);

        return redirect()->route('trademarks.applicants.index')
            ->with('success', 'Applicant has been deleted successfully');
    }

    public function showConsolidationForm()
    {
        $applicants = $this->applicantService->getConsolidationOptions();

        return view('trademarks::applicants.consolidate', compact('applicants'));
    }

    public function consolidateApplicants(Request $request)
    {
        $validated = $request->validate([
            'target_applicant_id' => 'required|exists:applicants,id',
            'source_applicant_ids' => 'required|array|min:1',
            'source_applicant_ids.*' => 'exists:applicants,id',
        ]);

        try {
            $result = $this->applicantService->consolidate(
                (int) $validated['target_applicant_id'],
                $validated['source_applicant_ids'],
                (string) $request->user()->name
            );

            return redirect()->route('trademarks.applicants.index')->with(
                'success',
                "Successfully consolidated {$result['source_count']} applicants into '{$result['target_name']}'. " .
                "Updated {$result['updated_tickets']} trademark tickets. Source applicants were preserved."
            );
        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            Log::error('Applicant consolidation failed', [
                'error' => $e->getMessage(),
                'user' => $request->user()->name,
            ]);

            return redirect()->back()->with('error', 'Consolidation failed: ' . $e->getMessage());
        }
    }

    public function trashed(Request $request)
    {
        $data = $this->applicantService->getListing($request->all(), true);
        $applicants = $data['applicants'];
        $countries = $data['countries'];

        return view('trademarks::applicants.trashed', compact('applicants', 'countries'));
    }

    public function restore($id)
    {
        $result = $this->applicantService->restore((int) $id, (string) request()->user()->name);

        if ($result !== 'restored') {
            $message = $result === 'not_found' ? 'Applicant not found.' : 'Applicant is not deleted.';

            return redirect()->route('trademarks.applicants.trashed')->with('error', $message);
        }

        return redirect()->route('trademarks.applicants.trashed')
            ->with('success', 'Applicant restored successfully');
    }

    public function forceDelete($id)
    {
        $result = $this->applicantService->forceDelete((int) $id, (string) request()->user()->name);

        if ($result !== 'deleted') {
            $message = $result === 'not_found' ? 'Applicant not found.' : 'Applicant is not deleted.';

            return redirect()->route('trademarks.applicants.trashed')->with('error', $message);
        }

        return redirect()->route('trademarks.applicants.trashed')
            ->with('success', 'Applicant permanently deleted');
    }
}
