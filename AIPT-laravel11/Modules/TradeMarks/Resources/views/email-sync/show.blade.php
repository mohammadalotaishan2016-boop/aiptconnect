<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Email #{{ $email->id }} | Outlook Sync</title>
  @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  @include('layouts.navbar')
  @include('trademarks::layouts.sidebar')

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6"><h1>Synced Email</h1></div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('trademarks.email-sync.index') }}">Email Sync</a></li>
              <li class="breadcrumb-item active">#{{ $email->id }}</li>
            </ol>
          </div>
        </div>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

        <div class="row">
          <div class="col-lg-8">
            <div class="card">
              <div class="card-header"><strong>{{ $email->subject ?: '(no subject)' }}</strong></div>
              <div class="card-body">
                <p><strong>From:</strong> {{ $email->from_name }} &lt;{{ $email->from_email }}&gt;</p>
                <p><strong>Received:</strong> {{ $email->received_at?->format('Y-m-d H:i:s') }}</p>
                <p><strong>CC:</strong>
                  @forelse($email->cc_emails ?? [] as $cc)
                    {{ $cc['email'] }}@if(!$loop->last), @endif
                  @empty
                    —
                  @endforelse
                </p>
                <hr>
                <div style="white-space: pre-wrap;">{{ $email->body_text ?: $email->body_preview }}</div>
              </div>
            </div>
          </div>

          <div class="col-lg-4">
            <div class="card card-outline card-primary">
              <div class="card-header">Processing</div>
              <div class="card-body">
                <p><strong>Status:</strong> {{ str_replace('_',' ',$email->processing_status) }}</p>
                <p><strong>AIPTref:</strong> <code>{{ $email->aiptref ?: '—' }}</code></p>
                <p><strong>Filing No.:</strong> <code>{{ $email->filing_no ?: '—' }}</code></p>
                @if($email->matched_by)
                  <p><strong>Matched by:</strong> {{ $email->matched_by === 'filing_no' ? 'Filing No.' : 'AIPTref' }}</p>
                @endif

                @php $resolved = $email->resolvedMatches(); @endphp
                @if(count($resolved) > 0)
                  <hr>
                  <p><strong>Detected trademarks ({{ count($resolved) }})</strong></p>
                  <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                      <thead>
                        <tr>
                          <th>Filing No.</th>
                          <th>Class</th>
                          <th>Country</th>
                          <th>Trademark</th>
                        </tr>
                      </thead>
                      <tbody>
                        @foreach($resolved as $match)
                          <tr>
                            <td><code>{{ $match['filing_no'] ?? '—' }}</code></td>
                            <td>{{ $match['class'] ?? '—' }}</td>
                            <td>{{ $match['country'] ?? '—' }}</td>
                            <td>
                              @if(!empty($match['trademark_id']))
                                <a href="{{ route('trademarkstkts.show', $match['trademark_id']) }}">#{{ $match['trademark_id'] }}</a>
                                @if(!empty($match['aiptref']))<br><small>{{ $match['aiptref'] }}</small>@endif
                              @else
                                <span class="text-muted">Not in system</span>
                              @endif
                            </td>
                          </tr>
                        @endforeach
                      </tbody>
                    </table>
                  </div>
                @elseif(!empty($email->extracted_matches))
                  <hr>
                  <p><strong>Detected filing numbers (not matched in DB)</strong></p>
                  <ul class="small mb-0">
                    @foreach($email->extracted_matches as $match)
                      <li><code>{{ $match['filing_no'] ?? '—' }}</code> class {{ $match['class'] ?? '?' }}</li>
                    @endforeach
                  </ul>
                @endif
                @if($email->trademark_id)
                  <p><strong>Trademark:</strong>
                    <a href="{{ route('trademarkstkts.show', $email->trademark_id) }}">#{{ $email->trademark_id }}</a>
                  </p>
                @endif
                <p><strong>Suggested status:</strong> {{ $methodeName ?: '—' }}</p>
                <p><strong>Suggested procedure:</strong> {{ $procedureName ?: '—' }}</p>
                <p class="small text-muted">{{ $email->analysis_summary }}</p>
                @if($email->error_message)
                  <div class="alert alert-warning py-2 small">{{ $email->error_message }}</div>
                @endif

                <div class="mt-3">
                  @can('trademark-edit')
                    @if($email->isActionable())
                      <form action="{{ route('trademarks.email-sync.apply', $email->id) }}" method="POST" class="mb-2">
                        @csrf
                        <button class="btn btn-success btn-block">Apply to {{ count($email->resolvedMatches()) > 1 ? count($email->resolvedMatches()) . ' trademarks' : 'trademark' }}</button>
                      </form>
                    @endif
                    <form action="{{ route('trademarks.email-sync.reprocess', $email->id) }}" method="POST" class="mb-2">
                      @csrf
                      <button class="btn btn-outline-primary btn-block">Reprocess</button>
                    </form>
                    @if($email->processing_status !== 'dismissed')
                      <form action="{{ route('trademarks.email-sync.dismiss', $email->id) }}" method="POST">
                        @csrf
                        <button class="btn btn-outline-secondary btn-block">Dismiss</button>
                      </form>
                    @endif
                  @endcan
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
  @include('layouts.footer')
</div>
@include('layouts.footerscript')
</body>
</html>
