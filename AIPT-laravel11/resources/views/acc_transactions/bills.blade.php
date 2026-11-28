<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include(\App\Helpers\SidebarHelper::getSidebar())


  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Dashboard</h1>
          </div><!-- /.col -->
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="#">Home</a></li>
              <li class="breadcrumb-item active">Dashboard v1</li>
            </ol>
          </div><!-- /.col -->
        </div><!-- /.row -->
      </div><!-- /.container-fluid -->
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <section class="content">


 
<div class="container">

  <h4 class="mb-4">📄 Make Transactions as Bill</h4>

  @if(session('success') || session('error'))
    <script>
        @if(session('success'))
            alert('{{ session('success') }}');
        @endif
        
        @if(session('error'))
            alert('{{ session('error') }}');
        @endif
    </script>
  @endif

  {{-- Step 1: Search by Reference Number --}}
  <form method="GET" action="{{ route('acc-transactions.fetchByRefNo') }}" class="row g-2 mb-4">
    <div class="col-sm-4">
      <input type="text" name="refno" class="form-control" placeholder="Enter Reference No"
             value="{{ old('refno', $refno ?? '') }}" required>
    </div>
    <div class="col-auto">
      <button type="submit" class="btn btn-primary">🔍 Fetch Transactions</button>
    </div>
  </form>

  {{-- Step 2: If Results Found --}}
  @isset($refno)
    <h6>Results for: <strong>{{ $refno }}</strong></h6>

    @if($transactions->isEmpty())
      <div class="alert alert-warning">No transactions found or all are incomplete.</div>
    @else
      <form method="POST" action="{{ route('acc-transactions.fetchByRefNo') }}">
        @csrf
        <input type="hidden" name="refno" value="{{ $refno }}">

        <table class="table table-striped">
          <thead class="table-light">
            <tr>
              <th><input type="checkbox" id="checkAll"></th>
              <th>reference no</th>
              <th>procedure</th>
              <th>Value in usd</th>
            </tr>
          </thead>
          <tbody>
            @foreach($transactions as $txn)
              <tr>
                  <td><input type="checkbox" name="ids[]" value="{{ $txn->id }}"></td>
                <td>{{ $txn->reference_no }}</td>
                <td>{{ $txn->procedure }}</td>

                <td>{{ number_format($txn->value_usd, 2) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>

        <div class="mt-3">
          <button type="submit" class="btn btn-success">✅ Mark as Billed</button>
        </div>
      </form>
    @endif
  @endisset

</div>
 

 
<script>
  document.getElementById('checkAll')?.addEventListener('change', function () {
    document.querySelectorAll('input[name="ids[]"]').forEach(cb => cb.checked = this.checked);
  });
</script>



    </section>
    <!-- /.content -->
  </div>

  @include('layouts.footer')
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('layouts.footerscript')
<script>
  $(function () {
    //Initialize Select2 Elements
    $('.select2').select2()

    //Initialize Select2 Elements
    $('.select2bs4').select2({
      theme: 'bootstrap4'
    })
  });
</script>
</body>
</html>
