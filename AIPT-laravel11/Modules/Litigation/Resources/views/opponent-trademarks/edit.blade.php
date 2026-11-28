<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Opponent Trademark</title>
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
              <h1 class="mb-1">
                <i class="fas fa-gavel mr-2"></i>{{ $opponentTrademark->opponent_name }}
                <span class="badge badge-pill ml-2" style="background: {{ optional($opponentTrademark->methode)->color ?? '#cbd5f5' }};">
                  {{ optional($opponentTrademark->methode)->_methode_name ?? 'Status N/A' }}
                </span>
              </h1>
              <p class="mb-0">{{ $opponentTrademark->reference ?? 'No reference' }}</p>
            </div>
            <div class="text-right">
              <div class="text-muted small">Last updated {{ optional($opponentTrademark->updated_at)->diffForHumans() ?? 'Never' }}</div>
              <div class="text-muted small">Created {{ optional($opponentTrademark->created_at)->format('M d, Y') ?? 'N/A' }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        @if(session('success'))
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-1"></i>{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif
        @if($errors->any())
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <strong>Validation errors:</strong>
            <ul class="mb-0">
              @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <div class="action-bar d-flex flex-wrap justify-content-between align-items-center">
          <div class="btn-group mb-2 mb-lg-0">
            <a href="{{ route('litigation.opponent-trademarks.index') }}" class="btn btn-outline-secondary">
              <i class="fas fa-arrow-left mr-1"></i>Back to list
            </a>
            <a href="{{ route('litigation.opponent-trademarks.create') }}" class="btn btn-outline-primary">
              <i class="fas fa-plus mr-1"></i>New Opponent
            </a>
          </div>
          <div class="btn-group">
            <form method="POST" action="{{ route('litigation.opponent-trademarks.delete', $opponentTrademark->id) }}" onsubmit="return confirm('Move this record to trash?')">
              @csrf
              @method('DELETE')
              <button class="btn btn-outline-danger"><i class="fas fa-trash mr-1"></i>Trash</button>
            </form>
            <button form="opponentTrademarkForm" class="btn btn-primary">
              <i class="fas fa-save mr-1"></i>Save Changes
            </button>
          </div>
        </div>

        <ul class="nav nav-pills tab-modern mb-3" id="opponentTabs" role="tablist">
          <li class="nav-item">
            <a class="nav-link active" id="overview-tab" data-toggle="pill" href="#overview" role="tab">Overview</a>
          </li>
          <li class="nav-item">
            <a class="nav-link" id="history-tab" data-toggle="pill" href="#history" role="tab">
              History <span class="badge badge-light ml-1">{{ $histories->count() }}</span>
            </a>
          </li>
        </ul>

        @php $histories = $histories ?? collect(); @endphp
        <div class="tab-content" id="opponentTabsContent">
          <div class="tab-pane fade show active" id="overview" role="tabpanel" aria-labelledby="overview-tab">
            <div class="section-card">
              <form id="opponentTrademarkForm" method="POST" action="{{ route('litigation.opponent-trademarks.update', $opponentTrademark->id) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('litigation::opponent-trademarks.partials.form-fields', [
                  'opponentTrademark' => $opponentTrademark,
                  'prefillCaseId' => $opponentTrademark->case_id
                ])
              </form>
            </div>
          </div>

          <div class="tab-pane fade" id="history" role="tabpanel" aria-labelledby="history-tab">
            <div class="section-card">
              <h5 class="mb-3"><i class="fas fa-plus mr-2"></i>Add History Entry</h5>
              <form method="POST" action="{{ route('litigation.opponent-trademarks.histories.store', $opponentTrademark->id) }}" enctype="multipart/form-data" class="mb-4">
                @csrf
                <div class="form-row">
                  <div class="form-group col-md-3">
                    <label>Type</label>
                    <input type="text" name="type" class="form-control" placeholder="e.g. Hearing">
                  </div>
                  <div class="form-group col-md-3">
                    <label>Status</label>
                    <input type="text" name="status" class="form-control" placeholder="e.g. Completed">
                  </div>
                  <div class="form-group col-md-4">
                    <label>Comment</label>
                    <input type="text" name="comment" class="form-control" placeholder="Add quick note">
                  </div>
                  <div class="form-group col-md-2">
                    <label>Attachment</label>
                    <input type="file" name="attachment" class="form-control-file">
                  </div>
                </div>
                <button class="btn btn-success btn-sm">
                  <i class="fas fa-plus-circle mr-1"></i>Add Entry
                </button>
              </form>

              <h5 class="mb-3"><i class="fas fa-history mr-2"></i>Timeline</h5>
              @if($histories->isEmpty())
                <p class="text-muted">No history entries yet.</p>
              @else
                @foreach($histories as $history)
                  <div class="history-item">
                    <div class="d-flex justify-content-between">
                      <h6 class="mb-1">{{ $history->type ?? 'History Entry' }}</h6>
                      <small class="text-muted">{{ $history->created_at->format('M d, Y h:i A') }}</small>
                    </div>
                    @if($history->status)
                      <span class="badge badge-pill badge-info mb-2">{{ $history->status }}</span>
                    @endif
                    <p class="mb-2">{{ $history->comment ?? 'No description provided.' }}</p>
                    <div class="text-muted small">
                      <i class="fas fa-user mr-1"></i>{{ optional($history->author)->name ?? 'System' }}
                      @if($history->file_path)
                        · <a href="{{ asset('storage/' . $history->file_path) }}" target="_blank">View attachment</a>
                      @endif
                    </div>
                  </div>
                @endforeach
              @endif
            </div>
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
</script>
@include('litigation::opponent-trademarks.partials.trademark-search-script')
</body>
</html>

