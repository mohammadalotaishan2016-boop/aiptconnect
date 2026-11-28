@extends('secretary::layouts.master')

@section('title', 'Edit Ticket #' . $ticket->ticket_number)
@section('page-title', 'Edit Ticket')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('secretary.tickets.index') }}">Tickets</a></li>
<li class="breadcrumb-item"><a href="{{ route('secretary.tickets.show', $ticket->id) }}">#{{ $ticket->ticket_number }}</a></li>
<li class="breadcrumb-item active">Edit</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card secretary-card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-edit mr-2"></i>
                    Edit Ticket #{{ $ticket->ticket_number }}
                </h3>
            </div>
            
            <form action="{{ route('secretary.tickets.update', $ticket->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="title">Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" 
                                       value="{{ old('title', $ticket->title) }}" required>
                                @error('title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="priority">Priority</label>
                                <select name="priority" id="priority" class="form-control select2 @error('priority') is-invalid @enderror">
                                    <option value="">Select Priority</option>
                                    <option value="low" {{ old('priority', $ticket->priority) == 'low' ? 'selected' : '' }}>Low</option>
                                    <option value="medium" {{ old('priority', $ticket->priority) == 'medium' ? 'selected' : '' }}>Medium</option>
                                    <option value="high" {{ old('priority', $ticket->priority) == 'high' ? 'selected' : '' }}>High</option>
                                    <option value="urgent" {{ old('priority', $ticket->priority) == 'urgent' ? 'selected' : '' }}>Urgent</option>
                                </select>
                                @error('priority')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="status">Status <span class="text-danger">*</span></label>
                                <select name="status" id="status" class="form-control select2 @error('status') is-invalid @enderror" required>
                                    <option value="">Select Status</option>
                                    <option value="open" {{ old('status', $ticket->status) == 'open' ? 'selected' : '' }}>Open</option>
                                    <option value="in_progress" {{ old('status', $ticket->status) == 'in_progress' ? 'selected' : '' }}>In Progress</option>
                                    <option value="pending" {{ old('status', $ticket->status) == 'pending' ? 'selected' : '' }}>Pending</option>
                                    <option value="resolved" {{ old('status', $ticket->status) == 'resolved' ? 'selected' : '' }}>Resolved</option>
                                    <option value="closed" {{ old('status', $ticket->status) == 'closed' ? 'selected' : '' }}>Closed</option>
                                    <option value="cancelled" {{ old('status', $ticket->status) == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                                </select>
                                @error('status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="category_id" class="d-flex justify-content-between align-items-center">
                                    <span>Category</span>
                                    @can('secretary-settings-view')
                                        <a href="{{ route('secretary.settings.categories') }}" class="small">Manage categories</a>
                                    @endcan
                                </label>
                                <select name="category_id" id="category_id" class="form-control select2 @error('category_id') is-invalid @enderror">
                                    <option value="">Select Category</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ (string) old('category_id', $ticket->category_id) === (string) $category->id ? 'selected' : '' }}>
                                            {{ $category->category_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="assigned_to">Assign To</label>
                                <select name="assigned_to" id="assigned_to"
                                        data-ajax-url="{{ route('secretary.tickets.lookups.users') }}"
                                        class="form-control select2 @error('assigned_to') is-invalid @enderror">
                                    <option value="">Select User</option>
                                    @if(!empty($selectedAssignedUser))
                                        <option value="{{ $selectedAssignedUser->id }}" selected>{{ $selectedAssignedUser->name }}</option>
                                    @endif
                                </select>
                                @error('assigned_to')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="department_id">Department</label>
                                <select name="department_id" id="department_id" class="form-control @error('department_id') is-invalid @enderror">
                                    <option value="">Select Department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" {{ old('department_id', $ticket->department_id) == $department->id ? 'selected' : '' }}>
                                            {{ $department->department_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('department_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="due_date">Due Date</label>
                                <input type="datetime-local" name="due_date" id="due_date" 
                                       class="form-control @error('due_date') is-invalid @enderror" 
                                       value="{{ old('due_date', $ticket->due_date ? $ticket->due_date->format('Y-m-d\TH:i') : '') }}">
                                @error('due_date')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="form-group border rounded p-3 mb-3">
                        <div class="custom-control custom-switch">
                            <input type="hidden" name="is_private" value="0">
                            <input type="checkbox" class="custom-control-input" id="is_private" name="is_private" value="1"
                                   @checked(filter_var(old('is_private', $ticket->is_private), FILTER_VALIDATE_BOOLEAN))>
                            <label class="custom-control-label" for="is_private">Private</label>
                        </div>
                        <small class="form-text text-muted mb-0">
                            When private, only the creator, the assigned user, and Additional Users Can Access can open this ticket.
                            The Atty Mangment team, department managers, and the creator’s manager cannot see it.
                        </small>
                    </div>

                    <div class="form-group">
                        <label for="access_user_ids">Additional Users Can Access</label>
                        <select name="access_user_ids[]" id="access_user_ids"
                                data-ajax-url="{{ route('secretary.tickets.lookups.users') }}"
                                class="form-control select2" multiple="multiple">
                            @php
                                $oldAccessIds = collect(old('access_user_ids', $ticket->allowedUsers?->pluck('id')->all() ?? []))
                                    ->filter()
                                    ->map(fn($v) => (int) $v)
                                    ->values();
                            @endphp
                            @if($oldAccessIds->isNotEmpty())
                                @foreach(\App\Models\User::select('id','name')->whereIn('id', $oldAccessIds->all())->get() as $u)
                                    <option value="{{ $u->id }}" selected>{{ $u->name }}</option>
                                @endforeach
                            @endif
                        </select>
                        <small class="form-text text-muted">
                            These people can open the ticket together with the creator and the assigned user.
                            Leave Private off to also allow the Atty Mangment team, department managers, and the creator’s manager.
                        </small>
                    </div>

                    @include('secretary::tickets.partials.secretary-data-preparation', ['ticket' => $ticket])

                    <div class="form-group">
                        <label for="description">
                            {{ __('Description') }} <span class="text-danger">*</span>
                            <span class="badge badge-light border ml-1 font-weight-normal">{{ __('Edit like Word') }}</span>
                        </label>
                        <small class="form-text text-muted d-block mb-1">
                            {{ __('Saved ticket body. Use the secretary table above and “Apply preparation”, or type directly here — not both for the same details.') }}
                        </small>
                        <textarea name="description" id="description" rows="8"
                                  class="form-control js-summernote js-summernote-word @error('description') is-invalid @enderror" data-height="260">{{ old('description', $ticket->description) }}</textarea>
                        @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @include('secretary::tickets.partials.suggested-solutions-checklist', ['ticket' => $ticket])

                    <div class="form-group">
                        <label for="resolution_notes">Resolution Notes</label>
                        <textarea name="resolution_notes" id="resolution_notes" rows="4" 
                                  class="form-control js-summernote @error('resolution_notes') is-invalid @enderror" data-height="180"
                                  placeholder="Add resolution notes...">{{ old('resolution_notes', $ticket->resolution_notes) }}</textarea>
                        @error('resolution_notes')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <div class="form-group">
                        <label for="atty_instructions">
                            <span class="badge badge-primary mr-2 align-middle">3</span>
                            {{ __("Atty's instructions") }}
                        </label>
                        <small class="form-text text-muted d-block mb-1">
                            {{ __('For the attorney — separate from the secretary preparation and main description.') }}
                        </small>
                        <textarea name="atty_instructions" id="atty_instructions" rows="4"
                                  class="form-control js-summernote @error('atty_instructions') is-invalid @enderror" data-height="180"
                                  placeholder="{{ __('Attorney instructions…') }}">{{ old('atty_instructions', $ticket->atty_instructions) }}</textarea>
                        @error('atty_instructions')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    
                    <!-- Related Items -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Related Items (Optional)</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="related_trademark_id">Related Trademark</label>
                                        <select name="related_trademark_id" id="related_trademark_id"
                                                data-ajax-url="{{ route('secretary.tickets.lookups.trademarks') }}"
                                                class="form-control select2">
                                            <option value="">Select Trademark</option>
                                            @if(!empty($selectedTrademark))
                                                <option value="{{ $selectedTrademark->id }}" selected>{{ ($selectedTrademark->aiptref ? $selectedTrademark->aiptref.' - ' : '') . $selectedTrademark->trademark_name }}</option>
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="related_litigation_id">Related Litigation</label>
                                        <select name="related_litigation_id" id="related_litigation_id"
                                                data-ajax-url="{{ route('secretary.tickets.lookups.litigations') }}"
                                                class="form-control select2">
                                            <option value="">Select Litigation</option>
                                            @if(!empty($selectedLitigation))
                                                <option value="{{ $selectedLitigation->id }}" selected>{{ ($selectedLitigation->aiptref ? $selectedLitigation->aiptref.' - ' : '') . $selectedLitigation->title }}</option>
                                            @endif
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="related_patent_id">Related Patent</label>
                                        <select name="related_patent_id" id="related_patent_id"
                                                data-ajax-url="{{ route('secretary.tickets.lookups.patents') }}"
                                                class="form-control select2">
                                            <option value="">Select Patent</option>
                                            @if(!empty($selectedPatent))
                                                <option value="{{ $selectedPatent->id }}" selected>{{ ($selectedPatent->aiptref ? $selectedPatent->aiptref.' - ' : '') . $selectedPatent->application_title }}</option>
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Cost Tracking -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Cost Tracking</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="estimated_hours">Estimated Hours</label>
                                        <input type="number" name="estimated_hours" id="estimated_hours" 
                                               class="form-control" min="0" step="0.5" 
                                               value="{{ old('estimated_hours', $ticket->estimated_hours) }}">
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="actual_hours">Actual Hours</label>
                                        <input type="number" name="actual_hours" id="actual_hours" 
                                               class="form-control" min="0" step="0.5" 
                                               value="{{ old('actual_hours', $ticket->actual_hours) }}">
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="estimated_cost">Estimated Cost ($)</label>
                                        <input type="number" name="estimated_cost" id="estimated_cost" 
                                               class="form-control" min="0" step="0.01" 
                                               value="{{ old('estimated_cost', $ticket->estimated_cost) }}">
                                    </div>
                                </div>
                                
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="actual_cost">Actual Cost ($)</label>
                                        <input type="number" name="actual_cost" id="actual_cost" 
                                               class="form-control" min="0" step="0.01" 
                                               value="{{ old('actual_cost', $ticket->actual_cost) }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- File & voice attachments (multiple files per submit) -->
                    <div class="form-group">
                        <label for="attachments">{{ __('Documents & voice recordings') }}</label>
                        <div class="alert alert-light border mb-2 py-2 px-3">
                            <i class="fas fa-microphone text-primary mr-2"></i>
                            <span class="small">{{ __('Upload voice memos (MP3, M4A, WAV, etc.) together with PDFs and images. New files are added to existing attachments.') }}</span>
                        </div>
                        <div class="custom-file">
                            <input type="file"
                                   name="attachments[]"
                                   id="attachments"
                                   class="custom-file-input"
                                   multiple="multiple"
                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.mp3,.m4a,.wav,.aac,.ogg,.opus,.webm,.flac">
                            <label class="custom-file-label" for="attachments" id="attachments-label">
                                {{ __('Choose files or voice recordings…') }}
                            </label>
                        </div>
                        <small class="form-text text-muted">
                            {{ __('Multiple selection: Ctrl/Cmd+click or Shift+click. Max 20MB per file. Audio: MP3, M4A, WAV, AAC, OGG, Opus, WebM, FLAC.') }}
                        </small>
                    </div>
                    
                    @if($ticket->attachments && count($ticket->attachments) > 0)
                    <div class="form-group">
                        <label>{{ __('Current attachments') }}</label>
                        <div class="mt-2">
                            @foreach($ticket->attachments as $index => $attachment)
                                @include('secretary::tickets.partials.attachment-display', [
                                    'attachment' => $attachment,
                                    'downloadUrl' => route('secretary.tickets.attachments.download', [$ticket->id, $index]),
                                    'deleteUrl' => route('secretary.tickets.attachments.delete', [$ticket->id, $index]),
                                ])
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
                
                <div class="card-footer">
                    <div class="d-flex justify-content-between">
                        <a href="{{ route('secretary.tickets.show', $ticket->id) }}" class="btn btn-secondary btn-secretary">
                            <i class="fas fa-arrow-left mr-1"></i>
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary btn-secretary">
                            <i class="fas fa-save mr-1"></i>
                            Update Ticket
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Help Card -->
    <div class="col-md-4">
        <div class="card secretary-card">
            <div class="card-header">
                <h5 class="card-title mb-0">
                    <i class="fas fa-info-circle mr-2"></i>
                    Ticket Information
                </h5>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-6">
                        <strong>Ticket #:</strong>
                    </div>
                    <div class="col-6">
                        {{ $ticket->ticket_number }}
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-6">
                        <strong>Created:</strong>
                    </div>
                    <div class="col-6">
                        {{ $ticket->created_at->format('M d, Y') }}
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-6">
                        <strong>Creator:</strong>
                    </div>
                    <div class="col-6">
                        {{ $ticket->creator->name ?? 'N/A' }}
                    </div>
                </div>
                
                <div class="row mb-3">
                    <div class="col-6">
                        <strong>Days Open:</strong>
                    </div>
                    <div class="col-6">
                        {{ $ticket->days_open }} days
                    </div>
                </div>
                
                @if($ticket->last_updated_by)
                <div class="row mb-3">
                    <div class="col-6">
                        <strong>Last Updated By:</strong>
                    </div>
                    <div class="col-6">
                        {{ $ticket->lastUpdatedBy->name ?? 'N/A' }}
                    </div>
                </div>
                @endif
                
                <div class="alert alert-info">
                    <i class="fas fa-lightbulb mr-1"></i>
                    <strong>Tip:</strong> Changes to status, priority, or assignment will be logged in the activity timeline.
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    function initAjaxSelect2(id, placeholder) {
        var $el = $('#' + id);
        if (!$el.length || typeof $el.select2 !== 'function') return;
        var url = $el.data('ajax-url');
        if (!url) return;

        $el.select2({
            placeholder: placeholder || 'Select...',
            allowClear: true,
            width: '100%',
            ajax: {
                url: url,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { q: params.term || '', page: params.page || 1 };
                },
                processResults: function (data) {
                    return data;
                },
                cache: true
            }
        });
    }

    initAjaxSelect2('assigned_to', 'Select User');
    initAjaxSelect2('access_user_ids', 'Select Users');
    initAjaxSelect2('related_trademark_id', 'Select Trademark');
    initAjaxSelect2('related_litigation_id', 'Select Litigation');
    initAjaxSelect2('related_patent_id', 'Select Patent');

    $('#attachments').on('change', function () {
        var n = this.files ? this.files.length : 0;
        var $label = $('#attachments-label');
        var placeholder = @json(__('Choose files or voice recordings…'));
        var filesSelected = @json(__('files selected'));
        if (n === 0) {
            $label.text(placeholder);
        } else if (n === 1) {
            $label.text(this.files[0].name);
        } else {
            $label.text(n + ' ' + filesSelected);
        }
    });

    $(document).on('click', '.js-secretary-delete-attachment', function () {
        var url = $(this).data('delete-url');
        var filename = $(this).data('filename') || '';
        if (!url) return;
        if (!confirm('Delete this attachment?\n' + filename)) return;

        $.ajax({
            url: url,
            method: 'POST',
            data: { _method: 'DELETE', _token: '{{ csrf_token() }}' },
            success: function () { window.location.reload(); },
            error: function (xhr) {
                if (typeof window.secretaryPrepNotify === 'function') {
                    window.secretaryPrepNotify('error', 'Failed to delete attachment.');
                } else {
                    alert('Failed to delete attachment.');
                }
            }
        });
    });

    // Form validation
    $('form').on('submit', function(e) {
        const requiredFields = ['title', 'description', 'status'];
        let isValid = true;
        
        requiredFields.forEach(function(field) {
            const element = $('#' + field);
            const value = (element.hasClass('js-summernote') && element.data('summernote'))
                ? (element.summernote('code') || '')
                : (element.val() || '');
            const plain = element.hasClass('js-summernote')
                ? $('<div>').html(value).text().replace(/\u00a0/g, ' ').trim()
                : String(value).trim();
            if (!plain) {
                element.addClass('is-invalid');
                isValid = false;
            } else {
                element.removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            if (typeof window.secretaryPrepNotify === 'function') {
                window.secretaryPrepNotify('error', 'Please fill in all required fields.');
            } else {
                alert('Please fill in all required fields.');
            }
        }
    });
});
</script>
@endpush



