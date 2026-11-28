<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Outlook Email Sync | TradeMarks</title>
  @include('layouts.headerscript')
  <style>
    .page-header { background: linear-gradient(135deg, #0d6efd 0%, #6610f2 100%); color: #fff; padding: 1.5rem; border-radius: .5rem; margin-bottom: 1.5rem; }
    .stat-card { background: #fff; border-radius: .5rem; padding: 1rem; box-shadow: 0 2px 6px rgba(0,0,0,.08); border-left: 4px solid #0d6efd; }
    .badge-status { font-size: .75rem; }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  @include('layouts.navbar')
  @include('trademarks::layouts.sidebar')

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6"><h1>Outlook Email Sync</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('trademarks.home') }}">TM Home</a></li>
              <li class="breadcrumb-item active">Email Sync</li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

        <div class="page-header">
          <h4 class="mb-1"><i class="fas fa-envelope-open-text mr-2"></i>CC Mailbox Integration</h4>
          <p class="mb-0">Employees CC <strong>{{ config('trademarks.email_sync.monitor_cc_email') ?: 'the monitor mailbox' }}</strong>. Provider: <code>{{ strtoupper($emailProvider ?? config('trademarks.email_sync.provider', 'imap')) }}</code></p>
        </div>

        @unless($isConfigured)
          <div class="alert alert-warning">
            <strong>Microsoft Graph is not correctly configured.</strong>
            <ul class="mb-0 mt-2">
              @foreach($configProblems ?? [] as $problem)
                <li>{{ $problem }}</li>
              @endforeach
              @if(empty($configProblems))
                <li>Set <code>TM_MS_*</code> variables in <code>.env</code> (see setup guide).</li>
              @endif
            </ul>
            <a href="{{ route('trademarks.email-sync.settings') }}" class="alert-link">View setup guide</a>
          </div>
        @endunless

        <div class="row mb-3">
          <div class="col-md-2"><div class="stat-card"><div class="text-muted small">Updated</div><div class="h4 mb-0 text-success">{{ $stats['updated'] ?? 0 }}</div></div></div>
          <div class="col-md-2"><div class="stat-card"><div class="text-muted small">Matched</div><div class="h4 mb-0 text-primary">{{ $stats['matched'] ?? 0 }}</div></div></div>
          <div class="col-md-2"><div class="stat-card"><div class="text-muted small">Needs review</div><div class="h4 mb-0 text-warning">{{ $stats['needs_review'] ?? 0 }}</div></div></div>
          <div class="col-md-2"><div class="stat-card"><div class="text-muted small">Failed</div><div class="h4 mb-0 text-danger">{{ $stats['failed'] ?? 0 }}</div></div></div>
          <div class="col-md-4 d-flex align-items-center justify-content-end">
            @can('trademark-edit')
            <form action="{{ route('trademarks.email-sync.sync') }}" method="POST" class="d-inline mr-2">
              @csrf
              <button class="btn btn-primary"><i class="fas fa-sync"></i> Sync now</button>
            </form>
            <form action="{{ route('trademarks.email-sync.sync') }}" method="POST" class="d-inline">
              @csrf
              <input type="hidden" name="full" value="1">
              <button class="btn btn-outline-secondary">Full resync</button>
            </form>
            @endcan
            <a href="{{ route('trademarks.email-sync.settings') }}" class="btn btn-link ml-2">Settings</a>
            @can('trademark-approve')
            <a href="{{ route('trademarks.email-sync.rules') }}" class="btn btn-link">Keyword rules</a>
            @endcan
          </div>
        </div>

        @if($syncState)
          <div class="text-muted small mb-3">
            Last sync: {{ $syncState->last_synced_at ? $syncState->last_synced_at->diffForHumans() : 'never' }}
            @if($syncState->last_error) | <span class="text-danger">{{ $syncState->last_error }}</span>@endif
          </div>
        @endif

        <div class="card">
          <div class="card-header">
            <form method="GET" class="form-inline">
              <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm mr-2" placeholder="Search subject/sender">
              <input type="text" name="aiptref" value="{{ request('aiptref') }}" class="form-control form-control-sm mr-2" placeholder="AIPTref">
              <input type="text" name="filing_no" value="{{ request('filing_no') }}" class="form-control form-control-sm mr-2" placeholder="Filing No.">
              <select name="status" class="form-control form-control-sm mr-2">
                <option value="">All statuses</option>
                @foreach(['pending','matched','updated','needs_review','failed','dismissed'] as $st)
                  <option value="{{ $st }}" @selected(request('status')===$st)>{{ str_replace('_',' ',ucfirst($st)) }}</option>
                @endforeach
              </select>
              <button class="btn btn-sm btn-secondary">Filter</button>
            </form>
          </div>
          <div class="card-body table-responsive p-0">
            <table class="table table-hover mb-0">
              <thead>
                <tr>
                  <th>Received</th>
                  <th>From</th>
                  <th>Subject</th>
                  <th>AIPTref / Filing No.</th>
                  <th>Status</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                @forelse($emails as $email)
                  <tr>
                    <td>{{ $email->received_at?->format('Y-m-d H:i') }}</td>
                    <td>
                      <div>{{ $email->from_name ?: '—' }}</div>
                      <small class="text-muted">{{ $email->from_email }}</small>
                    </td>
                    <td>{{ \Illuminate\Support\Str::limit($email->subject, 70) }}</td>
                    <td>
                      @if($email->aiptref)
                        <div><small class="text-muted">AIPTref</small> <code>{{ $email->aiptref }}</code></div>
                      @endif
                      @if($email->filing_no)
                        <div><small class="text-muted">Filing</small> <code>{{ $email->filing_no }}</code></div>
                      @endif
                      @if(!$email->aiptref && !$email->filing_no)
                        <span class="text-muted">—</span>
                      @endif
                      @if($email->matched_by)
                        <div><span class="badge badge-light badge-status">via {{ $email->matched_by }}</span></div>
                      @endif
                    </td>
                    <td>
                      @php
                        $badge = match($email->processing_status) {
                          'updated' => 'success',
                          'matched' => 'primary',
                          'needs_review' => 'warning',
                          'failed' => 'danger',
                          'dismissed' => 'secondary',
                          default => 'light',
                        };
                      @endphp
                      <span class="badge badge-{{ $badge }} badge-status">{{ str_replace('_',' ',$email->processing_status) }}</span>
                      @if($email->auto_applied)<span class="badge badge-info badge-status">auto</span>@endif
                    </td>
                    <td><a href="{{ route('trademarks.email-sync.show', $email->id) }}" class="btn btn-xs btn-outline-primary btn-sm">View</a></td>
                  </tr>
                @empty
                  <tr><td colspan="6" class="text-center text-muted py-4">No synced emails yet.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
          @if($emails->hasPages())
            <div class="card-footer">{{ $emails->links() }}</div>
          @endif
        </div>
      </div>
    </section>
  </div>
  @include('layouts.footer')
</div>
@include('layouts.footerscript')
</body>
</html>
