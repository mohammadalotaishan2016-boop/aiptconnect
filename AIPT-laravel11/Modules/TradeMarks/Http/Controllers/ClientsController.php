<?php

namespace Modules\TradeMarks\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use App\Support\IdentityMasker;
use Illuminate\Support\Facades\Log;
use Modules\TradeMarks\Services\ClientManagementService;
use Modules\TradeMarks\Services\ClientInsightsService;

class ClientsController extends Controller
{

      /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response`
     */
    public function __construct(
        private ClientManagementService $clientService,
        private ClientInsightsService $clientInsightsService
    )
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:client-list', ['only' => ['countryFilteration', 'countryFilterationData', 'countryAnalysis', 'printReport', 'generateProfessionalReport', 'statistics']]);
        $this->middleware('permission:client-edit', ['only' => ['sendtoclientaction', 'sendReport', 'sendtoclient']]);

        $this->middleware('auth');
        $this->middleware('permission:client-list|client-create|client-edit|client-delete', ['only' => ['index','show']]);
        $this->middleware('permission:client-create', ['only' => ['create','store']]);
        $this->middleware('permission:client-edit', ['only' => ['edit','update']]);
        $this->middleware('permission:client-delete', ['only' => ['destroy', 'trashed', 'restore', 'forceDelete']]);
        $this->middleware('permission:client-consolidate', ['only' => ['showConsolidationForm', 'consolidateClients']]);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $clients = $this->clientService->getIndexClients();

        return view('trademarks::clients.index', compact('clients'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
            $data = $this->clientService->getFormOptions();
            $countries = $data['countries'];
            $type_clients = $data['type_clients'];
            $associates = $data['associates'];
            return view('trademarks::clients.add', compact('countries','type_clients','associates'));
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
            'name'=>   'required|unique:clients,client_name',
            'code' => 'nullable|string|max:32|unique:clients,code',
            'img_path' => 'required|image|mimes:jpg,png,jpeg|max:2048',
            'country'=> 'required|exists:countries,id',
            'type_client'=> 'required|exists:type_clients,id',
         //   'associate'=> 'required|exists:associates,id',
            
          ]);
          $this->clientService->create(
              $validated,
              $request->file('img_path'),
              (int) $request->user()->id,
              (string) $request->user()->name,
              $request->all()
          );

          return redirect()->route('clients.index')->with('success','Client created successfully');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $data = $this->clientService->getClientViewData((int) $id);
        if ($data === null) {
            return redirect()->route('clients.index')->with('error', 'Client not found or has been deleted.');
        }
        $countries = $data['countries'];
        $type_clients = $data['type_clients'];
        $client = $data['client'];
        $associates = $data['associates'];

        return view('trademarks::clients.show', compact('countries','type_clients','client','associates'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $data = $this->clientService->getClientViewData((int) $id);
        if ($data === null) {
            return redirect()->route('clients.index')->with('error', 'Client not found or has been deleted.');
        }
        $countries = $data['countries'];
        $type_clients = $data['type_clients'];
        $client = $data['client'];
        $associates = $data['associates'];

        return view('trademarks::clients.edit', compact('countries','type_clients','client','associates'));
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
            'name'=>   IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT) ? 'required' : 'nullable',
            'code' => 'nullable|string|max:32|unique:clients,code,' . $id,
            'img_path' => 'image|mimes:jpg,png,jpeg|max:2048',
            'country'=> 'required|exists:countries,id',
            'type_client'=> 'required|exists:type_clients,id',
        ]);
        if (!IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT)) {
            unset($validated['name']);
        }
        if (!$this->clientService->update(
            (int) $id,
            $validated,
            $request->file('img_path'),
            (int) $request->user()->id,
            (string) $request->user()->name,
            $request->all()
        )) {
            return redirect()->route('clients.index')->with('error', 'Client not found.');
        }

        return redirect()->route('clients.index')->with('success','Client updated successfully');

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        if ($this->clientService->delete((int) $id, (string) request()->user()->name) !== 'deleted') {
            return redirect()->route('clients.index')->with('error', 'Client not found.');
        }

        return redirect()->route('clients.index')->with('success', 'Client deleted successfully');
    }

    /**
     * Show the client consolidation form
     *
     * @return \Illuminate\Http\Response
     */
    public function showConsolidationForm()
    {
        $clients = $this->clientService->getConsolidationClients();

        return view('trademarks::clients.consolidate', compact('clients'));
    }

    /**
     * Consolidate clients by updating foreign keys to point to target client
     * Source clients are preserved and not deleted
     *
     * @param Request $request
     * @return \Illuminate\Http\Response
     */
    public function consolidateClients(Request $request)
    {
        $validated = $request->validate([
            'target_client_id' => 'required|exists:clients,id',
            'source_client_ids' => 'required|array|min:1',
            'source_client_ids.*' => 'exists:clients,id',
        ]);

        try {
            $result = $this->clientService->consolidate(
                (int) $validated['target_client_id'],
                $validated['source_client_ids'],
                (string) $request->user()->name
            );

            return redirect()->route('clients.index')->with('success', 
                "Successfully consolidated {$result['source_count']} clients into '{$result['target_name']}'. " .
                "Updated {$result['updated_tickets']} trademark tickets. Source clients were preserved."
            );

        } catch (\InvalidArgumentException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            Log::error('Client consolidation failed', [
                'error' => $e->getMessage(),
                'user' => $request->user()->name,
            ]);

            return redirect()->back()->with('error', 'Consolidation failed: ' . $e->getMessage());
        }
    }

    /**
     * Display the send report form (alias for sendtoclient)
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function sendReport($id)
    {
        return $this->sendtoclient($id);
    }

    /**
     * Display the print report (redirect to professional report)
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function printReport($id)
    {
        return $this->generateProfessionalReport($id);
    }

    public function sendtoclient($id)
    {
        $data = $this->clientInsightsService->getSendReportFormData(
            (int) $id,
            (string) request()->user()->name
        );

        return view('trademarks::clients.send-report', $data);
    }

    public function sendtoclientaction(Request $request)
    {
        $data = $this->clientInsightsService->getFilteredReportData(
            $request->all(),
            (string) ($request->user()->name ?? 'System')
        );

        return view('trademarks::clients.professional-report', $data);
    }

    /**
     * Generate professional client report
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function generateProfessionalReport($id)
    {
        $data = $this->clientInsightsService->getProfessionalReportData(
            (int) $id,
            (string) (request()->user()->name ?? 'System')
        );
        if ($data === null) {
            return redirect()->back()->with('error', 'Client not found');
        }

        return view('trademarks::clients.professional-report', $data);
    }

    /**
     * Show comprehensive statistics dashboard
     *
     * @return \Illuminate\Http\Response
     */
    public function statistics(Request $request)
    {
        $data = $this->clientInsightsService->getStatisticsData(
            $request->query(),
            IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT),
            (string) ($request->user()->name ?? 'System')
        );

        return view('trademarks::clients.statistics', $data);
    }

    /**
     * Show soft deleted clients
     *
     * @return \Illuminate\Http\Response
     */
    public function trashed()
    {
        $clients = $this->clientService->getTrashedClients();
          
        return view('trademarks::clients.trashed', compact('clients'));
    }

    /**
     * Restore a soft deleted client
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function restore($id)
    {
        $result = $this->clientService->restore((int) $id, (string) request()->user()->name);
        if ($result === 'not_found') {
            return redirect()->route('clients.trashed')->with('error', 'Client not found.');
        }
        if ($result === 'not_deleted') {
            return redirect()->route('clients.trashed')->with('error', 'Client is not deleted.');
        }
        
        return redirect()->route('clients.trashed')->with('success', 'Client restored successfully');
    }

    /**
     * Permanently delete a client
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function forceDelete($id)
    {
        $result = $this->clientService->forceDelete((int) $id, (string) request()->user()->name);
        if ($result === 'not_found') {
            return redirect()->route('clients.trashed')->with('error', 'Client not found.');
        }
        if ($result === 'not_deleted') {
            return redirect()->route('clients.trashed')->with('error', 'Client is not deleted.');
        }
        
        return redirect()->route('clients.trashed')->with('success', 'Client permanently deleted');
    }

    /**
     * Display country analysis page
     */
    public function countryAnalysis()
    {
        $countries = $this->clientInsightsService->getCountries();

        return view('trademarks::clients.country-analysis', compact('countries'));
    }

    /**
     * Get country analysis data via AJAX
     */
    public function countryAnalysisData(Request $request)
    {
        $data = $this->clientInsightsService->getCountryAnalysis(
            $request->all(),
            IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT)
        );

        return response()->json($data);
    }
    public function countryFilteration()
    {
        $countries = $this->clientInsightsService->getCountries();

        return view('trademarks::clients.country-filteration', compact('countries'));
    }

    public function countryFilterationData(Request $request)
    {
        $countryId = $request->get('country_id');
        if (!$countryId) {
            return response()->json([
                'success' => false,
                'message' => 'Country is required',
            ]);
        }

        $data = $this->clientInsightsService->getCountryFilterData(
            (int) $countryId,
            $request->get('search'),
            IdentityMasker::canSee(IdentityMasker::TYPE_CLIENT)
        );

        return response()->json($data);
    }
}
