@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.patent_details'))

@section('content')
<div class="container-fluid animate__animated animate__fadeIn">
    <!-- Back Button -->
    <div class="mb-3">
        <a href="{{ route('client.patents.index') }}" class="btn-back text-decoration-none d-inline-flex align-items-center">
            <i class="fas fa-arrow-left me-2"></i>{{ __('clientportal::portal.back_patents') }}
        </a>
    </div>

    <!-- Patent Header -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card-custom">
                <div class="card-body p-4">
                    <div class="d-flex align-items-start">
                        <div class="rounded d-flex align-items-center justify-content-center text-white me-4" 
                             style="width: 80px; height: 80px; background: var(--success-gradient);">
                            <i class="fas fa-lightbulb fa-3x"></i>
                        </div>
                        <div class="flex-grow-1">
                            <h2 class="fw-bold mb-2">{{ $patent->application_title }}</h2>
                            <div class="row">
                                <div class="col-md-3">
                                    <small class="text-muted d-block">{{ __('clientportal::portal.aipt_reference') }}</small>
                                    <span class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($patent->aipt_ref) }}</span>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted d-block">{{ __('clientportal::portal.client_ref') }}</small>
                                    <span class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($patent->client_ref) }}</span>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted d-block">{{ __('clientportal::portal.status') }}</small>
                                    <span class="badge badge-custom badge-gradient-success">{{ \Modules\ClientPortal\Support\PortalLabels::choice($patent->application_status) }}</span>
                                </div>
                                <div class="col-md-3">
                                    <small class="text-muted d-block">{{ __('clientportal::portal.created') }}</small>
                                    <span class="fw-semibold">{{ $patent->created_at->format('M d, Y') }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Details -->
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card-custom h-100">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>{{ __('clientportal::portal.patent_information') }}</h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless">
                        <tr>
                            <td class="text-muted" width="40%"><i class="fas fa-file-alt me-2"></i>{{ __('clientportal::portal.pct_number') }}:</td>
                            <td class="fw-semibold">{{ \Modules\ClientPortal\Support\PortalLabels::empty($patent->pct_no) }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted"><i class="fas fa-calendar me-2"></i>{{ __('clientportal::portal.pct_date') }}:</td>
                            <td class="fw-semibold">{{ $patent->pct_date ? \Carbon\Carbon::parse($patent->pct_date)->format('M d, Y') : __('clientportal::portal.na') }}</td>
                        </tr>
                        @if($patent->next_annual_fee_date)
                            <tr>
                                <td class="text-muted"><i class="fas fa-dollar-sign me-2"></i>{{ __('clientportal::portal.next_annual_fee') }}:</td>
                                <td class="fw-semibold text-warning">{{ \Carbon\Carbon::parse($patent->next_annual_fee_date)->format('M d, Y') }}</td>
                            </tr>
                        @endif
                        <tr>
                            <td class="text-muted"><i class="fas fa-clock me-2"></i>{{ __('clientportal::portal.created') }}:</td>
                            <td class="fw-semibold">{{ $patent->created_at->format('M d, Y H:i') }}</td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Sub-Applications (Country / National phases) -->
        <div class="col-lg-6">
            <div class="card-custom h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-globe-americas me-2"></i>{{ __('clientportal::portal.sub_applications') }}</h5>
                    @if($subApplications->isNotEmpty() || $nestedSubApplications->isNotEmpty())
                        <span class="badge badge-custom badge-gradient-primary">
                            {{ __('clientportal::portal.total_count', ['count' => $subApplications->count() + $nestedSubApplications->count()]) }}
                        </span>
                    @endif
                </div>
                <div class="card-body" style="max-height: 320px; overflow-y: auto;">
                    @if($subApplications->isNotEmpty() || $nestedSubApplications->isNotEmpty())
                        <p class="small text-muted mb-3">{{ __('clientportal::portal.country_phases') }}</p>
                        <div class="table-responsive">
                            <table class="table table-sm table-borderless mb-0">
                                <thead>
                                    <tr class="border-bottom">
                                        <th class="text-muted small">{{ __('clientportal::portal.country') }}</th>
                                        <th class="text-muted small">{{ __('clientportal::portal.aipt_ref') }}</th>
                                        <th class="text-muted small">{{ __('clientportal::portal.filing_no_date') }}</th>
                                        <th class="text-muted small">{{ __('clientportal::portal.route') }}</th>
                                        @if(($subApplications->isNotEmpty() && isset($subApplications->first()->application_status)) || ($nestedSubApplications->isNotEmpty() && isset($nestedSubApplications->first()->application_status)))
                                            <th class="text-muted small">{{ __('clientportal::portal.status') }}</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($subApplications as $sub)
                                        <tr class="border-bottom align-top">
                                            <td class="fw-semibold">{{ $sub->country_name ?? '—' }}</td>
                                            <td><span class="badge badge-custom badge-gradient-primary">{{ $sub->aipt_ref ?? '—' }}</span></td>
                                            <td>
                                                <div class="small">{{ $sub->filing_no ?? '—' }}</div>
                                                <div class="small text-muted">{{ $sub->filing_date ? \Carbon\Carbon::parse($sub->filing_date)->format('M d, Y') : '—' }}</div>
                                            </td>
                                            <td><span class="badge bg-light text-dark">{{ $sub->route ?? '—' }}</span></td>
                                            @if(isset($sub->application_status))
                                                <td><span class="badge badge-custom badge-gradient-success">{{ \Modules\ClientPortal\Support\PortalLabels::choice($sub->application_status) }}</span></td>
                                            @endif
                                        </tr>
                                        @foreach($nestedSubApplications->where('parent_id', $sub->id) as $nested)
                                            <tr class="border-bottom align-top bg-light bg-opacity-50">
                                                <td class="ps-4"><i class="fas fa-level-up-alt fa-rotate-90 me-1 text-muted"></i>{{ $nested->country_name ?? '—' }}</td>
                                                <td><span class="badge badge-custom badge-gradient-primary">{{ $nested->aipt_ref ?? '—' }}</span></td>
                                                <td>
                                                    <div class="small">{{ $nested->filing_no ?? '—' }}</div>
                                                    <div class="small text-muted">{{ $nested->filing_date ? \Carbon\Carbon::parse($nested->filing_date)->format('M d, Y') : '—' }}</div>
                                                </td>
                                                <td><span class="badge bg-light text-dark">{{ $nested->route ?? '—' }}</span></td>
                                                @if(isset($nested->application_status))
                                                    <td><span class="badge badge-custom badge-gradient-success">{{ \Modules\ClientPortal\Support\PortalLabels::choice($nested->application_status) }}</span></td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    @endforeach
                                    @if($nestedSubApplications->isNotEmpty() && $subApplications->isEmpty())
                                        @foreach($nestedSubApplications as $nested)
                                            <tr class="border-bottom align-top">
                                                <td class="fw-semibold">{{ $nested->country_name ?? '—' }}</td>
                                                <td><span class="badge badge-custom badge-gradient-primary">{{ $nested->aipt_ref ?? '—' }}</span></td>
                                                <td>
                                                    <div class="small">{{ $nested->filing_no ?? '—' }}</div>
                                                    <div class="small text-muted">{{ $nested->filing_date ? \Carbon\Carbon::parse($nested->filing_date)->format('M d, Y') : '—' }}</div>
                                                </td>
                                                <td><span class="badge bg-light text-dark">{{ $nested->route ?? '—' }}</span></td>
                                                @if(isset($nested->application_status))
                                                    <td><span class="badge badge-custom badge-gradient-success">{{ \Modules\ClientPortal\Support\PortalLabels::choice($nested->application_status) }}</span></td>
                                                @endif
                                            </tr>
                                        @endforeach
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-globe text-muted fa-2x mb-2"></i>
                            <p class="text-muted mb-0 small">{{ __('clientportal::portal.no_sub_applications') }}</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <!-- Second row: Notes full width -->
    <div class="row g-4 mt-0">
        <!-- Client Notes -->
        <div class="col-12">
            <div class="card-custom h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-sticky-note me-2"></i>{{ __('clientportal::portal.my_notes') }}</h5>
                    <button class="btn btn-sm btn-gradient" data-bs-toggle="modal" data-bs-target="#addNoteModal">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
                <div class="card-body" style="max-height: 300px; overflow-y: auto;">
                    @forelse($notes as $note)
                        <div class="mb-3 pb-3 border-bottom">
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
                    @empty
                        <div class="text-center py-4">
                            <i class="fas fa-inbox text-muted fa-2x mb-2"></i>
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
                <input type="hidden" name="related_type" value="patent">
                <input type="hidden" name="related_id" value="{{ $patent->id }}">
                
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

