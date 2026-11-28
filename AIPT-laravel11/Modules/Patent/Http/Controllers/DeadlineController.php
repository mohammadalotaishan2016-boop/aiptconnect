<?php

namespace Modules\Patent\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use Modules\Patent\Services\DeadlineService;

class DeadlineController extends Controller
{


    public function __construct(
        protected DeadlineService $deadlineService
    ) {
        $this->middleware('permission:patents-Deadline-list', ['only' => ['index', 'ajax']]);
        $this->middleware('permission:patents-Deadline-markDone', ['only' => ['markDone']]);

    }




    public function index(Request $request)
    {
        $results = $this->deadlineService->openDeadlines(
            $this->filledFilters($request, ['aipt_ref', 'country_id', 'method_id'])
        );

        // + countries, methods
        return view('patent::applications.deadlines', compact('results') + $this->deadlineService->filterOptions());
    }

    public function ajax(Request $request)
    {
        $results = $this->deadlineService->tableRows(
            $this->filledFilters($request, ['aipt_ref', 'country_id', 'method_id', 'client_id', 'associate_id'])
        );

        return view('patent.deadlines.partials.table', compact('results'))->render();
    }


    public function markDone($id, Request $request)
    {
        $isDone = $request->has('is_done');

        $comment = $this->deadlineService->markDone((int) $id, $isDone, $request->user());

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name . $comment);

        return redirect()->route('patent.deadlines.index')->with('success', 'Updated successfully!');
    }

    /**
     * Only the filled values of $keys, like $request->filled() did.
     */
    private function filledFilters(Request $request, array $keys): array
    {
        return array_filter($request->only($keys), fn ($value) => filled($value));
    }
}
