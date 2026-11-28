{{--
  Secretary tickets for a patent application or a country / sub-application branch.
  Expects: $application (object with id), $secretaryRelatedTickets.
  Optional: $countryDetails — when set, "New ticket" targets patent_country_detail for this row.
--}}
@php
    $tickets = $secretaryRelatedTickets ?? collect();
    $newTicketRoute = isset($countryDetails)
        ? ['related_type' => 'patent_country_detail', 'related_id' => $countryDetails->id]
        : ['related_type' => 'patent', 'related_id' => $application->id];
@endphp

<div class="card shadow-sm border-0 mb-4">
    <div class="card-header bg-light d-flex justify-content-between align-items-center flex-wrap">
        <div class="d-flex align-items-center flex-wrap gap-2">
            <i class="fas fa-tasks text-primary"></i>
            <strong>{{ __('Related Secretary Tickets') }}</strong>
            @if ($tickets->isNotEmpty())
                <span class="badge bg-secondary">{{ $tickets->count() }}</span>
            @endif
        </div>
        @can('secretary-ticket-create')
            <a href="{{ route('secretary.tickets.create', $newTicketRoute) }}" class="btn btn-sm btn-primary">
                <i class="fas fa-plus mr-1"></i>{{ __('New secretary ticket') }}
            </a>
        @endcan
    </div>
    <div class="card-body">
        @if ($tickets->isEmpty())
            <p class="text-muted mb-0">
                <i class="fas fa-info-circle mr-1"></i>
                @if (isset($countryDetails))
                    No secretary tickets are linked to this country / sub-application branch yet.
                @else
                    No secretary tickets are linked to this patent application or its country records yet.
                @endif
            </p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Ticket #</th>
                            <th>{{ __('Title') }}</th>
                            <th>{{ __('Scope') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th>{{ __('Priority') }}</th>
                            <th>{{ __('Creator') }}</th>
                            <th>{{ __('Assignee') }}</th>
                            <th>{{ __('Department') }}</th>
                            <th>{{ __('Created') }}</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tickets as $st)
                            <tr>
                                <td><span class="badge bg-secondary">{{ $st->ticket_number }}</span></td>
                                <td>{{ \Illuminate\Support\Str::limit($st->title, 55) }}</td>
                                <td>
                                    @if ($st->related_patent_country_detail_id)
                                        <span class="badge bg-info text-dark">Country #{{ $st->related_patent_country_detail_id }}</span>
                                    @else
                                        <span class="badge bg-light text-dark border">{{ __('Application') }}</span>
                                    @endif
                                </td>
                                <td>
                                    <span class="badge bg-{{ $st->status_color }}">
                                        {{ ucfirst(str_replace('_', ' ', $st->status)) }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $st->priority_color }}">{{ ucfirst($st->priority) }}</span>
                                </td>
                                <td>{{ $st->creator->name ?? '—' }}</td>
                                <td>{{ $st->assignee->name ?? '—' }}</td>
                                <td>{{ optional($st->department)->name ?: '—' }}</td>
                                <td><small class="text-muted">{{ $st->created_at->format('M d, Y') }}</small></td>
                                <td class="text-nowrap">
                                    @can('secretary-ticket-list')
                                        <a href="{{ route('secretary.tickets.show', $st->id) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">
                                            <i class="fas fa-external-link-alt mr-1"></i>{{ __('Open') }}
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
