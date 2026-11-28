@php
    $u = $systemUpdate ?? null;
    $moduleOptions = $moduleOptions ?? \App\Models\SystemUpdate::availableModuleOptions();
    $selectedModules = old('module_label', $u ? $u->moduleLabels() : []);
    if (is_string($selectedModules)) {
        $selectedModules = [$selectedModules];
    }
    $selectedModules = is_array($selectedModules) ? $selectedModules : [];
@endphp
<div class="form-group">
    <label>Title <span class="text-danger">*</span></label>
    <input type="text" name="title" class="form-control" required maxlength="255"
           value="{{ old('title', $u->title ?? '') }}">
</div>
<div class="form-group">
    <label for="module_label">Module label</label>
    <select name="module_label[]" id="module_label" class="form-control select2" multiple
            data-placeholder="Select one or more modules">
        @foreach($moduleOptions as $option)
            <option value="{{ $option }}" {{ in_array($option, $selectedModules, true) ? 'selected' : '' }}>
                {{ $option }}
            </option>
        @endforeach
    </select>
    <small class="form-text text-muted">You can select multiple modules. Use System-wide for global updates.</small>
</div>
<div class="form-group">
    <label>Summary <span class="text-danger">*</span> <small class="text-muted">(shown in the popup)</small></label>
    <textarea name="summary" class="form-control" rows="3" required maxlength="500">{{ old('summary', $u->summary ?? '') }}</textarea>
</div>
<div class="form-group">
    <label>Full explanation <span class="text-danger">*</span></label>
    <textarea name="body" class="form-control" rows="12" required
              placeholder="WHAT&#10;...&#10;&#10;WHY&#10;...&#10;&#10;WHERE&#10;...&#10;&#10;WHAT YOU DO&#10;...&#10;&#10;WHAT DOES NOT CHANGE&#10;...">{{ old('body', $u->body ?? '') }}</textarea>
</div>
<div class="form-row">
    <div class="form-group col-md-4">
        <div class="custom-control custom-checkbox mt-2">
            <input type="hidden" name="requires_acknowledgement" value="0">
            <input type="checkbox" class="custom-control-input" id="requires_acknowledgement"
                   name="requires_acknowledgement" value="1"
                   {{ old('requires_acknowledgement', $u->requires_acknowledgement ?? true) ? 'checked' : '' }}>
            <label class="custom-control-label" for="requires_acknowledgement">
                Require user confirmation
            </label>
        </div>
    </div>
    <div class="form-group col-md-4">
        <div class="custom-control custom-checkbox mt-2">
            <input type="hidden" name="is_published" value="0">
            <input type="checkbox" class="custom-control-input" id="is_published"
                   name="is_published" value="1"
                   {{ old('is_published', $u->is_published ?? false) ? 'checked' : '' }}>
            <label class="custom-control-label" for="is_published">
                Publish now
            </label>
        </div>
    </div>
    <div class="form-group col-md-4">
        <label>Published at</label>
        <input type="datetime-local" name="published_at" class="form-control"
               value="{{ old('published_at', isset($u) && $u->published_at ? $u->published_at->format('Y-m-d\TH:i') : '') }}">
    </div>
</div>
