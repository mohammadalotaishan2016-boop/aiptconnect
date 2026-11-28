@extends('secretary::layouts.master')

@section('title', 'Ticket #' . $ticket->ticket_number)
@section('page-title', 'Ticket Details')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('secretary.tickets.index') }}">Tickets</a></li>
<li class="breadcrumb-item active">#{{ $ticket->ticket_number }}</li>
@endsection

@push('styles')
<style>
    .ticket-show-hero {
        background: linear-gradient(135deg, #1e3a5f 0%, #3d5a80 45%, #5c7aea 100%);
        color: #fff;
        padding: 1.35rem 1.5rem;
        border-radius: 15px 15px 0 0;
    }
    .ticket-show-hero .ticket-show-number {
        font-size: 0.75rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        opacity: 0.85;
        font-weight: 600;
    }
    .ticket-show-hero .ticket-show-title {
        font-size: 1.35rem;
        font-weight: 700;
        line-height: 1.35;
        color: #fff;
        margin: 0.35rem 0 0.75rem;
    }
    .ticket-show-chips .badge {
        font-size: 0.75rem;
        padding: 0.35em 0.65em;
        font-weight: 600;
    }
    .ticket-show-meta-line {
        font-size: 0.8rem;
        opacity: 0.88;
    }
    .ticket-show-meta-line i { width: 1rem; text-align: center; }
    .ticket-export-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.5rem;
    }
    .ticket-export-toolbar .btn-ticket-edit {
        background: rgba(255,255,255,0.95);
        color: #1e3a5f;
        border: none;
        font-weight: 600;
        border-radius: 10px;
        padding: 0.45rem 1rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.12);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .ticket-export-toolbar .btn-ticket-edit:hover {
        background: #fff;
        color: #152a45;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(0,0,0,0.18);
    }
    .ticket-export-toolbar .btn-pdf-download {
        background: linear-gradient(180deg, #ff6b6b 0%, #ee5253 100%);
        color: #fff;
        border: none;
        font-weight: 600;
        border-radius: 10px;
        padding: 0.45rem 1rem;
        box-shadow: 0 2px 10px rgba(238, 82, 83, 0.45);
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }
    .ticket-export-toolbar .btn-pdf-download:hover {
        color: #fff;
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(238, 82, 83, 0.55);
    }
    .ticket-export-toolbar .btn-print-page {
        background: rgba(255,255,255,0.12);
        color: #fff;
        border: 1px solid rgba(255,255,255,0.45);
        font-weight: 600;
        border-radius: 10px;
        padding: 0.45rem 1rem;
        transition: background 0.15s ease, border-color 0.15s ease;
    }
    .ticket-export-toolbar .btn-print-page:hover {
        background: rgba(255,255,255,0.22);
        color: #fff;
        border-color: rgba(255,255,255,0.65);
    }
    .ticket-field-card {
        display: flex;
        align-items: flex-start;
        gap: 0.75rem;
        padding: 0.85rem 1rem;
        background: #f8fafc;
        border-radius: 12px;
        border: 1px solid #e9ecef;
        height: 100%;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .ticket-field-card:hover {
        border-color: #ced4da;
        box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    }
    .ticket-field-icon {
        width: 2.25rem;
        height: 2.25rem;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fff;
        color: #5c7aea;
        font-size: 1rem;
        flex-shrink: 0;
        box-shadow: 0 1px 3px rgba(0,0,0,0.08);
    }
    .ticket-field-label {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #6c757d;
        font-weight: 600;
        margin-bottom: 0.2rem;
    }
    .ticket-field-value {
        font-size: 0.95rem;
        color: #212529;
        font-weight: 500;
    }
    .ticket-desc-panel {
        border-radius: 12px;
        border: 1px solid #e9ecef;
        background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
        padding: 1.15rem 1.25rem;
        line-height: 1.55;
    }
    .ticket-section-title {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #6c757d;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    .ticket-resolution-panel {
        border-radius: 12px;
        border: 1px solid #c3e6cb;
        background: linear-gradient(135deg, #e8f5e9 0%, #f1f8f2 100%);
        color: #1b5e20;
        padding: 1.15rem 1.25rem;
        line-height: 1.55;
    }
    .ticket-atty-panel {
        border-radius: 12px;
        border: 1px solid #e9ecef;
        background: #fff;
    }
    .ticket-atty-panel textarea.form-control {
        border: none;
        border-radius: 12px;
        background: #f8fafc;
        resize: vertical;
    }
    .ticket-desc-panel,
    .ticket-resolution-panel,
    .ticket-atty-panel,
    .comment-bubble,
    .ticket-show-title,
    .ticket-field-value {
        overflow-wrap: anywhere;
        max-width: 100%;
    }
    .ticket-quick-actions .btn {
        display: block;
        width: 100%;
        margin-bottom: 0.5rem;
    }
    @media (max-width: 991.98px) {
        .ticket-show-hero {
            padding: 1rem;
        }
        .ticket-export-toolbar {
            width: 100%;
        }
        .ticket-export-toolbar > .btn,
        .ticket-export-toolbar > a,
        .ticket-export-toolbar > button {
            flex: 1 1 calc(50% - 0.5rem);
            text-align: center;
        }
        .secretary-prep-display .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
    }
    @media (max-width: 480px) {
        .ticket-show-title {
            font-size: 1.15rem;
        }
        .ticket-export-toolbar > .btn,
        .ticket-export-toolbar > a,
        .ticket-export-toolbar > button {
            flex: 1 1 100%;
            min-height: 44px;
        }
        .ticket-atty-panel iframe {
            height: 70vh;
        }
        .secretary-prep-display .secretary-prep-table {
            font-size: 0.8rem;
        }
        .secretary-prep-display .secretary-prep-table td {
            word-break: break-word;
        }
    }
</style>
@endpush

@section('content')
<div class="row">
    <div class="col-md-8">
        <!-- Ticket Details -->
        <div class="card secretary-card border-0 overflow-hidden">
            <div class="ticket-show-hero">
                <div class="d-flex flex-column flex-lg-row justify-content-lg-between align-items-lg-start">
                    <div class="flex-grow-1 pr-lg-3">
                        <div class="ticket-show-number">{{ __('Atty Mohamed Decisions ticket') }}</div>
                        <h3 class="ticket-show-title">#{{ $ticket->ticket_number }} — {{ $ticket->title }}</h3>
                        <div class="ticket-show-chips mb-2">
                            <span class="badge badge-{{ $ticket->priority_color }}">{{ $ticket->priority ? ucfirst($ticket->priority) : '—' }}</span>
                            <span class="badge badge-{{ $ticket->status_color }}">{{ ucfirst(str_replace('_', ' ', $ticket->status)) }}</span>
                            @if($ticket->is_private)
                                <span class="badge badge-dark"><i class="fas fa-lock mr-1"></i>{{ __('Private') }}</span>
                            @endif
                        </div>
                        <div class="ticket-show-meta-line">
                            <i class="fas fa-folder-open mr-1"></i>{{ $ticket->category?->category_name ?? '—' }}
                            <span class="mx-2">·</span>
                            <i class="far fa-clock mr-1"></i>{{ $ticket->created_at->format('M d, Y \a\t g:i A') }}
                        </div>
                    </div>
                    <div class="ticket-export-toolbar mt-3 mt-lg-0 flex-shrink-0">
                        @include('taskops::components.create-work-item-button', [
                            'subjectType' => 'secretary_ticket',
                            'subjectId' => $ticket->id,
                            'class' => 'btn btn-sm btn-light font-weight-bold',
                            'label' => 'TaskOps',
                        ])
                        <a href="{{ route('secretary.tickets.edit', $ticket->id) }}" class="btn btn-sm btn-ticket-edit">
                            <i class="fas fa-edit mr-1"></i>{{ __('Edit') }}
                        </a>
                        <a href="{{ route('secretary.tickets.pdf', $ticket->id) }}" class="btn btn-sm btn-pdf-download" title="{{ __('Download Atty Mohamed Decisions data preparation as PDF') }}">
                            <i class="fas fa-file-pdf mr-1"></i>{{ __('Preparation PDF') }}
                        </a>

                     <a href="{{ route('secretary.tickets.jpg', $ticket->id) }}" 
   class="btn btn-sm btn-success" 
   title="Download as JPG">
    <i class="fas fa-file-image mr-1"></i> {{ __('Preparation JPG') }}
</a>
                        <button type="button" class="btn btn-sm btn-print-page" onclick="printTicket()" title="{{ __('Print this page') }}">
                            <i class="fas fa-print mr-1"></i>{{ __('Print') }}
                        </button>
                    </div>
                </div>
            </div>
            
            <div class="card-body pt-4">
                <div class="ticket-section-title">{{ __('Overview') }}</div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <div class="ticket-field-card">
                            <div class="ticket-field-icon"><i class="fas fa-user"></i></div>
                            <div>
                                <div class="ticket-field-label">{{ __('Creator') }}</div>
                                <div class="ticket-field-value">{{ $ticket->creator->name ?? 'N/A' }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="ticket-field-card">
                            <div class="ticket-field-icon"><i class="fas fa-user-check"></i></div>
                            <div>
                                <div class="ticket-field-label">{{ __('Assigned to') }}</div>
                                <div class="ticket-field-value">{{ $ticket->assignee->name ?? __('Unassigned') }}</div>
                            </div>
                        </div>
                    </div>
                    @if($ticket->department)
                    <div class="col-md-6 mb-3">
                        <div class="ticket-field-card">
                            <div class="ticket-field-icon"><i class="fas fa-building"></i></div>
                            <div>
                                <div class="ticket-field-label">{{ __('Department') }}</div>
                                <div class="ticket-field-value">{{ $ticket->department->name }}</div>
                            </div>
                        </div>
                    </div>
                    @endif
                    @if($ticket->due_date)
                    <div class="col-md-6 mb-3">
                        <div class="ticket-field-card">
                            <div class="ticket-field-icon"><i class="fas fa-calendar-alt"></i></div>
                            <div>
                                <div class="ticket-field-label">{{ __('Due date') }}</div>
                                <div class="ticket-field-value {{ $ticket->is_overdue ? 'text-danger' : '' }}">
                                    {{ $ticket->due_date->format('M d, Y \a\t g:i A') }}
                                    @if($ticket->is_overdue)
                                        <span class="badge badge-danger ml-1">{{ __('Overdue') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6 mb-3">
                        <div class="ticket-field-card">
                            <div class="ticket-field-icon"><i class="fas fa-hourglass-half"></i></div>
                            <div>
                                <div class="ticket-field-label">{{ __('Days open') }}</div>
                                <div class="ticket-field-value">{{ $ticket->days_open }} {{ __('days') }}</div>
                            </div>
                        </div>
                    </div>
                    @endif
                </div>

                @if($ticket->attachments && count($ticket->attachments) > 0)
                <div class="mb-4">
                    <div class="ticket-section-title">{{ __('Attachments') }}</div>
                    @foreach($ticket->attachments as $index => $attachment)
                        @include('secretary::tickets.partials.attachment-display', [
                            'attachment' => $attachment,
                            'downloadUrl' => route('secretary.tickets.attachments.download', [$ticket->id, $index]),
                        ])
                    @endforeach
                </div>
                @endif

                @include('secretary::tickets.partials.secretary-data-preparation-display', ['ticket' => $ticket])
                
                @if($ticket->resolution_notes)
                <div class="mb-3">
                    <div class="ticket-section-title">{{ __('Resolution notes') }}</div>
                    <div class="ticket-resolution-panel">
                        {!! nl2br(e($ticket->resolution_notes)) !!}
                    </div>
                </div>
                @endif

                <div class="mb-3" id="atty-instructions">
                    <div class="ticket-section-title">{{ __("Atty's instructions") }}</div>
                    <div class="ticket-atty-panel">
                        <textarea class="form-control" rows="4" readonly>{{ $ticket->atty_instructions }}</textarea>
                        @php
                            $attyRecordings = is_array($ticket->atty_instruction_recordings) ? $ticket->atty_instruction_recordings : [];
                        @endphp
                        <div class="border-top p-3">
                            @foreach($attyRecordings as $index => $recording)
                                <div class="border rounded p-2 mb-2 bg-light">
                                    <div class="d-flex align-items-center flex-wrap mb-1">
                                        <i class="fas fa-microphone text-primary mr-2"></i>
                                        <span class="small">{{ $recording['original_name'] ?? __('Voice instruction') }}</span>
                                        <a href="{{ route('secretary.tickets.atty-recordings.download', [$ticket->id, $index]) }}" class="btn btn-link btn-sm py-0 ml-auto">{{ __('Download') }}</a>
                                    </div>
                                    <audio controls class="w-100" preload="metadata" style="height: 36px;">
                                        <source src="{{ route('secretary.tickets.atty-recordings.download', [$ticket->id, $index]) }}" @if(!empty($recording['mime_type'])) type="{{ $recording['mime_type'] }}" @endif>
                                    </audio>
                                </div>
                            @endforeach
                            @can('secretary-ticket-edit')
                                <form method="POST" action="{{ route('secretary.tickets.atty-recordings.store', $ticket) }}" enctype="multipart/form-data" id="atty-recording-form" class="{{ $attyRecordings === [] ? '' : 'mt-2' }}">
                                    @csrf
                                    <input type="file" name="recording" id="atty-recording-file" class="d-none" accept="audio/*,video/webm,.webm,.ogg,.mp3,.m4a,.wav">
                                    <div class="d-flex flex-wrap align-items-center">
                                        <button type="button" class="btn btn-outline-primary btn-sm" id="atty-record-btn">
                                            <i class="fas fa-microphone mr-1"></i>{{ __('Record') }}
                                        </button>
                                        <span class="small text-muted ml-2" id="atty-record-status">{{ __('Record a voice instruction, then send it.') }}</span>
                                        <button type="button" class="btn btn-link btn-sm text-danger d-none" id="atty-record-discard">{{ __('Discard') }}</button>
                                        <button type="submit" class="btn btn-primary btn-sm ml-auto d-none" id="atty-record-send" disabled>
                                            <i class="fas fa-paper-plane mr-1"></i>{{ __('Send recording') }}
                                        </button>
                                    </div>
                                    <audio id="atty-record-preview" class="w-100 mt-2 d-none" controls style="height: 36px;"></audio>
                                    @error('recording')
                                        <div class="text-danger small mt-2">{{ $message }}</div>
                                    @enderror
                                </form>
                            @endcan
                        </div>
                    </div>
                </div>
                
                <!-- Related Items -->
                @if($ticket->relatedTrademark || $ticket->relatedLitigation || $ticket->relatedPatent)
                <div class="mb-3">
                    <strong>Related Items:</strong>
                    <div class="mt-2">
                        @if($ticket->relatedTrademark)
                            <a href="{{ route('trademarkstkts.show', $ticket->relatedTrademark->id) }}" 
                               class="btn btn-outline-primary btn-sm mr-2">
                                <i class="fas fa-trademark"></i> Trademark: {{ $ticket->relatedTrademark->trademark_name }}
                            </a>
                        @endif
                        
                        @if($ticket->relatedLitigation)
                            <a href="{{ route('litigation.cases.show', $ticket->relatedLitigation->id) }}" 
                               class="btn btn-outline-warning btn-sm mr-2">
                                <i class="fas fa-gavel"></i> Litigation: {{ $ticket->relatedLitigation->title }}
                            </a>
                        @endif
                        
                        @if($ticket->relatedPatent)
                            <a href="{{ route('patent.applications.show', $ticket->relatedPatent->id) }}" 
                               class="btn btn-outline-info btn-sm mr-2">
                                <i class="fas fa-lightbulb"></i> Patent: {{ $ticket->relatedPatent->application_title }}
                            </a>
                        @endif
                    </div>
                </div>
                @endif
                
            </div>
        </div>
        
        <!-- Comments Section -->
        <div class="card secretary-card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-comments mr-2"></i>
                    Comments & Updates
                </h5>
            </div>
            <div class="card-body">
                @if($ticket->comments->count() > 0)
                   @foreach($ticket->comments as $comment)
    <div class="comment-bubble {{ $comment->is_internal ? 'internal' : '' }}" id="comment-{{ $comment->id }}">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <strong>{{ $comment->author->name }}</strong>
            <div class="d-flex align-items-center gap-2">
                <small class="text-muted">{{ $comment->created_at->format('M d, Y \a\t g:i A') }}</small>
                @if($comment->created_by == auth()->id())
                    <button class="btn btn-sm btn-link text-primary p-0 ml-2 edit-comment-btn" 
                            data-id="{{ $comment->id }}"
                            data-text="{{ e($comment->comment) }}">
                        <i class="fas fa-edit"></i>
                    </button>
                    <form method="POST" action="{{ route('secretary.comments.destroy',  $comment->id) }}" 
                          class="d-inline delete-comment-form">
                        @csrf
                        @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-link text-danger p-0 ml-1" data-id="{{ $comment->id }}">
    <i class="fas fa-trash"></i>
</button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Comment text (view mode) --}}
        <div class="comment-text-{{ $comment->id }}">
            <p class="mb-2">{!! nl2br(e($comment->comment)) !!}</p>
        </div>

        {{-- Edit form (hidden by default) --}}
        <div class="comment-edit-form-{{ $comment->id }} d-none">
            <form method="POST" action="{{ route('secretary.comments.update',  $comment->id) }}">
                @csrf
                @method('PUT')
                <textarea name="comment" rows="3" class="form-control mb-2">{{ $comment->comment }}</textarea>
                <div class="d-flex gap-2">
                   <button type="button" class="btn btn-primary btn-sm save-edit-btn" data-id="{{ $comment->id }}">
    <i class="fas fa-save mr-1"></i> Save
</button>
                    <button type="button" class="btn btn-secondary btn-sm cancel-edit-btn" data-id="{{ $comment->id }}">
                        Cancel
                    </button>
                </div>
            </form>
        </div>

        @if($comment->attachments && count($comment->attachments) > 0)
            <div class="mt-2">
                @foreach($comment->attachments as $index => $attachment)
                    @include('secretary::tickets.partials.attachment-display', [
                        'attachment' => $attachment,
                        'downloadUrl' => route('secretary.tickets.comments.attachments.download', [$ticket->id, $comment->id, $index]),
                    ])
                @endforeach
            </div>
        @endif

        @if($comment->is_internal)
            <small class="text-warning">
                <i class="fas fa-lock mr-1"></i> Internal Note
            </small>
        @endif
    </div>
@endforeach
                @else
                    <p class="text-muted text-center">No comments yet.</p>
                @endif
                
                <!-- Add Comment Form (multiple comments per submit) -->
                <div class="mt-4">
                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <ul class="mb-0 pl-3">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        </div>
                    @endif
                    <form id="comment-form" method="POST" action="{{ route('secretary.tickets.comments.store', $ticket->id) }}">
                        @csrf
                        <p class="text-muted small mb-2">
                            {{ __('Add one or more updates below. Each box is saved as a separate comment.') }}
                        </p>
                        <div id="comment-rows">
                            <div class="comment-row mb-3" data-row-index="0">
                                <label class="d-block" for="comments-0">{{ __('Comment') }} 1</label>
                                <textarea name="comments[]" id="comments-0" rows="3" class="form-control"
                                      placeholder="{{ __('Add your comment here...') }}"></textarea>
                            </div>
                        </div>
                        <button type="button" class="btn btn-outline-secondary btn-sm mb-3" id="add-comment-row">
                            <i class="fas fa-plus mr-1"></i>{{ __('Add another comment') }}
                        </button>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check">
                                    {{-- hidden ensures 0/1 is always posted; unchecked checkboxes omit the field and break boolean validation --}}
                                    <input type="hidden" name="is_internal" value="0">
                                    <input type="checkbox" name="is_internal" id="is_internal" class="form-check-input" value="1">
                                    <label for="is_internal" class="form-check-label">{{ __('Internal Note (not visible to client)') }}</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check">
                                    <input type="hidden" name="is_visible_to_client" value="0">
                                    <input type="checkbox" name="is_visible_to_client" id="is_visible_to_client"
                                           class="form-check-input" value="1" checked>
                                    <label for="is_visible_to_client" class="form-check-label">{{ __('Visible to Client') }}</label>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-3">
                            <button type="submit" class="btn btn-primary btn-secretary">
                                <i class="fas fa-comment mr-1"></i>
                                {{ __('Submit comments') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Sidebar -->
    <div class="col-md-4">
        <!-- Quick Actions -->
        <div class="card secretary-card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-bolt mr-2"></i>
                    Quick Actions
                </h5>
            </div>
            <div class="card-body">
                <div class="d-grid gap-2 ticket-quick-actions">
                    @if($ticket->status !== 'resolved' && $ticket->status !== 'closed')
                        <button class="btn btn-success btn-secretary" onclick="updateStatus('resolved')">
                            <i class="fas fa-check mr-1"></i>
                            Mark as Resolved
                        </button>
                    @endif
                    
                    @if($ticket->status !== 'closed')
                        <button class="btn btn-secondary btn-secretary" onclick="updateStatus('closed')">
                            <i class="fas fa-times mr-1"></i>
                            Close Ticket
                        </button>
                    @endif
                    
                    <button class="btn btn-warning btn-secretary" onclick="assignTicket()">
                        <i class="fas fa-user-plus mr-1"></i>
                        Assign Ticket
                    </button>
                    
                    <button class="btn btn-info btn-secretary" onclick="changePriority()">
                        <i class="fas fa-flag mr-1"></i>
                        Change Priority
                    </button>
                </div>
            </div>
        </div>
        
        <!-- Ticket Statistics -->
        <div class="card secretary-card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-bar mr-2"></i>
                    Statistics
                </h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-primary">{{ $ticket->days_open }}</h4>
                        <small class="text-muted">Days Open</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-info">{{ $ticket->comments->count() }}</h4>
                        <small class="text-muted">Comments</small>
                    </div>
                </div>
                
                @if($ticket->estimated_hours || $ticket->actual_hours)
                <hr>
                <div class="row text-center">
                    <div class="col-6">
                        <h4 class="text-warning">{{ $ticket->estimated_hours ?? 'N/A' }}</h4>
                        <small class="text-muted">Est. Hours</small>
                    </div>
                    <div class="col-6">
                        <h4 class="text-success">{{ $ticket->actual_hours ?? 'N/A' }}</h4>
                        <small class="text-muted">Actual Hours</small>
                    </div>
                </div>
                @endif
            </div>
        </div>
        
        <!-- Activity Timeline -->
        <div class="card secretary-card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-history mr-2"></i>
                    Activity Timeline
                </h5>
            </div>
            <div class="card-body">
                @if($ticket->activities->count() > 0)
                    <div class="timeline">
                        @foreach($ticket->activities->take(10) as $activity)
                            <div class="timeline-item">
                                <div class="timeline-content">
                                    <h6 class="mb-1">
                                        <strong>{{ $activity->performer->name }}</strong>
                                        {{ $activity->description }}
                                    </h6>
                                    <small class="text-muted">
                                        {{ $activity->created_at->diffForHumans() }}
                                    </small>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-muted text-center">No activity recorded</p>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Assign Ticket Modal -->
<div class="modal fade" id="assignModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign Ticket</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="assign-form">
                    @csrf
                    <div class="form-group">
                        <label for="assign_user">Assign to User</label>
                        <select name="assigned_to" id="assign_user" class="form-control select2" required>
                            <option value="">Select User</option>
                            @foreach(\App\Models\User::all() as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" onclick="submitAssign()">Assign</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function showAlert(type, message) {
    const alertClass = type === 'success' ? 'alert-success' : 'alert-danger';
    const icon = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
    const alert = `
        <div class="alert ${alertClass} alert-dismissible fade show" role="alert">
            <i class="fas ${icon} mr-2"></i>
            ${message}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    `;
    $('.content .container-fluid').first().prepend(alert);
    setTimeout(function() {
        $('.content .container-fluid .alert').first().fadeOut();
    }, 8000);
}

function ajaxErrorMessage(xhr) {
    if (xhr.responseJSON) {
        if (xhr.responseJSON.message) {
            return xhr.responseJSON.message;
        }
        if (xhr.responseJSON.errors) {
            const errs = xhr.responseJSON.errors;
            return Object.keys(errs).map(function (k) { return errs[k].join(' '); }).join(' ');
        }
    }
    if (xhr.status === 403) {
        return 'You do not have permission to perform this action.';
    }
    if (xhr.status === 419) {
        return 'Session expired. Please refresh the page and try again.';
    }
    return 'Error adding comment. Please try again.';
}

$(document).ready(function() {
    let commentRowSeq = 1;
    $('#add-comment-row').on('click', function() {
        const idx = commentRowSeq++;
        const $row = $('<div class="comment-row mb-3"></div>');
        const $header = $('<div class="d-flex justify-content-between align-items-center mb-1"></div>');
        $header.append('<label class="mb-0" for="comments-' + idx + '">{{ __('Comment') }} ' + (idx + 1) + '</label>');
        $header.append('<button type="button" class="btn btn-link btn-sm text-danger p-0 remove-comment-row">&times; {{ __('Remove') }}</button>');
        const $ta = $('<textarea name="comments[]" id="comments-' + idx + '" rows="3" class="form-control"></textarea>');
        $ta.attr('placeholder', @json(__('Add your comment here...')));
        $row.append($header).append($ta);
        $('#comment-rows').append($row);
        renumberCommentLabels();
    });

    $('#comment-rows').on('click', '.remove-comment-row', function() {
        if ($('#comment-rows .comment-row').length <= 1) {
            return;
        }
        $(this).closest('.comment-row').remove();
        renumberCommentLabels();
    });

    function renumberCommentLabels() {
        $('#comment-rows .comment-row').each(function(i) {
            $(this).find('label').first().text('{{ __('Comment') }} ' + (i + 1));
        });
    }

    $('#comment-form').on('submit', function() {
        $(this).find('button[type="submit"]').prop('disabled', true);
    });
});

function updateStatus(status) {
    if (confirm('Are you sure you want to change the status to ' + status + '?')) {
        $.ajax({
            url: "{{ route('secretary.tickets.status', $ticket->id) }}",
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                status: status
            },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    showAlert('error', response.message);
                }
            },
            error: function() {
                showAlert('error', 'Error updating status');
            }
        });
    }
}

function assignTicket() {
    $('#assignModal').modal('show');
}

function submitAssign() {
    const userId = $('#assign_user').val();
    if (!userId) {
        showAlert('error', 'Please select a user');
        return;
    }
    
    $.ajax({
        url: "{{ route('secretary.tickets.assign', $ticket->id) }}",
        method: 'POST',
        data: {
            _token: '{{ csrf_token() }}',
            assigned_to: userId
        },
        success: function(response) {
            if (response.success) {
                $('#assignModal').modal('hide');
                location.reload();
            } else {
                showAlert('error', response.message);
            }
        },
        error: function() {
            showAlert('error', 'Error assigning ticket');
        }
    });
}

function changePriority() {
    const priorities = ['low', 'medium', 'high', 'urgent'];
    const currentPriority = '{{ $ticket->priority }}';
    
    const priorityOptions = priorities.map(p => 
        `<option value="${p}" ${p === currentPriority ? 'selected' : ''}>${p.charAt(0).toUpperCase() + p.slice(1)}</option>`
    ).join('');
    
    const newPriority = prompt('Select new priority:\n' + priorityOptions, currentPriority);
    
    if (newPriority && priorities.includes(newPriority) && newPriority !== currentPriority) {
        $.ajax({
            url: "{{ route('secretary.tickets.update', $ticket->id) }}",
            method: 'PUT',
            data: {
                _token: '{{ csrf_token() }}',
                priority: newPriority,
                title: '{{ $ticket->title }}',
                description: @json($ticket->description),
                status: '{{ $ticket->status }}',
                category_id: '{{ $ticket->category_id }}'
            },
            success: function(response) {
                location.reload();
            },
            error: function() {
                showAlert('error', 'Error updating priority');
            }
        });
    }
}

function printTicket() {
    window.print();
}








// Edit button
document.querySelectorAll('.edit-comment-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        document.querySelector(`.comment-text-${id}`).classList.add('d-none');
        document.querySelector(`.comment-edit-form-${id}`).classList.remove('d-none');
    });
});

