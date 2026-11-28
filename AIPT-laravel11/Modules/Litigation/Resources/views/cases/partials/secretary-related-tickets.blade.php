{{--
  Secretary tickets for this case: direct (related_litigation_id), or via synced TMs/patents/nested cases (li_cases_ids), or opponent TMs.
  Expects: $case (object with id), $secretaryRelatedTickets (collection).
--}}
@php
    $tickets = $secretaryRelatedTickets ?? collect();
@endphp

<div class="form-card">
    <div class="form-card-header d-flex justify-content-between align-items-center flex-wrap">
        <div class="d-flex align-items-center flex-wrap">
            <i class="fas fa-tasks" style="font-size: 1.4rem;"></i>
            <h3 class="mb-0 ml-2">Related secretary tickets</h3>
            @if ($tickets->isNotEmpty())
                <span class="badge badge-secondary ml-2">{{ $tickets->count() }}</span>
            @endif
        </div>
        @can('secretary-ticket-create')
        <a href="{{ route('secretary.tickets.create', ['related_type' => 'litigation', 'related_id' => $case->id]) }}"
           class="btn btn-sm btn-modern mt-2 mt-md-0"
           style="background: var(--success-gradient); color: white;">
            <i class="fas fa-plus mr-1"></i>New secretary ticket
        </a>
        @endcan
    </div>
    <div class="form-card-body">
        @if ($tickets->isEmpty())
            <p class="text-muted mb-0">
                <i class="fas fa-info-circle mr-1"></i>No secretary tickets are linked to this case or its related matters yet.
            </p>
        @else
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Ticket #</th>
                            <th>Title</th>
                            <th>Source</th>
                            <th>Status</th>
                            <th>Priority</th>
                            <th>Creator</th>
                            <th>Assignee</th>
                            <th>Department</th>
                            <th>Created</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tickets as $st)
                            <tr>
                                <td>
                                    <span class="badge badge-secondary">{{ $st->ticket_number }}</span>
                                </td>
                                <td>{{ \Illuminate\Support\Str::limit($st->title, 60) }}</td>
                                <td>
                                    @if ((int) $st->related_litigation_id === (int) $case->id)
                                        <span class="badge badge-primary" title="Linked to this case">This case</span>
                                    @elseif ($st->related_litigation_id && (int) $st->related_litigation_id !== (int) $case->id)
                                        <span class="badge badge-secondary" title="Linked litigation matter">Lit. #{{ $st->related_litigation_id }}</span>
                                    @elseif ($st->related_trademark_id)
                                        <span class="badge badge-info" title="Trademark">TM #{{ $st->related_trademark_id }}</span>
                                    @elseif ($st->related_patent_id)
                                        <span class="badge badge-warning text-dark" title="Patent">Patent #{{ $st->related_patent_id }}</span>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge badge-{{ $st->status_color }}">
                                        {{ ucfirst(str_replace('_', ' ', $st->status)) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-{{ $st->priority_color }}">
                                        {{ ucfirst($st->priority) }}
                                    </span>
                                </td>
                                <td>{{ $st->creator->name ?? '—' }}</td>
                                <td>{{ $st->assignee->name ?? '—' }}</td>
                                <td>{{ optional($st->department)->name ?: '—' }}</td>
                                <td>
                                    <small class="text-muted">{{ $st->created_at->format('M d, Y') }}</small>
                                </td>
                                <td class="text-nowrap">
                                    @can('secretary-ticket-list')
                                        <a href="{{ route('secretary.tickets.show', $st->id) }}"
                                           class="btn btn-sm btn-outline-primary"
                                           target="_blank" rel="noopener">
                                            <i class="fas fa-external-link-alt mr-1"></i>Open
                                        </a>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
