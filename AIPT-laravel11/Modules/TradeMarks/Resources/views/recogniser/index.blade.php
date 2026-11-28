<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('layouts.headerscript')

<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Arabic&display=swap" rel="stylesheet">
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
  @include('trademarks::layouts.sidebar')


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
        <h2>Results</h2> 

        @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p>{{ $message }}</p>
        </div>
        @endif




  <!-- Include dom-to-pdf -->
 

<!-- Include dom-to-pdf -->
<script src="https://cdn.jsdelivr.net/npm/dom-to-pdf@2.0.1/build/dom-to-pdf.min.js"></script>

<div class="card-body">
    <table id="example1" class="table table-bordered table-striped">
        <thead>
            <tr>
                <th class="select-column">Select</th>
                <th class="number-column">Number</th>
                <th>Similarity Percentage</th>
                <th>Arabic Name of Product</th>
                <th>English Name of Product</th>
                <th>Value of Class</th>
                <th>Value Request</th>
                <th>Language of Cell</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $grouped = [];
            foreach ($arrs as $item) {
                $grouped[$item['num']][] = $item;
            }
            $p = 1;
            ?>
            @foreach ($grouped as $key => $value)
                <td>{{ $key++ }}</td>
                @foreach ($value as $index => $pro)
                    <tr class="group-row group-{{ $key }}">
                        <td><input type="checkbox" class="row-checkbox" data-group="{{ $key }}"></td>
                        <td></td>
                        <td style="color:
                            @if($pro['similarity_percentage'] >= 85) green
                            @elseif($pro['similarity_percentage'] >= 60) yellow
                            @else red
                            @endif;">
                            {{ $pro['similarity_percentage'] }}
                        </td>
                        <td>{{ $pro['result']['ar_name'] }}</td>
                        <td>{{ $pro['result']['en_name'] }}</td>
                        <td>{{ $pro['result']['class'] }}</td>
                        <td>{{ $pro['request'] }}</td>
                        <td>{{ $pro['lng'] }}</td>
                    </tr>
                @endforeach
            @endforeach
        </tbody>
    </table>
    <button id="downloadPdf" class="btn btn-danger" style="display: none;">
        <i class="fas fa-file-pdf"></i> Download PDF
    </button>
</div>
<!-- مكتبة html2pdf -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const checkboxes = document.querySelectorAll(".row-checkbox");
    const downloadBtn = document.getElementById("downloadPdf");

    // إظهار / إخفاء الصفوف حسب الاختيار
    const handleCheckboxChange = (checkbox) => {
        const groupId = checkbox.dataset.group;
        const groupRows = document.querySelectorAll(`.group-${groupId}`);
        groupRows.forEach(row => {
            const checkboxInRow = row.querySelector('input[type="checkbox"]');
            row.style.display = checkboxInRow && checkboxInRow.checked ? "table-row" : "none";
        });
    };

    // تحديث حالة زرار التحميل
    const updateDownloadButton = () => {
        const checkedRowsCount = document.querySelectorAll(".row-checkbox:checked").length;
        downloadBtn.style.display = checkedRowsCount > 0 ? "block" : "none";
    };

    checkboxes.forEach(checkbox => {
        checkbox.addEventListener("change", () => {
            handleCheckboxChange(checkbox);
            updateDownloadButton();
        });
    });

    updateDownloadButton();

    // عند الضغط على تحميل PDF
    downloadBtn.addEventListener("click", () => {
        const originalTable = document.getElementById("example1");
        const clonedTable = originalTable.cloneNode(true);

        // حذف الصفوف اللي مش متعلم عليها
        clonedTable.querySelectorAll("tbody tr").forEach(row => {
            const checkbox = row.querySelector('.row-checkbox');
            if (!checkbox || !checkbox.checked) {
                row.remove();
            }
        });

        // حذف أول عمودين فقط (select + number)
        clonedTable.querySelectorAll("tr").forEach(row => {
            if (row.cells.length > 1) {
                row.deleteCell(0); // أول عمود
                row.deleteCell(0); // العمود التاني (بعد ما الأول اتمسح)
            }
        });

        // تحويل الجدول إلى PDF
        html2pdf()
            .set({
                margin: 10,
                filename: 'Selected_Products.pdf',
                html2canvas: { scale: 2 },
                jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
            })
            .from(clonedTable)
            .toPdf()
        .get('pdf')
        .then((pdf) => {
            const totalPages = pdf.internal.getNumberOfPages();

            for (let page = 1; page <= totalPages; page++) {
                pdf.setPage(page);

                // الهيدر
                pdf.setFontSize(12);
                pdf.text("AIPT Report", pdf.internal.pageSize.getWidth() / 2, 12, { align: "center" });

                // الفوتر
                pdf.setFontSize(10);
                pdf.text(
                    `©All Copyrights to AIPT | Page ${page} of ${totalPages}`,
                    pdf.internal.pageSize.getWidth() / 2,
                    pdf.internal.pageSize.getHeight() - 8,
                    { align: "center" }
                );
            }
        })
           
           
            .save();
    });
});
</script>

      <!-- /.container-fluid -->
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

</body>
</html>