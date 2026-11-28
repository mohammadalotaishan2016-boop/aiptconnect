<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Case - Litigation Module</title>

    @include('litigation::layouts.headerscript')

    <!-- Select2 CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/css/select2.min.css" rel="stylesheet" />

    <link rel="stylesheet" href="{{ URL::asset('module-assets/litigation/css/litigation-common.css') }}">
    <link rel="stylesheet" href="{{ URL::asset('module-assets/litigation/css/cases-edit.css') }}">
</head>

<body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">

        <!-- Navbar -->
        @include('litigation::layouts.navbar')

        <!-- Main Sidebar Container -->
        @include('litigation::layouts.sidebar')

        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <!-- Content Header -->
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">
                    <i class="fas fa-edit mr-2"></i>Edit Case
                </h1>
            </div>

            <div class="col-sm-6">
                <div class="d-flex justify-content-end align-items-center">

                    <button class="btn btn-info btn-sm mr-2"
                            onclick="startPageTutorial()">
                        <i class="fas fa-graduation-cap mr-1"></i>
                        Page Tutorial
                    </button>

                    @can('litigation-cases-delete')
                        <form action="{{ route('litigation.cases.destroy', $case->id) }}"
                              method="POST"
                              style="display:inline-block;"
                              onsubmit="return confirm('Are you sure you want to delete this case?');">
                            @csrf
                            @method('DELETE')

                            <button type="submit" class="btn btn-danger btn-sm">
                                <i class="fa fa-trash mr-1"></i>
                                Delete
                            </button>
                        </form>
                    @endcan

                </div>
            </div>
        </div>
    </div>
