<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Opponent Trademark Details</title>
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
              <h1 class="mb-1"><i class="fas fa-eye mr-2"></i>{{ $opponentTrademark->opponent_name }}</h1>
              <p class="mb-0">{{ $opponentTrademark->reference ?? 'No reference' }}</p>
            </div>
            <div class="btn-group">
              <a href="{{ route('litigation.opponent-trademarks.index') }}" class="btn btn-light">
                <i class="fas fa-arrow-left mr-1"></i>Back
              </a>
              <a href="{{ route('litigation.opponent-trademarks.edit', $opponentTrademark->id) }}" class="btn btn-outline-light">
                <i class="fas fa-edit mr-1"></i>Edit
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        <div class="section-card">
          @include('litigation::opponent-trademarks.partials.form-fields', [
              'opponentTrademark' => $opponentTrademark,
              'readOnly' => true,
              'prefillCaseId' => $opponentTrademark->case_id
          ])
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
</body>
</html>

