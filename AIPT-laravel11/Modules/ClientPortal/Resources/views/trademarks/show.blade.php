@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.trademark_details'))

@section('content')
<div class="container-fluid animate__animated animate__fadeIn">
    <!-- Back Button -->
    <div class="mb-3">
        <a href="{{ route('client.trademarks.index') }}" class="btn-back text-decoration-none d-inline-flex align-items-center">
            <i class="fas fa-arrow-left me-2"></i>{{ __('clientportal::portal.back_trademarks') }}
        </a>
    </div>

    <!-- Trademark Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-body p-4">
                    <div class="row align-items-center">
                        <div class="col-md-2 text-center">
                            @if($trademark->logo_url)
                                <img src="{{ $trademark->logo_url }}"
                                     class="rounded" style="max-width: 100%; max-height: 150px; object-fit: contain;"
                                     alt="{{ $trademark->trademark_name }}"
                                     onerror="this.onerror=null;this.style.display='none';var p=this.nextElementSibling;p.classList.remove('d-none');p.classList.add('d-flex');">
                            @endif
                            <div class="rounded align-items-center justify-content-center text-white mx-auto {{ $trademark->logo_url ? 'd-none' : 'd-flex' }}"
                                 style="width: 120px; height: 120px; background: var(--primary-gradient);">
                                <i class="fas fa-trademark fa-3x"></i>
                            </div>
                        </div>
                        <div class="col-md-10">
                            <h2 class="fw-bold mb-2">{{ $trademark->trademark_name }}</h2>
                            <div class="row">
                                <div class="col-md-4">
                                    <small class="text-muted d-block">{{ __('clientportal::portal.aipt_reference') }}</small>
                                    <span class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->aiptref) }}</span>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted d-block">{{ __('clientportal::portal.filing_number') }}</small>
                                    <span class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->filing_no) }}</span>
                                </div>
                                <div class="col-md-4">
                                    <small class="text-muted d-block">{{ __('clientportal::portal.class') }}</small>
                                    <span class="badge badge-custom badge-gradient-primary">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->class) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Details Grid -->
    <div class="row g-4 mb-4">
        <!-- Main Details -->
        <div class="col-12">
            <div class="card-custom h-100">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>{{ __('clientportal::portal.trademark_information') }}</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td class="text-muted" width="40%"><i class="fas fa-calendar me-2"></i>{{ __('clientportal::portal.filing_date') }}:</td>
                            <td class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->filing_date) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="fas fa-sync me-2"></i>{{ __('clientportal::portal.renewal_date') }}:</td>
                            <td class="fw-semibold text-warning">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->renewal_date) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="fas fa-certificate me-2"></i>{{ __('clientportal::portal.register_no') }}:</td>
                            <td class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->register_no) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="fas fa-user me-2"></i>{{ __('clientportal::portal.client_ref') }}:</td>
                            <td class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($trademark->clientref) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="fas fa-clock me-2"></i>{{ __('clientportal::portal.created') }}:</td>
                            <td class="fw-semibold">{{ $trademark->created_at->format('M d, Y') }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>{{ __('clientportal::portal.status_date') }}</h5>
                </div>
                <div class="card-body">
                    @forelse($statusEvents as $statusEvent)
                        <div class="mb-3 pb-3 {{ $loop->last ? '' : 'border-bottom' }}">
                            <p class="mb-1 fw-semibold">{{ $loop->iteration }}) {{ $statusEvent['to'] }}</p>
                            <small class="text-muted">
                                {{ __('clientportal::portal.status_current', ['date' => \Carbon\Carbon::parse($statusEvent['done_at'])->format('M d, Y')]) }}
                                &middot; {{ __('clientportal::portal.status_from', ['from' => $statusEvent['from'] ?? '-']) }}
                                &middot; {{ __('clientportal::portal.status_entered', ['date' => \Carbon\Carbon::parse($statusEvent['entered_at'])->format('M d, Y')]) }}
                            </small>
                        </div>
                    @empty
                        <p class="text-muted mb-0">{{ __('clientportal::portal.no_status_dates') }}</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Client Notes -->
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
                                     style="width: 40px; height: 40px; background: var(--{{ $note->priority == 'urgent' ? 'danger' : ($note->priority == 'high' ? 'warning' : 'primary') }}-gradient);">
                                    <i class="fas fa-{{ $note->is_resolved ? 'check' : 'sticky-note' }}"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <p class="mb-1">{{ $note->note }}</p>
                                        @if($note->attachments && count($note->attachments) > 0)
                                            <div class="mb-2 d-flex flex-wrap gap-2">
                                                @foreach($note->attachments as $index => $attachment)
                                                    <a href="{{ route('client.notes.attachment', [$note->id, $index]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                                                        <i class="fas fa-paperclip me-1"></i>{{ $attachment['name'] ?? __('clientportal::portal.attachments') }}
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                        <small class="text-muted">
                                            {{ $note->created_at->diffForHumans() }}
                                            @if($note->is_resolved)
                                                <span class="badge badge-custom badge-gradient-success ms-2">{{ __('clientportal::portal.resolved') }}</span>
                                            @else
                                                <span class="badge badge-custom badge-gradient-{{ $note->priority == 'urgent' ? 'danger' : 'warning' }} ms-2">
                                                    {{ \Modules\ClientPortal\Support\PortalLabels::choice($note->priority) }}
                                                </span>
                                            @endif
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-4">
                            <i class="fas fa-inbox text-muted fa-3x mb-2"></i>
                            <p class="text-muted mb-0">{{ __('clientportal::portal.no_notes_first') }}</p>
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
                <h5 class="modal-title"><i class="fas fa-sticky-note me-2"></i>{{ __('clientportal::portal.add_note') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('client.notes.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="related_type" value="trademark">
                <input type="hidden" name="related_id" value="{{ $trademark->id }}">
                
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">{{ __('clientportal::portal.note') }}</label>
                        <textarea name="note" class="form-control" rows="4" required 
                                  placeholder="{{ __('clientportal::portal.note_placeholder') }}"></textarea>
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
                        <label class="form-label">{{ __('clientportal::portal.attachments_optional') }}</label>
                        <input type="file" name="attachments[]" class="form-control" multiple>
                        <small class="text-muted">{{ __('clientportal::portal.max_10mb') }}</small>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('clientportal::portal.cancel') }}</button>
                    <button type="submit" class="btn btn-gradient">
                        <i class="fas fa-save me-2"></i>{{ __('clientportal::portal.save_note') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