// Cancel button
document.querySelectorAll('.cancel-edit-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        document.querySelector(`.comment-text-${id}`).classList.remove('d-none');
        document.querySelector(`.comment-edit-form-${id}`).classList.add('d-none');
    });
});

// Save edit via AJAX
document.querySelectorAll('.save-edit-btn').forEach(btn => {
    btn.addEventListener('click', function () {
        const id = this.dataset.id;
        const textarea = document.querySelector(`.comment-edit-form-${id} textarea`);
        const newText = textarea.value;

        $.ajax({
            url: "{{ url('secretary/comments/update') }}/" + id,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                _method: 'PUT',
                comment: newText,
            },
            success: function (response) {
                if (response.success) {
                    // حدث النص في الـ view mode
                    const textDiv = document.querySelector(`.comment-text-${id} p`);
                    textDiv.innerHTML = newText.replace(/\n/g, '<br>');

                    // ارجع لـ view mode
                    document.querySelector(`.comment-text-${id}`).classList.remove('d-none');
                    document.querySelector(`.comment-edit-form-${id}`).classList.add('d-none');

                    showAlert('success', 'Comment updated successfully.');
                }
            },
            error: function () {
                showAlert('error', 'Error updating comment.');
            }
        });
    });
});

// Delete confirmation
// Delete confirmation
document.querySelectorAll('.delete-comment-form').forEach(form => {
    form.addEventListener('submit', function (e) {
        e.preventDefault();

        if (!confirm('Are you sure you want to delete this comment?')) {
            return;
        }

        const form = this;
        const commentId = form.querySelector('button[type="submit"]').dataset.id;

        $.ajax({
            url: form.action,
            method: 'POST',
            data: {
                _token: '{{ csrf_token() }}',
                _method: 'DELETE',
            },
            success: function (response) {
                if (response.success) {
                    document.getElementById('comment-' + commentId).remove();
                    showAlert('success', 'Comment deleted successfully.');
                }
            },
            error: function () {
                showAlert('error', 'Error deleting comment.');
            }
        });
    });
});
</script>
<script>
(function () {
    var btn = document.getElementById('atty-record-btn');
    var fileInput = document.getElementById('atty-recording-file');
    var status = document.getElementById('atty-record-status');
    var preview = document.getElementById('atty-record-preview');
    var sendBtn = document.getElementById('atty-record-send');
    var discardBtn = document.getElementById('atty-record-discard');
    var form = document.getElementById('atty-recording-form');
    if (!btn || !fileInput || !form) return;

    var mediaRecorder = null;
    var stream = null;
    var chunks = [];
    var timer = null;
    var startedAt = 0;
    var previewUrl = null;
    var labels = {
        record: @json(__('Record')),
        stop: @json(__('Stop')),
        recording: @json(__('Recording…')),
        ready: @json(__('Recording ready. Send it or discard it.')),
        denied: @json(__('Microphone access was denied or is not available.')),
        unsupported: @json(__('This browser cannot record from the microphone.')),
        sending: @json(__('Sending recording…'))
    };

    function pickMimeType() {
        if (typeof MediaRecorder === 'undefined' || !MediaRecorder.isTypeSupported) return '';
        var candidates = ['audio/webm;codecs=opus', 'audio/webm', 'audio/ogg;codecs=opus', 'audio/ogg', 'video/webm'];
        for (var i = 0; i < candidates.length; i++) {
            try { if (MediaRecorder.isTypeSupported(candidates[i])) return candidates[i]; } catch (e) {}
        }
        return '';
    }

    function clock(ms) {
        var total = Math.floor(ms / 1000);
        var m = String(Math.floor(total / 60)).padStart(2, '0');
        var s = String(total % 60).padStart(2, '0');
        return m + ':' + s;
    }

    function clearPreview() {
        if (previewUrl) {
            URL.revokeObjectURL(previewUrl);
            previewUrl = null;
        }
        preview.removeAttribute('src');
        preview.classList.add('d-none');
        fileInput.value = '';
        sendBtn.disabled = true;
        sendBtn.classList.add('d-none');
        discardBtn.classList.add('d-none');
    }

    discardBtn.addEventListener('click', function () {
        clearPreview();
        status.textContent = @json(__('Record a voice instruction, then send it.'));
    });

    form.addEventListener('submit', function (event) {
        if (!fileInput.files || !fileInput.files.length) {
            event.preventDefault();
            status.textContent = @json(__('Record a voice instruction before sending.'));
            return;
        }
        sendBtn.disabled = true;
        status.textContent = labels.sending;
    });

    btn.addEventListener('click', async function () {
        if (mediaRecorder && mediaRecorder.state === 'recording') {
            mediaRecorder.stop();
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof MediaRecorder === 'undefined') {
            status.textContent = labels.unsupported;
            return;
        }
        try {
            clearPreview();
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
            var mimeType = pickMimeType();
            mediaRecorder = mimeType ? new MediaRecorder(stream, { mimeType: mimeType }) : new MediaRecorder(stream);
            chunks = [];
            mediaRecorder.ondataavailable = function (event) {
                if (event.data && event.data.size > 0) chunks.push(event.data);
            };
            mediaRecorder.onstop = function () {
                if (stream) stream.getTracks().forEach(function (track) { track.stop(); });
                stream = null;
                if (timer) clearInterval(timer);
                btn.innerHTML = '<i class="fas fa-microphone mr-1"></i>' + labels.record;
                var rawType = mimeType || (chunks[0] && chunks[0].type) || 'audio/webm';
                var type = String(rawType).split(';')[0];
                var ext = type.indexOf('ogg') !== -1 ? 'ogg' : 'webm';
                var blob = new Blob(chunks, { type: type });
                var file = new File([blob], 'atty-instruction-' + Date.now() + '.' + ext, { type: type });
                var transfer = new DataTransfer();
                transfer.items.add(file);
                fileInput.files = transfer.files;
                previewUrl = URL.createObjectURL(blob);
                preview.src = previewUrl;
                preview.classList.remove('d-none');
                sendBtn.disabled = false;
                sendBtn.classList.remove('d-none');
                discardBtn.classList.remove('d-none');
                status.textContent = labels.ready;
            };
            mediaRecorder.start();
            startedAt = Date.now();
            btn.innerHTML = '<i class="fas fa-stop mr-1"></i>' + labels.stop;
            status.textContent = labels.recording + ' 00:00';
            timer = setInterval(function () {
                status.textContent = labels.recording + ' ' + clock(Date.now() - startedAt);
            }, 500);
        } catch (e) {
            status.textContent = labels.denied;
        }
    });
})();
</script>
@endpush














