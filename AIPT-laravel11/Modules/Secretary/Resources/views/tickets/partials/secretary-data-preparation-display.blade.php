{{-- Read-only Secretary data preparation (same grid as edit form). Expects $ticket. --}}
@php
    $prep = is_array($ticket->secretary_data_preparation) ? $ticket->secretary_data_preparation : [];
    $team = $ticket->resolveSecretaryPrepTeam();
    $deptName = $prep['department_name'] ?? optional($ticket->department)->department_name;
    $serial = $prep['serial'] ?? $ticket->ticket_number;
    $descInPrep = $prep['ticket_description'] ?? $ticket->description;
    $teamHeaderClass = match ($team) {
        'clients' => 'prep-h-team-clients',
        'agents' => 'prep-h-team-agents',
        'general' => 'prep-h-team-general',
        default => 'prep-h-team-general',
    };
    $teamLabel = match ($team) {
        'clients' => __('Clients Team'),
        'agents' => __('Agents Team'),
        'general' => __('General'),
        default => '—',
    };
@endphp

@push('styles')
<style>
    .secretary-prep-display .secretary-prep-table { font-size: 0.9rem; border-collapse: collapse; width: 100%; }
    .secretary-prep-display .secretary-prep-table td { vertical-align: middle !important; border: 1px solid #333 !important; padding: 0.35rem 0.5rem !important; }
    .secretary-prep-display .prep-h-serial { background: #6f42c1; color: #fff; font-weight: 700; text-align: center; }
    .secretary-prep-display .prep-h-team-clients { background: #28a745; color: #fff; font-weight: 700; }
    .secretary-prep-display .prep-h-team-agents { background: #dc3545; color: #fff; font-weight: 700; }
    .secretary-prep-display .prep-h-team-general { background: #000000; color: #fff; font-weight: 700; }
    .secretary-prep-display .prep-h-dept { background: #ffc107; color: #212529; font-weight: 700; text-align: center; }
    .secretary-prep-display .prep-bg-reply { background: #f8e5d6; }
    .secretary-prep-display .prep-reply-value { background: #ffffff !important; color: #212529; }
    .secretary-prep-display .prep-bg-status { background: #a2b9e1; }
    .secretary-prep-display .prep-bg-problem { background: #f8e5d6; }
    .secretary-prep-display .prep-bg-blue { background: #a2b9e1; }
    .secretary-prep-display .prep-label-main { font-weight: 600; color: #6f42c1; text-align: center; }
    .secretary-prep-display .prep-label-sub { color: #6f42c1; font-size: 0.85rem; }
    .secretary-prep-display .prep-client-head { background: #a2b9e1; font-weight: 700; color: #6f42c1; }
    .secretary-rich-text p:last-child { margin-bottom: 0; }
    .secretary-rich-text table { width: 100%; border-collapse: collapse; }
    .secretary-rich-text td, .secretary-rich-text th { border: 1px solid #dee2e6; padding: 0.25rem 0.4rem; }
</style>
@endpush

<div class="card secretary-card secretary-prep-display mb-4">
    <div class="card-header">
        <h5 class="card-title mb-0">
            <i class="fas fa-table mr-2"></i>{{ __('Secretary data preparation') }}
        </h5>
    </div>
    <div class="card-body">
        <div class="mb-3">
            <div class="ticket-section-title text-uppercase small text-muted mb-1">{{ __('Ticket description') }}</div>
            <div class="ticket-desc-panel border rounded p-3 secretary-rich-text">
                {!! \App\Support\HtmlSanitizer::forDisplay($descInPrep) !!}
            </div>
        </div>
        @include('secretary::tickets.partials.suggested-solutions-checklist', [
            'ticket' => $ticket,
            'standaloneForm' => true,
        ])
        @if(empty($team))
            <p class="text-muted mb-0">{{ __('No secretary preparation team / table has been saved yet. Choose Agents, Clients, or General on Edit ticket and save.') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-bordered secretary-prep-table mb-2 w-100">
                    <tbody>
                        <tr class="prep-h-serial">
                            <td colspan="3">{{ __('Serial Number') }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-center font-weight-bold">{{ $serial }}</td>
                        </tr>
                        <tr class="{{ $teamHeaderClass }}">
                            <td colspan="2">{{ __('Agents Team') }} / {{ __('Clients Team') }} / {{ __('General') }}</td>
                            <td>{{ $teamLabel }}</td>
                        </tr>
                        <tr class="prep-h-dept">
                            <td colspan="3">{{ __('Department') }}</td>
                        </tr>
                        <tr>
                            <td colspan="3" class="text-center py-2 font-weight-bold">{{ $deptName ?: '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="table-responsive">
                <table class="table table-bordered secretary-prep-table mb-0 w-100">
                    <tbody>
                        @if($team === 'clients')
                            @include('secretary::tickets.partials.secretary-prep-rows-readonly', [
                                'block' => $prep['c'] ?? [],
                                'partyKind' => 'clients',
                                'partyLabel' => __("Client's"),
                            ])
                        @elseif($team === 'agents')
                            @include('secretary::tickets.partials.secretary-prep-rows-readonly', [
                                'block' => $prep['a'] ?? [],
                                'partyKind' => 'agents',
                                'partyLabel' => __("Agent's"),
                            ])
                        @else
                            @include('secretary::tickets.partials.secretary-prep-rows-readonly', [
                                'block' => $prep['g'] ?? [],
                                'partyKind' => 'general',
                                'partyLabel' => __('General'),
                            ])
                        @endif
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
