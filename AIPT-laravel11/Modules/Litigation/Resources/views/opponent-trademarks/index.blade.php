<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Opponent Trademarks - Litigation</title>
  @include('litigation::layouts.headerscript')
  @include('litigation::opponent-trademarks.partials.styles')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  @include('litigation::layouts.navbar')
  @include('litigation::layouts.sidebar')

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="page-header-modern">
          <div class="d-flex justify-content-between flex-wrap">
            <div>
              <h1 class="mb-1"><i class="fas fa-balance-scale mr-2"></i>Opponent Trademarks</h1>
              <p class="mb-0">Monitor and manage opponent filings linked to your litigation cases.</p>
            </div>
            <div class="text-right">
              <a href="{{ route('litigation.opponent-trademarks.create') }}" class="btn btn-light btn-lg">
                <i class="fas fa-plus-circle mr-1"></i>Create Opponent Trademark
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <div class="section-card">
          <div class="d-flex justify-content-between flex-wrap align-items-center mb-3">
            @php
              $showTrashed = $showTrashed ?? false;
              $caseFilter = $caseFilter ?? null;
              $caseQuery = request('case_id') ? ['case_id' => request('case_id')] : [];
            @endphp
            <form method="GET" class="form-inline">
              @if(request('case_id'))
                <input type="hidden" name="case_id" value="{{ request('case_id') }}">
              @endif
              <div class="input-group">
                <input type="search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Search opponent name, reference, filing no.">
                <div class="input-group-append">
                  <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
                </div>
              </div>
            </form>
            <div class="btn-group">
              <a href="{{ route('litigation.opponent-trademarks.index', $caseQuery) }}" class="btn btn-outline-secondary {{ !$showTrashed ? 'active' : '' }}">Active</a>
              <a href="{{ route('litigation.opponent-trademarks.trashed', $caseQuery) }}" class="btn btn-outline-secondary {{ $showTrashed ? 'active' : '' }}">Trashed</a>
            </div>
          </div>

          @if(!empty($caseFilter))
            <div class="alert alert-info d-flex justify-content-between align-items-center">
              <span>
                Filtering by case:
                <strong>{{ $caseFilter->title }}</strong>
              </span>
              <div>
                <a href="{{ route('litigation.opponent-trademarks.index') }}" class="btn btn-sm btn-light">
                  Clear Filter
                </a>
              </div>
            </div>
          @endif

          <div class="table-responsive">
            <table class="table table-striped table-modern align-middle">
              <thead>
                <tr>
                  <th>Logo</th>
                  <th>TM Name</th>
                  <th>Filing Number</th>
                  <th>Registration Number</th>
                  <th>Class</th>
                  <th>Applicant Name</th>
                  <th>Related Case</th>
                  <th>Related Trademark</th>
                  <th class="text-right">Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse($trademarks as $opponent)
                  <tr>
                    @php
                      // Use relative paths for production compatibility (images stored in public_html/public/OpponentImages)
                      $logoUrl = null;
                      if ($opponent->logo_path) {
                          $logoFile = basename($opponent->logo_path);
                          if (file_exists('public/OpponentImages/' . $logoFile)) {
                              $logoUrl = '/public/OpponentImages/' . $logoFile;
                          } elseif (file_exists('public/TradeMarksLogo/' . $logoFile)) {
                              $logoUrl = '/public/TradeMarksLogo/' . $logoFile;
                          }
                      }
                    @endphp
                    <td class="logo-cell text-center">
                      @if($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $opponent->opponent_name }}">
                      @else
                        <span class="text-muted">No logo</span>
                      @endif
                    </td>
                    <td><strong>{{ $opponent->opponent_name }}</strong></td>
                    <td>{{ $opponent->filing_no ?? '—' }}</td>
                    <td>{{ $opponent->reference ?? '—' }}</td>
                    <td>{{ $opponent->class ?? '—' }}</td>
                    <td>{{ $opponent->opponent_representative ?? '—' }}</td>
                    <td>{{ optional($opponent->case)->title ?? '—' }}</td>
                    <td>{{ optional($opponent->relatedTrademark)->trademark_name ? optional($opponent->relatedTrademark)->trademark_name . ' (' . optional($opponent->relatedTrademark)->aiptref . ')' : '—' }}</td>
                    <td class="text-right">
                      <div class="btn-group">
                        <a href="{{ route('litigation.opponent-trademarks.show', $opponent->id) }}" class="btn btn-sm btn-outline-secondary" title="View">
                          <i class="fas fa-eye"></i>
                        </a>
                        <a href="{{ route('litigation.opponent-trademarks.edit', $opponent->id) }}" class="btn btn-sm btn-outline-primary" title="Edit">
                          <i class="fas fa-edit"></i>
                        </a>
                        @if(!$opponent->case_id || (request('case_id') && $opponent->case_id != request('case_id')))
                          <button type="button" class="btn btn-sm btn-outline-info sync-to-case-btn" 
                                  data-opponent-id="{{ $opponent->id }}" 
                                  data-case-id="{{ request('case_id') }}"
                                  title="Sync to Case">
                            <i class="fas fa-link"></i>
                          </button>
                        @endif
                        @if($showTrashed)
                          <form method="POST" action="{{ route('litigation.opponent-trademarks.restore', $opponent->id) }}" class="d-inline">
                            @csrf
                            <button class="btn btn-sm btn-outline-success" onclick="return confirm('Restore this record?')"><i class="fas fa-undo"></i></button>
                          </form>
                          <form method="POST" action="{{ route('litigation.opponent-trademarks.force-delete', $opponent->id) }}" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Permanently delete this record?')"><i class="fas fa-trash"></i></button>
                          </form>
                        @else
                          <form method="POST" action="{{ route('litigation.opponent-trademarks.delete', $opponent->id) }}" class="d-inline">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" onclick="return confirm('Move to trash?')"><i class="fas fa-trash"></i></button>
                          </form>
                        @endif
                      </div>
                    </td>
                  </tr>
                @empty
                  <tr>
                    <td colspan="9" class="text-center text-muted py-4">No opponent trademarks found.</td>
                  </tr>
                @endforelse
              </tbody>
            </table>
          </div>

          <div class="mt-3">
            {{ $trademarks->withQueryString()->links() }}
          </div>
        </div>
      </div>
    </section>
  </div>

  @include('litigation::layouts.footer')
  <aside class="control-sidebar control-sidebar-dark"></aside>
