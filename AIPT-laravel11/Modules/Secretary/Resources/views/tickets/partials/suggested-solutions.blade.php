@php
    $posted = old('suggested_solutions', isset($ticket) ? ($ticket->suggested_solutions ?? []) : []);
    $rows = [];
    if (is_string($posted)) {
        $plain = trim(html_entity_decode(strip_tags($posted)));
        if ($plain !== '') {
            $rows[] = ['text' => $plain, 'checked' => false];
        }
    } elseif (is_array($posted)) {
        foreach ($posted as $line) {
            if (is_string($line)) {
                $rows[] = ['text' => $line, 'checked' => false];
                continue;
            }
            if (! is_array($line)) {
                continue;
            }
            $rows[] = [
                'text' => (string) ($line['text'] ?? ''),
                'checked' => filter_var($line['checked'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }
    }
    if ($rows === []) {
        $rows[] = ['text' => '', 'checked' => false];
    }
@endphp

<div class="form-group" id="suggested-solutions-group">
    <label class="d-block">{{ __('Suggested solutions') }}</label>
    <small class="form-text text-muted d-block mb-2">
        {{ __('Write one solution per box. Tick it if it applies, and add another when you need more.') }}
    </small>
    <input type="hidden" name="suggested_solutions_present" value="1">
    <div id="suggested-solution-rows">
        @foreach($rows as $index => $row)
            <div class="suggested-solution-row mb-2">
                <div class="d-flex align-items-start">
                    <div class="custom-control custom-checkbox mt-4 mr-2">
                        <input type="checkbox"
                               class="custom-control-input"
                               name="suggested_solutions[{{ $index }}][checked]"
                               id="suggested-solution-check-{{ $index }}"
                               value="1"
                               @checked($row['checked'])>
                        <label class="custom-control-label" for="suggested-solution-check-{{ $index }}"></label>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="mb-0" for="suggested-solution-{{ $index }}">{{ __('Suggested solution') }} {{ $index + 1 }}</label>
                            <button type="button" class="btn btn-link btn-sm text-danger p-0 remove-suggested-solution">&times; {{ __('Remove') }}</button>
                        </div>
                        <textarea name="suggested_solutions[{{ $index }}][text]"
                                  id="suggested-solution-{{ $index }}"
                                  rows="3"
                                  maxlength="1000"
                                  dir="auto"
                                  class="form-control @error('suggested_solutions') is-invalid @enderror @error('suggested_solutions.'.$index.'.text') is-invalid @enderror"
                                  placeholder="{{ __('Write a suggested solution…') }}">{{ $row['text'] }}</textarea>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
    <button type="button" class="btn btn-outline-secondary btn-sm" id="add-suggested-solution">
        <i class="fas fa-plus mr-1"></i>{{ __('Add another solution') }}
    </button>
    @error('suggested_solutions')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
    @error('suggested_solutions.*')
        <div class="invalid-feedback d-block">{{ $message }}</div>
    @enderror
</div>

@once
@push('scripts')
<script>
(function () {
    var label = @json(__('Suggested solution'));
    var placeholder = @json(__('Write a suggested solution…'));
    var removeLabel = @json(__('Remove'));

    function renumberSuggestedSolutions() {
        $('#suggested-solution-rows .suggested-solution-row').each(function (i) {
            var $row = $(this);
            $row.find('textarea').attr({
                name: 'suggested_solutions[' + i + '][text]',
                id: 'suggested-solution-' + i
            });
            $row.find('input[type="checkbox"]').attr({
                name: 'suggested_solutions[' + i + '][checked]',
                id: 'suggested-solution-check-' + i
            });
            $row.find('label.custom-control-label').attr('for', 'suggested-solution-check-' + i);
            $row.find('label').not('.custom-control-label').first().attr('for', 'suggested-solution-' + i).text(label + ' ' + (i + 1));
        });
    }

    $('#add-suggested-solution').on('click', function () {
        var index = $('#suggested-solution-rows .suggested-solution-row').length;
        var $row = $('<div class="suggested-solution-row mb-2"></div>');
        var $wrap = $('<div class="d-flex align-items-start"></div>');
        var $check = $('<div class="custom-control custom-checkbox mt-4 mr-2"></div>');
        $check.append($('<input type="checkbox" class="custom-control-input" value="1">').attr({
            name: 'suggested_solutions[' + index + '][checked]',
            id: 'suggested-solution-check-' + index
        }));
        $check.append($('<label class="custom-control-label"></label>').attr('for', 'suggested-solution-check-' + index));
        var $body = $('<div class="flex-grow-1"></div>');
        var $header = $('<div class="d-flex justify-content-between align-items-center mb-1"></div>');
        $header.append($('<label class="mb-0"></label>').attr('for', 'suggested-solution-' + index).text(label + ' ' + (index + 1)));
        $header.append($('<button type="button" class="btn btn-link btn-sm text-danger p-0 remove-suggested-solution"></button>').html('&times; ' + removeLabel));
        var $input = $('<textarea rows="3" class="form-control" maxlength="1000" dir="auto"></textarea>').attr({
            name: 'suggested_solutions[' + index + '][text]',
            id: 'suggested-solution-' + index,
            placeholder: placeholder
        });
        $body.append($header).append($input);
        $wrap.append($check).append($body);
        $row.append($wrap);
        $('#suggested-solution-rows').append($row);
        $input.trigger('focus');
    });

    $('#suggested-solution-rows').on('click', '.remove-suggested-solution', function () {
        var $rows = $('#suggested-solution-rows .suggested-solution-row');
        if ($rows.length <= 1) {
            $rows.find('textarea').val('');
            $rows.find('input[type="checkbox"]').prop('checked', false);
            return;
        }
        $(this).closest('.suggested-solution-row').remove();
        renumberSuggestedSolutions();
    });
})();
</script>
@endpush
@endonce
