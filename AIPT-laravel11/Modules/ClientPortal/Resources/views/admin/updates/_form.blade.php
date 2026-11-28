@php
    $update = $update ?? null;
    $selectedIds = old('client_ids', $selectedIds ?? []);
    $selectedIds = array_map('intval', (array) $selectedIds);
    $audience = old('audience', $update->audience ?? (count($selectedIds) ? 'selected' : 'all'));
@endphp

<div class="mb-3">
    <label class="form-label" for="updateTitle">Title <span class="text-danger">*</span></label>
    <input type="text" name="title" id="updateTitle" class="form-control" required maxlength="255"
           value="{{ old('title', $update->title ?? '') }}">
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label class="form-label" for="sectionLabel">PDF section</label>
        <input type="text" name="section_label" id="sectionLabel" class="form-control" maxlength="255"
               value="{{ old('section_label', $update->section_label ?? 'العلامات التجارية') }}"
               placeholder="العلامات التجارية">
        <div class="form-text">Optional label stored with the update. It is not printed on the PDF.</div>
    </div>
    <div class="col-md-6 mb-3">
        <label class="form-label" for="countryId">PDF country</label>
        <select name="country_id" id="countryId" class="form-control">
            <option value=""></option>
            @foreach($countries ?? [] as $country)
                <option value="{{ $country->id }}" {{ (string) old('country_id', $update->country_id ?? '') === (string) $country->id ? 'selected' : '' }}>
                    {{ $country->bulletin_label }}
                </option>
            @endforeach
        </select>
        <div class="form-text">Printed as its own cell, next to a separate cell for the flag.</div>
    </div>
</div>

<div class="mb-3">
    <label class="form-label d-block">Who should see this</label>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="audience" id="audienceAll" value="all"
               {{ $audience === 'all' ? 'checked' : '' }}>
        <label class="form-check-label" for="audienceAll">All clients, including accounts created later</label>
    </div>
    <div class="form-check">
        <input class="form-check-input" type="radio" name="audience" id="audienceSelected" value="selected"
               {{ $audience === 'selected' ? 'checked' : '' }}>
        <label class="form-check-label" for="audienceSelected">One client, or a chosen group</label>
    </div>
</div>

<div id="clientPicker" class="mb-3 {{ $audience === 'selected' ? '' : 'd-none' }}">
    <label class="form-label" for="clientIds">Clients</label>
    <select name="client_ids[]" id="clientIds" class="form-control" multiple>
        @foreach($clients as $client)
            @php
                $label = $client->company_name ?: $client->username;
            @endphp
            <option value="{{ $client->id }}" {{ in_array((int) $client->id, $selectedIds, true) ? 'selected' : '' }}>
                {{ $label }} — {{ $client->email }}{{ $client->status ? '' : ' (Inactive)' }}
            </option>
        @endforeach
    </select>
    @error('client_ids')
        <div class="text-danger small mt-1">{{ $message }}</div>
    @enderror
</div>

<div class="mb-3">
    <label class="form-label" for="updateSummary">Summary <span class="text-danger">*</span> <small class="text-muted">(shown in the popup)</small></label>
    <textarea name="summary" id="updateSummary" class="form-control" rows="3" required maxlength="500">{{ old('summary', $update->summary ?? '') }}</textarea>
</div>

<div class="mb-3">
    <label class="form-label" for="updateBody">Full explanation <span class="text-danger">*</span></label>
    <textarea name="body" id="updateBody" class="form-control" rows="12" required
              placeholder="WHAT&#10;...&#10;&#10;WHY&#10;...&#10;&#10;WHAT THE CLIENT DOES&#10;...">{{ old('body', $update->body ?? '') }}</textarea>
</div>

<div class="row">
    <div class="col-md-4">
        <div class="form-check mt-2">
            <input type="hidden" name="requires_acknowledgement" value="0">
            <input class="form-check-input" type="checkbox" name="requires_acknowledgement" id="requiresAck" value="1"
                   {{ old('requires_acknowledgement', $update->requires_acknowledgement ?? true) ? 'checked' : '' }}>
            <label class="form-check-label" for="requiresAck">Require confirmation</label>
        </div>
    </div>
    <div class="col-md-4">
        <div class="form-check mt-2">
            <input type="hidden" name="is_published" value="0">
            <input class="form-check-input" type="checkbox" name="is_published" id="publishNow" value="1"
                   {{ old('is_published', $update->is_published ?? false) ? 'checked' : '' }}>
            <label class="form-check-label" for="publishNow">Publish now</label>
        </div>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="publishedAt">Published at</label>
        <input type="datetime-local" name="published_at" id="publishedAt" class="form-control"
               value="{{ old('published_at', isset($update) && $update->published_at ? $update->published_at->format('Y-m-d\TH:i') : '') }}">
    </div>
</div>

<script>
(function () {
    var all = document.getElementById('audienceAll');
    var selected = document.getElementById('audienceSelected');
    var picker = document.getElementById('clientPicker');

    function syncPicker() {
        if (!picker) return;
        var show = selected && selected.checked;
        picker.classList.toggle('d-none', !show);
        if (show && window.jQuery && jQuery.fn.select2) {
            var $clients = jQuery('#clientIds');
            if ($clients.length && !$clients.hasClass('select2-hidden-accessible')) {
                $clients.select2({
                    width: '100%',
                    placeholder: 'Search clients',
                    closeOnSelect: false
                });
            }
        }
    }

    if (all) all.addEventListener('change', syncPicker);
    if (selected) selected.addEventListener('change', syncPicker);
})();
</script>
