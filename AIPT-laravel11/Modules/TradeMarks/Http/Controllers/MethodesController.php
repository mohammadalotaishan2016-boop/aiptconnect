<?php

namespace Modules\TradeMarks\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\TradeMarks\Services\MethodeManagementService;

class MethodesController extends Controller
{
    public function __construct(private MethodeManagementService $methodeService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:methode-list', ['only' => ['trashed']]);
        $this->middleware('permission:methode-delete', ['only' => ['forceDelete']]);
        $this->middleware('permission:methode-edit', ['only' => ['restore']]);

        $this->middleware('auth');
        $this->middleware('permission:methode-list|methode-create|methode-edit|methode-delete', ['only' => ['index','show']]);
        $this->middleware('permission:methode-create', ['only' => ['create','store']]);
        $this->middleware('permission:methode-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:methode-delete', ['only' => ['destroy']]);
    }

       /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $methodes = $this->methodeService->getIndexRows();

        return view('trademarks::methodes.index', compact('methodes'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('trademarks::methodes.add');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|unique:methodes,_methode_name',
            'color' => 'required|unique:methodes,color',
        ]);

        $user = $request->user();
        $this->methodeService->create(
            $validated['name'],
            $validated['color'],
            (int) $user->department_id,
            (int) $user->id,
            $request->all(),
            (string) $user->name
        );

        return redirect()->route('methodes.index')->with('success', 'methode created successfully');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $methode = $this->methodeService->getForEdit($this->resolveId($id));

        return view('trademarks::methodes.edit', compact('methode'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'name' => 'required',
        ]);
        $this->methodeService->update(
            $this->resolveId($id),
            $validated['name'],
            $request->input('color'),
            $request->all(),
            (string) $request->user()->name
        );

        return redirect()->route('methodes.index')->with('success', 'methode updated successfully ');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $this->methodeService->delete($this->resolveId($id), (string) request()->user()->name);

        return redirect()->route('methodes.index')->with('success', 'methode deleted successfully');
    }

    private function resolveId($id): int
    {
        $resolvedId = filter_var($id, FILTER_VALIDATE_INT);
        abort_if($resolvedId === false || $resolvedId < 1, 404);

        return $resolvedId;
    }
}
