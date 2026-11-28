{{-- Read-only suggested solutions with a checkbox. Wording cannot be edited. --}}
@php
    $standaloneForm = $standaloneForm ?? false;
    $items = $ticket->suggestedSolutionItems();
    if (! $standaloneForm && old('suggested_solutions_present')) {
        $posted = old('suggested_solution_checks', []);
        $items = $ticket->withSuggestedSolutionChecks(is_array($posted) ? $posted : []);
    }
    $canToggle = ! $standaloneForm || (auth()->user() && auth()->user()->can('secretary-ticket-edit'));
    $idPrefix = $standaloneForm ? 'show-suggested-solution' : 'edit-suggested-solution';
@endphp

@if($items !== [] || ! $standaloneForm)
<div class="mb-3" id="suggested-solutions-group">
    <div class="ticket-section-title text-uppercase small text-muted mb-2">{{ __('Suggested solutions') }}</div>
    @if($items === [])
        <p class="text-muted mb-0">{{ __('No suggested solutions.') }}</p>
    @else
        @if($standaloneForm && $canToggle)
            <form method="POST" action="{{ route('secretary.tickets.suggested-solutions', $ticket) }}" id="suggested-solutions-check-form">
                @csrf
        @elseif(! $standaloneForm)
            <input type="hidden" name="suggested_solutions_present" value="1">
        @endif
        <div class="suggested-solutions-checklist border rounded p-3">
            @foreach($items as $index => $item)
                <div class="custom-control custom-checkbox {{ $loop->last ? 'mb-0' : 'mb-2' }}">
                    <input type="checkbox"
                           class="custom-control-input"
                           name="suggested_solution_checks[]"
                           id="{{ $idPrefix }}-{{ $index }}"
                           value="{{ $index }}"
                           @checked($item['checked'])
                           @disabled(! $canToggle)
                           @if($standaloneForm && $canToggle) onchange="this.form.submit()" @endif>
                    <label class="custom-control-label" for="{{ $idPrefix }}-{{ $index }}" dir="auto">{{ $item['text'] }}</label>
                </div>
            @endforeach
        </div>
        @if($standaloneForm && $canToggle)
            </form>
        @endif
    @endif
</div>
@endif
