<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('layouts.headerscript')
    <!-- Include DataTables CSS -->
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css" rel="styles">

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
            <h1 class="m-0">My Transactions</h1>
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

     

<div>
    <input type="text" id="search" placeholder="Search ">
    <table class="table table-bordered table-striped" id="records-table">
        <thead>
            <tr>
                <th>Transaction Link</th>
                <th>Main Request Link</th>
                  <th>AIPT Reference</th>
                <th>Reference No</th>
                <th>Country</th>
                <th>Deadline</th>
                <th>Procedure</th>
                <th>Value</th>
                <th>Type [Value]</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody></tbody>
    </table>
    <div id="pagination" class="mt-3 text-center"></div>

</div>
 
<script>
function fetchData(search = '', page = 1) {
    $.ajax({
        url: '{{ route('acc-transactions.MyTransactionsAjax') }}',
        data: { search, page },
        success: function(response) {
            const data = response.data;
            const tbody = $('#records-table tbody');
            tbody.empty();
           data.forEach(row => {
                const typeDisplay = row.type + (row.related_name ? ` [${row.related_name}]` : '');
                const html = `
                    <tr>
                        <td><a href="/acc-transactions/related-to-transactions/${row.related_table}/${row.related_id}" target="_blank" class="btn btn-warning btn-sm">Access to details</a></td>
                        <td><a href="/acc-transactions/edit/${row.id}" target="_blank" class="btn btn-warning btn-sm">Access to details of Request (if existed)</a></td>
                        <td>${row.aiptref}</td>
                        <td>${row.reference_no}</td>
                        <td>${row.country}</td>
                        <td>${row.deadline}</td>
                        <td>${row.procedure}</td>
                        <td>${row.value}</td>
                        <td>${typeDisplay}</td>
                        <td>
                            <form method="POST" action="/acc-transactions/${row.id}" 
                                  style="display:inline-block" 
                                  onsubmit="return confirmDelete('${row.aiptref}', '${row.status || 'N/A'}')">
                                <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button class="btn btn-sm btn-outline-danger" 
                                        type="submit"
                                        title="Delete transaction">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </td>
                    </tr>`;
                tbody.append(html);
            });

            // Render pagination controls
            const pagination = $('#pagination');
            pagination.empty();

            if (response.current_page > 1) {
                pagination.append(`<button class="btn btn-secondary mx-1" onclick="fetchData('${search}', ${response.current_page - 1})">Previous</button>`);
            }

            if (response.current_page < response.last_page) {
                pagination.append(`<button class="btn btn-secondary mx-1" onclick="fetchData('${search}', ${response.current_page + 1})">Next</button>`);
            }
        },
        error: function(xhr, status, error) {
            console.error('Pagination error:', error);
            $('#records-table tbody').html('<tr><td colspan="8">Error loading records</td></tr>');
        }
    });
}

$(document).ready(function() {
    fetchData();

    $('#search').on('input', function() {
        fetchData($(this).val());
    });

    // Auto-refresh every 10 seconds (adjust if needed)
    setInterval(() => {
        fetchData($('#search').val());
    }, 60000);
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

// Delete confirmation function
function confirmDelete(aiptref, status) {
    const message = `Are you sure you want to delete this transaction?\n\n` +
                   `AIPT Reference: ${aiptref}\n` +
                   `Status: ${status}\n\n` +
                   `This action cannot be undone!\n\n` +
                   `Note: Only the system administrator can delete transactions.`;
    
    return confirm(message);
}
</script>
</body>
</html>
