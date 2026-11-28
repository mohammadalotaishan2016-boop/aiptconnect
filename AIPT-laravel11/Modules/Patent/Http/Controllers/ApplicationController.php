<?php

namespace Modules\Patent\Http\Controllers;


use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Modules\Patent\Services\ApplicationService;
use Modules\Patent\Services\PatentNotificationService;


class ApplicationController extends Controller
{
    const tableType = 'pt_patent_tkts';

    /** Request fields store() hands to the service (priority / pct are mapped first, see store()). */
    private const STORE_FIELDS = [
        'route', 'application_title', 'associate_id', 'methode_id', 'procedure_id',
        'clients_fk', 'assigneds_fk', 'applicants_fk', 'associate_fk', 'countries_fk', 'services_fk',
    ];

    /** Request fields ajax() / myajax() hand to the service (filters, search, sorting, paging). */
    private const LIST_FIELDS = ['client', 'country', 'verify', 'search', 'sort_by', 'sort_order', 'order', 'start', 'length'];

    /** Request fields update() hands to the service. */
    private const UPDATE_FIELDS = [
        'application_status', 'route', 'aipt_ref', 'application_title', 'pct_no', 'pct_date', 'priority_no',
        'priority_date', 'methode_id', 'services_fk', 'associates_fks', 'clients_fk', 'applicants_fk', 'countries_fk',
        'associate_fk', 'assigneds_fk',
    ];

    /** Request fields updateCountryDetails() hands to the service. */
    private const COUNTRY_DETAILS_FIELDS = [
        'attachment', 'route', 'application_status', 'client_ref', 'aipt_ref', 'pct_no', 'pct_date', 'filing_date',
        'filing_no', 'Periority_no', 'Periority_date', 'methode_id', 'priority_extra', 'procedure_id', 'grant_date',
        'grant_no', 'publication_date', 'national_phase_entry_date', 'applicant_type', 'associates_fks', 'assigneds_fk',
        'date_type', 'manual_date', 'deadlines',
    ];

    protected PatentNotificationService $notificationService;
    protected ApplicationService $applicationService;

