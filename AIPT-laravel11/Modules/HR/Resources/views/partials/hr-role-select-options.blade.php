@foreach(\Modules\HR\Support\HrRole::labels() as $value => $label)
    <option value="{{ $value }}" {{ old('hr_role', $selected ?? '') == $value ? 'selected' : '' }}>{{ $label }}</option>
@endforeach
