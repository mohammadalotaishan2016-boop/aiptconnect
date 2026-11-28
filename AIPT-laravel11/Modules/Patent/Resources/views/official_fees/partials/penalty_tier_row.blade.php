<tr>
    <td>
        <input type="number" name="penalty_tiers[{{ $index }}][from]" class="form-control form-control-sm"
            min="1" value="{{ old("penalty_tiers.$index.from", $tier['from'] ?? 1) }}" required>
    </td>
    <td>
        <input type="number" name="penalty_tiers[{{ $index }}][to]" class="form-control form-control-sm"
            min="1" placeholder="∞" value="{{ old("penalty_tiers.$index.to", $tier['to'] ?? '') }}">
    </td>
    <td>
        <select name="penalty_tiers[{{ $index }}][type]" class="form-select form-select-sm penalty-tier-type">
            @foreach([
                'multiplier' => 'Multiplier (× base fee)',
                'surcharge_percent' => 'Surcharge % on base',
                'fixed_surcharge' => 'Fixed surcharge (+amount on base)',
                'total_fee' => 'Fixed total (exact amount due, replaces base)',
            ] as $val => $label)
                <option value="{{ $val }}" {{ old("penalty_tiers.$index.type", $tier['type'] ?? 'multiplier') === $val ? 'selected' : '' }}>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </td>
    <td>
        <input type="number" name="penalty_tiers[{{ $index }}][value]" class="form-control form-control-sm penalty-tier-value"
            step="0.01" min="0" value="{{ old("penalty_tiers.$index.value", $tier['value'] ?? 1) }}" required>
        <small class="text-muted penalty-value-hint"></small>
    </td>
    <td>
        <input type="text" name="penalty_tiers[{{ $index }}][label]" class="form-control form-control-sm"
            placeholder="{{ __('e.g. Doubled fee') }}" value="{{ old("penalty_tiers.$index.label", $tier['label'] ?? '') }}">
    </td>
    <td class="text-center">
        <button type="button" class="btn btn-outline-danger btn-sm remove-penalty-tier" title="{{ __('Remove tier') }}">
            <i class="fas fa-trash"></i>
        </button>
    </td>
</tr>
