<?php

namespace Modules\Accounting\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Modules\Accounting\Entities\Section;

class SectionController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:accounting.sections.view', ['only' => ['index', 'show', 'getServices', 'getInvoiceItems']]);
        $this->middleware('permission:accounting.sections.create', ['only' => ['create', 'store']]);
        $this->middleware('permission:accounting.sections.edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:accounting.sections.delete', ['only' => ['destroy']]);
    }

    /**
     * Display a listing of the sections.
     * @return View
     */
    public function index(): View
    {
        $sections = Section::with(['services', 'invoiceItems'])->paginate(10);
        return view('accounting::sections.index', compact('sections'));
    }

    /**
     * Show the form for creating a new section.
     * @return View
     */
    public function create(): View
    {
        return view('accounting::sections.create');
    }

    /**
     * Store a newly created section in storage.
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        $validatedData = $request->validate([
            'section_name' => ['required', 'string', 'max:999'],
            'description' => ['nullable', 'string'],
            'added_by' => ['nullable', 'exists:users,id']]);

        $section = Section::create($validatedData);
        return redirect()->route('accounting.sections.show', $section)
                         ->with('success', 'Section created successfully.');
    }

    /**
     * Show the specified section.
     * @param Section $section
     * @return View
     */
    public function show(Section $section): View
    {
        // Load the relationships to avoid null issues
        $section->load(['services', 'invoiceItems']);
        return view('accounting::sections.show', compact('section'));
    }

    /**
     * Show the form for editing the specified section.
     * @param Section $section
     * @return View
     */
    public function edit(Section $section): View
    {
        return view('accounting::sections.edit', compact('section'));
    }

    /**
     * Update the specified section in storage.
     * @param Request $request
     * @param Section $section
     * @return RedirectResponse
     */
    public function update(Request $request, Section $section): RedirectResponse
    {
        $validatedData = $request->validate([
            'section_name' => ['required', 'string', 'max:999'],
            'description' => ['nullable', 'string'],
            'added_by' => ['nullable', 'exists:users,id']]);

        $section->update($validatedData);
        return redirect()->route('accounting.sections.show', $section)
                         ->with('success', 'Section updated successfully.');
    }

    /**
     * Remove the specified section from storage.
     * @param Section $section
     * @return RedirectResponse
     */
    public function destroy(Section $section): RedirectResponse
    {
        $section->delete();
        return redirect()->route('accounting.sections.index')
                         ->with('success', 'Section deleted successfully.');
    }

    /**
     * Display a listing of services for a specific section.
     * @param Section $section
     * @return View
     */
    public function getServices(Section $section): View
    {
        $services = $section->services()->paginate(10); // Correct!
        return view('accounting::sections.services.index', compact('section', 'services'));
    }

    /**
     * Display a listing of invoice items for a specific section.
     * @param Section $section
     * @return View
     */
    public function getInvoiceItems(Section $section): View
    {
        $invoiceItems = $section->invoiceItems()->paginate(10); 
        return view('accounting::sections.invoice_items.index', compact('section', 'invoiceItems'));
    }
}