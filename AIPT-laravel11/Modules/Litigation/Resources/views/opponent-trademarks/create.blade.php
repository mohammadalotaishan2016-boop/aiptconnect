<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create Opponent Trademark</title>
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
          <h1 class="mb-2"><i class="fas fa-plus-circle mr-2"></i>Create Opponent Trademark</h1>
          <p class="mb-0">Capture the key details about the opponent’s trademark to track litigation progress.</p>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <div class="action-bar d-flex justify-content-between flex-wrap">
          <div>
            <a href="{{ route('litigation.opponent-trademarks.index') }}" class="btn btn-outline-secondary">
              <i class="fas fa-arrow-left mr-1"></i>Back to list
            </a>
          </div>
          <button form="opponentTrademarkForm" class="btn btn-primary">
            <i class="fas fa-save mr-1"></i>Save Opponent Trademark
          </button>
        </div>

        <div class="section-card">
          <form id="opponentTrademarkForm" method="POST" action="{{ route('litigation.opponent-trademarks.store') }}" enctype="multipart/form-data">
            @csrf
            @include('litigation::opponent-trademarks.partials.form-fields', [
                'prefillCaseId' => $prefillCaseId ?? request('case_id')
            ])
          </form>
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

