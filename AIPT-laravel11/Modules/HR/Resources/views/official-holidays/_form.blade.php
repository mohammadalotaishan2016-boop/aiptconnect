<form action="{{ $action }}" method="POST">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div class="mb-3">
        <label for="name_en" class="form-label">Name (English) <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="name_en" name="name_en" value="{{ old('name_en', $holiday?->name_en) }}" required>
    </div>
    <div class="mb-3">
        <label for="name_ar" class="form-label">الاسم (عربي) <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="name_ar" name="name_ar" dir="rtl" value="{{ old('name_ar', $holiday?->name_ar) }}" required>
    </div>
    <div class="row">
        <div class="col-6 mb-3">
            <label for="start_date" class="form-label">From <span class="text-danger">*</span></label>
            <input type="date" class="form-control" id="start_date" name="start_date" value="{{ old('start_date', $holiday?->start_date?->format('Y-m-d')) }}" required>
        </div>
        <div class="col-6 mb-3">
            <label for="end_date" class="form-label">To</label>
            <input type="date" class="form-control" id="end_date" name="end_date" value="{{ old('end_date', $holiday?->end_date?->format('Y-m-d')) }}">
            <small class="text-muted">Empty = one day</small>
        </div>
    </div>
    <div class="mb-3">
        <label for="notes" class="form-label">Notes</label>
        <textarea class="form-control" id="notes" name="notes" rows="2">{{ old('notes', $holiday?->notes) }}</textarea>
    </div>
    <div class="form-check mb-3">
        <input type="hidden" name="is_active" value="0">
        <input class="form-check-input" type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $holiday?->is_active ?? true) ? 'checked' : '' }}>
        <label class="form-check-label" for="is_active">Active</label>
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save"></i> Save</button>
</form>
