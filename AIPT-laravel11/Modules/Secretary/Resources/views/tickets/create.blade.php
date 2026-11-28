@extends('secretary::layouts.master')

@section('title', 'Create New Ticket')
@section('page-title', 'Create New Ticket')

@section('breadcrumbs')
<li class="breadcrumb-item"><a href="{{ route('secretary.tickets.index') }}">Tickets</a></li>
<li class="breadcrumb-item active">Create</li>
@endsection

@section('content')
<div class="row">
    <div class="col-md-8">
        <div class="card secretary-card">
            <div class="card-header">
                <h3 class="card-title">
                    <i class="fas fa-plus mr-2"></i>
                    Create New Ticket
                    @if(isset($relatedType) && isset($preSelected))
                        <small class="text-muted">
                            @if($relatedType === 'patent_country_detail')
                                - Patent: {{ $preSelected->application_title ?? 'N/A' }} (country / sub-application)
                            @else
                                - Related to {{ ucfirst(str_replace('_', ' ', $relatedType)) }}: {{ $preSelected->trademark_name ?? $preSelected->title ?? $preSelected->application_title ?? 'N/A' }}
                            @endif
                        </small>
                    @endif
                </h3>
            </div>
            
            <form action="{{ route('secretary.tickets.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="title">Title <span class="text-danger">*</span></label>
                                <input type="text" name="title" id="title" class="form-control @error('title') is-invalid @enderror" 
                                       value="{{ old('title') }}" required>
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
                                    @php
                                        $allowedPriorities = ['low', 'medium', 'high', 'urgent'];
                                    @endphp
                                    @foreach($priorities as $priority)
                                        @php $normalizedPriority = strtolower(trim($priority->name)); @endphp
                                        @if(in_array($normalizedPriority, $allowedPriorities, true))
                                            <option value="{{ $normalizedPriority }}" {{ old('priority') == $normalizedPriority ? 'selected' : '' }}>
                                                {{ ucfirst($normalizedPriority) }}
                                                @if($priority->formatted_response_time)
                                                    ({{ $priority->formatted_response_time }})
                                                @endif
                                            </option>
                                        @endif
                                    @endforeach
                                </select>
                                @error('priority')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>
                    
                    <div class="row">
                        <div class="col-md-6">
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
                                        <option value="{{ $category->id }}" {{ (string) old('category_id') === (string) $category->id ? 'selected' : '' }}>
                                            {{ $category->category_name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        
                        <div class="col-md-6">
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
                                <select name="department_id" id="department_id" class="form-control select2 @error('department_id') is-invalid @enderror">
                                    <option value="">Select Department</option>
                                    @foreach($departments as $department)
                                        <option value="{{ $department->id }}" {{ old('department_id') == $department->id ? 'selected' : '' }}>
                                            {{ $department->name }}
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
                                       value="{{ old('due_date') }}">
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
                                   @checked(filter_var(old('is_private', false), FILTER_VALIDATE_BOOLEAN))>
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
                                $oldAccessIds = collect(old('access_user_ids', []))->filter()->map(fn($v) => (int) $v)->values();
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

                    @include('secretary::tickets.partials.secretary-data-preparation')

                    <div class="form-group">
                        <label for="description">
                            {{ __('Description') }} <span class="text-danger">*</span>
                            <span class="badge badge-light border ml-1 font-weight-normal">{{ __('Edit like Word') }}</span>
                        </label>
                        <small class="form-text text-muted d-block mb-1">
                            {{ __('Saved ticket body. Use the secretary table above and “Apply preparation”, or type directly here.') }}
                        </small>
                        <textarea name="description" id="description" rows="8"
                                  class="form-control js-summernote js-summernote-word @error('description') is-invalid @enderror" data-height="260">{{ old('description') }}</textarea>
                        @error('description') 
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @include('secretary::tickets.partials.suggested-solutions')

                    <div class="form-group"> 
                        <label for="resolution_notes">{{ __('Resolution Notes') }}</label>
                        <textarea name="resolution_notes" id="resolution_notes" rows="4"
                                  class="form-control js-summernote @error('resolution_notes') is-invalid @enderror" data-height="180"
                                  placeholder="{{ __('Add resolution notes…') }}">{{ old('resolution_notes') }}</textarea>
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
                            {{ __('For the attorney — optional on create.') }}
                        </small>
                        <textarea name="atty_instructions" id="atty_instructions" rows="4"
                                  class="form-control js-summernote @error('atty_instructions') is-invalid @enderror" data-height="180"
                                  placeholder="{{ __('Attorney instructions…') }}">{{ old('atty_instructions') }}</textarea>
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
                                            @elseif(isset($relatedType) && $relatedType === 'trademark' && isset($preSelected) && $preSelected)
                                                <option value="{{ $preSelected->id }}" selected>{{ ($preSelected->aiptref ? $preSelected->aiptref.' - ' : '') . ($preSelected->trademark_name ?? '—') }}</option>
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
                                            @elseif(isset($relatedType) && $relatedType === 'litigation' && isset($preSelected) && $preSelected)
                                                <option value="{{ $preSelected->id }}" selected>{{ ($preSelected->aiptref ? $preSelected->aiptref.' - ' : '') . ($preSelected->title ?? '—') }}</option>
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
                                            @elseif(isset($relatedType) && in_array($relatedType, ['patent','patent_country_detail'], true) && isset($preSelected) && $preSelected)
                                                <option value="{{ $preSelected->id }}" selected>{{ (($preSelected->aipt_ref ?? $preSelected->aiptref ?? null) ? (($preSelected->aipt_ref ?? $preSelected->aiptref).' - ') : '') . ($preSelected->application_title ?? '—') }}</option>
                                            @endif
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- File & voice attachments -->
                    <div class="form-group">
                        <label for="attachments">{{ __('Documents & voice recordings') }}</label>
                        <input type="file" name="attachments[]" id="attachments" 
                               class="form-control-file" multiple 
                               accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif,.mp3,.m4a,.wav,.aac,.ogg,.opus,.webm,.flac">
                        <small class="form-text text-muted">
                            {{ __('Multiple files allowed. Max 20MB each. Formats: PDF, Office, images, and audio (MP3, M4A, WAV, voice memos, etc.).') }}
                        </small>
                    </div>
                    
                    <!-- Cost Estimation -->
                    <div class="card">
                        <div class="card-header">
                            <h5 class="card-title mb-0">Cost Estimation (Optional)</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="estimated_hours">Estimated Hours</label>
                                        <input type="number" name="estimated_hours" id="estimated_hours" 
                                               class="form-control" min="0" step="0.5" 
                                               value="{{ old('estimated_hours') }}">
                                    </div>
                                </div>
                                
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="estimated_cost">Estimated Cost ($)</label>
                                        <input type="number" name="estimated_cost" id="estimated_cost" 
                                               class="form-control" min="0" step="0.01" 
                                               value="{{ old('estimated_cost') }}">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="card-footer">
                    <div class="d-flex justify-content-between">
                        <a href="{{ route('secretary.tickets.index') }}" class="btn btn-secondary btn-secretary">
                            <i class="fas fa-arrow-left mr-1"></i>
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-primary btn-secretary">
                            <i class="fas fa-save mr-1"></i>
                            Create Ticket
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
                    <i class="fas fa-question-circle mr-2"></i>
                    Help & Tips
                </h5>
            </div>
            <div class="card-body">
                <h6>Priority Levels:</h6>
                <ul class="list-unstyled">
                    @foreach($priorities as $priority)
                        <li>
                            <span class="badge badge-{{ $priority->color }}">{{ $priority->name }}</span>
                            @if($priority->description)
                                - {{ $priority->description }}
                            @endif
                            @if($priority->formatted_response_time)
                                <small class="text-muted">({{ $priority->formatted_response_time }})</small>
                            @endif
                        </li>
                    @endforeach
                </ul>
                
                <h6 class="mt-3">Categories:</h6>
                <ul class="list-unstyled">
                    @forelse($categories as $category)
                        <li>
                            <span class="badge badge-{{ $category->color }}">{{ $category->category_name }}</span>
                            @if($category->description)
                                - {{ $category->description }}
                            @endif
                        </li>
                    @empty
                        <li class="text-muted">No active categories yet.</li>
                    @endforelse
                </ul>
                
                <div class="alert alert-info mt-3">
                    <i class="fas fa-info-circle mr-1"></i>
                    <strong>Tip:</strong> Be as descriptive as possible in the description field to help the assigned person understand the issue quickly.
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

    // Set minimum date for due date to today
    const today = new Date().toISOString().slice(0, 16);
    $('#due_date').attr('min', today);
    
    // Character counter for description
    $('#description').on('input', function() {
        const length = $(this).val().length;
        const maxLength = 5000;
        
        if (length > maxLength * 0.9) {
            $(this).addClass('is-warning');
        } else {
            $(this).removeClass('is-warning');
        }
    });
    
    // Form validation
    $('form').on('submit', function(e) {
        const requiredFields = ['title', 'description'];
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
