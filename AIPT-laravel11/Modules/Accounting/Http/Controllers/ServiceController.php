<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Accounting\Entities\Service;
use Modules\Accounting\Entities\Section;

class ServiceController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.services.view', ['only' => ['index', 'show', 'getSection', 'getInvoiceItems']]);
        $this->middleware('permission:accounting.services.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.services.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:accounting.services.delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of the services.
     * @return View
     */
    public function index(): View
    {
        $services = Service::paginate(10); 
        return view('accounting::services.index', compact('services'));
    }

    /**
     * Show the form for creating a new service.
     * @return View
     */
    public function create(): View
    {
        $sections = Section::paginate(10); 
        return view('accounting::services.create', compact('sections'));
    }

    /**
     * Store a newly created service in storage.
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $validatedData = $request->validate([
            'service_name' => ['required', 'string', 'max:999'],
            'description' => ['nullable', 'string'],
            'acc_sections_id' => ['nullable', 'exists:acc_sections,id']]);

        $service = Service::create($validatedData);
        return redirect()->route('accounting.services.show', $service)
                         ->with('success', 'Service created successfully.');
    }

    /**
     * Show the specified service.
     * @param Service $service
     * @return View
     */
    public function show(Service $service): View
    {
        // Load the relationships to avoid null issues
        $service->load(['section', 'invoiceItems']);
        return view('accounting::services.show', compact('service'));
    }

    /**
     * Show the form for editing the specified service.
     * @param Service $service
     * @return View
     */
    public function edit(Service $service): View
    {
        $sections = Section::paginate(10); 
        return view('accounting::services.edit', compact('service', 'sections'));
    }

    /**
     * Update the specified service in storage.
     * @param Request $request
     * @param Service $service
     * @return RedirectResponse
     */
    public function update(Request $request, Service $service): RedirectResponse
    {
        $validatedData = $request->validate([
            'section_name' => ['required', 'string', 'max:999'],
            'description' => ['nullable', 'string'],
            'acc_sections_id' => ['nullable', 'exists:acc_sections,id']]);

        $service->update($validatedData);
        return redirect()->route('accounting.services.show', $service)
                         ->with('success', 'Service updated successfully.');
    }

    /**
     * Remove the specified service from storage.
     * @param Service $service
     * @return RedirectResponse
     */
    public function destroy(Service $service): RedirectResponse
    {
        $service->delete();
        return redirect()->route('accounting.services.index')
                         ->with('success', 'Service deleted successfully.');
    }

    /**
     * Get the associated section for a specific service.
     * @param Service $service
     * @return View
     */
    public function getSection(Service $service): View
    {
        $section = $service->section()->paginate(10); 
        return view('accounting::services.section.show', compact('service', 'section'));
    }

    /**
     * Display a listing of invoice items for a specific service.
     * @param Service $service
     * @return View
     */
    public function getInvoiceItems(Service $service): View
    {
        $invoiceItems = $service->invoiceItems()->paginate(10);
        $totalAmount = $service->invoiceItems()->sum('line_gross');
        return view('accounting::services.invoice_items.index', compact('service', 'invoiceItems', 'totalAmount'));
    }
}