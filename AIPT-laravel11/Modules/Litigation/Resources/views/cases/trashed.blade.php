<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Cases Trash - Litigation</title>

  @include('litigation::layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Navbar -->
  @include('litigation::layouts.navbar')

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')

  <!-- Content Wrapper -->
  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <h1><i class="fas fa-trash-restore mr-2"></i>Cases Trash</h1>
        <p class="text-muted mb-0">Deleted cases. Restore brings a case back with its notes, hearings, documents and history.</p>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">

        @if ($message = Session::get('success'))
          <div class="alert alert-success">{{ $message }}</div>
        @endif
        @if ($message = Session::get('error'))
          <div class="alert alert-danger">{{ $message }}</div>
        @endif

        <a href="{{ route('litigation.cases.index') }}" class="btn btn-secondary mb-3">
          <i class="fas fa-arrow-left mr-1"></i> Back to Cases
        </a>

        <div class="card">
          <div class="card-body">
            <table class="table table-bordered table-hover">
              <thead>
                <tr>
                  <th>AIPT Ref</th>
                  <th>Case No.</th>
                  <th>Title</th>
                  <th>Deleted At</th>
                  <th>Deleted By</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                @forelse ($cases as $case)
                  <tr>
                    <td>{{ $case->aiptref }}</td>
                    <td>{{ $case->case_number }}</td>
                    <td>{{ $case->title }}</td>
                    <td>{{ $case->deleted_at }}</td>
                    <td>{{ $case->deleted_by_name ?? 'N/A' }}</td>
                    <td>
                      @can('litigation-cases-delete')
                        <form action="{{ route('litigation.cases.restore', $case->id) }}" method="POST"
                              style="display:inline-block;"
                              onsubmit="return confirm('Restore this case?');">
                          @csrf
                          <button type="submit" class="btn btn-success btn-sm">
                            <i class="fas fa-undo"></i> Restore
                          </button>
                        </form>
                      @endcan
                    </td>
                  </tr>
                @empty
                  <tr><td colspan="6" class="text-center text-muted">The trash is empty.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>

      </div>
    </section>
  </div>

  @include('litigation::layouts.footer')
</div>

@include('litigation::layouts.footerscript')
</body>
</html>
