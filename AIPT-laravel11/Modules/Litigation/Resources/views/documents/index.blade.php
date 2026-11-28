<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Dashboard</title>

  @include('litigation::layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('litigation::layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('litigation::layouts.sidebar')


  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Dashboard</h1>
          </div>
          <div class="col-sm-6">
            <div class="d-flex justify-content-end align-items-center">
              
<!-- Tutorial Button -->
<button class="btn btn-info btn-sm mr-2" onclick="startPageTutorial()" title="Start Page Tutorial">
    <i class="fas fa-graduation-cap mr-1"></i>Page Tutorial
</button>
            </div>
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
        <h2>Notes</h2> 

        @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p>{{ $message }}</p>
        </div>
        @endif
        <a class="btn btn-primary" href="{{route('litigation.cases.edit',$id)}}">to the case</a>
        <div class="card">
               <!-- /.card-header -->
              

               <div class="card-body">
                <table id="example1" class="table table-bordered table-striped">
                  <thead>
                  <tr>
                   
                  
                    <th>comment</th>
                    <th>attachment(if available)</th>
                    <th>added by </th>
                    <th>added at </th>
                    @can('litigation-documents-delete')
                    <th>delete</th>
                    @endcan
                  
                    <!-- Add other user fields as needed -->
                  </tr>
                  </thead>
                  <tbody>
                 
                  @foreach ($case_documents as $document)
                    <tr>
                       
                           
                            <td>{{ $document->document_name }}</td>
                            <td>
                            <a class="btn btn-info" href= " {{route('litigation.documents.download',$document->file_path)}}"
                            target="_blank" <?php if (is_null($document->file_path)) { echo 'style=pointer-events: none;'; } ?>> <i class="fas fa-folder"></i>Show <?php if (is_null($document->file_path)) { echo '(no attachment)'; } ?></a>
                            </td>
                            <td>{{ $document->name }}</td>
                            <td>{{ $document->created_at }}</td>
                            @can('litigation-documents-delete')
                            <td>
                            <form action="{{ route('litigation.documents.delete', $document->id) }}" method="POST" onsubmit="return confirm('Delete this document?');">
                              @csrf
                              @method('DELETE')
                              <button type="submit" class="btn btn-danger"><i class="fas fa-trash"></i> delete</button>
                            </form>
                            </td>
                            @endcan
                        <!-- Add other user fields as needed -->
                    </tr>
                @endforeach
                  </tbody>
                </table>
                @can('litigation-documents-deleted-list')
                @if($deleted_documents->isNotEmpty())
                <h4 class="mt-4">Deleted Documents</h4>
                <table class="table table-bordered table-striped">
                  <thead>
                  <tr>
                    <th>comment</th>
                    <th>attachment(if available)</th>
                    <th>added by</th>
                    <th>deleted by</th>
                    <th>deleted at</th>
                    @can('litigation-documents-restore')
                    <th>restore</th>
                    @endcan
                  </tr>
                  </thead>
                  <tbody>
                  @foreach ($deleted_documents as $document)
                    <tr>
                      <td>{{ $document->document_name }}</td>
                      <td>
                        @if($document->file_path)
                        <a class="btn btn-info" href="{{ route('litigation.documents.download', $document->file_path) }}" target="_blank"><i class="fas fa-folder"></i>Show</a>
                        @else
                        <span class="text-muted">no attachment</span>
                        @endif
                      </td>
                      <td>{{ $document->name }}</td>
                      <td>{{ $document->deleted_by_name ?? 'N/A' }}</td>
                      <td>{{ $document->deleted_at }}</td>
                      @can('litigation-documents-restore')
                      <td>
                        <form action="{{ route('litigation.documents.restore', $document->id) }}" method="POST" onsubmit="return confirm('Restore this document?');">
                          @csrf
                          <button type="submit" class="btn btn-success"><i class="fas fa-undo"></i> Restore</button>
                        </form>
                      </td>
                      @endcan
                    </tr>
                  @endforeach
                  </tbody>
                </table>
                @endif
                @endcan
              </div>

            
    </div>
          
      <!-- /.container-fluid -->
    </section>
    <!-- /.content -->
  </div>

  @include('litigation::layouts.footer')
  <!-- Control Sidebar -->
  <aside class="control-sidebar control-sidebar-dark">
    <!-- Control sidebar content goes here -->
  </aside>
  <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

@include('litigation::layouts.footerscript')

<script>
  $(function () {
    $("#example1").DataTable({
      "responsive": true, "lengthChange": false, "autoWidth": false,
      "buttons": ["copy", "csv", "excel", "pdf", "print"]
    }).buttons().container().appendTo('#example1_wrapper .col-md-6:eq(0)');
    $('#example2').DataTable({
      "paging": true,
      "lengthChange": false,
      "searching": false,
      "ordering": true,
      "info": true,
      "autoWidth": false,
      "responsive": true,
    });
  });
</script>


<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

<script>
// Page-specific tutorial steps
function startPageTutorial() {
    const steps = [
        {
            selector: '.dataTables_wrapper',
            title: 'Data Table',
            description: 'This table shows your data. You can sort columns, search, and filter records here.'
        },
        {
            selector: '.btn-primary',
            title: 'Primary Action',
            description: 'Click this button to perform the main action on this page.'
        },
        {
            selector: '.card-body',
            title: 'Content Area',
            description: 'This is the main content area where you can view and manage your data.'
        }
    ];
    
    startTutorial(steps);
}
</script>
</body>
</html>
