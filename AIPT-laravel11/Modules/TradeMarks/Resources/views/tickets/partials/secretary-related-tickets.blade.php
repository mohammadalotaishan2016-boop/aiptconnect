{{--
  Secretary module tickets linked to this trademark (sec_tickets.related_trademark_id).
  Included from resources/views/tickets/edit.blade.php
--}}
@php
    $tickets = $secretaryRelatedTickets ?? collect();
@endphp

<div class="card-modern">
    <div class="card-header-modern d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <i class="fas fa-clipboard-list mr-2"></i>
            Related secretary tickets
        </div>
        @isset($trademarkstkt[0])
            <a href="{{ route('secretary.tickets.create', ['related_type' => 'trademark', 'related_id' => $trademarkstkt[0]->id]) }}"
               class="btn btn-sm btn-modern"
               style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); color: white;">
                <i class="fas fa-plus mr-1"></i>New secretary ticket
            </a>
        @endisset
    </div>
    <div class="card-body p-4">
        @if($tickets->isEmpty())
            <p class="text-muted mb-0">
                <i class="fas fa-info-circle mr-1"></i>No secretary tickets are linked to this trademark yet.
            </p>
        @else
            <div class="table-responsive">
                <table class="table table-modern table-hover mb-0">
                    <thead>
                        <tr>
                            <th>Ticket #</th>
                            <th>Title</th>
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
                        @foreach($tickets as $st)
                            <tr>
                                <td>
                                    <span class="badge badge-secondary">{{ $st->ticket_number }}</span>
                                </td>
                                <td>{{ \Illuminate\Support\Str::limit($st->title, 60) }}</td>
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
                                           class="btn btn-sm btn-info-modern btn-modern"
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