    public function __construct(
        PatentNotificationService $notificationService,
        ApplicationService $applicationService
    ) {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:patents-application-list', ['only' => ['ajax', 'getData', 'myindex', 'myajax', 'show']]);
        $this->middleware('permission:patents-application-approve', ['only' => ['verifyApplication']]);
        $this->middleware('permission:patents-application-create', ['only' => ['createSubApplication', 'importApplications', 'importView']]);
        $this->middleware('permission:patents-application-export', ['only' => ['downloadTemplate']]);

        $this->notificationService = $notificationService;
        $this->applicationService = $applicationService;
        $this->middleware('permission:patents-application-list', ['only' => ['index']]);
        $this->middleware('permission:patents-application-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:patents-application-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:patents-application-editCountry', ['only' => ['editCountryDetails', 'updateCountryDetails']]);
        $this->middleware('permission:patents-application-upload', ['only' => ['fileUploadPost']]);
        $this->middleware('permission:patents-application-delete', ['only' => ['destroy']]);
    }
    public function index()
    {
        // تجميع بيانات التطبيقات مع أسماء العلاقات كمثال
        $data = $this->applicationService->paginate();

        // لجلب بيانات الفلاتر - المدن والعملاء والدول

        $clients = $this->applicationService->clientNames();


        $countries = $this->applicationService->countryNames();
        $country = $this->applicationService->countries();

        return view('patent::applications.index', compact('data', 'clients', 'countries', 'country'));
    }
    public function ajax(Request $request)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'error' => 'Authentication required',
                'redirect' => route('login')
            ], 401);
        }

        // filters, search, sorting and paging
        $page = $this->applicationService->ajaxPage($request->only(self::LIST_FIELDS));
        $totalRecords = $page['total'];
        $data = $page['data'];


        $formatted = $data->map(function ($item) {

            $statusColors = [
                'Active' => 'success',
                'Closed' => 'secondary',
                'Under filing' => 'primary',
                'Transferred' => 'info',
                'Rejected' => 'danger',
                'Inactive' => 'dark',
                'Abandon' => 'warning',
                'Inquiry' => 'light',
            ];

            $color = $statusColors[$item->application_status] ?? 'secondary';

            // الدول مرتبة حسب تاريخ الإضافة
            $countries = $this->applicationService->countryRows($item->id);

            $countryHtml = '';

            foreach ($countries as $country) {

                $countryHtml .= e($country->name);

                if ($country->verify) {
                    $countryHtml .= ' <i class="fas fa-check-circle text-success"></i>';
                }

                $countryHtml .= '<br>';
            }

            // Get sub-applications
            $subApplications = $this->applicationService->subApplications($item->id);

            return [
                'aipt_ref'            => $item->aipt_ref,
                'client_ref'          => $item->client_ref,
                'pct_no'              => $item->pct_no,
                'priority_no'         => $item->priority_no,
                'application_title'   => $item->application_title,
                'clients'             => $item->clients,
                'applicants'          => $item->applicants,
                'countries'           => $countryHtml,
                'application_status'  => '<span class="badge bg-' . $color . '">' . $item->application_status . '</span>',
                'actions'             => view('patent::applications.partials.actions', compact('item', 'subApplications'))->render(),
            ];
        });
        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $totalRecords,
            'data' => $formatted,
        ]);
    }
    public function myindex()
    {
        // تجميع بيانات التطبيقات مع أسماء العلاقات كمثال
        $data = $this->applicationService->paginateAddedBy(auth()->id());

        // لجلب بيانات الفلاتر - المدن والعملاء والدول

        $clients = $this->applicationService->clientNames();


        $countries = $this->applicationService->countryNames();
        $country = $this->applicationService->countries();

        return view('patent::applications.index', compact('data', 'clients', 'countries', 'country'));
    }
    public function myajax(Request $request)
    {
        // Check if user is authenticated
        if (!Auth::check()) {
            return response()->json([
                'error' => 'Authentication required',
                'redirect' => route('login')
            ], 401);
        }

        // only the user's applications; filters, search, sorting and paging
        $page = $this->applicationService->myAjaxPage($request->only(self::LIST_FIELDS), auth()->id());
        $totalRecords = $page['total'];
        $data = $page['data'];

        // تجهيز البيانات
        $formatted = $data->map(function ($item) {
            $statusColors = [
                'Active' => 'success',
                'Closed' => 'secondary',
                'Under filing' => 'primary',
                'Transferred' => 'info',
                'Rejected' => 'danger',
                'Inactive' => 'dark',
                'Abandon' => 'warning',
                'Inquiry' => 'light',
            ];
            $color = $statusColors[$item->application_status] ?? 'secondary';

            // Get sub-applications (country details) for this main application
            $subApplications = $this->applicationService->subApplications($item->id);

            return [
                'aipt_ref' => $item->aipt_ref,
                'client_ref' => $item->client_ref,
                'pct_no' => $item->pct_no,
                'priority_no' => $item->priority_no, // لازم ترجع العمود ده عشان DataTables

                'application_title' => $item->application_title,
                'clients' => $item->clients,
                'applicants' => $item->applicants,
                'countries' => $item->countries,
                'application_status' => '<span class="badge bg-' . $color . '">' . $item->application_status . '</span>',
                'actions' => view('patent::applications.partials.actions', compact('item', 'subApplications'))->render(),
            ];
        });

        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalRecords,
            'recordsFiltered' => $totalRecords,
            'data' => $formatted,
        ]);
    }
    public function create()
    {


        $clients = $this->applicationService->clients();
        $applicants = $this->applicationService->applicants();
        $associates = $this->applicationService->associates();
        $countries = $this->applicationService->countries();
        $methods = $this->applicationService->methods();
        $service_types = $this->applicationService->serviceTypes();
        $procedures = $this->applicationService->procedures();
        $users = $this->applicationService->departmentUsers();
        return view('patent::applications.create', compact(
            'clients',
            'applicants',
            'associates',
            'countries',
            'methods',
            'service_types',
            'procedures',
            'users'
        ));
    }
    public function store(Request $request)
    {

        // ✅ Step 1: Validation

        $validated = $request->validate([
            'route' => 'required|in:PCT,Paris,National,UtilityModel,validation',
            'application_title' => 'required|string|max:255',
            // 'methode_id'        => 'required|integer|exists:pt_methodes,id',
            // 'associate_id'     => 'required|integer|exists:pt_associates,id',
            // 'procedure_id'      => 'required|integer|exists:pt_procedures,id',

            // PCT fields (تكون مطلوبة فقط لو route = PCT)
            'pct_no' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('pt_patent_tkts', 'pct_no'),

                Rule::requiredIf(fn() => $request->route == 'PCT'),
            ],
            'pct_date' => [
                'nullable',
                'date',
                Rule::requiredIf(fn() => $request->route == 'PCT'),
            ],

            // Priority fields (تكون مطلوبة فقط لو route != PCT)
            'priority_no' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn() => $request->route == 'Paris' ||  $request->route == 'UtilityModel'),
                Rule::unique('pt_patent_tkts', 'priority_no'),

            ],
            'priority_date' => [
                'nullable',
                'date',
                Rule::requiredIf(fn() => $request->route == 'Paris' ||  $request->route == 'UtilityModel'),
            ],


            'ep_filing_number_pct_no' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('pt_patent_tkts', 'pct_no'),

                Rule::requiredIf(fn() => $request->route == 'validation'),
            ],
            'ep_filing_date_pct_date' => [
                'nullable',
                'date',
                Rule::requiredIf(fn() => $request->route == 'validation'),
            ],

            // Priority fields (تكون مطلوبة فقط لو route != PCT)
            'ep_publication_number_priority_no' => [
                'nullable',
                'string',
                'max:255',
                Rule::requiredIf(fn() => $request->route == 'validation'),
                Rule::unique('pt_patent_tkts', 'priority_no'),

            ],
            'ep_publication_date_priority' => [
                'nullable',
                'date',
                Rule::requiredIf(fn() => $request->route == 'validation'),
            ],








        ]);

        $priority_no = $request->priority_no;
        $priority_date = $request->priority_date;
        $pct_no = $request->pct_no;
        $pct_date = $request->pct_date;

        if ($request->route == 'validation') {
            $priority_no = $request->ep_publication_number_priority_no;
            $priority_date = $request->ep_publication_date_priority;
            $pct_no = $request->ep_filing_number_pct_no;
            $pct_date = $request->ep_filing_date_pct_date;
        }


        // in vaildation case
        //PCT  number->EP Filing Number
        // PCT  date->EP Filing Date 

        // Priority  number ->EP Publication Number
        // Priority  date ->EP Publication date

        $ticketId = $this->applicationService->store(
            array_merge(
                $request->only(self::STORE_FIELDS),
                compact('priority_no', 'priority_date', 'pct_no', 'pct_date')
            ),
            $validated,
            auth()->id()
        );

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name . 'store');

        return redirect()->route('patent.applications.edit', $ticketId)->with('success', 'Application created successfully.');
    }
    public function edit($id)
    {
        $application = $this->applicationService->findWithOldPriority($id);

        $clients = $this->applicationService->clients();
        $applicants = $this->applicationService->applicants();
        $associates = $this->applicationService->associates();
        $countries = $this->applicationService->countries();
        $service_types = $this->applicationService->serviceTypes();
        $users = $this->applicationService->departmentUsers();
        $procedures = $this->applicationService->procedures();
        $methods = $this->applicationService->methods();
        // $country_details = DB::table('pt_country_details_tkts')->where('table_type', 'pt_patent_tkts')
        //     ->where('table_id', $id)->get();

        $histories = $this->applicationService->histories($id);

        // العلاقات المرتبطة
        $client_ids = $this->applicationService->linkedIds('pt_clients_fks', 'pt_client_id', $id);
        $associates_fks = $this->applicationService->linkedIds('pt_associates_fks', 'associate_id', $id);

        $applicant_ids = $this->applicationService->linkedIds('pt_applicants_fks', 'pt_applicant_id', $id);

        $country_ids = $this->applicationService->linkedIds('pt_country_fks', 'country_id', $id);


        $country_details = $this->applicationService->countryDetails($id, $country_ids);
        $service_types_ids = $this->applicationService->linkedIds('pt_service_types_fks', 'pt_service_type_id', $id);

        $assigneds_ids = $this->applicationService->linkedIds('pt_assigneds_fks', 'user_id', $id);
        // المدد النهائية المرتبطة بالحالة والدولة
        $deadlines = $this->applicationService->methodDeadlines($id);
        $has_deadline = $this->applicationService->calculateDeadlinesForApplication($application);

        $pt_deadline  = $this->applicationService->messages($id);

        $secretaryRelatedTickets = $this->applicationService->secretaryTicketsForApplication($id);

        return view('patent::applications.edit', compact(
            'application',
            'clients',
            'applicants',
            'associates',
            'countries',
            'service_types',
            'users',
            'client_ids',
            'applicant_ids',
            'country_ids',
            'deadlines',
            'procedures',
            'methods',
            'has_deadline',
            'histories',
            'service_types_ids',
            'assigneds_ids',
            'associates_fks',
            'country_details',
            'pt_deadline',
            'secretaryRelatedTickets'
        ));
    }
    public function editCountryDetails($country_id)
    {



        $countryDetails = $this->applicationService->findCountryDetailsWithVerifier($country_id);

        if (!$countryDetails) {
            return back()->with('error', 'Country details not found.');
        }

        // Handle recursive structure: table_type can be 'pt_patent_tkts' or 'pt_country_details_tkts'
        [$application, $parentCountryDetail] = $this->applicationService->applicationAndParent($countryDetails);

        $orphanedParentPatent = $application === null;
        if ($orphanedParentPatent) {
            Log::warning('Country detail edit: parent patent missing', [
                'country_detail_id' => $countryDetails->id,
                'table_type' => $countryDetails->table_type,
                'table_id' => $countryDetails->table_id,
            ]);
            // Soft stub so the view can still render designation fields for repair
            $application = (object) [
                'id' => null,
                'aipt_ref' => $countryDetails->aipt_ref,
                'client_ref' => $countryDetails->client_ref,
                'application_title' => null,
                'route' => $countryDetails->route,
                'pct_no' => $countryDetails->pct_no,
                'pct_date' => $countryDetails->pct_date,
                'priority_no' => $countryDetails->priority_no,
                'priority_date' => $countryDetails->priority_date,
            ];
        }

        $users = $this->applicationService->allUsers();
        $assigneds_ids = $this->applicationService->linkedIds('pt_assigneds_fks', 'user_id', $countryDetails->id, 'pt_country_details_tkts');
        $countries = $this->applicationService->countries();
        $methods = $this->applicationService->allMethods();
        $associates = $this->applicationService->associates();
        $has_deadline = $this->applicationService->calculateDeadlinesForApplication($countryDetails);
        $procedures = $this->applicationService->procedures();

        // one pt_messages reminder per deadline (known issue P-02)
        $this->applicationService->addDeadlineReminders($has_deadline, $countryDetails, $application);
        $notes = $this->applicationService->notes($countryDetails->id);


        $histories = $this->applicationService->countryDetailHistories($countryDetails->id);


        $stepLogs = $this->applicationService->stepLogs($countryDetails->id);

        // Get sub-applications (recursive) for this country detail
        $subApplications = $this->applicationService->childSubApplications($country_id);

        $secretaryRelatedTickets = $this->applicationService->secretaryTicketsForCountryDetail($country_id);

        return view('patent::applications.countryDeails', compact(
            'countryDetails',
            'countries',
            'methods',
            'associates',
            'users',
            'assigneds_ids',
            'has_deadline',
            'histories',
            'stepLogs',
            'application',
            'procedures',
            'subApplications',
            'parentCountryDetail',
            'secretaryRelatedTickets',
            'notes',
            'orphanedParentPatent',
        ));
    }


    public function updateCountryDetails(Request $request, $id)
    {
        $countryDetails = $this->applicationService->findCountryDetail($id);

        if (!$countryDetails) {
            return back()->with('error', 'Country details not found.');
        }

        // Handle recursive structure
        if ($countryDetails->table_type == 'pt_patent_tkts') {
            $application = $this->applicationService->findWithOldPriority($countryDetails->table_id);
        } else {
            // For recursive sub-applications, get root application
            $rootApplicationId = $this->applicationService->getRootApplicationId($countryDetails->table_id);
            $application = $this->applicationService->findWithOldPriority($rootApplicationId);
        }
        // fields, step log, associates, assignees, history, deadlines and the note — one transaction
        $result = $this->applicationService->updateCountryDetails(
            $id,
            $countryDetails,
            $application,
            $request->only(self::COUNTRY_DETAILS_FIELDS),
            auth()->id(),
            // رفع الملفات أو الكومنت إن وُجد (called inside the transaction, at the same point as before)
            fn () => $this->saveNoteFile($request, $countryDetails->id)
        );

        if (! $result['success']) {
            return redirect()->route('patent.applications.country-details.edit', $id)->with('error', 'Error: ' . $result['error']);
        }

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name);

        return redirect()
            ->route('patent.applications.country-details.edit', $id)
            ->with('success', 'Details updated successfully.');
    }
    public function show($id)
    {
        // جلب بيانات التطبيق
        $data = $this->applicationService->findForShow($id);
        // استخراج النتائج النهائية
        $results = $this->applicationService->calculateDeadlinesForApplication($data);


        return view('patent::applications.show', compact('data', 'results'));
    }
    public function update(Request $request, $id)
    {
        // change tracking, links, countries, history and the note — one transaction
        $result = $this->applicationService->update(
            $id,
            $request->only(self::UPDATE_FIELDS),
            auth()->id(),
            // called inside the transaction, at the same point as before
            fn () => $this->saveNoteFile($request, $id)
        );

        if (! $result['success']) {
            return back()->with('error', 'Error: ' . $result['error']);
        }

        Log::info(json_encode($request->all()) . '/' . auth()->user()->name);

        return redirect()->route('patent.applications.edit', $id)->with('success', 'Application updated successfully.');
    }

    /**
     * The request part of the old fileUploadPost(): validates the comment (and the attachment) and stores the file
     * in public/PT_files. The service calls it inside its transaction and saves the "Notes" history row itself,
     * so a validation error still rolls the whole update back.
     *
     * @return array|null the note, or null when the form sent neither a file nor a comment
     */
    private function saveNoteFile(Request $request, $id): ?array
    {
        if (! ($request->hasFile('attach') || !is_null($request->patent_comment))) {
            return null;
        }

        if ($request->hasFile('attach')) {

            $request->validate([
                'patent_comment' => 'required|max:250',
                'attach' => 'required',
            ]);
            $fileName = uniqid() . '_' . $id . '_' . auth()->user()->id . '.' . $request->attach->extension();

            // $fileName = uniqid().now().'_'.$id.'_'.auth()->user()->id.'.'.$request->file->extension();
            // dd($fileName);
            $filePath = $request->attach->move(public_path('PT_files'), $fileName);
            //  $filePath = $req->file('file')->storeAs('uploads', $fileName, 'public');

            return [
                'comment' => $request->patent_comment,
                'file' => $fileName,
                'original_name' => $request->file('attach')->getClientOriginalName(),
                'log' => json_encode($request->all()) . '/' . auth()->user()->name,
            ];
        } else {

            $request->validate([
                'patent_comment' => 'required|max:50',

            ]);

            return [
                'comment' => $request->patent_comment,
                'file' => null,
                'original_name' => null,
                'log' => json_encode($request->all()) . '/' . auth()->user()->name,
            ];
        }
    }
  public function destroy($id)
    {
        $application = $this->applicationService->find($id);

        if (! $application) {
            return redirect()->back()->with('error', 'Application not found.');
        }

        // relations, country details and the ticket, in one transaction
        $result = $this->applicationService->destroy($id);

        if (! $result['success']) {
            return redirect()->back()->with('error', 'Error deleting application: ' . $result['error']);
        }

        // Notify only after the delete has actually committed successfully.
        // application_id will be nulled out by the FK's ON DELETE SET NULL
        // once the row above is gone, but the message text is already baked
        // in below so the notification stays meaningful either way.
        $actorName = auth()->user()->name ?? __('System');
        $actorRole = auth()->user()?->getRoleNames()->first() ?? __('User');
        $applicationLabel = $application->aipt_ref
            ?: ($application->pct_no ?: $application->application_title);

        $this->notificationService->notifyAllUsers(
            type: 'update',
            applicationId: (int) $id,
            applicationType: self::tableType,
            title: __('Patent update') . ': ' . $applicationLabel,
            detail: __('Patent application deleted'),
            actorId: auth()->id(),
            actorName: $actorName,
            actorRole: $actorRole,
            url: route('patent.applications.index'),
            metadata: ['change_type' => 'delete'],
        );

        return redirect()->back()->with('success', 'Deleted successfully');
    }
    public function importApplications(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
            'country_id' => 'required|exists:pt_countries,id'
        ]);


        $rows = \Maatwebsite\Excel\Facades\Excel::toCollection(null, $request->file('file'))[0]; // أول شيت
        $country = $this->applicationService->findCountry($request->country_id);
        $header = $rows->first(); // أول صف في Excel (Header)

        // Validate Excel header format (case-insensitive)
        $header7 = strtolower(trim($header[7] ?? ''));
        $header10 = strtolower(trim($header[10] ?? ''));
        $header16 = strtolower(trim($header[16] ?? ''));

        if ($header7 != 'pct no' || $header10 != 'filing no' || $header16 != 'status') {
            return back()->with('error', 'Error: Invalid Excel file format. Required columns: Column H (pct no), Column K (filing no), Column Q (status). Please download the template and use the correct format.');
        }

        // every row after the header: existing PCT no → add the country; otherwise a new application
        $this->applicationService->importRows($rows, $country, $request->country_id, auth()->id());

        return back()->with('success', 'Applications for ' . $country->name . ' have been imported successfully 🚀');
    }
    public function downloadTemplate()
    {
        $file = public_path('templates/patent_template.xlsx');
        return response()->download($file);
    }
    public function importView()
    {
        $countries = $this->applicationService->countries();
        return view('patent::applications.import', compact('countries'));
    }

    /**
     * Create a sub-application (recursive country detail)
     */
    public function createSubApplication(Request $request, $country_id)
    {
        $parentCountryDetail = $this->applicationService->findCountryDetail($country_id);

        if (!$parentCountryDetail) {
            return back()->with('error', 'Parent country detail not found.');
        }

        $validated = $request->validate([
            'country_id' => 'required|exists:pt_countries,id',
            'route' => 'nullable|in:PCT,Paris,National,UtilityModel,validation,Validation,Regular,Local,Other',
            'filing_no' => 'nullable|string|max:255',
            'filing_date' => 'nullable|date',
            'priority_no' => 'nullable|string|max:255',
            'priority_date' => 'nullable|date',
            'pct_no' => 'nullable|string|max:255',
            'pct_date' => 'nullable|date',
            'associate_id' => 'nullable|exists:pt_associates,id',
            'methode_id' => 'nullable|exists:pt_methodes,id',
            'procedure_id' => 'nullable|exists:pt_procedures,id',
        ]);

        $result = $this->applicationService->createSubApplication($country_id, $validated, auth()->id());

        if (! $result['success']) {
            return back()->with('error', 'Error creating sub-application: ' . $result['error']);
        }

        return redirect()
            ->route('patent.applications.country-details.edit', $country_id)
            ->with('success', 'Sub-application created successfully.');
    }


    public function verifyApplication($id)
    {
        $this->applicationService->verify($id, Auth::id());

        return redirect()->back()->with('success', 'Application verified successfully.');
    }
}
