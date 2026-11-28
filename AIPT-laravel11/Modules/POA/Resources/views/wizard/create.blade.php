@extends('poa::layouts.master')

@section('title', 'Create POA')

@section('styles')
<style>
    .wizard-step { display: none; animation: fadeInUp .4s ease; }
    .wizard-step.active { display: block; }
    .selection-card {
        border: 2px solid #e9ecef;
        border-radius: 12px;
        padding: 1rem;
        cursor: pointer;
        transition: all .3s ease;
        height: 100%;
    }
    .selection-card:hover { border-color: #667eea; transform: translateY(-3px); box-shadow: 0 8px 20px rgba(102,126,234,.15); }
    .selection-card.selected { border-color: #667eea; background: linear-gradient(135deg, rgba(102,126,234,.08), rgba(118,75,162,.08)); }
    .selection-card input { display: none; }
    .agent-locked .selection-card { cursor: default; }
    .agent-locked .selection-card:hover { transform: none; }
    .type-card { text-align: center; padding: 1.5rem; }
    .type-card i { font-size: 2rem; color: #667eea; }
    .preview-panel {
        position: sticky;
        top: 1rem;
        max-height: calc(100vh - 2rem);
        overflow-y: auto;
        background: #fff;
        border-radius: 16px;
        border: 2px solid #e9ecef;
        padding: 1.25rem;
    }
    .preview-panel .preview-content { font-size: .85rem; line-height: 1.6; white-space: pre-wrap; }
    .progress-bar-poa { height: 6px; border-radius: 3px; background: #e9ecef; overflow: hidden; margin-bottom: 1.5rem; }
    .progress-bar-poa .fill { height: 100%; background: var(--poa-primary); transition: width .4s ease; }
    .step-indicator { display: flex; gap: .5rem; margin-bottom: 1rem; flex-wrap: wrap; }
    .step-dot {
        width: 32px; height: 32px; border-radius: 50%;
        display: flex; align-items: center; justify-content: center;
        font-size: .8rem; font-weight: 700;
        background: #e9ecef; color: #6c757d; transition: all .3s;
    }
    .step-dot.active { background: linear-gradient(135deg, #667eea, #764ba2); color: #fff; }
    .step-dot.done { background: #43e97b; color: #fff; }
</style>
@endsection

@section('content')
<div class="poa-hero">
    <h2 class="mb-0"><i class="bi bi-magic"></i> Create Power of Attorney</h2>
    <p class="mb-0 opacity-75">Follow the steps to compose your POA document</p>
</div>

<form id="poaWizardForm" action="{{ route('poa.wizard.store', [], false) }}" method="POST" novalidate>
    @csrf
    <input type="hidden" name="client_id" value="{{ old('client_id', $prefill['client_id'] ?? '') }}">
    {{-- Resolved applicant id — populated by JS after a successful {module}.store / {module}.update AJAX call,
         or when an existing applicant is selected from the search box. --}}
    <input type="hidden" name="applicant_id" id="applicantIdField" value="{{ old('applicant_id', $prefill['applicant_id'] ?? '') }}">
    <input type="hidden" name="batch_item" value="{{ old('batch_item', $prefill['batch_item'] ?? '') }}">

    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show" id="serverValidationAlert">
        <strong>Please fix the following:</strong>
        <ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    @endif

    <div id="wizardClientAlert" class="alert alert-warning d-none" role="alert"></div>

    <div class="progress-bar-poa"><div class="fill" id="progressFill" style="width:12%"></div></div>
    <div class="step-indicator" id="stepIndicator">
        {{-- Dots rebuilt by JS based on POA type (Legalized skips Agents) --}}
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="poa-card p-4">
                {{-- Step 1: Type --}}
                <div class="wizard-step active" data-step="0" data-step-key="type">
                    <h5 class="mb-3">Select POA Type</h5>
                    <div class="row g-3">
                        @foreach($types as $type)
                        <div class="col-md-4">
                            <label class="selection-card type-card d-block {{ ($prefill['type_id'] ?? '') == $type->id ? 'selected' : '' }}">
                                <input type="radio" name="type_id" value="{{ $type->id }}" data-type-code="{{ $type->code }}" {{ ($prefill['type_id'] ?? '') == $type->id ? 'checked' : ($loop->first ? 'checked' : '') }}>
                                <i class="bi bi-{{ $type->code === 'legalized' ? 'translate' : ($type->code === 'draft' ? 'file-earmark' : 'pen') }} d-block mb-2"></i>
                                <strong>{{ $type->name_en }}</strong>
                                <div class="small text-muted">{{ $type->name_ar }}</div>
                            </label>
                        </div>
                        @endforeach
                    </div>

                    <div class="mt-4" id="templateSection">
                        <label class="form-label fw-semibold" id="templateLabel">Document Template</label>
                        <select name="template_id" id="templateSelect" class="form-select"
                                data-prefill-id="{{ old('template_id', $prefill['template_id'] ?? '') }}">
                            <option value="">Auto-select default template</option>
                        </select>
                        <small class="text-muted" id="templateHint">Pick a template or leave auto-select (uses default for type &amp; country)</small>

                        <div id="legalizedAppointmentPreview" class="d-none mt-3 p-3 border rounded bg-light">
                            <div class="fw-semibold mb-2"><i class="bi bi-people"></i> Appointed Agents <span class="text-muted fw-normal">(from selected country template)</span></div>
                            <pre id="legalizedAppointmentText" class="mb-0 small" style="white-space:pre-wrap;font-family:inherit"></pre>
                        </div>
                        <div id="legalizedNoProfileWarning" class="alert alert-warning d-none mt-3 py-2 small mb-0">
                            Select a country Legalized template (Saudi Arabia, Bahrain, Kuwait, UAE, Qatar, Oman, or Egypt).
                        </div>
                    </div>
                </div>

                {{-- Step 2: Applicant --}}
                <div class="wizard-step" data-step="1" data-step-key="applicant">
                    <h5 class="mb-3">Applicant Information</h5>

                    <div class="mb-3">
                        <label class="form-label fw-semibold">Source Module</label>
                        <select name="source_module" id="sourceModule" class="form-select form-select-lg">
                            <option value="">— Select module —</option>
                            @foreach($applicantModules as $mod)
                                <option value="{{ $mod['code'] }}"
                                    {{ old('source_module', $prefill['source_module'] ?? '') === $mod['code'] ? 'selected' : '' }}>
                                    {{ $mod['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Choose whether the applicant comes from Trade Marks, Patent, or Litigation</small>
                    </div>

                    @php
                        $applicantMode = old('applicant_mode', ($prefill['applicant_id'] ?? null) ? 'existing' : 'existing');
                        if (old('applicant_name_en') && ! old('applicant_id') && ! ($prefill['applicant_id'] ?? null)) {
                            $applicantMode = 'new';
                        }
                    @endphp
                    <div class="mb-3">
                        <label class="form-label fw-semibold d-block">Applicant entry</label>
                        <div class="btn-group" role="group">
                            <input type="radio" class="btn-check" name="applicant_mode" id="applicantModeExisting"
                                   value="existing" autocomplete="off" {{ $applicantMode === 'existing' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary" for="applicantModeExisting">
                                <i class="bi bi-search"></i> Search existing
                            </label>
                            <input type="radio" class="btn-check" name="applicant_mode" id="applicantModeNew"
                                   value="new" autocomplete="off" {{ $applicantMode === 'new' ? 'checked' : '' }}>
                            <label class="btn btn-outline-primary" for="applicantModeNew">
                                <i class="bi bi-person-plus"></i> Add new
                            </label>
                        </div>
                        <small class="text-muted d-block mt-1">Use <strong>Add new</strong> if the applicant is not in the system yet</small>
                    </div>

                    <div class="mb-3" id="existingApplicantWrap">
                        <label class="form-label fw-semibold">I/We: Name of Applicant</label>
                        {{-- No "name" attribute on purpose: this select is only a search/display UI.
                             The actual value submitted with the form is #applicantIdField above. --}}
                        <select id="applicantSelect" class="form-select form-select-lg"
                                data-prefill-id="{{ old('applicant_id', $prefill['applicant_id'] ?? '') }}"
                                disabled>
                            <option value="">— Select module first —</option>
                        </select>
                    </div>

                    {{-- Add new: full EN/AR fields --}}
                    <div class="mb-3 d-none" id="newApplicantWrap">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Name (EN)</label>
                                <input type="text" name="applicant_name_en" id="applicantNameEnInput" class="form-control"
                                       placeholder="Enter applicant / company name (English)"
                                       value="{{ old('applicant_name_en', $prefill['applicant_name_en'] ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">الاسم (عربي)</label>
                                <input type="text" name="applicant_name_ar" id="applicantNameArInput" class="form-control text-end" dir="rtl"
                                       placeholder="اسم مقدم الطلب بالعربي"
                                       value="{{ old('applicant_name_ar', $prefill['applicant_name_ar'] ?? '') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Address (EN)</label>
                                <textarea name="applicant_address_en" id="applicantAddressEnInput" class="form-control" rows="3"
                                          placeholder="Enter applicant address (English)">{{ old('applicant_address_en', $prefill['applicant_address_en'] ?? '') }}</textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">العنوان (عربي)</label>
                                <textarea name="applicant_address_ar" id="applicantAddressArInput" class="form-control text-end" dir="rtl" rows="3"
                                          placeholder="عنوان مقدم الطلب بالعربي">{{ old('applicant_address_ar', $prefill['applicant_address_ar'] ?? '') }}</textarea>
                            </div>
                        </div>
                        <small class="text-muted d-block mt-2">الاسم والعنوان بالإنجليزي مطلوبين، والعربي يُفضّل إدخاله لو متاح</small>
                    </div>

                    {{-- Existing applicant: editable preview, fillable if Arabic (or anything) is missing --}}
                    <div id="applicantDbPreview" class="alert alert-light border d-none">
                        <div class="fw-semibold mb-2">
                            <i class="bi bi-person-check"></i> Applicant data (from system)
                            <span class="text-muted fw-normal">— يمكنك تعديل أو إكمال البيانات الناقصة</span>
                        </div>
                        <div class="row g-3 small">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Name (EN)</label>
                                <input type="text" name="applicant_name_en_edit" id="dbNameEnInput" class="form-control form-control-sm">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">الاسم (عربي)</label>
                                <input type="text" name="applicant_name_ar_edit" id="dbNameArInput" class="form-control form-control-sm text-end" dir="rtl">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Address (EN)</label>
                                <textarea name="applicant_address_en_edit" id="dbAddressEnInput" class="form-control form-control-sm" rows="2"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">العنوان (عربي)</label>
                                <textarea name="applicant_address_ar_edit" id="dbAddressArInput" class="form-control form-control-sm text-end" dir="rtl" rows="2"></textarea>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="dbRepresentativeName">Legal representative</label>
                                <input type="text" name="representative_name" id="dbRepresentativeName" class="form-control form-control-sm"
                                       value="{{ old('representative_name') }}"
                                       placeholder="Legal representative name">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-semibold" for="dbRepresentativeTitle">Position</label>
                                <input type="text" name="representative_title" id="dbRepresentativeTitle" class="form-control form-control-sm"
                                       value="{{ old('representative_title') }}"
                                       placeholder="Position / title">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Step 3: Countries (Signed / Draft only — Legalized country comes from template) --}}
                <div class="wizard-step" data-step="2" data-step-key="countries">
                    <h5 class="mb-3" id="countriesStepTitle">Jurisdiction Countries</h5>
                    <select name="country_ids[]" id="countrySelect" class="form-select" multiple>
                        @foreach($countries as $country)
                            <option value="{{ $country->id }}" {{ in_array($country->id, old('country_ids', [])) ? 'selected' : '' }}>{{ $country->country_name }}</option>
                        @endforeach
                    </select>
                    <small class="text-muted" id="countriesStepHint">Select one or more countries where the POA applies</small>
                </div>

                {{-- Step 4: Agents (Signed / Draft only — skipped for Legalized) --}}
                <div class="wizard-step" data-step="3" data-step-key="agents">
                    <h5 class="mb-1">Appointed Agents <small class="text-muted">(select one or more)</small></h5>
                    <p class="small text-muted mb-3">Atty. Mohammad Saleh Al-Otaishan is included and cannot be removed. You can add more agents.</p>
                    <div class="row g-2" id="agentsContainer">
                        @foreach($agents as $agent)
                        @php $isLockedAgent = (int) ($lockedAgentId ?? 0) === (int) $agent->id; @endphp
                        <div class="col-12 agent-item {{ $isLockedAgent ? 'agent-locked' : '' }}" data-agent-id="{{ $agent->id }}" data-agent-code="{{ $agent->code }}">
                            <label class="selection-card d-flex gap-3 align-items-start {{ $isLockedAgent || in_array($agent->id, old('agent_ids', [])) ? 'selected' : '' }}">
                                <input type="checkbox" name="agent_ids[]" value="{{ $agent->id }}" class="agent-checkbox {{ $isLockedAgent ? 'agent-locked-input' : '' }}" {{ $isLockedAgent || in_array($agent->id, old('agent_ids', [])) ? 'checked' : '' }}>
                                <div>
                                    <strong>{{ $agent->name_en }}</strong>
                                    @if($isLockedAgent)<span class="badge bg-primary ms-1">Included</span>@endif
                                    @if($agent->company_type_en)<span class="badge bg-secondary ms-1">{{ $agent->company_type_en }}</span>@endif
                                    @if($agent->civil_record_no)<span class="badge bg-info ms-1">CR: {{ $agent->civil_record_no }}</span>@endif
                                    <div class="small text-muted mt-1">{{ $agent->address_en }}</div>
                                </div>
                            </label>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Hidden agents for Legalized (posted automatically from country profile) --}}
                <div id="legalizedAgentInputs"></div>

                {{-- Step 5: Scope --}}
                <div class="wizard-step" data-step="4" data-step-key="scope">
                    <h5 class="mb-3">Scope of Authority</h5>
                    <label class="form-label fw-semibold">Subject Matters (Of our:)</label>
                    <p class="small text-muted mb-2">Select subject matters first — available actions depend on your selection.</p>
                    <div class="row g-2 mb-4" id="subjectsContainer">
                        @foreach($subjects as $subject)
                        <div class="col-md-6 col-lg-4">
                            <label class="selection-card py-2 px-3 small">
                                <input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}" class="subject-checkbox" {{ in_array($subject->id, old('subject_ids', [])) ? 'checked' : '' }}>
                                {{ $subject->label_en }}
                            </label>
                        </div>
                        @endforeach
                    </div>
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <label class="form-label fw-semibold mb-0">Actions</label>
                        <div id="actionsSelectAllWrap" class="d-none">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="selectAllActionsBtn">
                                <i class="bi bi-check2-square"></i> Select all
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="clearAllActionsBtn">
                                Clear
                            </button>
                        </div>
                    </div>
                    <div id="actionsPlaceholder" class="alert alert-light border small text-muted py-3 mb-2">
                        <i class="bi bi-arrow-up"></i> Select at least one subject matter above to see matching actions.
                    </div>
                    <div class="row g-2 mb-4" id="actionsContainer" style="display:none">
                        @foreach($actions as $action)
                        <div class="col-md-6 col-lg-4 action-item" data-action-id="{{ $action->id }}"
                             data-subject-ids="{{ $action->subjectMatters->pluck('id')->join(',') }}">
                            <label class="selection-card py-2 px-3 small">
                                <input type="checkbox" name="action_ids[]" value="{{ $action->id }}" class="action-checkbox" {{ in_array($action->id, old('action_ids', [])) ? 'checked' : '' }}>
                                {{ $action->label_en }}
                            </label>
                        </div>
                        @endforeach
                    </div>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2 mt-2">
                        <label class="form-label fw-semibold mb-0">Legal Powers</label>
                        <div>
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" id="selectAllPowersBtn">
                                <i class="bi bi-check2-square"></i> Select all
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" id="clearAllPowersBtn">
                                Clear
                            </button>
                        </div>
                    </div>
                    <p class="small text-muted mb-2">Choose which attorney powers appear under “This shall include the power to:”</p>
                    <div class="row g-2 mb-2" id="legalPowersContainer">
                        @foreach($legalPowers as $power)
                        <div class="col-12">
                            <label class="selection-card py-2 px-3 small d-block">
                                <input type="checkbox" name="legal_power_ids[]" value="{{ $power->id }}" class="legal-power-checkbox"
                                       {{ in_array($power->id, old('legal_power_ids', $legalPowers->pluck('id')->all())) ? 'checked' : '' }}>
                                {{ $power->label_en }}
                            </label>
                        </div>
                        @endforeach
                    </div>
                </div>

                {{-- Step 6: Duration --}}
                <div class="wizard-step" data-step="5" data-step-key="duration">
                    <h5 class="mb-3">Duration</h5>
                    @foreach($durations as $duration)
                    <label class="selection-card d-block mb-2">
                        <input type="radio" name="duration_type_id" value="{{ $duration->id }}" data-requires-years="{{ $duration->requires_years ? '1' : '0' }}" {{ $loop->first ? 'checked' : '' }}>
                        <strong>{{ $duration->label_en }}</strong>
                        <div class="small text-muted">{{ $duration->text_en }}</div>
                    </label>
                    @endforeach
                    <div id="yearsSection" class="mt-3" style="display:none">
                        <label class="form-label fw-semibold">Number of Years</label>
                        <input type="number" name="duration_years" class="form-control" min="1" max="99" placeholder="Enter years">
                    </div>
                </div>

                {{-- Step 7: Review --}}
                <div class="wizard-step" data-step="6" data-step-key="review">
                    <h5 class="mb-3">Review & Generate</h5>
                    <p class="text-muted">Review the live preview on the right, then generate your POA document.</p>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="save_as_draft" value="1" id="saveDraft">
                        <label class="form-check-label" for="saveDraft">Save as draft only</label>
                    </div>
                </div>

                <div class="d-flex justify-content-between mt-4 pt-3 border-top">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" id="prevBtn" style="display:none"><i class="bi bi-arrow-left"></i> Back</button>
                    <button type="button" class="btn btn-poa ms-auto px-4" id="nextBtn">Next <i class="bi bi-arrow-right"></i></button>
                    <button type="submit" class="btn btn-poa-accent ms-auto px-4" id="submitBtn" style="display:none"><i class="bi bi-check-circle"></i> Generate POA</button>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="preview-panel animate__animated animate__fadeIn">
                <h6 class="mb-2"><i class="bi bi-eye"></i> Live Preview</h6>
                <div id="previewLoading" class="text-muted small" style="display:none"><i class="bi bi-hourglass-split"></i> Updating preview...</div>
                <div id="previewContent" class="preview-content text-muted">Complete the form to see a live preview of your POA document.</div>
            </div>
        </div>
    </div>
</form>
@endsection

@php
    // Maps each module code (trademark / patent / litigation / ...) to its own
    // dedicated store/update routes, e.g. patent.applicants.store, patent.applicants.update.
    // The update route is expected to take the applicant id as its first/only parameter.
    $applicantRoutesMap = [];
    // Writing the master applicant record is optional. POA stores its own name and address.
    // Patent applicant routes are open to any signed-in user; the other modules are gated.
    $applicantSyncPermissions = [
        'trademarks' => ['store' => 'applicant-create', 'update' => 'applicant-edit'],
        'litigation' => ['store' => 'litigation-clients-create', 'update' => 'litigation-clients-edit'],
    ];
    foreach ($applicantModules as $mod) {
        $code = $mod['code'];
        $storeRoute = $code.'.applicants.store';
        $updateRoute = $code.'.applicants.update';
        if (\Illuminate\Support\Facades\Route::has($storeRoute) && \Illuminate\Support\Facades\Route::has($updateRoute)) {
            $sync = $applicantSyncPermissions[$code] ?? null;
            $applicantRoutesMap[$code] = [
                // Relative URLs stay on the host that rendered this page, so the session cookie is sent.
                'store'  => route($storeRoute, [], false),
                // '__ID__' is a placeholder swapped for the real id client-side.
                'update' => route($updateRoute, ['__ID__'], false),
                'can_store' => $sync === null || auth()->user()->can($sync['store']),
                'can_update' => $sync === null || auth()->user()->can($sync['update']),
            ];
        }
    }
@endphp

@section('scripts')
<script>
$(function() {
    let currentStep = 0;
    const $allSteps = $('.wizard-step');
    let previewTimer;
    const applicantsUrl = '{{ route('poa.wizard.applicants') }}';
    const templatesUrl = '{{ route('poa.wizard.templates') }}';
    const applicantRoutes = @json($applicantRoutesMap);

    function currentCsrfToken() {
        return $('#poaWizardForm input[name="_token"]').val()
            || $('meta[name="csrf-token"]').attr('content')
            || '';
    }

    $.ajaxSetup({
        beforeSend: function(xhr) {
            const token = currentCsrfToken();
            if (token) {
                xhr.setRequestHeader('X-CSRF-TOKEN', token);
            }
        }
    });
    const prefillTemplateId = $('#templateSelect').data('prefill-id');
    const prefillCountryId = {{ json_encode($prefill['country_id'] ?? null) }};
    const legalizedTypeId = {{ json_encode($legalizedTypeId ?? null) }};
    const legalizedCountryProfiles = @json($legalizedCountryProfiles ?? []);
    let templateScopeCache = {};

    const stepLabels = {
        type: 'Type',
        applicant: 'Applicant',
        countries: 'Country',
        agents: 'Agents',
        scope: 'Scope',
        duration: 'Duration',
        review: 'Review',
    };

    function isLegalizedSelected() {
        return String(getSelectedTypeId()) === String(legalizedTypeId);
    }

    /** Active wizard steps — Legalized skips Country + Agents (country comes from template). */
    function getActiveStepKeys() {
        if (isLegalizedSelected()) {
            return ['type', 'applicant', 'scope', 'duration', 'review'];
        }
        return ['type', 'applicant', 'countries', 'agents', 'scope', 'duration', 'review'];
    }

    function getActiveSteps() {
        return getActiveStepKeys().map(function(key) {
            return $allSteps.filter('[data-step-key="'+key+'"]').data('step');
        });
    }

    function rebuildStepIndicator() {
        const keys = getActiveStepKeys();
        const $ind = $('#stepIndicator').empty();
        keys.forEach(function(key, i) {
            $ind.append(
                $('<div class="step-dot"></div>')
                    .attr('data-flow-index', i)
                    .attr('title', stepLabels[key] || key)
                    .text(i + 1)
            );
        });
    }

    function flowIndexOfCurrent() {
        const active = getActiveSteps();
        const idx = active.indexOf(currentStep);
        return idx >= 0 ? idx : 0;
    }

    let keepRepresentative = @json(old('representative_name') || old('representative_title'));

    function getSelectedTemplateMeta() {
        const id = $('#templateSelect').val();
        if (!id || !templateScopeCache[id]) return null;
        return templateScopeCache[id];
    }

    function syncCountryFromLegalizedTemplate() {
        if (!isLegalizedSelected()) return;

        const meta = getSelectedTemplateMeta();
        const countryId = meta && meta.country_id ? String(meta.country_id) : null;

        if (countryId) {
            $('#countrySelect').val([countryId]).trigger('change.select2');
        } else {
            $('#countrySelect').val(null).trigger('change.select2');
        }
        applyLegalizedAgents();
    }

    // Applicant "from system" data is now shown in EDITABLE inputs (not read-only text),
    // so the user can complete a missing Arabic name/address, or fix a typo.
    function applyApplicantData(applicant) {
        if (!applicant) return;

        $('#dbNameEnInput').val(applicant.name_en || applicant.name || '');
        $('#dbNameArInput').val('');
        $('#dbAddressEnInput').val(applicant.address_en || '');
        $('#dbAddressArInput').val('');
        if (!keepRepresentative) {
            $('#dbRepresentativeName, #dbRepresentativeTitle').val('');
        }
        keepRepresentative = false;
        $('#applicantDbPreview').removeClass('d-none');
        schedulePreview();
    }

    function clearApplicantDbPreview() {
        $('#applicantDbPreview').addClass('d-none');
        $('#dbNameEnInput, #dbNameArInput, #dbAddressEnInput, #dbAddressArInput, #dbRepresentativeName, #dbRepresentativeTitle').val('');
        keepRepresentative = false;
    }

    function keepRequiredAgent() {
        const $input = $('.agent-locked-input');
        if (!$input.length || isLegalizedSelected()) return;
        $input.prop('checked', true).prop('disabled', false).attr('name', 'agent_ids[]');
        $input.closest('.selection-card').addClass('selected');
    }

    $(document).on('click', '.agent-locked', function (e) {
        e.preventDefault();
        keepRequiredAgent();
    });

    function syncLegalizedMode() {
        const legalized = isLegalizedSelected();
        if (legalized) {
            $('.agent-checkbox').prop('checked', false).prop('disabled', true).removeAttr('name');
            $('#templateLabel').text('Legalized Country Template');
            $('#templateHint').text('Choose the country form (Saudi, Bahrain, Kuwait, UAE, Qatar, Oman, Egypt). Agents are fixed from that template.');
            $('#countrySelect').prop('disabled', true);
        } else {
            $('.agent-checkbox').prop('disabled', false).attr('name', 'agent_ids[]');
            keepRequiredAgent();
            $('#countrySelect').prop('disabled', false);
            $('#legalizedAgentInputs').empty();
            $('#legalizedAppointmentPreview').addClass('d-none');
            $('#legalizedNoProfileWarning').addClass('d-none');
            $('#templateLabel').text('Document Template');
            $('#templateHint').text('Pick a template or leave auto-select (uses default for type & country)');
        }
        rebuildStepIndicator();
        if (legalized && (currentStep === 2 || currentStep === 3)) {
            currentStep = 1;
        }
        refreshTemplates($('#templateSelect').val() || null, { applyScope: !legalized });
        updateStepUI();
    }

    function applyLegalizedAgents() {
        const $box = $('#legalizedAgentInputs').empty();
        if (!isLegalizedSelected()) {
            $('#legalizedAppointmentPreview').addClass('d-none');
            $('#legalizedNoProfileWarning').addClass('d-none');
            return;
        }

        // Prefer data from selected template API payload (works even if page-load profiles miss a country)
        const meta = getSelectedTemplateMeta();
        const countryId = (meta && meta.country_id)
            ? String(meta.country_id)
            : getPrimaryCountryId();
        const pageProfile = countryId ? legalizedCountryProfiles[countryId] : null;

        const agentIds = (meta && meta.agent_ids && meta.agent_ids.length)
            ? meta.agent_ids
            : ((pageProfile && pageProfile.agent_ids) ? pageProfile.agent_ids : []);
        const appointmentText = (meta && meta.appointment_text)
            ? meta.appointment_text
            : (pageProfile
                ? ((pageProfile.lines_en || []).join('\nand/or\n') + (pageProfile.address_en ? ('\nAddress: ' + pageProfile.address_en) : ''))
                : '');

        if (countryId) {
            if (!$('#countrySelect').prop('disabled')) {
                $('#countrySelect').val([countryId]).trigger('change.select2');
            } else {
                $('#countrySelect').val([countryId]);
            }
            $box.append($('<input type="hidden" name="country_ids[]">').val(countryId));
        }

        agentIds.forEach(function(id) {
            $box.append($('<input type="hidden" name="agent_ids[]">').val(id));
        });

        if (!countryId || !appointmentText) {
            $('#legalizedAppointmentPreview').addClass('d-none');
            $('#legalizedNoProfileWarning').removeClass('d-none');
            return;
        }

        $('#legalizedAppointmentText').text(appointmentText);
        $('#legalizedAppointmentPreview').removeClass('d-none');
        $('#legalizedNoProfileWarning').addClass('d-none');
    }

    $('#countrySelect').select2({ theme: 'bootstrap-5', placeholder: 'Select country', width: '100%' });
    if (prefillCountryId) {
        $('#countrySelect').val([String(prefillCountryId)]).trigger('change.select2');
    }

    function getSelectedSubjectIds() {
        return $('.subject-checkbox:checked').map(function() { return parseInt($(this).val(), 10); }).get();
    }

    function filterActionsBySubjects() {
        const selectedSubjects = getSelectedSubjectIds();
        let visibleCount = 0;
        $('.action-item').each(function() {
            const $item = $(this);
            const linked = ($item.data('subject-ids') || '').toString().split(',').filter(Boolean).map(Number);
            const visible = selectedSubjects.length > 0 && linked.some(id => selectedSubjects.includes(id));
            $item.toggle(visible);
            if (visible) visibleCount++;
            if (!visible) $item.find('.action-checkbox').prop('checked', false).closest('.selection-card').removeClass('selected');
        });
        const hasSubjects = selectedSubjects.length > 0;
        const showActions = hasSubjects && visibleCount > 0;
        $('#actionsPlaceholder').toggle(!showActions);
        $('#actionsContainer').toggle(showActions);
        $('#actionsSelectAllWrap').toggleClass('d-none', !showActions);
        if (hasSubjects && visibleCount === 0) {
            $('#actionsPlaceholder').html('<i class="bi bi-exclamation-circle"></i> No actions match the selected subject matters. Try a different combination.');
        } else if (!hasSubjects) {
            $('#actionsPlaceholder').html('<i class="bi bi-arrow-up"></i> Select at least one subject matter above to see matching actions.');
        }
    }

    function setVisibleActionsChecked(checked) {
        $('.action-item:visible .action-checkbox').each(function() {
            $(this).prop('checked', checked);
            $(this).closest('.selection-card').toggleClass('selected', checked);
        });
        schedulePreview();
    }

    $('#selectAllActionsBtn').on('click', function() {
        setVisibleActionsChecked(true);
    });

    $('#clearAllActionsBtn').on('click', function() {
        setVisibleActionsChecked(false);
    });

    function setLegalPowersChecked(checked) {
        $('.legal-power-checkbox').each(function() {
            $(this).prop('checked', checked);
            $(this).closest('.selection-card').toggleClass('selected', checked);
        });
        schedulePreview();
    }

    $('#selectAllPowersBtn').on('click', function() {
        setLegalPowersChecked(true);
    });

    $('#clearAllPowersBtn').on('click', function() {
        setLegalPowersChecked(false);
    });

    function applyTemplateScope(templateId) {
        const scope = templateScopeCache[templateId];
        if (!scope) return;
        $('.subject-checkbox').prop('checked', false);
        $('.action-checkbox').prop('checked', false);
        (scope.subject_ids || []).forEach(function(id) {
            $('.subject-checkbox[value="'+id+'"]').prop('checked', true);
        });
        filterActionsBySubjects();
        (scope.action_ids || []).forEach(function(id) {
            $('.action-checkbox[value="'+id+'"]:visible').prop('checked', true);
        });
        syncAllSelectionCards();
        schedulePreview();
    }

    function syncSelectionCard($input) {
        const $card = $input.closest('.selection-card');
        if (!$card.length) return;
        if ($input.attr('type') === 'radio') {
            $card.closest('.row, .d-flex, .wizard-step').find('.selection-card').removeClass('selected');
            if ($input.is(':checked')) $card.addClass('selected');
        } else {
            $card.toggleClass('selected', $input.is(':checked'));
        }
    }

    function syncAllSelectionCards() {
        $('.selection-card').removeClass('selected');
        $('.selection-card input:checked').each(function() {
            syncSelectionCard($(this));
        });
    }

    function cacheTemplateScope(list) {
        (list || []).forEach(function(t) {
            templateScopeCache[t.id] = {
                action_ids: t.action_ids || [],
                subject_ids: t.subject_ids || [],
                country_id: t.country_id || null,
                country: t.country || null,
                name: t.name || '',
                agent_ids: t.agent_ids || [],
                lines_en: t.lines_en || [],
                address_en: t.address_en || '',
                appointment_text: t.appointment_text || '',
            };
        });
    }

    function loadTemplates(typeId, countryId, selectedId, options) {
        options = options || {};
        const shouldApplyScope = options.applyScope !== false;
        const $select = $('#templateSelect');
        $select.prop('disabled', true).html('<option value="">Loading templates...</option>');

        if (!typeId) {
            $select.html('<option value="">Auto-select default template</option>').prop('disabled', false);
            return;
        }

        // Legalized: list all country templates (country is chosen via template, not a separate step)
        const queryCountry = isLegalizedSelected() ? '' : (countryId || '');

        $.get(templatesUrl, { type_id: typeId, country_id: queryCountry })
            .done(function(res) {
                cacheTemplateScope(res.templates);
                const previousTemplateId = $select.val();
                $select.empty();
                if (isLegalizedSelected()) {
                    $select.append('<option value="">— Select country template —</option>');
                } else {
                    $select.append('<option value="">Auto-select default template</option>');
                }
                (res.templates || []).forEach(function(t) {
                    // Prefer country-named templates for legalized; skip generic null-country if others exist
                    if (isLegalizedSelected() && !t.country_id) {
                        const hasCountrySpecific = (res.templates || []).some(function(x) { return x.country_id; });
                        if (hasCountrySpecific) return;
                    }
                    const label = isLegalizedSelected()
                        ? ((t.country && t.country !== 'All countries') ? t.country : t.name)
                        : (t.name + (t.is_default ? ' (Default)' : '') + ' — ' + t.country);
                    $select.append(new Option(label, t.id, false, false));
                });
                let pick = selectedId || previousTemplateId || '';
                if (!pick && isLegalizedSelected()) {
                    // Prefer Saudi / first country-specific
                    const saudi = (res.templates || []).find(function(t) {
                        return t.country && String(t.country).toLowerCase().indexOf('saudi') !== -1;
                    });
                    pick = saudi ? saudi.id : (res.templates || []).find(function(t) { return t.country_id; })?.id || '';
                } else if (!pick) {
                    pick = res.default_id || '';
                }
                if (pick) {
                    $select.val(String(pick));
                    if (shouldApplyScope) {
                        applyTemplateScope(String(pick));
                    }
                }
                $select.prop('disabled', false);
                if (isLegalizedSelected()) {
                    syncCountryFromLegalizedTemplate();
                }
            })
            .fail(function() {
                $select.html('<option value="">Auto-select default template</option>').prop('disabled', false);
            });
    }

    function getSelectedTypeId() {
        return $('input[name="type_id"]:checked').val();
    }

    function getPrimaryCountryId() {
        const vals = $('#countrySelect').val();
        return vals && vals.length ? vals[0] : (prefillCountryId || null);
    }

    function refreshTemplates(selectedId, options) {
        loadTemplates(getSelectedTypeId(), getPrimaryCountryId(), selectedId || prefillTemplateId || null, options);
    }

    refreshTemplates(prefillTemplateId || null);
    // Initial legalized mode after first template load settles
    setTimeout(function() { syncLegalizedMode(); }, 0);

    $('input[name="type_id"]').on('change', function() {
        syncLegalizedMode();
        schedulePreview();
    });

    $('#countrySelect').on('change', function() {
        if (isLegalizedSelected()) {
            applyLegalizedAgents();
            schedulePreview();
            return;
        }
        refreshTemplates($('#templateSelect').val() || null, { applyScope: false });
        schedulePreview();
    });

    $('#templateSelect').on('change', function() {
        const id = $(this).val();
        if (id) applyTemplateScope(id);
        if (isLegalizedSelected()) {
            syncCountryFromLegalizedTemplate();
        }
        schedulePreview();
    });

    $(document).on('change', '.selection-card input', function() {
        const $input = $(this);
        if ($input.hasClass('agent-locked-input')) {
            keepRequiredAgent();
            return;
        }
        syncSelectionCard($input);
        if ($input.hasClass('subject-checkbox')) {
            filterActionsBySubjects();
        }
        toggleYearsSection();
        schedulePreview();
    });

    syncAllSelectionCards();
    syncLegalizedMode();
    filterActionsBySubjects();

    function initApplicantSelect(module, prefillId) {
        const $select = $('#applicantSelect');

        if ($select.hasClass('select2-hidden-accessible')) {
            $select.select2('destroy');
        }

        $select.empty().append('<option value="">— Search applicant —</option>');

        if (!module || applicantMode() === 'new') {
            $select.prop('disabled', true);
            if (applicantMode() !== 'new') {
                clearApplicantDbPreview();
            }
            return;
        }

        $select.prop('disabled', false);
        $select.select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'Search and select applicant...',
            allowClear: true,
            minimumInputLength: 0,
            ajax: {
                url: applicantsUrl,
                dataType: 'json',
                delay: 250,
                data: function(params) {
                    return { module: module, search: params.term || '' };
                },
                processResults: function(data) {
                    return {
                        results: (data.results || []).map(r => ({
                            id: r.id,
                            text: r.text,
                            name: r.name,
                            name_en: r.name_en,
                            name_ar: r.name_ar,
                            address_en: r.address_en,
                            address_ar: r.address_ar,
                            applicant: r,
                        }))
                    };
                }
            }
        });

        $select.off('select2:select select2:clear').on('select2:select', function(e) {
            const applicant = e.params.data.applicant || {
                id: e.params.data.id,
                name: e.params.data.name || e.params.data.text,
                name_en: e.params.data.name_en || e.params.data.name || e.params.data.text,
                name_ar: e.params.data.name_ar || '',
                address_en: e.params.data.address_en || '',
                address_ar: e.params.data.address_ar || '',
            };
            $('#applicantIdField').val(applicant.id || e.params.data.id || '');
            applyApplicantData(applicant);
        }).on('select2:clear', function() {
            $('#applicantIdField').val('');
            clearApplicantDbPreview();
            schedulePreview();
        });

        if (prefillId) {
            $.get(applicantsUrl, { module: module, id: prefillId })
                .done(function(res) {
                    if (res.applicant) {
                        const opt = new Option(res.applicant.text, res.applicant.id, true, true);
                        $select.append(opt).trigger('change');
                        $('#applicantIdField').val(res.applicant.id || prefillId);
                        applyApplicantData(res.applicant);
                    }
                });
        }
    }

    function applicantMode() {
        return $('input[name="applicant_mode"]:checked').val() || 'existing';
    }

    // "Add new" now shows full EN/AR fields; "Search existing" shows an editable
    // preview (so a missing Arabic name/address can be completed by the user).
    function syncApplicantModeUI() {
        const mode = applicantMode();
        const isNew = mode === 'new';

        $('#existingApplicantWrap').toggleClass('d-none', isNew);
        $('#newApplicantWrap').toggleClass('d-none', !isNew);

        if (isNew) {
            const $select = $('#applicantSelect');
            if ($select.hasClass('select2-hidden-accessible')) {
                $select.select2('destroy');
            }
            $select.val('').prop('disabled', true);
            clearApplicantDbPreview();
        } else {
            const module = $('#sourceModule').val();
            initApplicantSelect(module, null);
            if (!$('#applicantSelect').val()) {
                clearApplicantDbPreview();
            }
        }
    }

    $('input[name="applicant_mode"]').on('change', function() {
        // Switching entry mode invalidates any previously resolved applicant id
        // (a fresh store/update call will run again when leaving this step).
        $('#applicantIdField').val('');
        syncApplicantModeUI();
        schedulePreview();
    });

    $('#sourceModule').on('change', function() {
        const module = $(this).val();
        // Changing module means a different applicants table entirely.
        $('#applicantIdField').val('');
        if (applicantMode() === 'existing') {
            initApplicantSelect(module, null);
            clearApplicantDbPreview();
        }
        schedulePreview();
    });

    const initialModule = $('#sourceModule').val();
    const prefillApplicantId = $('#applicantSelect').data('prefill-id');
    syncApplicantModeUI();
    if (initialModule && applicantMode() === 'existing') {
        initApplicantSelect(initialModule, prefillApplicantId || null);
    }

    // Selection cards use <label> — browser toggles inputs natively; sync UI on change only (no manual click toggle).
    // The generic delegated handler below already covers the new applicant_name_en/ar,
    // applicant_address_en/ar, and *_edit inputs — they're plain inputs/textareas in the form.
    $('#poaWizardForm').on('change input', 'textarea, select, input', function() {
        if ($(this).closest('.selection-card').length) return;
        toggleYearsSection();
        schedulePreview();
    });

    function toggleYearsSection() {
        const requires = $('input[name="duration_type_id"]:checked').data('requires-years');
        $('#yearsSection').toggle(requires == 1);
    }

    function updateStepUI() {
        const activeSteps = getActiveSteps();
        const flowIdx = flowIndexOfCurrent();
        if (activeSteps.indexOf(currentStep) === -1) {
            currentStep = activeSteps[Math.min(flowIdx, activeSteps.length - 1)] || 0;
        }

        $allSteps.removeClass('active').filter('[data-step="'+currentStep+'"]').addClass('active');

        const $dots = $('#stepIndicator .step-dot');
        $dots.each(function() {
            const i = parseInt($(this).attr('data-flow-index'), 10);
            $(this).removeClass('active done');
            if (i === flowIndexOfCurrent()) $(this).addClass('active');
            else if (i < flowIndexOfCurrent()) $(this).addClass('done');
        });

        const total = activeSteps.length;
        const pos = flowIndexOfCurrent();
        $('#progressFill').css('width', ((pos + 1) / total * 100) + '%');
        $('#prevBtn').toggle(pos > 0);
        $('#nextBtn').toggle(pos < total - 1);
        $('#submitBtn').toggle(pos === total - 1);
    }

    function showWizardAlert(messages) {
        const $alert = $('#wizardClientAlert');
        if (!messages.length) {
            $alert.addClass('d-none').empty();
            return;
        }
        $alert.removeClass('d-none').html('<strong>Please complete:</strong><ul class="mb-0 mt-2">' +
            messages.map(m => '<li>' + m + '</li>').join('') + '</ul>');
        $('html, body').animate({ scrollTop: $alert.offset().top - 80 }, 300);
    }

    function validateStep(step) {
        const errors = [];
        if (step === 0) {
            if (!$('input[name="type_id"]:checked').length) {
                errors.push('Select a POA type.');
            }
            if (isLegalizedSelected()) {
                const meta = getSelectedTemplateMeta();
                if (!meta || !meta.country_id) {
                    errors.push('Select a country Legalized template (e.g. Saudi Arabia, Bahrain, Kuwait…).');
                }
            }
        }
        if (step === 1) {
            if (!$('#sourceModule').val()) errors.push('Select a source module.');
            if (applicantMode() === 'new') {
                if (!$('#applicantNameEnInput').val().trim()) errors.push('Enter the applicant name (English).');
                if (!$('#applicantAddressEnInput').val().trim()) errors.push('Enter the applicant address (English).');
            } else {
                if (!$('#applicantSelect').val()) errors.push('Select an applicant from the system.');
                if (!$('#dbNameEnInput').val().trim()) errors.push('Applicant name (English) cannot be empty.');
                if (!$('#dbAddressEnInput').val().trim()) errors.push('Applicant address (English) cannot be empty.');
                if (!$('#dbRepresentativeName').val().trim()) errors.push('Enter the legal representative name.');
                if (!$('#dbRepresentativeTitle').val().trim()) errors.push('Enter the legal representative position.');
            }
        }
        if (step === 2 && !isLegalizedSelected()) {
            const countries = $('#countrySelect').val();
            if (!countries || !countries.length) errors.push('Select at least one country.');
        }
        if (step === 3 && !isLegalizedSelected()) {
            if (!$('.agent-checkbox:checked').length) errors.push('Select at least one agent.');
        }
        if (step === 4) {
            if (!$('input[name="subject_ids[]"]:checked').length) {
                errors.push('Select at least one subject matter.');
            } else if (!$('input[name="action_ids[]"]:checked').length) {
                errors.push('Select at least one action from the list below the subject matters.');
            }
            if (!$('input[name="legal_power_ids[]"]:checked').length) {
                errors.push('Select at least one legal power.');
            }
        }
        if (step === 5) {
            if (!$('input[name="duration_type_id"]:checked').length) errors.push('Select a duration option.');
            const requiresYears = $('input[name="duration_type_id"]:checked').data('requires-years') == 1;
            if (requiresYears && !$('input[name="duration_years"]').val()) {
                errors.push('Enter the number of years for the selected duration.');
            }
        }
        return errors;
    }

    function validateAllSteps() {
        let errors = [];
        getActiveSteps().forEach(function(s) {
            if ($allSteps.filter('[data-step="'+s+'"]').data('step-key') === 'review') return;
            errors = errors.concat(validateStep(s));
        });
        return errors;
    }

    function goToStep(step) {
        currentStep = step;
        updateStepUI();
    }

    /**
     * The applicants "store" action in each module redirects on success (instead of
     * returning JSON), and we're not touching that backend code. So after a successful
     * create, we resolve the new applicant's id ourselves via the existing search
     * endpoint (poa.wizard.applicants) by matching on the name we just submitted.
     */
    function resolveJustCreatedApplicantId(module, nameEn) {
        return $.get(applicantsUrl, { module: module, search: nameEn }).then(function(res) {
            const results = res && res.results ? res.results : [];
            if (!results.length) return null;

            const target = (nameEn || '').trim().toLowerCase();
            const exact = results.filter(function(r) {
                return ((r.name_en || r.name || r.text || '')).trim().toLowerCase() === target;
            });
            const pool = exact.length ? exact : results;

            // Assume the newly created record has the highest id among matches.
            return pool.reduce(function(best, r) {
                return (!best || Number(r.id) > Number(best.id)) ? r : best;
            }, null).id;
        });
    }

    /**
     * Saves the applicant through the module-specific route (e.g. patent.applicants.store /
     * patent.applicants.update) instead of bundling it into the main POA submit. If an id was
     * already resolved for this "new" applicant on a previous pass through this step, it updates
     * instead of creating a duplicate.
     */
function saveApplicantViaModuleApi() {
    const module = $('#sourceModule').val();
    const routes = applicantRoutes[module];

    if (!routes) {
        return $.Deferred().reject({
            responseJSON: { message: 'لا يوجد راوت Store/Update مسجّل لهذا الموديول.' }
        }).promise();
    }

    const isNewMode = applicantMode() === 'new';
    const existingId = $('#applicantIdField').val();
    const willUpdate = !isNewMode || (isNewMode && existingId);
    const canSync = willUpdate ? routes.can_update !== false : routes.can_store !== false;

    // poa-document-create does not include trademark applicant-edit. The POA
    // still keeps the names typed on this form, so Next must not stop here.
    if (!canSync) {
        return $.Deferred().resolve(willUpdate ? existingId : null).promise();
    }

    const payload = isNewMode
        ? {
            name_en: $('#applicantNameEnInput').val(),
            name_ar: $('#applicantNameArInput').val(),
            address_en: $('#applicantAddressEnInput').val(),
            address_ar: $('#applicantAddressArInput').val(),
        }
        : {
            name_en: $('#dbNameEnInput').val(),
            name_ar: $('#dbNameArInput').val(),
            address_en: $('#dbAddressEnInput').val(),
            address_ar: $('#dbAddressArInput').val(),
        };

    payload._token = currentCsrfToken();

    // Accept: application/json so a failure comes back as JSON (and wantsJson() is true).
    const ajaxOptions = {
        method: 'POST',
        dataType: 'json',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': currentCsrfToken(),
        },
    };

    const request = willUpdate
        ? $.ajax(Object.assign({}, ajaxOptions, {
              url: routes.update.replace('__ID__', existingId),
              data: Object.assign({}, payload, { _method: 'PUT' }),
          }))
        : $.ajax(Object.assign({}, ajaxOptions, {
              url: routes.store,
              data: payload,
          }));

    // Normalize the outcome into a resolved applicant id. With the backend
    // now returning JSON on AJAX requests, jsonId should resolve on the
    // first try; the name-search fallback stays only as a last resort.
    return request.then(function(res) {
        const jsonId = res && typeof res === 'object' ? (res.id || res.applicant_id || (res.applicant && res.applicant.id)) : null;
        if (jsonId) return jsonId;
        if (willUpdate) return existingId;
        // "new" + no JSON id back → look it up via the search endpoint.
        return resolveJustCreatedApplicantId(module, payload.name_en);
    });
}

    function advanceToNextStep() {
        const active = getActiveSteps();
        const idx = active.indexOf(currentStep);
        if (idx < active.length - 1) {
            currentStep = active[idx + 1];
            updateStepUI();
            schedulePreview();
        }
    }

    $('#nextBtn').on('click', function() {
        const stepErrors = validateStep(currentStep);
        if (stepErrors.length) {
            showWizardAlert(stepErrors);
            return;
        }
        showWizardAlert([]);

        const stepKey = $allSteps.filter('[data-step="'+currentStep+'"]').data('step-key');

        // Leaving the Applicant step: persist the applicant record first via its
        // module route (patent.store/update, trademark.store/update, ...).
        if (stepKey === 'applicant') {
            const $btn = $(this);
            const originalHtml = $btn.html();
            $btn.prop('disabled', true).html('<i class="bi bi-hourglass-split"></i> Saving applicant...');

            saveApplicantViaModuleApi()
                .done(function(resolvedId) {
                    if (resolvedId) {
                        $('#applicantIdField').val(resolvedId);
                    }
                    if (resolvedId || applicantMode() === 'new') {
                        advanceToNextStep();
                    } else {
                        showWizardAlert(['تم حفظ مقدم الطلب لكن تعذر تحديد رقمه التعريفي تلقائيًا. من فضلك دوّر عليه من "Search existing" واختره يدويًا.']);
                    }
                })
                .fail(function(xhr) {
                    if (xhr.status === 419) {
                        showWizardAlert(['Your session expired. Reload the page and try again.']);
                        return;
                    }
                    if (xhr.status === 403 && ($('#applicantIdField').val() || applicantMode() === 'new')) {
                        advanceToNextStep();
                        return;
                    }
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'تعذر حفظ بيانات مقدم الطلب. من فضلك راجع البيانات وحاول تاني.';
                    showWizardAlert([msg]);
                })
                .always(function() {
                    $btn.prop('disabled', false).html(originalHtml);
                });
            return;
        }

        advanceToNextStep();
    });

    $('#poaWizardForm').on('submit', function(e) {
        applyLegalizedAgents();
        const errors = validateAllSteps();
        if (errors.length) {
            e.preventDefault();
            showWizardAlert(errors);
            const active = getActiveSteps();
            for (let i = 0; i < active.length; i++) {
                if (validateStep(active[i]).length) {
                    goToStep(active[i]);
                    break;
                }
            }
            return false;
        }
        showWizardAlert([]);
        // #applicantIdField already holds the correct id — it was resolved via
        // patent.store/update (or the matching module route) when Next was clicked
        // on the Applicant step, so nothing extra to do here.
    });

    $('#prevBtn').on('click', function() {
        const active = getActiveSteps();
        const idx = active.indexOf(currentStep);
        if (idx > 0) {
            currentStep = active[idx - 1];
            updateStepUI();
        }
    });

    function schedulePreview() {
        clearTimeout(previewTimer);
        previewTimer = setTimeout(refreshPreview, 600);
    }

    function refreshPreview() {
        applyLegalizedAgents();
        const data = $('#poaWizardForm').serialize();
        if (!$('input[name="type_id"]:checked').length) return;
        if (applicantMode() === 'new' && !$('#applicantNameEnInput').val().trim()) return;
        if (applicantMode() === 'existing' && !$('#applicantSelect').val()) return;
        $('#previewLoading').show();
        $.post(@json(route('poa.wizard.preview', [], false)), data)
            .done(function(res) {
                if (res.html) {
                    $('#previewContent').html(res.html);
                } else {
                    $('#previewContent').html('<pre class="mb-0">' + (res.content_en || '') + '</pre>');
                }
            })
            .fail(function(xhr) {
                $('#previewContent').html('<span class="text-danger">Fill required fields to preview.</span>');
            })
            .always(function() { $('#previewLoading').hide(); });
    }

    updateStepUI();

    @if($errors->any())
        @if($errors->has('source_module') || $errors->has('applicant_id') || $errors->has('applicant_name_en') || $errors->has('applicant_name_ar') || $errors->has('applicant_address_en') || $errors->has('applicant_address_ar') || $errors->has('representative_name') || $errors->has('representative_title'))
            goToStep(1);
        @elseif($errors->has('country_ids') || $errors->has('agent_ids') || $errors->has('template_id'))
            goToStep({{ ($legalizedTypeId ?? null) && (old('type_id') == ($legalizedTypeId ?? null)) ? 0 : 2 }});
        @elseif($errors->has('action_ids') || $errors->has('subject_ids') || $errors->has('legal_power_ids'))
            goToStep(4);
        @elseif($errors->has('duration_type_id') || $errors->has('duration_years'))
            goToStep(5);
        @endif
    @endif

    schedulePreview();
});
</script>
@endsection