</div>

            <!-- Main content -->
            <section class="content">
                <div class="container-fluid">

                    <!-- Breadcrumb -->
                    <div class="breadcrumb-modern">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="{{ route('litigation') }}"><i class="fas fa-home mr-1"></i>Dashboard</a></li>
                            <li class="breadcrumb-item"><a href="{{ route('litigation.cases.index') }}">Cases</a></li>
                            <li class="breadcrumb-item active">Edit Case #{{ $case->id }}</li>
                        </ol>
                    </div>

                    <!-- Hero Section -->
                    <div class="page-hero">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <h1><i class="fas fa-briefcase mr-3"></i>{{ $case->title ?? 'Untitled Case' }}</h1>
                                <p>
                                    <i class="fas fa-fingerprint mr-2"></i>Case ID: <strong>{{ $case->id }}</strong>
                                    <span class="mx-2">•</span>
                                    <i class="fas fa-tag mr-2"></i>Reference: <strong>{{ $case->aiptref ?? 'N/A' }}</strong>
                                </p>
                            </div>
                            <div>
                                <a href="{{ route('litigation.cases.index') }}" class="btn btn-light">
                                    <i class="fas fa-arrow-left mr-2"></i>Back to Cases
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Alerts -->
                    @if ($errors->any())
                    <div class="alert alert-danger alert-modern alert-dismissible fade show">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-exclamation-triangle mr-3" style="font-size: 1.5rem;"></i>
                            <div>
                                <strong>Validation Errors!</strong> Please correct the following:
                                <ul class="mb-0 mt-2">
                                    @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                        <button type="button" class="close" data-dismiss="alert">
                            <span style="color: white;">&times;</span>
                        </button>
                    </div>
                    @endif

                    @if(session()->has('success'))
                    <div class="alert alert-success alert-modern alert-dismissible fade show">
                        <i class="fas fa-check-circle mr-2"></i>{{ session()->get('success') }}
                        <button type="button" class="close" data-dismiss="alert">
                            <span style="color: white;">&times;</span>
                        </button>
                    </div>
                    @endif

                    @if(session()->has('error'))
                    <div class="alert alert-danger alert-modern alert-dismissible fade show">
                        <i class="fas fa-times-circle mr-2"></i>{{ session()->get('error') }}
                        <button type="button" class="close" data-dismiss="alert">
                            <span style="color: white;">&times;</span>
                        </button>
                    </div>
                    @endif

                    <!-- Quick Actions Grid -->
                    <div class="quick-actions">
                        <a href="{{route('litigation.notes.create',$case->id)}}" class="action-card info">
                            <div class="action-card-icon"><i class="fas fa-plus-circle"></i></div>
                            <div class="action-card-title">Add Note</div>
                            <div class="action-card-desc">Create a new note for this case</div>
                        </a>

                        <a href="{{route('litigation.notes.index',$case->id)}}" class="action-card info">
                            <div class="action-card-icon"><i class="fas fa-sticky-note"></i></div>
                            <div class="action-card-title">View Notes</div>
                            <div class="action-card-desc">Browse all case notes</div>
                        </a>

                        <a href="{{route('litigation.documents.create',$case->id)}}" class="action-card warning">
                            <div class="action-card-icon"><i class="fas fa-paperclip"></i></div>
                            <div class="action-card-title">Add Attachment</div>
                            <div class="action-card-desc">Upload documents and files</div>
                        </a>

                        <a href="{{route('litigation.documents.index',$case->id)}}" class="action-card warning">
                            <div class="action-card-icon"><i class="fas fa-file-alt"></i></div>
                            <div class="action-card-title">View Attachments</div>
                            <div class="action-card-desc">Browse all case documents</div>
                        </a>

                        <a href="{{route('litigation.hearing.create',$case->id)}}" class="action-card danger">
                            <div class="action-card-icon"><i class="fas fa-gavel"></i></div>
                            <div class="action-card-title">Add Hearing</div>
                            <div class="action-card-desc">Schedule a court hearing</div>
                        </a>

                        <a href="{{route('litigation.hearing.index',$case->id)}}" class="action-card danger">
                            <div class="action-card-icon"><i class="fas fa-balance-scale"></i></div>
                            <div class="action-card-title">View Hearings</div>
                            <div class="action-card-desc">See all hearing records</div>
                        </a>

                        <a href="#" id="add-transaction-btn" class="action-card success">
                            <div class="action-card-icon"><i class="fas fa-plus"></i></div>
                            <div class="action-card-title">Add Transaction</div>
                            <div class="action-card-desc">Create accounting transaction</div>
                        </a>

                        <a href="{{ route('acc-transactions.index', ['table' => 'li_cases', 'id' => $case->id]) }}" class="action-card success">
                            <div class="action-card-icon"><i class="fas fa-dollar-sign"></i></div>
                            <div class="action-card-title">Show Transactions</div>
                            <div class="action-card-desc">View financial transactions</div>
                        </a>

                        <a href="{{ route('secretary.tickets.create', ['related_type' => 'litigation', 'related_id' => $case->id]) }}" class="action-card primary">
                            <div class="action-card-icon"><i class="fas fa-clipboard-list"></i></div>
                            <div class="action-card-title">Secretary Ticket</div>
                            <div class="action-card-desc">Create administrative ticket</div>
                        </a>

                        <a href="{{ route('litigation.opponent-trademarks.create', ['case_id' => $case->id]) }}" class="action-card info">
                            <div class="action-card-icon"><i class="fas fa-balance-scale-right"></i></div>
                            <div class="action-card-title">Add Opponent Trademark</div>
                            <div class="action-card-desc">Create an opponent record linked to this case</div>
                        </a>

                        <a href="{{ route('litigation.opponent-trademarks.index', ['case_id' => $case->id]) }}" class="action-card info">
                            <div class="action-card-icon"><i class="fas fa-layer-group"></i></div>
                            <div class="action-card-title">View Opponent Trademarks</div>
                            <div class="action-card-desc">See all opponents tied to this case</div>
                        </a>

                        @if (count($link) != 0)
                        @foreach ($link as $lin)
                        <a href="{{route('litigation.cases.result',['id' =>$lin->id_tkt, 'type' => $lin->type])}}" target="_blank" class="action-card primary">
                            <div class="action-card-icon"><i class="fas fa-external-link-alt"></i></div>
                            <div class="action-card-title">View Related Case</div>
                            <div class="action-card-desc">{{ $linkTitles[$lin->type . '-' . $lin->id_tkt] ?? 'Open linked case details' }}</div>

                        </a>
                        @endforeach
                        @endif
                    </div>

                    @include('litigation::cases.partials.secretary-related-tickets')

                    @if(isset($opponentTrademarks))
                    <div class="form-card">
                        <div class="form-card-header">
                            <i class="fas fa-balance-scale-right" style="font-size: 1.4rem;"></i>
                            <h3>Opponent Trademarks Linked to this Case</h3>
                        </div>
                        <div class="form-card-body">
                            @if($opponentTrademarks->isEmpty())
                            <div class="d-flex justify-content-between align-items-center flex-wrap">
                                <p class="mb-2 text-muted">No opponent trademarks have been synced to this case yet.</p>
                                <div class="btn-group">
                                    <a href="{{ route('litigation.opponent-trademarks.create', ['case_id' => $case->id]) }}" class="btn btn-primary btn-sm">
                                        <i class="fas fa-plus mr-1"></i>Add Opponent Trademark
                                    </a>
                                    <button type="button" class="btn btn-outline-primary btn-sm" id="openSyncOpponentModalBtn" data-toggle="modal" data-target="#syncOpponentTrademarkModal">
                                        <i class="fas fa-link mr-1"></i>Sync Existing
                                    </button>
                                </div>
                            </div>
                            @else
                            <div class="mb-3 d-flex justify-content-end">
                                <button type="button" class="btn btn-outline-primary btn-sm" id="openSyncOpponentModalBtn2" data-toggle="modal" data-target="#syncOpponentTrademarkModal">
                                    <i class="fas fa-link mr-1"></i>Sync Existing Opponent Trademark
                                </button>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead>
                                        <tr>
                                            <th>Opponent</th>
                                            <th>Reference</th>
                                            <th>Related Trademark</th>
                                            <th>Status</th>
                                            <th>Next Hearing</th>
                                            <th>Created</th>
                                            <th class="text-right">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($opponentTrademarks as $opponent)
                                        @php
                                        $nextHearing = $opponent->next_hearing_date
                                        ? \Carbon\Carbon::parse($opponent->next_hearing_date)->format('M d, Y')
                                        : '—';
                                        @endphp
                                        <tr>
                                            <td>
                                                <strong>{{ $opponent->opponent_name }}</strong>
                                            </td>
                                            <td>{{ $opponent->reference ?? '—' }}</td>
                                            <td>
                                                @if($opponent->related_trademark_id)
                                                <div class="d-flex align-items-center">
                                                    <span class="badge badge-success mr-2" style="background: #28a745; color: white; padding: 4px 8px; border-radius: 4px; font-size: 0.75rem;">
                                                        <i class="fas fa-link mr-1"></i>Linked
                                                    </span>
                                                    <div>
                                                        <strong>{{ $opponent->related_trademark_name ?? 'N/A' }}</strong>
                                                        <br>
                                                        <small class="text-muted">AIPTREF: {{ $opponent->related_trademark_aiptref ?? 'N/A' }}</small>
                                                    </div>
                                                </div>
                                                @else
                                                <span class="text-muted">—</span>
                                                @endif
                                            </td>
                                            <td>
                                                <span class="badge badge-pill" style="background: {{ $opponent->methode_color ?? '#CBD5F5' }};">
                                                    {{ $opponent->methode_name ?? 'N/A' }}
                                                </span>
                                            </td>
                                            <td>{{ $nextHearing }}</td>
                                            <td>{{ \Carbon\Carbon::parse($opponent->created_at)->format('M d, Y') }}</td>
                                            <td class="text-right">
                                                <a href="{{ route('litigation.opponent-trademarks.edit', $opponent->id) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <a href="{{ route('litigation.opponent-trademarks.show', $opponent->id) }}" class="btn btn-sm btn-outline-secondary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                @if($opponent->related_trademark_id)
                                                <a href="{{ route('trademarkstkts.show', $opponent->related_trademark_id) }}"
                                                    target="_blank"
                                                    class="btn btn-sm btn-outline-info"
                                                    title="View Related Trademark">
                                                    <i class="fas fa-external-link-alt"></i>
                                                </a>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @endif
                        </div>
                    </div>
                    @endif

                    <!-- Sync Opponent Trademark Modal -->
                    <div class="modal fade" id="syncOpponentTrademarkModal" tabindex="-1" role="dialog" aria-labelledby="syncOpponentTrademarkModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title" id="syncOpponentTrademarkModalLabel">
                                        <i class="fas fa-link mr-2"></i>Sync Existing Opponent Trademark to Case
                                    </h5>
                                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <form id="syncOpponentTrademarkForm">
                                        @csrf
                                        <input type="hidden" name="case_id" value="{{ $case->id }}">
                                        <div class="form-group">
                                            <label for="opponent_trademark_select">Select Opponent Trademark <span class="text-danger">*</span></label>
                                            <select class="form-control select2" id="opponent_trademark_select" name="opponent_trademark_id" required style="width: 100%;">
                                                <option value="">-- Select Opponent Trademark --</option>
                                                @php
                                                $availableOpponents = DB::table('li_opponent_trademarks')
                                                ->whereNull('deleted_at')
                                                ->where(function($query) use ($case) {
                                                $query->whereNull('case_id')
                                                ->orWhere('case_id', '!=', $case->id);
                                                })
                                                ->orderBy('opponent_name', 'asc')
                                                ->get(['id', 'opponent_name', 'reference', 'case_id']);
                                                @endphp
                                                @foreach($availableOpponents as $opponent)
                                                <option value="{{ $opponent->id }}"
                                                    data-case-id="{{ $opponent->case_id }}"
                                                    data-reference="{{ $opponent->reference ?? 'N/A' }}">
                                                    {{ $opponent->opponent_name }}
                                                    @if($opponent->reference)
                                                    ({{ $opponent->reference }})
                                                    @endif
                                                    @if($opponent->case_id)
                                                    <span class="text-muted">- Currently linked to another case</span>
                                                    @endif
                                                </option>
                                                @endforeach
                                            </select>
                                            <small class="form-text text-muted">Select an opponent trademark to link to this case. If it's already linked to another case, it will be moved to this case.</small>
                                        </div>
                                        <div class="form-group">
                                            <label for="related_trademark_select">Link to Related Trademark (Optional)</label>
                                            <select class="form-control select2" id="related_trademark_select" name="related_trademark_id" style="width: 100%;">
                                                <option value="">-- Select Related Trademark (Optional) --</option>
                                                @if(isset($trademarkstkt) && $trademarkstkt->isNotEmpty())
                                                @foreach($trademarkstkt as $tm)
                                                <option value="{{ $tm->id }}">
                                                    {{ $tm->trademark_name }} ({{ $tm->aiptref }})
                                                </option>
                                                @endforeach
                                                @endif
                                            </select>
                                            <small class="form-text text-muted">Optionally link this opponent trademark to a specific trademark in this case.</small>
                                        </div>
                                        <div class="alert alert-info">
                                            <i class="fas fa-info-circle mr-2"></i>
                                            <strong>Note:</strong> This will update the opponent trademark's case association. If it was previously linked to another case, it will be moved to this case.
                                        </div>
                                    </form>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                                    <button type="button" class="btn btn-primary" id="syncOpponentTrademarkBtn">
                                        <i class="fas fa-link mr-1"></i>Sync to Case
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Transaction Modal -->
                    <div class="modal fade" id="transactionModal" tabindex="-1" role="dialog" aria-labelledby="transactionModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <div class="modal-header bg-primary text-white">
                                    <h5 class="modal-title" id="transactionModalLabel">
                                        <i class="fas fa-exchange-alt mr-2"></i>Create Transaction
                                    </h5>
                                    <button type="button" class="close text-white" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    @php
                                    $requestTypes = \App\Models\ActionsTypeTransaction::availableForUser(auth()->user(), 8);
                                    @endphp

                                    <div id="target-selector">
                                        <div class="modern-input-group">
                                            <label for="request-target">
                                                <i class="fas fa-bullseye"></i>Select Target:
                                            </label>
                                            <select id="request-target" class="form-control">
                                                <option value="">-- Choose Target --</option>
                                                <option value="associates">Associates</option>
                                                <option value="clients">Clients</option>
                                            </select>
                                        </div>
                                        <div class="d-flex justify-content-end mt-3">
                                            <button class="btn btn-modern mr-2" style="background: var(--primary-gradient); color: white;" onclick="showRequestTypeSelector()">
                                                Next <i class="fas fa-arrow-right ml-2"></i>
                                            </button>
                                            <button type="button" class="btn btn-modern" style="background: #999; color: white;" data-dismiss="modal">
                                                Cancel
                                            </button>
                                        </div>
                                    </div>

                                    <div id="request-type-selector" style="display: none;">
                                        <button class="btn btn-sm mb-3" style="background: #999; color: white;" onclick="goBackToTargetSelector()">
                                            <i class="fas fa-arrow-left mr-2"></i>Back
                                        </button>
                                        <div class="modern-input-group">
                                            <label for="request-type">
                                                <i class="fas fa-list"></i>Select Request Type:
                                            </label>
                                            <select id="request-type" class="form-control">
                                                <option value="">-- Choose Type --</option>
                                                @foreach($requestTypes as $type)
                                                <option value="{{ $type->id }}">{{ $type->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="d-flex justify-content-end mt-3">
                                            <button class="btn btn-modern" style="background: var(--success-gradient); color: white;" onclick="submitType({{ $case->id }})">
                                                <i class="fas fa-check mr-2"></i>Create Transaction
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Related Case Link (if no link exists) -->
                    @if (count($link) == 0)
                    <div class="form-card">
                        <div class="form-card-header">
                            <i class="fas fa-link" style="font-size: 1.5rem;"></i>
                            <h3>Link Related Case</h3>
                        </div>
                        <div class="form-card-body">
                            <form action="{{route('litigation.cases.sync',$case->id)}}" method="POST">
                                @csrf
                                <div class="row-grid">
                                    <div class="modern-input-group">
                                        <label for="type">
                                            <i class="fas fa-building"></i>Related Department:
                                        </label>
                                        <select class="form-control" id="type" name="type" required>
                                            <option value="">Select department</option>
                                            <option value="1">Patent & CP & Factorial Model</option>
                                            <option value="2">Trademark</option>
                                            <option value="3">Trademark W</option>
                                            <option value="4">Litigation</option>
                                        </select>
                                    </div>
                                    <div class="modern-input-group">
                                        <label for="link">
                                            <i class="fas fa-search"></i>Related Ticket:
                                        </label>
                                        <select class="form-control" id="link" name="link" required disabled style="width: 100%;"></select>
                                        <small class="form-text text-muted">Pick the department, then type part of the AIPT ref or name.</small>
                                    </div>
                                </div>

                                <button class="btn btn-modern" style="background: var(--primary-gradient); color: white;" type="submit">
                                    <i class="fas fa-save mr-2"></i>Save Link
                                </button>
                            </form>
                        </div>
                    </div>
                    @endif

                    <!-- Activity Log -->
                    <div class="form-card" id="case-activity-log-card">
                        <div class="form-card-header d-flex justify-content-between align-items-center flex-wrap">
                            <div class="d-flex align-items-center">
                                <i class="fas fa-history" style="font-size: 1.5rem;"></i>
                                <h3 class="mb-0 ml-2">Case Activity Log</h3>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary" id="toggle-activity-log-btn" onclick="toggleCaseActivityLog()" aria-expanded="false">
                                <i class="fas fa-chevron-down mr-1" id="toggle-activity-log-icon"></i>
                                <span id="toggle-activity-log-text">Show</span>
                            </button>
                        </div>
                        <div class="form-card-body" id="case-activity-log-body" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <button class="btn btn-modern" style="background: var(--info-gradient); color: white;" onclick="loadAuditLogs()">
                                    <i class="fas fa-sync-alt mr-2"></i>Refresh Activity
                                </button>
                                <small class="text-muted">
                                    Last updated: <span id="last-updated">{{ now()->format('M d, Y \a\t g:i A') }}</span>
                                </small>
                            </div>
                            <div id="audit-logs-container">
                                <div class="text-center">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="sr-only">Loading...</span>
                                    </div>
                                    <p class="mt-2">Loading activity log...</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Main Edit Form -->
                    <form id="caseForm" action="{{route('litigation.cases.update',$case->id)}}" method="POST" enctype="multipart/form-data" onsubmit="return onSubmit()">
                        @method('PUT')
                        @csrf

                        <!-- Basic Case Information -->
                        <div class="form-card">
                            <div class="form-card-header">
                                <i class="fas fa-info-circle" style="font-size: 1.5rem;"></i>
                                <h3>Case Information</h3>
                            </div>
                            <div class="form-card-body">
                                <div class="row-grid">
                                    <div class="modern-input-group">
                                        <label for="aiptref">
                                            <i class="fas fa-fingerprint"></i>AIPT Reference <span style="color: #ff6b6b;">*</span>
                                        </label>
                                        <input type="text" name="aiptref" required class="form-control" id="aiptref"
                                            value="{{ $case->aiptref }}" placeholder="Enter AIPT reference">
                                    </div>

                                    <div class="modern-input-group">
                                        <label for="department">
                                            <i class="fas fa-building"></i>Related Department:
                                        </label>
                                        <select class="form-control" id="department" name="type">
                                            <option value="">Select department</option>
                                            <option value="1" @if(1==$case->department) selected @endif>Patent & CP & Factorial Model</option>
                                            <option value="2" @if(2==$case->department) selected @endif>Trademark</option>
                                            <option value="3" @if(3==$case->department) selected @endif>Trademark W</option>
                                            <option value="4" @if(4==$case->department) selected @endif>Litigation</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- Outside Trademark Case Option -->
                                @if(!$hasLinkedTrademark)
                                <div class="modern-checkbox-wrapper-edit">
                                    <div class="trademark-case-option-card-edit" id="trademarkCaseOptionCardEdit">
                                        <div class="form-check-modern">
                                            <input type="checkbox"
                                                class="form-check-input-modern"
                                                id="isOutsideTrademarkCaseEdit"
                                                name="is_outside_trademark_case"
                                                value="1">
                                            <label class="form-check-label-modern" for="isOutsideTrademarkCaseEdit">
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
                                @else
                                <div class="alert alert-info alert-modern-edit">
                                    <div class="d-flex align-items-center">
                                        <i class="fas fa-check-circle fa-2x mr-3"></i>
                                        <div>
                                            <strong>Trademark Already Linked</strong>
                                            <p class="mb-0">This case already has a linked trademark. You can view it in the related cases section below.</p>
                                        </div>
                                    </div>
                                </div>
                                @endif

                                <div class="row-grid">
                                    <div class="modern-input-group">
                                        <label for="Case_Number">
                                            <i class="fas fa-hashtag"></i>Case Number:
                                        </label>
                                        <input type="text" name="Case_Number" class="form-control" id="Case_Number"
                                            value="{{ $case->case_number }}" placeholder="Enter case number or 'n/a'">
                                    </div>

                                    <div class="modern-input-group" style="grid-column: span 2;">
                                        <label for="Title">
                                            <i class="fas fa-heading"></i>Title <span style="color: #ff6b6b;">*</span>
                                        </label>
                                        <input type="text" name="Title" required class="form-control" id="Title"
                                            value="{{ $case->title }}" placeholder="Enter case title">
                                    </div>
                                </div>

                                <div class="modern-input-group">
                                    <label for="description">
                                        <i class="fas fa-align-left"></i>Description:
                                    </label>
                                    <textarea class="form-control" name="description" id="description"
                                        placeholder="Enter case description">{{ $case->description }}</textarea>
                                </div>
                            </div>
                        </div>

                        <!-- Parties & Assignment -->
                        <div class="form-card">
                            <div class="form-card-header">
                                <i class="fas fa-users" style="font-size: 1.5rem;"></i>
                                <h3>Parties & Assignment</h3>
                            </div>
                            <div class="form-card-body">
                                <div class="row-grid">
                                    <div class="modern-input-group">
                                        <label for="assigned">
                                            <i class="fas fa-user-tie"></i>Assigned Attorney:
                                        </label>
                                        <select class="form-control select2" name="assigned" id="assigned">
                                            @foreach ($users as $user)
                                            <option value="{{ $user->id }}" @if($user->id == $case->attorney_id) selected @endif>{{ $user->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="modern-input-group">
                                        <label for="client">
                                            <i class="fas fa-user"></i>Client:
                                        </label>
                                        <select class="form-control select2" id="client" name="client">
                                            <option value="">Select client</option>
                                            @foreach ($clients as $client)
                                            <option value="{{ $client->id }}" @if($client->id == $case->client_id) selected @endif>{{ $client->client_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="modern-input-group">
                                        <label for="associate">
                                            <i class="fas fa-handshake"></i>Associate:
                                        </label>
                                        <select class="form-control select2" id="associate" name="associate">
                                            <option value="">Select associate</option>
                                            @foreach ($associates as $associate)
                                            <option value="{{ $associate->id }}" @if($associate->id == $case->associate_id) selected @endif>{{ $associate->associate_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="modern-input-group">
                                        <label for="country">
                                            <i class="fas fa-flag"></i>Country:
                                        </label>
                                        <select class="form-control select2" id="country" name="country">
                                            <option value="">Select country</option>
                                            @foreach ($countries as $country)
                                            <option value="{{ $country->id }}" @if($country->id == $case->country_id) selected @endif>{{ $country->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="modern-input-group">
                                        <label for="Casetransactionrelated ">
                                            <i class="fas fa-folder-open"></i>Case transaction related :
                                        </label>
                                        <select class="form-control select2" id="transaction_related" name="transrelated">
                                            <option value="">Select related</option>
                                            <option value="0" @if(($case->transrelated ?? 0) == 0) selected @endif>NO TradeMark</option>

                                            <option value="1" @if(($case->transrelated ?? 0) == 1) selected @endif>Our office</option>
                                            <option value="2" @if(($case->transrelated ?? 0) == 2) selected @endif>opponent</option>
                                        </select>
                                    </div>

                                </div>
                            </div>
                        </div>

                        <!-- Status & Timeline -->
                        <div class="form-card">
                            <div class="form-card-header">
                                <i class="fas fa-calendar-check" style="font-size: 1.5rem;"></i>
                                <h3>Status & Timeline</h3>
                            </div>
                            <div class="form-card-body">
                                <div class="row-grid">
                                    <div class="modern-input-group">
                                        <label for="methode">
                                            <i class="fas fa-flag"></i>Status:
                                        </label>
                                        <select class="form-control select2" name="methode" id="methode">
                                            <option value="">Select status</option>
                                            @foreach ($methodes as $methode)
                                            <option value="{{ $methode->id }}" style="color:{{$methode->color}}"
                                                @if($methode->id == $case->methode_id) selected @endif>
                                                {{ $methode->_methode_name }}
                                            </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="modern-input-group">
                                        <label for="next_procedure">
                                            <i class="fas fa-tasks"></i>Next Procedure:
                                        </label>
                                        <select class="form-control select2" name="procedure_id" id="next_procedure" onchange="toggleProcedureDate(this)">
                                            <option value="">Select procedure</option>
                                            @foreach ($procedures as $procedure)
                                            <option value="{{ $procedure->id }}" @if($procedure->id == $case->procedure_id) selected @endif>{{ $procedure->procedure_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="modern-input-group">
                                        <label for="case_type">
                                            <i class="fas fa-tag"></i>Case Type:
                                        </label>
                                        <input type="text" class="form-control" value="{{ $case->case_type }}"
                                            name="case_type" id="case_type" placeholder="Enter case type or 'n/a'">
                                    </div>
                                </div>

                                <div id="procedure_date_container" style="display: {{ !empty($case->next_procedure_date) ? 'block' : 'none' }};">
                                    <div class="modern-input-group">
                                        <label for="procedure_date">
                                            <i class="fas fa-calendar-alt"></i>Procedure Date:
                                        </label>
                                        <input type="date" class="form-control" id="procedure_date" name="next_procedure_date"
                                            value="{{ $case->next_procedure_date ? \Carbon\Carbon::parse($case->next_procedure_date)->format('Y-m-d') : date('Y-m-d') }}">
                                    </div>
                                </div>

                                <div class="row-grid">
                                    <div class="modern-input-group">
                                        <label for="filing_date">
                                            <i class="fas fa-calendar-plus"></i>Filing Date:
                                        </label>
                                        <input type="date" class="form-control" value="{{ $case->filing_date }}"
                                            name="filing_date" id="filing_date">
                                    </div>

                                    <div class="modern-input-group">
                                        <label for="closing_date">
                                            <i class="fas fa-calendar-times"></i>Closing Date:
                                        </label>
                                        <input type="date" class="form-control" value="{{ $case->closing_date }}"
                                            name="closing_date" id="closing_date">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Logo Upload -->
                        <div class="form-card">
                            <div class="form-card-header">
                                <i class="fas fa-image" style="font-size: 1.5rem;"></i>
                                <h3>Case Logo</h3>
                            </div>
                            <div class="form-card-body">
                                @if (count($link) != 0)
                                @foreach ($link as $lin)
                                @php
                                $localTrademarkstkt = DB::table('trade_mark_tickets')->where('id',$lin->id_tkt)->select('img_paths')->first();
                                @endphp
                                @if($localTrademarkstkt && $localTrademarkstkt->img_paths)
                                <div class="logo-preview-box">
                                    <img src="/public/TradeMarksLogo/{{ $localTrademarkstkt->img_paths }}" alt="Case Logo">
                                </div>
                                <p class="text-muted text-center">
                                    <i class="fas fa-info-circle mr-2"></i>Logo from linked trademark case
                                </p>
                                @else
                                <div class="text-center text-muted">
                                    <i class="fas fa-image" style="font-size: 3rem; opacity: 0.3;"></i>
                                    <p class="mt-2">No logo available in linked case</p>
                                </div>
                                @endif
                                @endforeach
                                @else
                                @if($case->img_path)
                                <div class="logo-preview-box">
                                    <img src="/public/Li_files_logos/{{ $case->img_path }}" alt="Case Logo">
                                </div>
                                @else
                                <div class="text-center text-muted mb-3">
                                    <i class="fas fa-image" style="font-size: 3rem; opacity: 0.3;"></i>
                                    <p class="mt-2">No logo uploaded yet</p>
                                </div>
                                @endif
                                <div class="logo-upload-area">
                                    <i class="fas fa-cloud-upload-alt mb-2" style="font-size: 2rem; color: #667eea;"></i>
                                    <p class="mb-2"><strong>Upload New Logo</strong></p>
                                    <input type="file" name="img_path" class="form-control">
                                    <small class="text-muted mt-2 d-block">Accepted formats: JPG, PNG, GIF (Max 2MB)</small>
                                </div>
                                @endif
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="text-center mb-4">
                            <button type="button" class="btn btn-modern" id="openTrademarkModalBtnEdit" style="display:none; background: var(--info-gradient); color: white; margin-right: 1rem;">
                                <i class="fas fa-trademark mr-2"></i>Create Trademark
                            </button>
                            <button class="btn btn-modern btn-save-main btn_submit" type="submit">
                                <i class="fas fa-save mr-2"></i>Save All Changes
                            </button>
                        </div>
                    </form>

                </div>
            </section>
        </div>

        @include('litigation::layouts.footer')

        <!-- Select2 JS -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-rc.0/js/select2.min.js"></script>

        <!-- Toastr JS for notifications -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
        <script>
            // Configure toastr
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-right",
                "timeOut": "5000"
            };
        </script>

        <!-- Trademark Creation Modal for Edit Page -->
        @if(!$hasLinkedTrademark)
        @php
        // Get client types for the modal
        $clientTypes = DB::table('li_client_types')->get(['id', 'type_client_name']);
        // Get opponent trademarks for the modal
        $opponentTrademarksForModal = DB::table('li_opponent_trademarks')->whereNull('deleted_at')->get(['id', 'opponent_name', 'reference']);
        @endphp
        @include('litigation::cases.partials.trademark-modal', [
        'modalId' => 'trademarkCreationModalEdit',
        'formId' => 'trademarkFormEdit',
        'caseAiptref' => $case->aiptref,
        'caseId' => $case->id,
        'countries' => $countries,
        'clients' => $clients,
        'associates' => $associates,
        'methodes' => $methodes,
        'procedures' => $procedures,
        'users' => $users,
        'clientTypes' => $clientTypes,
        'opponentTrademarks' => $opponentTrademarksForModal
        ])
        @endif

        <script>
            $(function() {
                // Initialize Select2 for main form (exclude modal selects)
                $('.select2').not('#trademarkCreationModalEdit .select2').select2({
                    theme: 'default',
                    placeholder: "Select an option",
                    allowClear: true
                });

                
                // "Link Related Case": search the tickets of the chosen department by AIPT ref or name
                $('#link').select2({
                    theme: 'default',
                    width: '100%',
                    placeholder: 'Type an AIPT ref or a name',
                    minimumInputLength: 1,
                    ajax: {
                        url: @json(route('litigation.cases.link-search', $case->id)),
                        dataType: 'json',
                        delay: 250,
                        data: function (params) {
                            return { type: $('#type').val(), q: params.term, page: params.page || 1 };
                        }
                    }
                });
                $('#type').on('change', function () {
                    $('#link').val(null).trigger('change').prop('disabled', !this.value);
                });

            });

            // Function to initialize Select2 in modal (defined early so it can be used)
            function initializeSelect2InModal(modalId) {
                $('#' + modalId + ' select.select2').each(function() {
                    var $select = $(this);

                    // Skip if already properly initialized
                    if ($select.data('select2-initialized')) {
                        return;
                    }

                    // Destroy existing Select2 if it exists
                    if ($select.hasClass('select2-hidden-accessible')) {
                        try {
                            $select.select2('destroy');
                        } catch (e) {
                            // Ignore errors if Select2 wasn't initialized
                        }
                    }

                    // Initialize Select2
                    try {
                        $select.select2({
                            dropdownParent: $('#' + modalId),
                            placeholder: "Select an option",
                            allowClear: true,
                            width: '100%',
                            theme: 'default'
                        });

                        // Mark as initialized
                        $select.data('select2-initialized', true);

                        // Ensure native select is updated when Select2 changes
                        $select.on('select2:select select2:unselect', function(e) {
                            // Trigger change event on the native select
                            $(this).trigger('change.select2sync');
                        });

                        console.log('Select2 initialized for:', $select.attr('id'));
                    } catch (e) {
                        console.error('Error initializing Select2:', e);
                    }
                });
            }

            // Handle outside trademark case checkbox for Edit Page
            function updateTrademarkButtonEdit() {
                var checkbox = $('#isOutsideTrademarkCaseEdit');
                var button = $('#openTrademarkModalBtnEdit');
                var card = $('#trademarkCaseOptionCardEdit');
                if (!checkbox.length || !button.length) return;
                var isChecked = checkbox.is(':checked');
                if (isChecked) {
                    button.fadeIn(300);
                    card.addClass('active');
                    // Copy AIPTREF to trademark form
                    var aiptref = $('#aiptref').val();
                    if (aiptref) {
                        $('#case_aiptref_trademarkCreationModalEdit').val(aiptref);
                        $('#trademark_aiptref_trademarkCreationModalEdit').val(aiptref);
                    }
                } else {
                    button.fadeOut(300);
                    card.removeClass('active');
                }
            }

            // Multiple event handlers to ensure it works
            $('#isOutsideTrademarkCaseEdit').on('change', updateTrademarkButtonEdit);
            $('#isOutsideTrademarkCaseEdit').on('click', function() {
                setTimeout(updateTrademarkButtonEdit, 50);
            });

            // Handle click on the card wrapper
            $('#trademarkCaseOptionCardEdit').on('click', function(e) {
                if ($(e.target).is('input[type="checkbox"]')) return;
                var checkbox = $('#isOutsideTrademarkCaseEdit');
                checkbox.prop('checked', !checkbox.is(':checked'));
                checkbox.trigger('change');
            });

            // Handle Create Trademark button click - open modal via JavaScript
            $(document).on('click', '#openTrademarkModalBtnEdit', function() {
                var modalId = 'trademarkCreationModalEdit';
                console.log('Create Trademark button clicked, looking for modal:', modalId);
                var modal = $('#' + modalId);
                console.log('Modal found:', modal.length > 0);
                if (modal.length) {
                    // Try Bootstrap modal method first, fallback to manual show
                    if (typeof $.fn.modal !== 'undefined') {
                        modal.modal('show');
                    } else {
                        // Manual modal show (Bootstrap 4 approach)
                        modal.css('display', 'block');
                        modal.addClass('show');
                        $('body').append('<div class="modal-backdrop fade show"></div>');
                        $('body').addClass('modal-open');
                    }

                    // Sync AIPTREF when modal opens
                    var aiptref = $('#aiptref').val();
                    if (aiptref) {
                        $('#case_aiptref_' + modalId).val(aiptref);
                        $('#trademark_aiptref_' + modalId).val(aiptref);
                    }

                    // Initialize Select2 in modal - wait for modal to be fully visible
                    // Use multiple attempts to ensure Select2 initializes
                    setTimeout(function() {
                        initializeSelect2InModal(modalId);
                    }, 300);
                    setTimeout(function() {
                        initializeSelect2InModal(modalId);
                    }, 600);
                    setTimeout(function() {
                        initializeSelect2InModal(modalId);
                    }, 1000);
                } else {
                    alert('Trademark modal not available. Please refresh the page.');
                    console.error('Modal not found in DOM:', modalId);
                }
            });

            // Handle modal close (for manual modal)
            $(document).on('click', '#trademarkCreationModalEdit .close, #trademarkCreationModalEdit [data-dismiss="modal"]', function() {
                var modalId = 'trademarkCreationModalEdit';
                var modal = $('#' + modalId);
                if (typeof $.fn.modal !== 'undefined') {
                    modal.modal('hide');
                } else {
                    modal.css('display', 'none');
                    modal.removeClass('show');
                    $('.modal-backdrop').remove();
                    $('body').removeClass('modal-open');
                }
            });

            // Initialize on page load
            setTimeout(function() {
                updateTrademarkButtonEdit();
            }, 300);

            // Sync AIPTREF when changed
            $('#aiptref').on('blur', function() {
                if ($('#isOutsideTrademarkCaseEdit').is(':checked')) {
                    var aiptref = $(this).val();
                    $('#case_aiptref_trademarkCreationModalEdit').val(aiptref);
                    $('#trademark_aiptref_trademarkCreationModalEdit').val(aiptref);
                }
            });

            // Modal handlers for Edit page - use event delegation
            var modalId = 'trademarkCreationModalEdit';
            var formId = 'trademarkFormEdit';

            // Use event delegation for modal elements (works even if modal loads dynamically)
            $(document).on('change', '#createNewClient_' + modalId, function() {
                if ($(this).is(':checked')) {
                    $('#newClientFields_' + modalId).show();
                    $('#existingClientFields_' + modalId).hide();
                    $('#new_client_name_' + modalId).prop('required', true);
                    $('#existing_client_id_' + modalId).prop('required', false);
                } else {
                    $('#newClientFields_' + modalId).hide();
                    $('#existingClientFields_' + modalId).show();
                    $('#new_client_name_' + modalId).prop('required', false);
                    $('#existing_client_id_' + modalId).prop('required', true);
                }
            });

            // Handle opponent trademark checkbox
            $(document).on('change', '#hasOpponentTrademark_' + modalId, function() {
                if ($(this).is(':checked')) {
                    $('#opponentTrademarkFields_' + modalId).show();
                } else {
                    $('#opponentTrademarkFields_' + modalId).hide();
                    $('#opponent_trademark_id_' + modalId).val('');
                    $('#new_opponent_name_' + modalId).val('');
                    $('#new_opponent_reference_' + modalId).val('');
                }
            });

            // Handle opponent trademark option (existing vs new) - use event delegation
            $(document).on('change', 'input[name="opponent_trademark_option"]', function() {
                if ($(this).val() === 'existing') {
                    $('#existingOpponentTrademarkFields_' + modalId).show();
                    $('#newOpponentTrademarkFields_' + modalId).hide();
                    $('#opponent_trademark_id_' + modalId).prop('required', false);
                    $('#new_opponent_name_' + modalId).prop('required', false);
                } else {
                    $('#existingOpponentTrademarkFields_' + modalId).hide();
                    $('#newOpponentTrademarkFields_' + modalId).show();
                    $('#opponent_trademark_id_' + modalId).prop('required', false);
                    $('#new_opponent_name_' + modalId).prop('required', true);
                }
            });

            // Initialize Select2 in modal when opened (Bootstrap event)
            $(document).on('shown.bs.modal', '#' + modalId, function() {
                initializeSelect2InModal(modalId);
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

            // Handle trademark form submission - use event delegation
            $(document).on('click', '#saveTrademarkBtn_' + modalId, function() {
                var form = $('#' + formId);
                var formData = new FormData(form[0]);

                // Validate required fields
                if (!$('#trademark_aiptref_' + modalId).val()) {
                    alert('Please enter AIPTREF');
                    return;
                }
                if (!$('#trademark_name_' + modalId).val()) {
                    alert('Please enter Trademark Name');
                    return;
                }
                if (!$('#trademark_logo_' + modalId).val()) {
                    alert('Please upload Trademark Logo');
                    return;
                }

                if ($('#createNewClient_' + modalId).is(':checked')) {
                    if (!$('#new_client_name_' + modalId).val()) {
                        alert('Please enter Client Name');
                        return;
                    }
                } else {
                    // Use helper function to properly get Select2 value
                    var existingClientId = getSelect2Value('#existing_client_id_' + modalId);
                    if (!existingClientId || existingClientId === '') {
                        alert('Please select an existing client');
                        return;
                    }
                }

                // Validate opponent trademark if checked
                if ($('#hasOpponentTrademark_' + modalId).is(':checked')) {
                    if ($('input[name="opponent_trademark_option"]:checked').val() === 'existing') {
                        // Use helper function to properly get Select2 value
                        var opponentId = getSelect2Value('#opponent_trademark_id_' + modalId);
                        if (!opponentId || opponentId === '') {
                            alert('Please select an opponent trademark');
                            return;
                        }
                    } else {
                        if (!$('#new_opponent_name_' + modalId).val()) {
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
                            var modal = $('#' + modalId);
                            if (typeof $.fn.modal !== 'undefined') {
                                modal.modal('hide');
                            } else {
                                modal.css('display', 'none');
                                modal.removeClass('show');
                                $('.modal-backdrop').remove();
                                $('body').removeClass('modal-open');
                            }
                            // Show success message
                            alert('Trademark created successfully and linked to case!');
                            // Reload page to show updated data
                            location.reload();
                        } else {
                            alert('Error: ' + (response.message || 'Failed to create trademark'));
                            $('#saveTrademarkBtn_' + modalId).prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Create Trademark & Link to Case');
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
                        $('#saveTrademarkBtn_' + modalId).prop('disabled', false).html('<i class="fas fa-save mr-1"></i>Create Trademark & Link to Case');
                    }
                });
            });

            // Debug: Log when modal handlers are set up
            console.log('Trademark modal handlers initialized for:', modalId);

            // Transaction Modal Functions - Define globally
            function showTransactionModal() {
                try {
                    console.log('showTransactionModal called');

                    // Check if modal exists
                    var modal = document.getElementById('transactionModal');
                    if (!modal) {
                        console.error('Transaction modal not found in DOM');
                        alert('Transaction modal not found. Please refresh the page.');
                        return;
                    }

                    // Reset modal state
                    var targetSelector = document.getElementById('target-selector');
                    var typeSelector = document.getElementById('request-type-selector');
                    var targetSelect = document.getElementById('request-target');
                    var typeSelect = document.getElementById('request-type');

                    if (targetSelector) targetSelector.style.display = 'block';
                    if (typeSelector) typeSelector.style.display = 'none';
                    if (targetSelect) targetSelect.value = '';
                    if (typeSelect) typeSelect.value = '';

                    // Show Bootstrap modal using jQuery
                    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.modal !== 'undefined') {
                        jQuery('#transactionModal').modal('show');
                        console.log('Modal shown via Bootstrap');
                    } else {
                        // Fallback: manual modal display
                        console.log('Bootstrap modal not available, using fallback');
                        modal.style.display = 'block';
                        modal.classList.add('show');
                        document.body.classList.add('modal-open');
                        var backdrop = document.createElement('div');
                        backdrop.className = 'modal-backdrop fade show';
                        backdrop.id = 'transaction-modal-backdrop';
                        document.body.appendChild(backdrop);
                    }
                } catch (error) {
                    console.error('Error showing transaction modal:', error);
                    alert('Error opening transaction modal. Please check the console for details.');
                }
            }

            function hideTransactionModal() {
                try {
                    console.log('hideTransactionModal called');

                    // Hide Bootstrap modal using jQuery
                    if (typeof jQuery !== 'undefined' && typeof jQuery.fn.modal !== 'undefined') {
                        jQuery('#transactionModal').modal('hide');
                    } else {
                        // Fallback: manual modal hide
                        var modal = document.getElementById('transactionModal');
                        if (modal) {
                            modal.style.display = 'none';
                            modal.classList.remove('show');
                        }
                        var backdrop = document.getElementById('transaction-modal-backdrop');
                        if (backdrop) backdrop.remove();
                        document.body.classList.remove('modal-open');
                    }

                    // Reset form state
                    var targetSelector = document.getElementById('target-selector');
                    var typeSelector = document.getElementById('request-type-selector');
                    var targetSelect = document.getElementById('request-target');
                    var typeSelect = document.getElementById('request-type');

                    if (targetSelector) targetSelector.style.display = 'block';
                    if (typeSelector) typeSelector.style.display = 'none';
                    if (targetSelect) targetSelect.value = '';
                    if (typeSelect) typeSelect.value = '';
                } catch (error) {
                    console.error('Error hiding transaction modal:', error);
                }
            }

            // Use event delegation for the Add Transaction button
            $(document).ready(function() {
                // Handle click on Add Transaction button
                $(document).on('click', '#add-transaction-btn', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    console.log('Add Transaction button clicked');
                    showTransactionModal();
                    return false;
                });

                console.log('Transaction modal handlers initialized');
            });

            function showRequestTypeSelector() {
                const target = document.getElementById('request-target').value;
                if (!target) {
                    alert("Please select a target.");
                    return;
                }
                document.getElementById('target-selector').style.display = 'none';
                document.getElementById('request-type-selector').style.display = 'block';
            }

            function goBackToTargetSelector() {
                document.getElementById('request-type-selector').style.display = 'none';
                document.getElementById('target-selector').style.display = 'block';
            }

            function submitType(caseId) {
                const target = document.getElementById('request-target').value;
                const type = document.getElementById('request-type').value;

                if (!target || !type) {
                    alert("Please make sure both target and type are selected.");
                    return;
                }

                // Construct the URL - build it manually since we have the case ID
                const baseUrl = '/acc-transactions/create/' + caseId;
                const finalUrl = baseUrl +
                    `?target=${encodeURIComponent(target)}&type=${encodeURIComponent(type)}&from_litigation=true`;

                console.log('Redirecting to transaction creation:', finalUrl);
                window.location.href = finalUrl;
            }

            // Reset modal when closed and handle close events
            $(document).ready(function() {
                // Handle Bootstrap modal close events
                $('#transactionModal').on('hidden.bs.modal', function() {
                    var targetSelector = document.getElementById('target-selector');
                    var typeSelector = document.getElementById('request-type-selector');
                    var targetSelect = document.getElementById('request-target');
                    var typeSelect = document.getElementById('request-type');

                    if (targetSelector) targetSelector.style.display = 'block';
                    if (typeSelector) typeSelector.style.display = 'none';
                    if (targetSelect) targetSelect.value = '';
                    if (typeSelect) typeSelect.value = '';
                });

                // Handle close button clicks
                $(document).on('click', '#transactionModal .close, #transactionModal [data-dismiss="modal"]', function(e) {
                    e.preventDefault();
                    hideTransactionModal();
                });

                // Also handle backdrop clicks
                $(document).on('click', '#transaction-modal-backdrop', function() {
                    hideTransactionModal();
                });

                // Test if modal exists on page load
                if ($('#transactionModal').length) {
                    console.log('Transaction modal found in DOM');
                } else {
                    console.error('Transaction modal NOT found in DOM');
                }
            });

            // Form Submission
            function onSubmit() {
                if (!$('#caseForm')[0].checkValidity()) {
                    return false;
                }

                const submitBtn = $('.btn_submit');
                submitBtn.prop('disabled', true);
                submitBtn.html('<i class="fas fa-spinner fa-spin mr-2"></i>Saving Changes...');

                setTimeout(function() {
                    submitBtn.prop('disabled', false);
                    submitBtn.html('<i class="fas fa-save mr-2"></i>Save All Changes');
                }, 10000);

                return true;
            }

            // Procedure Date Toggle
            function toggleProcedureDate(selectElement) {
                const container = document.getElementById("procedure_date_container");
                const dateInput = document.getElementById("procedure_date");

                if (selectElement.value.trim() !== "") {
                    container.style.display = "block";
                    dateInput.focus();
                } else {
                    container.style.display = "none";
                    dateInput.value = "{{ date('Y-m-d') }}";
                }
            }

            // Load Audit Logs
            $(document).ready(function() {
                $('button[type="submit"]').prop('disabled', false);

                const selectedProcedure = document.getElementById('next_procedure').value;
                if (selectedProcedure && selectedProcedure.trim() !== "") {
                    document.getElementById('procedure_date_container').style.display = 'block';
                }

                loadAuditLogs();
            });

            function toggleCaseActivityLog() {
                const body = document.getElementById('case-activity-log-body');
                const btn = document.getElementById('toggle-activity-log-btn');
                const icon = document.getElementById('toggle-activity-log-icon');
                const text = document.getElementById('toggle-activity-log-text');
                const isHidden = body.style.display === 'none';
                body.style.display = isHidden ? '' : 'none';
                icon.className = isHidden ? 'fas fa-chevron-up mr-1' : 'fas fa-chevron-down mr-1';
                text.textContent = isHidden ? 'Hide' : 'Show';
                btn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
            }

            function loadAuditLogs() {
                const container = document.getElementById('audit-logs-container');

                container.innerHTML = `
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p class="mt-2">Loading activity log...</p>
                </div>
            `;

                fetch(`{{ route('litigation.cases.audit-logs', $case->id) }}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            displayAuditLogs(data.logs);
                            updateLastUpdated();
                        } else {
                            container.innerHTML = '<div class="alert alert-warning">Failed to load activity log.</div>';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        container.innerHTML = '<div class="alert alert-danger">Error loading activity log.</div>';
                    });
            }

            function displayAuditLogs(logs) {
                const container = document.getElementById('audit-logs-container');

                if (logs.length === 0) {
                    container.innerHTML = '<div class="alert alert-info">No activity recorded yet.</div>';
                    return;
                }

                let html = '<div class="timeline">';

                logs.forEach((log, index) => {
                    const isLast = index === logs.length - 1;
                    html += `
                    <div class="timeline-item ${isLast ? 'timeline-item-last' : ''}">
                        <div class="timeline-marker ${log.badge_class}">
                            <i class="fas fa-${getActionIcon(log.action)}"></i>
                        </div>
                        <div class="timeline-content">
                            <div class="timeline-header">
                                <h6 class="mb-1">
                                    <span class="badge ${log.badge_class} mr-2">${log.action.replace('_', ' ').toUpperCase()}</span>
                                    ${log.description}
                                </h6>
                                <small class="text-muted">
                                    <i class="fas fa-user mr-1"></i>${log.user_name}
                                    <i class="fas fa-clock ml-2 mr-1"></i>${log.formatted_date}
                                </small>
                            </div>
                            ${log.changes ? `
                                <div class="timeline-body mt-2">
                                    <div class="changes-detail">
                                        <strong>Changes:</strong>
                                        <div class="mt-1">${formatChanges(log.changes)}</div>
                                    </div>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                `;
                });

                html += '</div>';
                container.innerHTML = html;
            }

            function formatChanges(changes) {
                if (typeof changes === 'string') {
                    try {
                        changes = JSON.parse(changes);
                    } catch (e) {
                        return changes;
                    }
                }

                if (typeof changes !== 'object' || changes === null) {
                    return changes;
                }

                let html = '<ul class="list-unstyled mb-0">';

                for (const [key, value] of Object.entries(changes)) {
                    if (typeof value === 'object' && value !== null) {
                        if (value.old !== undefined || value.new !== undefined) {
                            html += `<li class="mb-1">
                            <strong>${key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}:</strong><br>
                            <span class="text-muted">From:</span> <code>${value.old || 'N/A'}</code><br>
                            <span class="text-muted">To:</span> <code>${value.new || 'N/A'}</code>
                        </li>`;
                        } else {
                            html += `<li class="mb-1">
                            <strong>${key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}:</strong> 
                            <code>${JSON.stringify(value)}</code>
                        </li>`;
                        }
                    } else {
                        html += `<li class="mb-1">
                        <strong>${key.replace(/_/g, ' ').replace(/\b\w/g, l => l.toUpperCase())}:</strong> 
                        <code>${value || 'N/A'}</code>
                    </li>`;
                    }
                }

                html += '</ul>';
                return html;
            }

            function getActionIcon(action) {
                const icons = {
                    'created': 'plus-circle',
                    'updated': 'edit',
                    'deleted': 'trash',
                    'status_changed': 'flag',
                    'assigned': 'user-check',
                    'procedure_changed': 'calendar-alt',
                    'procedure_completed': 'check-circle',
                    'file_uploaded': 'upload',
                    'note_added': 'sticky-note'
                };
                return icons[action] || 'circle';
            }

            function updateLastUpdated() {
                const now = new Date();
                const formatted = now.toLocaleDateString('en-US', {
                    month: 'short',
                    day: 'numeric',
                    year: 'numeric',
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true
                });
                document.getElementById('last-updated').textContent = formatted;
            }
        </script>

        <!-- Tutorial Overlay -->
        @include('litigation::tutorial.overlay')

        <script>
            function startPageTutorial() {
                const steps = [{
                        selector: '.quick-actions',
                        title: 'Quick Actions',
                        description: 'Access all case-related features like notes, documents, hearings, and transactions from these convenient action cards.'
                    },
                    {
                        selector: '.form-card:nth-of-type(3)',
                        title: 'Case Information',
                        description: 'Edit basic case details including reference number, title, description, and department.'
                    },
                    {
                        selector: '.form-card:nth-of-type(4)',
                        title: 'Parties & Assignment',
                        description: 'Manage case parties including assigned attorney, client, associate, and country.'
                    },
                    {
                        selector: '.form-card:nth-of-type(5)',
                        title: 'Status & Timeline',
                        description: 'Update case status, set next procedures, and manage important dates.'
                    },
                    {
                        selector: '#audit-logs-container',
                        title: 'Activity Timeline',
                        description: 'View a comprehensive log of all changes and activities related to this case.'
                    },
                    {
                        selector: '.btn-save-main',
                        title: 'Save Changes',
                        description: 'Click this button to save all your modifications to the case.'
                    }
                ];

                startTutorial(steps);
            }

            // Function to manually show modal (fallback) - defined globally
            function showModalManually(modal) {
                if (!modal || modal.length === 0) {
                    console.error('Modal element not found');
                    alert('Modal not found. Please refresh the page.');
                    return;
                }

                modal.css({
                    'display': 'block',
                    'padding-right': '17px'
                }).addClass('show');

                // Remove existing backdrop if any
                $('.modal-backdrop').remove();

                // Add backdrop
                $('body').append('<div class="modal-backdrop fade show"></div>');
                $('body').addClass('modal-open');

                console.log('Modal shown manually');

                // Initialize Select2 after modal is shown
                setTimeout(function() {
                    if (typeof initializeSelect2InSyncModal === 'function') {
                        initializeSelect2InSyncModal();
                    }
                }, 100);
            }

            // Sync Opponent Trademark to Case
            $(document).ready(function() {
                // Handle opening the sync modal (with fallback)
                $(document).on('click', '#openSyncOpponentModalBtn, #openSyncOpponentModalBtn2', function(e) {
                    e.preventDefault();
                    e.stopPropagation();

                    var modal = $('#syncOpponentTrademarkModal');
                    console.log('Opening sync modal, modal found:', modal.length);

                    if (modal.length === 0) {
                        alert('Modal not found. Please refresh the page.');
                        return;
                    }

                    // Try Bootstrap modal first
                    if (typeof $.fn.modal !== 'undefined' && $.fn.modal) {
                        try {
                            modal.modal('show');
                            console.log('Modal opened via Bootstrap');
                        } catch (err) {
                            console.error('Bootstrap modal error:', err);
                            // Fallback: manually show modal
                            showModalManually(modal);
                        }
                    } else {
                        console.log('Bootstrap modal not available, using manual method');
                        // Fallback: manually show modal
                        showModalManually(modal);
                    }
                });

                // Handle modal close
                $(document).on('click', '#syncOpponentTrademarkModal .close, #syncOpponentTrademarkModal [data-dismiss="modal"]', function() {
                    var modal = $('#syncOpponentTrademarkModal');
                    if (typeof $.fn.modal !== 'undefined' && $.fn.modal) {
                        modal.modal('hide');
                    } else {
                        modal.removeClass('show').css('display', 'none');
                        $('.modal-backdrop').remove();
                        $('body').removeClass('modal-open');
                    }
                });

                // Handle sync button click
                $('#syncOpponentTrademarkBtn').on('click', function() {
                    var opponentTrademarkId = $('#opponent_trademark_select').val();
                    var caseId = $('input[name="case_id"]').val();
                    var relatedTrademarkId = $('#related_trademark_select').val();

                    if (!opponentTrademarkId) {
                        alert('Please select an opponent trademark');
                        return;
                    }

                    var btn = $(this);
                    var originalText = btn.html();
                    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-1"></i>Syncing...');

                    var formData = {
                        _token: '{{ csrf_token() }}',
                        related_trademark_id: relatedTrademarkId || null
                    };

                    $.ajax({
                        url: '/litigation/cases/sync-opponent-trademark/' + caseId + '/' + opponentTrademarkId,
                        method: 'POST',
                        data: formData,
                        success: function(response) {
                            if (response.success) {
                                alert(response.message);
                                location.reload(); // Reload to show the synced opponent trademark
                            } else {
                                alert('Error: ' + response.message);
                                btn.prop('disabled', false).html(originalText);
                            }
                        },
                        error: function(xhr) {
                            var errorMsg = 'Failed to sync opponent trademark';
                            if (xhr.responseJSON && xhr.responseJSON.message) {
                                errorMsg = xhr.responseJSON.message;
                            }
                            alert('Error: ' + errorMsg);
                            btn.prop('disabled', false).html(originalText);
                        }
                    });
                });

                // Initialize Select2 for modal selects when modal is shown
                $('#syncOpponentTrademarkModal').on('shown.bs.modal', function() {
                    initializeSelect2InSyncModal();
                });

                // Also try to initialize on show event (before animation completes)
                $('#syncOpponentTrademarkModal').on('show.bs.modal', function() {
                    setTimeout(function() {
                        initializeSelect2InSyncModal();
                    }, 100);
                });

            });

            // Function to initialize Select2 in sync modal (defined globally to be accessible)
            function initializeSelect2InSyncModal() {
                var modal = $('#syncOpponentTrademarkModal');

                // Destroy existing Select2 instances if any
                try {
                    $('#opponent_trademark_select, #related_trademark_select').select2('destroy');
                } catch (e) {
                    // Ignore if Select2 not initialized
                }

                // Initialize Select2 with retry logic
                setTimeout(function() {
                    try {
                        if (typeof $.fn.select2 !== 'undefined') {
                            $('#opponent_trademark_select, #related_trademark_select').select2({
                                dropdownParent: modal,
                                theme: 'bootstrap4',
                                width: '100%',
                                placeholder: 'Select an option',
                                allowClear: true
                            });
                            console.log('Select2 initialized in sync modal');
                        } else {
                            console.warn('Select2 library not loaded, retrying...');
                            // Retry after a longer delay
                            setTimeout(function() {
                                if (typeof $.fn.select2 !== 'undefined') {
                                    $('#opponent_trademark_select, #related_trademark_select').select2({
                                        dropdownParent: modal,
                                        theme: 'bootstrap4',
                                        width: '100%'
                                    });
                                }
                            }, 500);
                        }
                    } catch (e) {
                        console.error('Select2 initialization error:', e);
                        // Retry once more
                        setTimeout(function() {
                            if (typeof $.fn.select2 !== 'undefined') {
                                $('#opponent_trademark_select, #related_trademark_select').select2({
                                    dropdownParent: modal,
                                    theme: 'bootstrap4',
                                    width: '100%'
                                });
                            }
                        }, 200);
                    }
                }, 50);
            }
        </script>
</body>

</html>