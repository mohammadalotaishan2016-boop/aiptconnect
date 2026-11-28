@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.my_notes'))

@section('content')
<div class="container-fluid animate__animated animate__fadeIn">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h2 class="fw-bold mb-2">
                                <i class="fas fa-sticky-note me-2" style="background: var(--danger-gradient); -webkit-background-clip: text; -webkit-text-fill-color: transparent;"></i>
                                {{ __('clientportal::portal.my_notes') }}
                            </h2>
                            <p class="text-muted mb-0">{{ __('clientportal::portal.notes_intro') }}</p>
                        </div>
                        <div>
                            <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addGeneralNoteModal">
                                <i class="fas fa-plus me-2"></i>{{ __('clientportal::portal.add_general_note') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-body p-3">
                    <form method="GET" action="{{ route('client.notes.index') }}" class="row g-3">
                        <div class="col-md-3">
                            <select name="type" class="form-select">
                                <option value="all">{{ __('clientportal::portal.all_types') }}</option>
                                <option value="trademark" {{ request('type') == 'trademark' ? 'selected' : '' }}>{{ __('clientportal::portal.trademarks') }}</option>
                                <option value="patent" {{ request('type') == 'patent' ? 'selected' : '' }}>{{ __('clientportal::portal.patents') }}</option>
                                <option value="litigation_case" {{ request('type') == 'litigation_case' ? 'selected' : '' }}>{{ __('clientportal::portal.cases') }}</option>
                                <option value="general" {{ request('type') == 'general' ? 'selected' : '' }}>{{ __('clientportal::portal.general') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="status" class="form-select">
                                <option value="all">{{ __('clientportal::portal.all_status') }}</option>
                                <option value="unresolved" {{ request('status') == 'unresolved' ? 'selected' : '' }}>{{ __('clientportal::portal.unresolved') }}</option>
                                <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>{{ __('clientportal::portal.resolved') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="priority" class="form-select">
                                <option value="all">{{ __('clientportal::portal.all_priorities') }}</option>
                                <option value="urgent" {{ request('priority') == 'urgent' ? 'selected' : '' }}>{{ __('clientportal::portal.urgent') }}</option>
                                <option value="high" {{ request('priority') == 'high' ? 'selected' : '' }}>{{ __('clientportal::portal.high') }}</option>
                                <option value="medium" {{ request('priority') == 'medium' ? 'selected' : '' }}>{{ __('clientportal::portal.medium') }}</option>
                                <option value="low" {{ request('priority') == 'low' ? 'selected' : '' }}>{{ __('clientportal::portal.low') }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-gradient w-100">
                                <i class="fas fa-filter me-2"></i>{{ __('clientportal::portal.filter') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Notes List -->
    <div class="row">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-body">
                    @forelse($notes as $note)
                        <div class="d-flex align-items-start mb-3 pb-3 border-bottom">
                            <div class="me-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center text-white" 
                                     style="width: 50px; height: 50px; background: var(--{{ $note->priority == 'urgent' ? 'danger' : ($note->priority == 'high' ? 'warning' : 'primary') }}-gradient);">
                                    <i class="fas fa-{{ $note->is_resolved ? 'check' : 'sticky-note' }}"></i>
                                </div>
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <span class="badge badge-custom badge-gradient-primary me-2">
                                            {{ \Modules\ClientPortal\Support\PortalLabels::choice($note->related_type) }}
                                        </span>
                                        <span class="badge badge-custom badge-gradient-{{ $note->is_resolved ? 'success' : 'warning' }}">
                                            {{ $note->is_resolved ? __('clientportal::portal.resolved') : \Modules\ClientPortal\Support\PortalLabels::choice($note->priority) }}
                                        </span>
                                    </div>
                                    <small class="text-muted">{{ $note->created_at->format('M d, Y H:i') }}</small>
                                </div>
                                <p class="mb-2">{{ $note->note }}</p>
                                @if($note->attachments && count($note->attachments) > 0)
                                    <div class="mb-2 d-flex flex-wrap gap-2">
                                        @foreach($note->attachments as $index => $attachment)
                                            <a href="{{ route('client.notes.attachment', [$note->id, $index]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">
                                                <i class="fas fa-paperclip me-1"></i>{{ $attachment['name'] ?? __('clientportal::portal.attachments') }}
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                                @if($note->resolved_at)
                                    <small class="text-success">
                                        <i class="fas fa-check-circle me-1"></i>
                                        {{ __('clientportal::portal.resolved_when', ['time' => $note->resolved_at->diffForHumans()]) }}
                                    </small>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <i class="fas fa-inbox"></i>
                            <h4 class="h6 fw-semibold mb-1">{{ __('clientportal::portal.no_notes_yet') }}</h4>
                            <p class="mb-0">{{ __('clientportal::portal.add_first_note') }}</p>
                        </div>
                    @endforelse

                    <!-- Pagination -->
                    @if($notes->hasPages())
                        <div class="d-flex justify-content-center mt-4">
                            {{ $notes->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add General Note Modal -->
<div class="modal fade" id="addGeneralNoteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{ __('clientportal::portal.add_general_note') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('client.notes.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="related_type" value="general">
                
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
                        <input type="file" name="attachments[]" class="form-control" multiple accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif">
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

