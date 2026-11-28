<?php

namespace Modules\TradeMarks\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Modules\TradeMarks\Services\POAWorkflowService;

class POAController extends Controller
{
    public function __construct(private POAWorkflowService $poaService)
    {
        // Staff route permissions. Login, password reset, and /push-notification have none.
        $this->middleware('permission:trademark-poa-list', ['only' => ['index', 'downloadPDF', 'downloadSignedPDF', 'edit', 'selectTemplate', 'show', 'signedDocuments', 'viewSignedDocument', 'getTemplatesByCountry']]);
        $this->middleware('permission:trademark-poa-manage', ['only' => ['create', 'generateForm', 'generate', 'saveSignature', 'store', 'update', 'verifySignature']]);
        $this->middleware('permission:trademark-poa-delete', ['only' => ['destroy']]);

        $this->middleware('auth');
    }

    public function index()
    {
        $templates = $this->poaService->getTemplates();

        return view('trademarks::poa.index', compact('templates'));
    }

    public function create()
    {
        $countries = $this->poaService->getCountries();

        return view('trademarks::poa.create', compact('countries'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->templateValidationRules());
        $this->poaService->createTemplate(
            $validated,
            (int) $request->user()->id,
            (string) $request->user()->name
        );

        return redirect()->route('poa.index')->with('success', 'POA template created successfully');
    }

    public function show($id)
    {
        $template = $this->poaService->findTemplate((int) $id, ['country', 'creator']);
        $variables = $template->extractVariables();

        return view('trademarks::poa.show', compact('template', 'variables'));
    }

    public function edit($id)
    {
        $template = $this->poaService->findTemplate((int) $id);
        $countries = $this->poaService->getCountries();

        return view('trademarks::poa.edit', compact('template', 'countries'));
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate($this->templateValidationRules());
        $template = $this->poaService->findTemplate((int) $id);
        $this->poaService->updateTemplate(
            $template,
            $validated,
            (string) $request->user()->name
        );

        return redirect()->route('poa.index')->with('success', 'POA template updated successfully');
    }

    public function destroy(Request $request, $id)
    {
        $template = $this->poaService->findTemplate((int) $id);
        $this->poaService->deleteTemplate($template, (string) $request->user()->name);

        return redirect()->route('poa.index')->with('success', 'POA template deleted successfully');
    }

    public function selectTemplate()
    {
        $countries = $this->poaService->getCountries();

        return view('trademarks::poa.select', compact('countries'));
    }

    public function getTemplatesByCountry($countryId)
    {
        return response()->json([
            'success' => true,
            'templates' => $this->poaService->getTemplatesByCountry((int) $countryId),
        ]);
    }

    public function generateForm($id)
    {
        $template = $this->poaService->findTemplate((int) $id, ['country']);
        $variables = $template->extractVariables();

        return view('trademarks::poa.generate', compact('template', 'variables'));
    }

    public function generate(Request $request, $id)
    {
        $template = $this->poaService->findTemplate((int) $id, ['country']);
        $request->validate($this->poaService->getRequiredVariableRules($template));
        $renderedContent = $this->poaService->renderTemplate($template, $request->input('variables', []));

        return view('trademarks::poa.preview', compact('template', 'renderedContent'));
    }

    public function downloadPDF(Request $request, $id)
    {
        $template = $this->poaService->findTemplate((int) $id, ['country']);
        $renderedContent = $this->poaService->renderTemplate($template, $request->input('variables', []));
        $pdf = \PDF::loadView('trademarks::poa.pdf', [
            'template' => $template,
            'content' => $renderedContent,
            'signature' => $request->input('signature_data'),
        ]);

        return $pdf->download('POA_' . $template->template_name . '_' . now()->format('Y-m-d') . '.pdf');
    }

    public function saveSignature(Request $request, $id)
    {
        $validated = $request->validate([
            'signature_data' => 'required|string',
            'signer_name' => 'required|string|max:255',
            'signer_email' => 'nullable|email',
            'variables' => 'required|array',
            'signature_notes' => 'nullable|string',
        ]);
        $template = $this->poaService->findTemplate((int) $id);
        $signature = $this->poaService->createSignature(
            $template,
            $validated,
            (string) $request->ip(),
            $request->userAgent(),
            $request->user() ? (int) $request->user()->id : null
        );

        return response()->json([
            'success' => true,
            'message' => 'Document signed successfully',
            'reference' => $signature->document_reference,
            'signature_id' => $signature->id,
            'verification_code' => $signature->verification_code,
        ]);
    }

    public function viewSignedDocument($reference)
    {
        $signature = $this->poaService->findSignatureByReference(
            (string) $reference,
            ['template.country', 'signer']
        );
        $template = $signature->template;
        $renderedContent = $this->poaService->renderTemplate($template, $signature->variables_data);

        return view('trademarks::poa.signed-document', compact('signature', 'template', 'renderedContent'));
    }

    public function verifySignature(Request $request, $reference)
    {
        $validated = $request->validate([
            'verification_code' => 'required|string',
        ]);
        $signature = $this->poaService->findSignatureByReference((string) $reference);

        if ($this->poaService->verifySignature($signature, $validated['verification_code'])) {
            return response()->json([
                'success' => true,
                'message' => 'Signature verified successfully',
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Invalid verification code',
        ], 400);
    }

    public function signedDocuments($id)
    {
        $template = $this->poaService->findTemplate((int) $id, ['country']);
        $signatures = $this->poaService->getSignaturesForTemplate((int) $id);

        return view('trademarks::poa.signed-list', compact('template', 'signatures'));
    }

    public function downloadSignedPDF($reference)
    {
        $signature = $this->poaService->findSignatureByReference(
            (string) $reference,
            ['template.country']
        );
        $template = $signature->template;
        $renderedContent = $this->poaService->renderTemplate($template, $signature->variables_data);
        $pdf = \PDF::loadView('trademarks::poa.pdf', [
            'template' => $template,
            'content' => $renderedContent,
            'signature' => $signature->signature_data,
            'signed_info' => $signature,
        ]);

        return $pdf->download('Signed_POA_' . $reference . '.pdf');
    }

    private function templateValidationRules(): array
    {
        return [
            'template_name' => 'required|string|max:255',
            'country_id' => 'required|exists:countries,id',
            'template_content' => 'required',
            'description' => 'nullable|string',
            'is_active' => 'nullable|boolean',
            'requires_signature' => 'nullable|boolean',
            'signature_field_label' => 'nullable|string|max:255',
            'signature_instructions' => 'nullable|string',
        ];
    }
}
