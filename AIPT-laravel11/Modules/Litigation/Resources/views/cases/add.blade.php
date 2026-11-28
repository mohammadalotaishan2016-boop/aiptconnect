<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard</title>

    <link rel="stylesheet" href="{{ URL::asset('module-assets/litigation/css/litigation-common.css') }}">
    <link rel="stylesheet" href="{{ URL::asset('module-assets/litigation/css/cases-add.css') }}">

    @include('litigation::layouts.headerscript')

    <!-- Select2 is already loaded in the layout footerscript, no need to load again -->


</head>

<body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">

        <!-- Preloader -->
        <div class="preloader flex-column justify-content-center align-items-center">
            <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
        </div>

        <!-- Navbar -->
        @include('litigation::layouts.navbar')
        <!-- /.navbar -->

        <!-- Main Sidebar Container -->
        @include('litigation::layouts.sidebar')


        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            <!-- Content Header (Page header) -->
            <div class="content-header">
                <div class="container-fluid">
                    <div class="row mb-2">
                        <div class="col-sm-6">
                            <h1 class="m-0">Dashboard</h1>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex justify-content-end align-items-center">

                                <!-- Tutorial Button -->
                                <button class="btn btn-info btn-sm mr-2" onclick="startPageTutorial()" title="Start Page Tutorial">
                                    <i class="fas fa-graduation-cap mr-1"></i>Page Tutorial
                                </button>
                            </div>
                        </div><!-- /.col -->
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right">
                                <li class="breadcrumb-item"><a href="#">Home</a></li>
                                <li class="breadcrumb-item active">Dashboard v1</li>
                            </ol>
                        </div><!-- /.col -->
                    </div><!-- /.row -->
                </div><!-- /.container-fluid -->
            </div>
            <!-- /.content-header -->

            <!-- Main content -->
            <section class="content">
                <div class="wizard-container">
                    <!-- Modern Page Header -->
                    <div class="page-hero-modern">
                        <div class="container-fluid">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h1><i class="fas fa-file-contract mr-3"></i>Create New Case</h1>
                                    <p class="mb-0">Follow the steps below to create a new litigation case</p>
                                </div>
                                <div class="col-md-4 text-right">
                                    <a href="{{ route('litigation.cases.index') }}" class="btn btn-light btn-modern">
                                        <i class="fas fa-arrow-left mr-2"></i>Back to Cases
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Error Messages -->
                    @if ($errors->any())
                    <div class="alert alert-danger alert-modern" role="alert">
                        <div class="d-flex align-items-center">
                            <i class="fas fa-exclamation-triangle fa-2x mr-3"></i>
                            <div>
                                <h5 class="mb-1"><strong>Validation Errors</strong></h5>
                                <ul class="mb-0">
                                    @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if(session()->has('message'))
                    <div class="alert alert-danger alert-modern" role="alert">
                        <i class="fas fa-exclamation-circle mr-2"></i>{{ session()->get('message') }}
                    </div>
                    @endif

                    @if(session()->has('error'))
                    <div class="alert alert-danger alert-modern" role="alert">
                        <i class="fas fa-exclamation-circle mr-2"></i>{{ session()->get('error') }}
                    </div>
                    @endif

                    @if(session()->has('success'))
                    <div class="alert alert-success alert-modern" role="alert">
                        <i class="fas fa-check-circle mr-2"></i>{{ session()->get('success') }}
                    </div>
                    @endif

                    <!-- Wizard Progress -->
                    <div class="wizard-progress">
                        <div class="wizard-steps">
                            <div class="wizard-step active" data-step="1">
                                <div class="wizard-step-number">1</div>
                                <div class="wizard-step-label">Basic Info</div>
                            </div>
                            <div class="wizard-step" data-step="2">
                                <div class="wizard-step-number">2</div>
                                <div class="wizard-step-label">Parties</div>
                            </div>
                            <div class="wizard-step" data-step="3">
                                <div class="wizard-step-number">3</div>
                                <div class="wizard-step-label">Case Details</div>
                            </div>
                            <div class="wizard-step" data-step="4">
                                <div class="wizard-step-number">4</div>
                                <div class="wizard-step-label">Review</div>
                            </div>
                        </div>
                    </div>

                    <!-- Wizard Content -->
                    <div class="wizard-content">
                        <form action="{{route('litigation.cases.store')}}" id="repeaterForm" method="POST" enctype="multipart/form-data">
                            @csrf

                            <!-- Step 1: Basic Information -->
                            <div class="wizard-step-panel active" data-panel="1">
                                <div class="section-title-modern">
                                    <i class="fas fa-info-circle"></i>
                                    <h4>Basic Information</h4>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="modern-input-group">
                                            <label for="aiptref">
                                                <i class="fas fa-hashtag"></i>AIPTREF <span class="required-asterisk">*</span>
                                            </label>
                                            <input type="text"
                                                name="aiptref"
                                                id="aiptref"
                                                class="form-control-modern {{ $errors->has('aiptref') ? 'is-invalid' : '' }}"
                                                placeholder="Enter AIPT Reference"
                                                required
                                                value="{{ old('aiptref') }}">
                                            @error('aiptref')
                                            <span class="invalid-feedback" role="alert">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="modern-input-group">
                                            <label for="type">
                                                <i class="fas fa-building"></i>Related Department <span class="required-asterisk">*</span>
                                            </label>
                                            <select class="form-control-modern select2 {{ $errors->has('type') ? 'is-invalid' : '' }}" id="type" name="type" required>
                                                <option value="">Choose department type</option>
                                                <option value="1" {{ old('type') == '1' ? 'selected' : '' }}>Patent & CP & Factorial Model</option>
                                                <option value="2" {{ old('type') == '2' ? 'selected' : '' }}>TM</option>
                                                <option value="3" {{ old('type') == '3' ? 'selected' : '' }}>TMW</option>
                                                <option value="4" {{ old('type') == '4' ? 'selected' : '' }}>Litigation</option>
                                            </select>
                                            @error('type')
                                            <span class="invalid-feedback" role="alert">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="modern-input-group">
                                            <label for="Case_Number">
                                                <i class="fas fa-file-alt"></i>Case Number
                                            </label>
                                            <input type="text"
                                                name="Case_Number"
                                                id="Case_Number"
                                                class="form-control-modern"
                                                placeholder="Enter case number (or n/a if not available)"
                                                value="{{ old('Case_Number') }}">
                                        </div>
                                    </div>

                                    <div class="col-md-6">
                                        <div class="modern-input-group">
                                            <label for="Title">
                                                <i class="fas fa-heading"></i>Case Title <span class="required-asterisk">*</span>
                                            </label>
                                            <input type="text"
                                                name="Title"
                                                id="Title"
                                                class="form-control-modern {{ $errors->has('Title') ? 'is-invalid' : '' }}"
                                                placeholder="Enter case title"
                                                required
                                                value="{{ old('Title') }}">
                                            @error('Title')
                                            <span class="invalid-feedback" role="alert">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <!-- Outside Trademark Case Option -->
                                <div class="modern-checkbox-wrapper">
                                    <div class="trademark-case-option-card" id="trademarkCaseOptionCard">
                                        <div class="form-check-modern">
                                            <input type="checkbox"
                                                class="form-check-input-modern"
                                                id="isOutsideTrademarkCase"
                                                name="is_outside_trademark_case"
                                                value="1"
                                                {{ old('is_outside_trademark_case') ? 'checked' : '' }}>
                                            <label class="form-check-label-modern" for="isOutsideTrademarkCase">
                                                <div class="checkbox-label-content">
                                                    <div class="checkbox-icon-wrapper">
                                                        <i class="fas fa-trademark"></i>
                                                    </div>
                                                    <div class="checkbox-text-wrapper">
                                                        <strong class="checkbox-title">This is an outside trademark case</strong>
                                                        <span class="checkbox-description">Create a new trademark and link it to this case</span>
                                                    </div>
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    </div>

                    <!-- Step 2: Assignment & Parties -->
                    <div class="wizard-step-panel" data-panel="2">
                        <div class="section-title-modern">
                            <i class="fas fa-users"></i>
                            <h4>Assignment & Parties</h4>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="modern-input-group">
                                    <label for="assign">
                                        <i class="fas fa-user-tie"></i>Assign To
                                    </label>
                                    <select class="form-control-modern select2" id="assign" name="assign">
                                        <option value="">Choose an employee</option>
                                        @foreach ($users as $user)
                                        <option value="{{ $user->id }}" {{ old('assign') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="modern-input-group">
                                    <label for="client">
                                        <i class="fas fa-building"></i>Client
                                    </label>
                                    <select class="form-control-modern select2" id="client" name="client">
                                        <option value="">Choose client</option>
                                        @foreach ($clients as $client)
                                        <option value="{{ $client->id }}" {{ old('client') == $client->id ? 'selected' : '' }}>{{ $client->client_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="modern-input-group">
                                    <label for="associate">
                                        <i class="fas fa-handshake"></i>Associate
                                    </label>
                                    <select class="form-control-modern select2" id="associate" name="associate">
                                        <option value="">Choose associate</option>
                                        @foreach ($associates as $associate)
                                        <option value="{{ $associate->id }}" {{ old('associate') == $associate->id ? 'selected' : '' }}>{{ $associate->associate_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="modern-input-group">
                                    <label for="country">
                                        <i class="fas fa-globe"></i>Country
                                    </label>
                                    <select class="form-control-modern select2" id="country" name="country">
                                        <option value="">Choose country</option>
                                        @foreach ($countries as $country)
                                        <option value="{{ $country->id }}" {{ old('country') == $country->id ? 'selected' : '' }}>{{ $country->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Case Details -->
                    <div class="wizard-step-panel" data-panel="3">
                        <div class="section-title-modern">
                            <i class="fas fa-clipboard-list"></i>
                            <h4>Case Details</h4>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="modern-input-group">
                                    <label for="methode">
                                        <i class="fas fa-tasks"></i>Status
                                    </label>
                                    <select class="form-control-modern select2" name="methode" id="methode">
                                        <option value="">Choose status</option>
                                        @foreach ($methodes as $methode)
                                        <option value="{{ $methode->id }}" {{ old('methode') == $methode->id ? 'selected' : '' }} style="color:{{$methode->color}}">{{ $methode->_methode_name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="modern-input-group">
                                    <label for="case_type">
                                        <i class="fas fa-tag"></i>Case Type
                                    </label>
                                    <input type="text"
                                        name="case_type"
                                        id="case_type"
                                        class="form-control-modern"
                                        placeholder="Enter case type (or n/a if not available)"
                                        value="{{ old('case_type') }}">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="modern-input-group">
                                    <label for="filing_date">
                                        <i class="fas fa-calendar-alt"></i>Filing Date
                                    </label>
                                    <input type="date"
                                        name="filing_date"
                                        id="filing_date"
                                        class="form-control-modern"
                                        value="{{ old('filing_date') }}">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <div class="modern-input-group">
                                    <label for="description">
                                        <i class="fas fa-align-left"></i>Description
                                    </label>
                                    <textarea class="form-control-modern"
                                        name="description"
                                        id="description"
                                        rows="5"
                                        placeholder="Enter case description...">{{ old('description') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Review -->
                    <div class="wizard-step-panel" data-panel="4">
                        <div class="section-title-modern">
                            <i class="fas fa-check-circle"></i>
                            <h4>Review & Submit</h4>
                        </div>
                        <div class="alert alert-info" style="border-radius: 12px; padding: 1.5rem;">
                            <i class="fas fa-info-circle mr-2"></i>
                            <strong>Review your information</strong>
                            <p class="mb-0 mt-2">Please review all the information you've entered. Click "Create Case" to submit or use "Previous" to go back and make changes.</p>
                        </div>
                        <div id="reviewSummary" style="background: #f7fafc; padding: 2rem; border-radius: 12px; margin-top: 1.5rem;">
                            <!-- Review summary will be populated by JavaScript -->
                        </div>
                    </div>

                    <!-- Wizard Navigation -->
                    <div class="wizard-navigation">
                        <button type="button" class="wizard-btn wizard-btn-prev" id="wizardPrevBtn" style="display:none;">
                            <i class="fas fa-arrow-left"></i> Previous
                        </button>
                        <div style="flex: 1;"></div>
                        <button type="button" class="wizard-btn wizard-btn-next" id="wizardNextBtn">
                            Next <i class="fas fa-arrow-right"></i>
                        </button>
                        <button type="button" class="wizard-btn wizard-btn-secondary" id="openTrademarkModalBtn" style="display:none; margin-right: 1rem;" data-toggle="modal" data-target="#trademarkCreationModal">
                            <i class="fas fa-trademark"></i> Create Trademark
                        </button>
                        <button type="submit" class="wizard-btn wizard-btn-submit" id="wizardSubmitBtn" style="display:none;">
                            <i class="fas fa-save"></i> Create Case
                        </button>
                    </div>
                    </form>
                </div>
        </div>
    </div>

    </div>
    </div>
    </div>

    </div>




    </div>
    </div>

    </div>
    </div>

    <!-- Trademark Creation Modal -->
    <div class="modal fade" id="trademarkCreationModal" tabindex="-1" role="dialog" aria-labelledby="trademarkCreationModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-info">
                    <h5 class="modal-title" id="trademarkCreationModalLabel">
                        <i class="fas fa-trademark mr-2"></i>Create New Trademark for Case
                    </h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form id="trademarkForm" method="POST" action="{{ route('litigation.cases.create-trademark') }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="case_aiptref" id="case_aiptref" value="{{ old('aiptref') }}">

                        <!-- Client Section -->
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-user mr-2"></i>Client Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="createNewClient" name="create_new_client" value="1">
                                    <label class="form-check-label" for="createNewClient">
                                        <strong>Create New Client</strong> (will be synced to both clients and li_clients tables)
                                    </label>
                                </div>

                                <div id="newClientFields" style="display:none;">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Client Name <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control" name="new_client_name" id="new_client_name" placeholder="Enter client name">
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Client Email</label>
                                                <input type="email" class="form-control" name="new_client_email" id="new_client_email" placeholder="Enter client email">
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Country</label>
                                                <select class="form-control select2" name="new_client_country_id" id="new_client_country_id">
                                                    <option value="">Select Country</option>
                                                    @foreach ($countries as $country)
                                                    <option value="{{ $country->id }}">{{ $country->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label>Client Type</label>
                                                <select class="form-control" name="new_client_type_id" id="new_client_type_id">
                                                    <option value="">Select Type</option>
                                                    @php
                                                    $clientTypes = DB::table('li_client_types')->get(['id', 'type_client_name']);
                                                    @endphp
                                                    @foreach ($clientTypes as $type)
                                                    <option value="{{ $type->id }}">{{ $type->type_client_name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div id="existingClientFields">
                                    <div class="form-group">
                                        <label>Select Existing Client</label>
                                        <select class="form-control select2" name="existing_client_id" id="existing_client_id">
                                            <option value="">Select Client</option>
                                            @foreach ($clients as $client)
                                            <option value="{{ $client->id }}">{{ $client->client_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Trademark Information -->
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-info-circle mr-2"></i>Trademark Information</h6>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>AIPTREF <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="trademark_aiptref" id="trademark_aiptref" placeholder="Enter AIPTREF" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Client REF</label>
                                            <input type="text" class="form-control" name="trademark_clientref" id="trademark_clientref" placeholder="Enter Client REF">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group">
                                            <label>Trademark Name <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="trademark_name" id="trademark_name" placeholder="Enter trademark name" required>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Country</label>
                                            <select class="form-control select2" name="trademark_country_id" id="trademark_country_id">
                                                <option value="">Select Country</option>
                                                @foreach ($countries as $country)
                                                <option value="{{ $country->id }}">{{ $country->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Class</label>
                                            <input type="text" class="form-control" name="trademark_class" id="trademark_class" placeholder="Enter class">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Filing Number</label>
                                            <input type="text" class="form-control" name="trademark_filing_no" id="trademark_filing_no" placeholder="Enter filing number">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Filing Date</label>
                                            <input type="date" class="form-control" name="trademark_filing_date" id="trademark_filing_date">
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Associate</label>
                                            <select class="form-control select2" name="trademark_associate_id" id="trademark_associate_id">
                                                <option value="">Select Associate</option>
                                                @foreach ($associates as $associate)
                                                <option value="{{ $associate->id }}">{{ $associate->associate_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Status (Methode)</label>
                                            <select class="form-control select2" name="trademark_methode_id" id="trademark_methode_id">
                                                <option value="">Select Status</option>
                                                @foreach ($methodes as $methode)
                                                <option value="{{ $methode->id }}" style="color:{{ $methode->color }}">{{ $methode->_methode_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Procedure</label>
                                            <select class="form-control select2" name="trademark_procedure_id" id="trademark_procedure_id">
                                                <option value="">Select Procedure</option>
                                                @foreach ($procedures as $procedure)
                                                <option value="{{ $procedure->id }}">{{ $procedure->procedure_name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Assigned To</label>
                                            <select class="form-control select2" name="trademark_assigned_to" id="trademark_assigned_to">
                                                <option value="">Select User</option>
                                                @foreach ($users as $user)
                                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Trademark Logo <span class="text-danger">*</span></label>
                                    <input type="file" class="form-control-file" name="trademark_logo" id="trademark_logo" accept="image/*" required>
                                    <small class="form-text text-muted">Accepted formats: JPG, PNG, GIF, SVG. Max size: 2MB</small>
                                </div>
                            </div>
                        </div>

                        <!-- Opponent Trademark (if applicable) -->
                        <div class="card mb-3">
                            <div class="card-header bg-light">
                                <h6 class="mb-0"><i class="fas fa-users mr-2"></i>Opponent Information (Optional)</h6>
                            </div>
                            <div class="card-body">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" id="hasOpponentTrademark" name="has_opponent_trademark" value="1">
                                    <label class="form-check-label" for="hasOpponentTrademark">
                                        Opponent is also a trademark
                                    </label>
                                </div>
                                <div id="opponentTrademarkFields" style="display:none;">
                                    <div class="form-group mb-3">
                                        <label>Opponent Trademark Option</label>
                                        <div class="btn-group btn-group-toggle" data-toggle="buttons" style="width: 100%;">
                                            <label class="btn btn-outline-primary active" style="flex: 1;">
                                                <input type="radio" name="opponent_trademark_option" id="opponent_existing" value="existing" checked autocomplete="off">
                                                <i class="fas fa-list mr-1"></i> Select Existing
                                            </label>
                                            <label class="btn btn-outline-primary" style="flex: 1;">
                                                <input type="radio" name="opponent_trademark_option" id="opponent_new" value="new" autocomplete="off">
                                                <i class="fas fa-plus-circle mr-1"></i> Create New
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Existing Opponent Trademark -->
                                    <div id="existingOpponentTrademarkFields">
                                        <div class="form-group">
                                            <label>Related Opponent Trademark</label>
                                            <select class="form-control select2" name="opponent_trademark_id" id="opponent_trademark_id">
                                                <option value="">Select Opponent Trademark</option>
                                                @php
                                                $opponentTrademarks = DB::table('li_opponent_trademarks')->whereNull('deleted_at')->get(['id', 'opponent_name', 'reference']);
                                                @endphp
                                                @foreach ($opponentTrademarks as $ot)
                                                <option value="{{ $ot->id }}">{{ $ot->opponent_name }} ({{ $ot->reference ?? 'N/A' }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>

                                    <!-- New Opponent Trademark Fields -->
                                    <div id="newOpponentTrademarkFields" style="display:none;">
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle mr-2"></i>Create a new opponent trademark that will be linked to the trademark you're creating.
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Opponent Name <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control" name="new_opponent_name" id="new_opponent_name" placeholder="Enter opponent name">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Reference</label>
                                                    <input type="text" class="form-control" name="new_opponent_reference" id="new_opponent_reference" placeholder="Enter reference">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Class</label>
                                                    <input type="text" class="form-control" name="new_opponent_class" id="new_opponent_class" placeholder="Enter class">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Filing Number</label>
                                                    <input type="text" class="form-control" name="new_opponent_filing_no" id="new_opponent_filing_no" placeholder="Enter filing number">
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Filing Date</label>
                                                    <input type="date" class="form-control" name="new_opponent_filing_date" id="new_opponent_filing_date">
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Opponent Logo</label>
                                                    <input type="file" class="form-control-file" name="new_opponent_logo" id="new_opponent_logo" accept="image/*">
                                                    <small class="form-text text-muted">Optional: Upload opponent trademark logo</small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                </div>
            </div>
        </div>
    </div>

    </div>
    </div>




    </section>
    <!-- /.content -->
    </div>

    @include('litigation::layouts.footer')
    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->
    </div>
    <!-- ./wrapper -->

    @include('litigation::layouts.footerscript')
    <script>
        // Wizard Navigation System
        let currentWizardStep = 1;
        const totalWizardSteps = 4;

        function updateWizardUI() {
            // Update step indicators
            $('.wizard-step').each(function(index) {
                const stepNum = index + 1;
                $(this).removeClass('active completed');
                if (stepNum < currentWizardStep) {
                    $(this).addClass('completed');
                } else if (stepNum === currentWizardStep) {
                    $(this).addClass('active');
                }
            });

            // Update panels
            $('.wizard-step-panel').removeClass('active');
            $(`.wizard-step-panel[data-panel="${currentWizardStep}"]`).addClass('active');

            // Update navigation buttons
            $('#wizardPrevBtn').toggle(currentWizardStep > 1);
            $('#wizardNextBtn').toggle(currentWizardStep < totalWizardSteps);
            $('#wizardSubmitBtn').toggle(currentWizardStep === totalWizardSteps);

            // Update review summary on step 4
            if (currentWizardStep === 4) {
                updateReviewSummary();
            }
        }

        function updateReviewSummary() {
            const summary = `
        <h5 class="mb-3"><i class="fas fa-list-check mr-2"></i>Case Summary</h5>
        <div class="row">
            <div class="col-md-6 mb-3">
                <strong>AIPTREF:</strong> <span>${$('#aiptref').val() || 'N/A'}</span>
            </div>
            <div class="col-md-6 mb-3">
                <strong>Department:</strong> <span>${$('#type option:selected').text() || 'N/A'}</span>
            </div>
            <div class="col-md-6 mb-3">
                <strong>Case Number:</strong> <span>${$('#Case_Number').val() || 'N/A'}</span>
            </div>
            <div class="col-md-6 mb-3">
                <strong>Title:</strong> <span>${$('#Title').val() || 'N/A'}</span>
            </div>
            <div class="col-md-6 mb-3">
                <strong>Client:</strong> <span>${$('#client option:selected').text() || 'N/A'}</span>
            </div>
            <div class="col-md-6 mb-3">
                <strong>Assigned To:</strong> <span>${$('#assign option:selected').text() || 'N/A'}</span>
            </div>
        </div>
    `;
            $('#reviewSummary').html(summary);
        }

        $(function() {
            // If there are validation errors, show step 1 so user can see and fix them
            @if($errors -> any())
            currentWizardStep = 1;
            updateWizardUI();
            @endif

            // Wizard Navigation
            $('#wizardNextBtn').on('click', function() {
                if (currentWizardStep < totalWizardSteps) {
                    // Validate current step
                    let isValid = true;
                    $(`.wizard-step-panel[data-panel="${currentWizardStep}"]`).find('input[required], select[required]').each(function() {
                        if (!$(this).val()) {
                            isValid = false;
                            $(this).addClass('is-invalid');
                        } else {
                            $(this).removeClass('is-invalid');
                        }
                    });

                    if (isValid) {
                        currentWizardStep++;
                        updateWizardUI();
                    } else {
                        alert('Please fill in all required fields before proceeding.');
                    }
                }
            });

            $('#wizardPrevBtn').on('click', function() {
                if (currentWizardStep > 1) {
                    currentWizardStep--;
                    updateWizardUI();
                }
            });

            // Initialize wizard
            updateWizardUI();

            // Initialize Select2 Elements - SIMPLE AND WORKING
            $('.select2').not('#trademarkCreationModal .select2').select2();

            // Initialize Select2bs4 if needed
            $('.select2bs4').not('#trademarkCreationModal .select2bs4').select2({
                theme: 'bootstrap4'
            });
        });

        // Handle outside trademark case checkbox - WORKING VERSION
        function updateTrademarkButton() {
            var checkbox = $('#isOutsideTrademarkCase');
            var button = $('#openTrademarkModalBtn');
            var card = $('#trademarkCaseOptionCard');

            if (!checkbox.length || !button.length) {
                console.log('Checkbox or button not found');
                return;
            }

            var isChecked = checkbox.is(':checked') || checkbox.prop('checked');

            if (isChecked) {
                button.show().fadeIn(300);
                card.addClass('active');
                // Copy AIPTREF to trademark form
                var aiptref = $('#aiptref').val();
                if (aiptref) {
                    $('#case_aiptref').val(aiptref);
                    $('#trademark_aiptref').val(aiptref);
                }
            } else {
                button.fadeOut(300);
                card.removeClass('active');
            }
        }

        // Use document ready to ensure DOM is loaded
        $(document).ready(function() {
            // Wait a bit for all elements to be ready
            setTimeout(function() {
                var checkbox = $('#isOutsideTrademarkCase');
                var label = $('label[for="isOutsideTrademarkCase"]');
                var card = $('#trademarkCaseOptionCard');

                if (!checkbox.length) {
                    console.error('Checkbox not found!');
                    return;
                }

                // Direct change handler - most reliable (fires when checkbox state changes)
                checkbox.off('change').on('change', function() {
                    console.log('Checkbox changed event:', $(this).is(':checked'));
                    updateTrademarkButton();
                });

                // Click handler for checkbox - ensure it works
                checkbox.off('click').on('click', function(e) {
                    e.stopPropagation();
                    console.log('Checkbox clicked directly');
                    setTimeout(function() {
                        updateTrademarkButton();
                    }, 10);
                });

                // Handle label click - label automatically toggles checkbox via 'for' attribute
                label.off('click').on('click', function(e) {
                    console.log('Label clicked');
                    setTimeout(function() {
                        updateTrademarkButton();
                    }, 10);
                });

                // Handle click on the card wrapper (but not on checkbox or label)
                card.off('click').on('click', function(e) {
                    // Don't toggle if clicking directly on checkbox or label
                    var target = $(e.target);
                    if (target.is('input[type="checkbox"]') ||
                        target.is('label') ||
                        target.closest('input[type="checkbox"]').length ||
                        target.closest('label').length ||
                        target.closest('.form-check-modern').length) {
                        return;
                    }
                    console.log('Card clicked (not on checkbox/label)');
                    checkbox.prop('checked', !checkbox.is(':checked'));
                    checkbox.trigger('change');
                });

                // Also listen for input event (more reliable than change in some cases)
                checkbox.off('input').on('input', function() {
                    console.log('Checkbox input event');
                    updateTrademarkButton();
                });

                // Initialize on page load
                updateTrademarkButton();
            }, 300);
        });

        // Handle button click to open modal
        $('#openTrademarkModalBtn').on('click', function() {
            var modal = $('#trademarkCreationModal');
            if (typeof $.fn.modal !== 'undefined') {
                modal.modal('show');
            } else {
                modal.css('display', 'block').addClass('show');
                $('body').addClass('modal-open');
                $('<div class="modal-backdrop fade show"></div>').appendTo('body');
            }
        });

        // Sync AIPTREF when changed
        $('#aiptref').on('blur', function() {
            if ($('#isOutsideTrademarkCase').is(':checked')) {
                var aiptref = $(this).val();
                $('#case_aiptref').val(aiptref);
                $('#trademark_aiptref').val(aiptref);
            }
        });

        // Handle new client checkbox in modal
        $('#createNewClient').on('change', function() {
            if ($(this).is(':checked')) {
                $('#newClientFields').show();
                $('#existingClientFields').hide();
                $('#new_client_name').prop('required', true);
                $('#existing_client_id').prop('required', false);
            } else {
                $('#newClientFields').hide();
                $('#existingClientFields').show();
                $('#new_client_name').prop('required', false);
                $('#existing_client_id').prop('required', true);
            }
        });

        // Handle opponent trademark checkbox
        $('#hasOpponentTrademark').on('change', function() {
            if ($(this).is(':checked')) {
                $('#opponentTrademarkFields').show();
            } else {
                $('#opponentTrademarkFields').hide();
                $('#opponent_trademark_id').val('');
                $('#new_opponent_name').val('');
                $('#new_opponent_reference').val('');
            }
        });

        // Handle opponent trademark option (existing vs new)
        $('input[name="opponent_trademark_option"]').on('change', function() {
            if ($(this).val() === 'existing') {
                $('#existingOpponentTrademarkFields').show();
                $('#newOpponentTrademarkFields').hide();
                $('#opponent_trademark_id').prop('required', false);
                $('#new_opponent_name').prop('required', false);
            } else {
                $('#existingOpponentTrademarkFields').hide();
                $('#newOpponentTrademarkFields').show();
                $('#opponent_trademark_id').prop('required', false);
                $('#new_opponent_name').prop('required', true);
            }
        });

        // Helper function to get select value (works with both Select2 and native select)
        function getSelect2Value(selector) {
            var $el = $(selector);
            if (!$el.length) return '';

            // Try Select2 data first
            if ($el.hasClass('select2-hidden-accessible')) {
                try {
                    var data = $el.select2('data');
                    if (data && data.length > 0 && data[0].id) {
                        return data[0].id;
                    }
                } catch (e) {
                    // Fall through to native value
                }
            }

            // Fall back to native value
            return $el.val() || '';
        }

        // Initialize Select2 in modal when opened
        $('#trademarkCreationModal').on('shown.bs.modal', function() {
            var modal = $('#trademarkCreationModal');
            modal.find('.select2').each(function() {
                var $select = $(this);
                if ($select.hasClass('select2-hidden-accessible')) {
                    $select.select2('destroy');
                }
                $select.select2({
                    dropdownParent: modal,
                    placeholder: "Select an option",
                    allowClear: true,
                    width: '100%'
                });
            });
        });

        // Collect modal form data and add to main form before submission (NO AJAX - normal form submit)
        $(document).ready(function() {
            $('#repeaterForm').on('submit', function(e) {
                // Check if outside trademark case is checked
                var isOutsideTrademarkCase = $('#isOutsideTrademarkCase').is(':checked');

                if (isOutsideTrademarkCase) {
                    // Validate modal form fields
                    if (!$('#trademark_aiptref').val()) {
                        e.preventDefault();
                        alert('Please enter Trademark AIPTREF in the modal form');
                        $('#openTrademarkModalBtn').click();
                        return false;
                    }
                    if (!$('#trademark_name').val()) {
                        e.preventDefault();
                        alert('Please enter Trademark Name in the modal form');
                        $('#openTrademarkModalBtn').click();
                        return false;
                    }
                    if (!$('#trademark_logo').val()) {
                        e.preventDefault();
                        alert('Please upload Trademark Logo in the modal form');
                        $('#openTrademarkModalBtn').click();
                        return false;
                    }

                    // Ensure checkbox value is in the form
                    if (!$('#isOutsideTrademarkCase').is(':checked')) {
                        $('<input>').attr({
                            type: 'hidden',
                            name: 'is_outside_trademark_case',
                            value: '0'
                        }).appendTo(this);
                    } else {
                        // Remove any existing hidden input and add the checked one
                        $('input[name="is_outside_trademark_case"]').remove();
                        $('<input>').attr({
                            type: 'hidden',
                            name: 'is_outside_trademark_case',
                            value: '1'
                        }).appendTo(this);
                    }

                    // Add flag to indicate trademark data is included
                    $('input[name="has_trademark_data"]').remove();
                    $('<input>').attr({
                        type: 'hidden',
                        name: 'has_trademark_data',
                        value: '1'
                    }).appendTo(this);

                    // Collect all modal form data and add as hidden inputs or clone file inputs
                    var modalForm = $('#trademarkForm');
                    var fieldsAdded = 0;

                    modalForm.find('input, select, textarea').each(function() {
                        var $field = $(this);
                        var name = $field.attr('name');
                        var type = $field.attr('type') || '';

                        // Skip CSRF token and buttons
                        if (!name || name === '_token' || type === 'button' || type === 'submit' || name === 'case_aiptref') {
                            return;
                        }

                        // Determine field name (add trademark_ prefix if needed)
                        var fieldName = name;
                        if (name.startsWith('new_client_') || name.startsWith('existing_client_') ||
                            name === 'create_new_client' || name === 'has_opponent_trademark' ||
                            name.startsWith('opponent_trademark_') || name.startsWith('new_opponent_')) {
                            fieldName = 'trademark_' + name;
                        } else if (!name.startsWith('trademark_')) {
                            fieldName = 'trademark_' + name;
                        }

                        // Remove any existing hidden input with this name
                        $('input[name="' + fieldName + '"]').not($field).remove();

                        if (type === 'file') {
                            // For file inputs, move the file input element itself to the main form
                            var fileInput = $field[0];
                            if (fileInput && fileInput.files && fileInput.files.length > 0) {
                                // Change the name attribute and move to main form
                                $field.attr('name', fieldName);
                                $field.appendTo('#repeaterForm');
                                fieldsAdded++;
                            }
                        } else if (type === 'checkbox' || type === 'radio') {
                            if ($field.is(':checked')) {
                                $('<input>').attr({
                                    type: 'hidden',
                                    name: fieldName,
                                    value: $field.val() || '1'
                                }).appendTo('#repeaterForm');
                                fieldsAdded++;
                            }
                        } else {
                            var value = $field.val();
                            if (value !== null && value !== '') {
                                $('<input>').attr({
                                    type: 'hidden',
                                    name: fieldName,
                                    value: value
                                }).appendTo('#repeaterForm');
                                fieldsAdded++;
                            }
                        }
                    });

                    console.log('Total trademark fields added to main form:', fieldsAdded);
                } else {
                    // Ensure checkbox value is set even if not checked
                    $('input[name="is_outside_trademark_case"]').remove();
                    $('<input>').attr({
                        type: 'hidden',
                        name: 'is_outside_trademark_case',
                        value: '0'
                    }).appendTo(this);
                }

                // Form will submit normally (no preventDefault)
                // Show loading state
                var submitBtn = $(this).find('button[type="submit"]');
                var originalText = submitBtn.html();
                submitBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i>Creating...');
            });
        });

        // Handle trademark form submission (for standalone modal submission - optional)
        $('#saveTrademarkBtn').on('click', function() {
            var form = $('#trademarkForm');
            var formData = new FormData(form[0]);

            // Validate required fields
            if (!$('#trademark_aiptref').val()) {
                alert('Please enter AIPTREF');
                return;
            }
            if (!$('#trademark_name').val()) {
                alert('Please enter Trademark Name');
                return;
            }
            if (!$('#trademark_logo').val()) {
                alert('Please upload Trademark Logo');
                return;
            }

            if ($('#createNewClient').is(':checked')) {
                if (!$('#new_client_name').val()) {
                    alert('Please enter Client Name');
                    return;
                }
            } else {
                // Use helper function to properly get Select2 value
                var existingClientId = getSelect2Value('#existing_client_id');
                if (!existingClientId || existingClientId === '') {
                    alert('Please select an existing client');
                    return;
                }
            }

            // Validate opponent trademark if checked
            if ($('#hasOpponentTrademark').is(':checked')) {
                if ($('input[name="opponent_trademark_option"]:checked').val() === 'existing') {
                    // Use helper function to properly get Select2 value
                    var opponentId = getSelect2Value('#opponent_trademark_id');
                    if (!opponentId || opponentId === '') {
                        alert('Please select an opponent trademark');
                        return;
                    }
                } else {
                    if (!$('#new_opponent_name').val()) {
                        alert('Please enter Opponent Name');
                        return;
                    }
                }
            }

            // Show loading
            $(this).prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Creating...');

            // Submit form via AJAX
            $.ajax({
                url: form.attr('action'),
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        // Close modal
                        $('#trademarkCreationModal').modal('hide');
                        // Show success message
                        alert('Trademark created successfully and linked to case!');
                        // Optionally reload page or update form
                        location.reload();
                    } else {
                        alert('Error: ' + (response.message || 'Failed to create trademark'));
                        $('#saveTrademarkBtn').prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Create Trademark & Link to Case');
                    }
                },
                error: function(xhr) {
                    var errorMsg = 'Failed to create trademark';
                    if (xhr.responseJSON && xhr.responseJSON.message) {
                        errorMsg = xhr.responseJSON.message;
                    } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                        var errors = Object.values(xhr.responseJSON.errors).flat();
                        errorMsg = errors.join('\n');
                    }
                    alert(errorMsg);
                    $('#saveTrademarkBtn').prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Create Trademark & Link to Case');
                }
            });
        });
    </script>


    <!-- Tutorial Overlay -->
    @include('litigation::tutorial.overlay')

    <script>
        // Page-specific tutorial steps
        function startPageTutorial() {
            const steps = [{
                    selector: '.dataTables_wrapper',
                    title: 'Data Table',
                    description: 'This table shows your data. You can sort columns, search, and filter records here.'
                },
                {
                    selector: '.btn-primary',
                    title: 'Primary Action',
                    description: 'Click this button to perform the main action on this page.'
                },
                {
                    selector: '.card-body',
                    title: 'Content Area',
                    description: 'This is the main content area where you can view and manage your data.'
                }
            ];

            startTutorial(steps);
        }
    </script>
</body>

</html>