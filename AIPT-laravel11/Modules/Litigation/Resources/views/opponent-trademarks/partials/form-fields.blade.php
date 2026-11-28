@php
    $entity = $opponentTrademark ?? null;
    $readOnly = $readOnly ?? false;
    $prefillCaseId = $prefillCaseId ?? null;
    $defaultCaseId = old('case_id', optional($entity)->case_id ?? $prefillCaseId);

    // Define logo URL and display path for both editable and read-only views.
    // Use basename() so we never duplicate OpponentImages/ in path (fixes 404 when logo_path contains folder).
    // Use relative paths for production compatibility (images stored in public_html/public/OpponentImages)
    $logoUrl = null;
    $logoPathDisplay = null;
    if (!empty($entity->logo_path)) {
        $logoFile = basename($entity->logo_path);
        if (file_exists('public/OpponentImages/'.$logoFile)) {
            $logoUrl = '/public/OpponentImages/'.$logoFile;
            $logoPathDisplay = 'public/OpponentImages/'.$logoFile;
        } elseif (file_exists('public/TradeMarksLogo/'.$logoFile)) {
            $logoUrl = '/public/TradeMarksLogo/'.$logoFile;
            $logoPathDisplay = 'public/TradeMarksLogo/'.$logoFile;
        }
    }
@endphp

<div class="row">
  <div class="col-md-4">
    <div class="form-group">
      <label>TM Name<span class="text-danger">*</span></label>
      <input type="text" name="opponent_name" class="form-control" value="{{ old('opponent_name', $entity->opponent_name ?? '') }}" {{ $readOnly ? 'disabled' : '' }} required>
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label>Filing Number</label>
      <input type="text" name="filing_no" class="form-control" value="{{ old('filing_no', $entity->filing_no ?? '') }}" {{ $readOnly ? 'disabled' : '' }}>
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label>Registration Number</label>
      <input type="text" name="reference" class="form-control" value="{{ old('reference', $entity->reference ?? '') }}" {{ $readOnly ? 'disabled' : '' }}>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-4">
    <div class="form-group">
      <label>Class</label>
      <input type="text" name="class" class="form-control" value="{{ old('class', $entity->class ?? '') }}" {{ $readOnly ? 'disabled' : '' }}>
    </div>
  </div>
  <div class="col-md-4">
    <div class="form-group">
      <label>Filing Date</label>
      <input type="date" name="filing_date" class="form-control" value="{{ old('filing_date', optional($entity)->filing_date ? \Carbon\Carbon::parse($entity->filing_date)->format('Y-m-d') : '') }}" {{ $readOnly ? 'disabled' : '' }}>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-6">
    <div class="form-group">
      <label>Applicant Name</label>
      <input type="text" name="opponent_representative" class="form-control" value="{{ old('opponent_representative', $entity->opponent_representative ?? '') }}" {{ $readOnly ? 'disabled' : '' }}>
    </div>
  </div>
  <div class="col-md-6">
    <div class="form-group">
      <label>Related Case</label>
      <select name="case_id" class="form-control select2" {{ $readOnly ? 'disabled' : '' }}>
        <option value="">Select case</option>
        @foreach($cases as $case)
          <option value="{{ $case->id }}" @selected(($defaultCaseId ?? null) == $case->id)>{{ $case->title }}</option>
        @endforeach
      </select>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="form-group">
      <label>Related Trademark</label>
      {{-- Options are searched over AJAX (litigation.opponent-trademarks.trademark-search); only the current value is rendered. --}}
      <select name="related_trademark_id" class="form-control {{ $readOnly ? 'select2' : 'select2-trademark-search' }}" style="width: 100%;"
              data-search-url="{{ route('litigation.opponent-trademarks.trademark-search') }}" {{ $readOnly ? 'disabled' : '' }}>
        <option value="">Select trademark</option>
        @if(!empty($selectedTrademark))
          <option value="{{ $selectedTrademark->id }}" selected>
            {{ $selectedTrademark->trademark_name }} ({{ $selectedTrademark->aiptref }})
          </option>
        @endif
      </select>
    </div>
  </div>
</div>

<div class="form-group">
  <label>Client Comments</label>
  <textarea name="client_comments" class="form-control" rows="4" {{ $readOnly ? 'disabled' : '' }}>{{ old('client_comments', $entity->client_comments ?? '') }}</textarea>
</div>

<div class="form-group">
  <label>Description</label>
  <textarea name="description" class="form-control" rows="5" {{ $readOnly ? 'disabled' : '' }}>{{ old('description', $entity->description ?? '') }}</textarea>
</div>

@unless($readOnly)
  <div class="row">
    <div class="col-md-6">
      <div class="form-group">
        <label>Logo</label>
        <input type="file" name="logo" class="form-control-file">
        @if($logoUrl)
          <div class="mt-3">
            <small class="d-block text-muted mb-1">Current preview:</small>
            <a href="{{ $logoUrl }}" target="_blank">
              <img src="{{ $logoUrl }}" alt="Opponent logo" style="width:200px;height:200px;object-fit:contain;border:1px solid #e5e7eb;border-radius:12px;background:#f8fafc;">
            </a>
            @if($logoPathDisplay)
              <small class="d-block text-muted mt-2 font-monospace">{{ $logoPathDisplay }}</small>
            @endif
          </div>
        @endif
      </div>
    </div>
    <div class="col-md-6">
      <div class="form-group">
        <label>Supporting Document</label>
        <input type="file" name="document" class="form-control-file">
        @if(!empty($entity->document_link))
          <small class="d-block mt-2">
            Current: <a href="{{ asset('storage/' . $entity->document_link) }}" target="_blank">Download document</a>
          </small>
        @endif
      </div>
    </div>
  </div>
@else
  <div class="row">
    <div class="col-md-6">
      <p><strong>Logo:</strong>
        @if($logoUrl)
          <a href="{{ $logoUrl }}" target="_blank">
            <img src="{{ $logoUrl }}" alt="Opponent logo" style="width:200px;height:200px;object-fit:contain;border:1px solid #e5e7eb;border-radius:12px;background:#f8fafc;">
          </a>
          @if($logoPathDisplay)
            <small class="d-block text-muted mt-2 font-monospace">{{ $logoPathDisplay }}</small>
          @endif
        @else
          <span class="text-muted">N/A</span>
        @endif
      </p>
    </div>
    <div class="col-md-6">
      <p><strong>Supporting Document:</strong>
        @if(!empty($entity->document_link))
          <a href="{{ asset('storage/' . $entity->document_link) }}" target="_blank">Open document</a>
        @else
          <span class="text-muted">N/A</span>
        @endif
      </p>
    </div>
  </div>
@endunless
