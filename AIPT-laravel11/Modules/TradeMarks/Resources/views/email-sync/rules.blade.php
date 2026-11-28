<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Email Keyword Rules | TradeMarks</title>
  @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  @include('layouts.navbar')
  @include('trademarks::layouts.sidebar')

  <div class="content-wrapper">
    <section class="content-header">
      <div class="container-fluid">
        <h1>Email keyword rules</h1>
        <p class="text-muted">Map words in email text to trademark status or procedure (e.g. "registered", "opposition filed").</p>
      </div>
    </section>

    <section class="content">
      <div class="container-fluid">
        @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
        @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

        <div class="row">
          <div class="col-lg-5">
            <div class="card">
              <div class="card-header">Add rule</div>
              <form method="POST" action="{{ route('trademarks.email-sync.rules.store') }}">
                @csrf
                <div class="card-body">
                  <div class="form-group">
                    <label>Keyword / phrase</label>
                    <input type="text" name="keyword" class="form-control" required placeholder="e.g. registration certificate">
                  </div>
                  <div class="form-group">
                    <label>Match type</label>
                    <select name="match_type" class="form-control">
                      <option value="contains">Contains (case-insensitive)</option>
                      <option value="regex">Regular expression</option>
                    </select>
                  </div>
                  <div class="form-group">
                    <label>Set status (methode)</label>
                    <select name="methode_id" class="form-control">
                      <option value="">— none —</option>
                      @foreach($methodes as $m)
                        <option value="{{ $m->id }}">{{ $m->_methode_name }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="form-group">
                    <label>Set procedure</label>
                    <select name="procedure_id" class="form-control">
                      <option value="">— none —</option>
                      @foreach($procedures as $p)
                        <option value="{{ $p->id }}">{{ $p->procedure_name }}</option>
                      @endforeach
                    </select>
                  </div>
                  <div class="form-group">
                    <label>Priority (higher wins)</label>
                    <input type="number" name="priority" class="form-control" value="100" min="1" max="9999">
                  </div>
                  <div class="form-group">
                    <label>Notes</label>
                    <textarea name="notes" class="form-control" rows="2"></textarea>
                  </div>
                </div>
                <div class="card-footer">
                  <button class="btn btn-primary">Save rule</button>
                  <a href="{{ route('trademarks.email-sync.index') }}" class="btn btn-link">Back</a>
                </div>
              </form>
            </div>
          </div>

          <div class="col-lg-7">
            <div class="card">
              <div class="card-header">Active rules</div>
              <div class="card-body table-responsive p-0">
                <table class="table table-sm mb-0">
                  <thead>
                    <tr>
                      <th>Keyword</th>
                      <th>Status</th>
                      <th>Procedure</th>
                      <th>Priority</th>
                      <th></th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse($rules as $rule)
                      @php
                        $mn = $rule->methode_id ? $methodes->firstWhere('id', $rule->methode_id)?->_methode_name : '—';
                        $pn = $rule->procedure_id ? $procedures->firstWhere('id', $rule->procedure_id)?->procedure_name : '—';
                      @endphp
                      <tr>
                        <td><code>{{ $rule->keyword }}</code> <small class="text-muted">({{ $rule->match_type }})</small></td>
                        <td>{{ $mn }}</td>
                        <td>{{ $pn }}</td>
                        <td>{{ $rule->priority }}</td>
                        <td>
                          <form method="POST" action="{{ route('trademarks.email-sync.rules.destroy', $rule->id) }}" onsubmit="return confirm('Delete this rule?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-xs btn-outline-danger btn-sm">Delete</button>
                          </form>
                        </td>
                      </tr>
                    @empty
                      <tr><td colspan="5" class="text-muted text-center py-3">No rules yet. The system still matches procedure/status names found in email text.</td></tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
              @if($rules->hasPages())<div class="card-footer">{{ $rules->links() }}</div>@endif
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
