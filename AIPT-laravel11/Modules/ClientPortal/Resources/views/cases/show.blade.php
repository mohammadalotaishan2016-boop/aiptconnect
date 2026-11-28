@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.case_details'))

@section('content')
<div class="container-fluid animate__animated animate__fadeIn">
    <!-- Back Button -->
    <div class="mb-3">
        <a href="{{ route('client.cases.index') }}" class="btn-back text-decoration-none d-inline-flex align-items-center">
            <i class="fas fa-arrow-left me-2"></i>{{ __('clientportal::portal.back_cases') }}
        </a>
    </div>

    <!-- Case Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-body p-4">
                    <h2 class="fw-bold mb-3">{{ $case->title }}</h2>
                    <div class="row">
                        <div class="col-md-3">
                            <small class="text-muted d-block">{{ __('clientportal::portal.aipt_reference') }}</small>
                            <span class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($case->aiptref) }}</span>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted d-block">{{ __('clientportal::portal.case_number') }}</small>
                            <span class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($case->case_number) }}</span>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted d-block">{{ __('clientportal::portal.status') }}</small>
                            <span class="badge badge-custom badge-gradient-{{ $case->status == 'open' ? 'success' : 'secondary' }}">
                                {{ \Modules\ClientPortal\Support\PortalLabels::choice($case->status) }}
                            </span>
                        </div>
                        <div class="col-md-3">
                            <small class="text-muted d-block">{{ __('clientportal::portal.case_type') }}</small>
                            <span class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::choice($case->case_type) }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Details Grid -->
    <div class="row g-4 mb-4">
        <!-- Case Information -->
        <div class="col-lg-6">
            <div class="card-custom h-100">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>{{ __('clientportal::portal.case_information') }}</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td class="text-muted" width="40%">{{ __('clientportal::portal.filing_date') }}:</td>
                            <td class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($case->filing_date) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted">{{ __('clientportal::portal.closing_date') }}:</td>
                            <td class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($case->closing_date) }}</td>
                        </tr>
                        @if($case->next_procedure_date)
                            <tr>
                                <td class="text-muted">{{ __('clientportal::portal.next_procedure') }}:</td>
                                <td class="fw-semibold text-warning">{{ \Carbon\Carbon::parse($case->next_procedure_date)->format('M d, Y') }}</td>
                            </tr>
                        @endif
                        @if($case->description)
                            <tr>
                                <td class="text-muted">{{ __('clientportal::portal.description') }}:</td>
                                <td>{{ $case->description }}</td>
                            </tr>
                        @endif
                    </table>
                </div>
            </div>
        </div>

        <!-- Court Hearings -->
        <div class="col-lg-6">
            <div class="card-custom h-100">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-calendar-check me-2"></i>{{ __('clientportal::portal.court_hearings') }}</h5>
                </div>
                <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                    @forelse($hearings as $hearing)
                        <div class="mb-3 pb-3 border-bottom">
                            <div class="fw-semibold">{{ $hearing->court_name ?: __('clientportal::portal.court_hearing') }}</div>
                            <small class="text-muted d-block">
                                <i class="fas fa-calendar me-1"></i>{{ $hearing->hearing_date }}
                            </small>
                            @if($hearing->status)
                                <span class="badge badge-custom badge-gradient-{{ $hearing->status == 'Completed' ? 'success' : 'primary' }} mt-1">
                                    {{ \Modules\ClientPortal\Support\PortalLabels::choice($hearing->status) }}
                                </span>
                            @endif
                        </div>
                    @empty
                        <div class="text-center py-4">
                            <i class="fas fa-calendar-times text-muted fa-2x mb-2"></i>
                            <p class="text-muted mb-0">{{ __('clientportal::portal.no_hearings') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Notes -->
    <div class="row">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-sticky-note me-2"></i>{{ __('clientportal::portal.my_notes') }}</h5>
                    <button class="btn btn-sm btn-gradient" data-bs-toggle="modal" data-bs-target="#addNoteModal">
                        <i class="fas fa-plus me-2"></i>{{ __('clientportal::portal.add_note') }}
                    </button>
                </div>
                <div class="card-body">
                    @forelse($notes as $note)
                        <div class="d-flex mb-3 pb-3 border-bottom">
                            <div class="me-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center text-white" 
                                     style="width: 40px; height: 40px; background: var(--warning-gradient);">
                                    <i class="fas fa-sticky-note"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <p class="mb-1">{{ $note->note }}</p>
                                @if($note->attachments && count($note->attachments) > 0)
                                    <div class="mb-2">
                                        @foreach($note->attachments as $att)
                                            <a href="{{ route('client.notes.attachment', [$note->id, $loop->index]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary me-1 mb-1">
                                                <i class="fas fa-paperclip me-1"></i>{{ $att['name'] }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                                <small class="text-muted">
                                    {{ $note->created_at->diffForHumans() }}
                                    <span class="badge badge-custom badge-gradient-{{ $note->is_resolved ? 'success' : 'warning' }} ms-2">
                                        {{ $note->is_resolved ? __('clientportal::portal.resolved') : \Modules\ClientPortal\Support\PortalLabels::choice($note->priority) }}
                                    </span>
                                </small>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4">
                            <i class="fas fa-inbox text-muted fa-3x mb-2"></i>
                            <p class="text-muted mb-0">{{ __('clientportal::portal.no_notes_yet') }}</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Note Modal -->
<div class="modal fade" id="addNoteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('clientportal::portal.add_note') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('client.notes.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="related_type" value="litigation_case">
                <input type="hidden" name="related_id" value="{{ $case->id }}">
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">{{ __('clientportal::portal.note') }}</label>
                        <textarea name="note" class="form-control" rows="4" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('clientportal::portal.priority') }}</label>
                        <select name="priority" class="form-select">
                            <option value="low">{{ __('clientportal::portal.low') }}</option>
                            <option value="medium" selected>{{ __('clientportal::portal.medium') }}</option>
                            <option value="high">{{ __('clientportal::portal.high') }}</option>
                            <option value="urgent">{{ __('clientportal::portal.urgent') }}</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">{{ __('clientportal::portal.attachments') }}</label>
                        <input type="file" name="attachments[]" class="form-control" multiple
                               accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif">
                        <small class="text-muted">{{ __('clientportal::portal.attachments_help') }}</small>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('clientportal::portal.cancel') }}</button>
                    <button type="submit" class="btn btn-gradient">{{ __('clientportal::portal.save_note') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

