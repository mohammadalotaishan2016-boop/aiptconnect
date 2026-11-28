{{-- PDF block: same grid as web (DomPDF). Expects $ticket. --}}
@php
    $prep = is_array($ticket->secretary_data_preparation) ? $ticket->secretary_data_preparation : [];
    $team = $ticket->resolveSecretaryPrepTeam();
    $deptName = $prep['department_name'] ?? optional($ticket->department)->department_name;
    $serial = $prep['serial'] ?? $ticket->ticket_number;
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

@if(!empty($team))
    {{-- Form grid only (no ticket description): matches print layout. --}}
    <table class="prep-pdf-table prep-pdf-unified" width="100%" cellspacing="0" cellpadding="0">
        <tbody>
            <tr class="prep-h-serial">
                <td colspan="3">{{ __('Serial Number') }}</td>
            </tr>
            <tr class="prep-pdf-serial-body">
                <td colspan="3">{{ $serial }}</td>
            </tr>
            <tr class="{{ $teamHeaderClass }}">
                <td colspan="2">{{ __('Agents Team') }} / {{ __('Clients Team') }} / {{ __('General') }}</td>
                <td>{{ $teamLabel }}</td>
            </tr>
            <tr class="prep-h-dept">
                <td colspan="3">{{ __('Department') }}</td>
            </tr>
            <tr class="prep-pdf-dept-value">
                <td colspan="3">{{ $deptName ?: '—' }}</td>
            </tr>
            @if($team === 'clients')
                @include('secretary::tickets.partials.secretary-prep-rows-readonly', [
                    'block' => ($prep['c'] ?? []),
                    'partyKind' => 'clients',
                    'partyLabel' => __("Client's"),
                    'pdfMode' => true,
                ])
            @elseif($team === 'agents')
                @include('secretary::tickets.partials.secretary-prep-rows-readonly', [
                    'block' => $prep['a'] ?? [],
                    'partyKind' => 'agents',
                    'partyLabel' => __("Agent's"),
                    'pdfMode' => true,
                ])
            @else
                @include('secretary::tickets.partials.secretary-prep-rows-readonly', [
                    'block' => $prep['g'] ?? [],
                    'partyKind' => 'general',
                    'partyLabel' => __('General'),
                    'pdfMode' => true,
                ])
            @endif
        </tbody>
    </table>
@endif