</div>

@include('litigation::layouts.footerscript')
<script>
  $('.select2').select2({ theme: 'bootstrap4' });
  
  // Sync Opponent Trademark to Case
  $(document).on('click', '.sync-to-case-btn', function() {
    var opponentId = $(this).data('opponent-id');
    var caseId = $(this).data('case-id');
    
    if (!caseId) {
      // Prompt for case ID if not provided
      caseId = prompt('Enter Case ID to sync this opponent trademark to:');
      if (!caseId || isNaN(caseId)) {
        alert('Invalid Case ID');
        return;
      }
    }
    
    if (!confirm('Sync this opponent trademark to case #' + caseId + '?')) {
      return;
    }
    
    var btn = $(this);
    var originalHtml = btn.html();
    btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i>');
    
    $.ajax({
      url: '/litigation/cases/sync-opponent-trademark/' + caseId + '/' + opponentId,
      method: 'POST',
      data: {
        _token: '{{ csrf_token() }}'
      },
      success: function(response) {
        if (response.success) {
          alert(response.message);
          location.reload();
        } else {
          alert('Error: ' + response.message);
          btn.prop('disabled', false).html(originalHtml);
        }
      },
      error: function(xhr) {
        var errorMsg = 'Failed to sync opponent trademark';
        if (xhr.responseJSON && xhr.responseJSON.message) {
          errorMsg = xhr.responseJSON.message;
        }
        alert('Error: ' + errorMsg);
        btn.prop('disabled', false).html(originalHtml);
      }
    });
  });
</script>
</body>
</html>

