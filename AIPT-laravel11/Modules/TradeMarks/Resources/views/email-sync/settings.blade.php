<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Email Sync Setup | TradeMarks</title>
  @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  @include('layouts.navbar')
  @include('trademarks::layouts.sidebar')

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <h1>Email Sync Setup</h1>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        <div class="card">
          <div class="card-body">
            <h5>How it works</h5>
            <ol>
              <li>Employees send email from Outlook, Gmail, or any client.</li>
              <li>They <strong>CC the monitor address</strong> on every trademark-related email.</li>
              <li>AIPT reads that inbox every {{ $cfg['sync_interval_minutes'] ?? 5 }} minutes.</li>
              <li>The system finds <strong>AIPTref</strong> and updates <strong>status / procedure</strong> from email context.</li>
            </ol>

            <div class="alert alert-success">
              <strong>Current provider:</strong> <code>{{ strtoupper($cfg['provider'] ?? 'imap') }}</code>
              — use <code>imap</code> for Gmail and most mail hosts; use <code>microsoft</code> only for Microsoft 365 work mailboxes.
            </div>

            <h5 class="mt-4">Option A — Gmail / IMAP (recommended for your setup)</h5>
            <pre class="bg-light p-3 rounded">TM_EMAIL_SYNC_ENABLED=true
TM_EMAIL_PROVIDER=imap
TM_EMAIL_MAILBOX=your-cc@gmail.com
TM_EMAIL_MONITOR_CC=your-cc@gmail.com
TM_IMAP_HOST=imap.gmail.com
TM_IMAP_PORT=993
TM_IMAP_USERNAME=your-cc@gmail.com
TM_IMAP_PASSWORD=your-16-char-google-app-password</pre>
            <p><strong>Gmail App Password:</strong> Google Account → Security → 2-Step Verification ON → App passwords → create one for "AIPT".</p>
            <p>Also enable IMAP: Gmail → Settings → See all settings → Forwarding and POP/IMAP → Enable IMAP.</p>

            <h5 class="mt-4">Option B — Microsoft 365 only</h5>
            <pre class="bg-light p-3 rounded">TM_EMAIL_SYNC_ENABLED=true
TM_EMAIL_PROVIDER=microsoft
TM_EMAIL_MAILBOX=trademarks@yourcompany.com
TM_MS_TENANT_ID=...
TM_MS_CLIENT_ID=...
TM_MS_CLIENT_SECRET=...
# Graph Mail.Read application permission + admin consent required</pre>

            @if(!empty($configProblems))
              <div class="alert alert-danger mt-4">
                <strong>Configuration issues:</strong>
                <ul class="mb-0">@foreach($configProblems as $p)<li>{{ $p }}</li>@endforeach</ul>
              </div>
            @endif

            <h5 class="mt-4">Current status</h5>
            <table class="table table-sm table-bordered" style="max-width: 640px;">
              <tr><th>Enabled</th><td>{{ ($cfg['enabled'] ?? false) ? 'Yes' : 'No' }}</td></tr>
              <tr><th>Provider</th><td><code>{{ $cfg['provider'] ?? 'imap' }}</code></td></tr>
              <tr><th>Configured</th><td>{{ $isConfigured ? 'Yes' : 'No' }}</td></tr>
              <tr><th>Mailbox</th><td><code>{{ $cfg['mailbox'] ?: '—' }}</code></td></tr>
              <tr><th>Monitor CC</th><td><code>{{ $cfg['monitor_cc_email'] ?: '—' }}</code></td></tr>
              <tr><th>Auto apply</th><td>{{ ($cfg['auto_apply'] ?? false) ? 'Yes' : 'No' }} (min: {{ $cfg['auto_apply_min_confidence'] ?? 'medium' }})</td></tr>
              @if($syncState)
                <tr><th>Last sync</th><td>{{ $syncState->last_synced_at ?? 'never' }}</td></tr>
                <tr><th>Last error</th><td>{{ $syncState->last_error ?: '—' }}</td></tr>
              @endif
            </table>

            <a href="{{ route('trademarks.email-sync.index') }}" class="btn btn-secondary mt-3">Back to emails</a>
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
