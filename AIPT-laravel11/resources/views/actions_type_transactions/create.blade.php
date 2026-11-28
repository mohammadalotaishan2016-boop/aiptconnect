<!DOCTYPE html>
<html lang="en">
<head>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.20/summernote-lite.min.css" rel="stylesheet">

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
  @include('layouts.sidebar')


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
    <h2>Create Action Type Transaction</h2>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('actions-type-transactions.store') }}">
        @csrf

        {{-- Action Name --}}
        <div class="mb-3">
            <label for="actionName" class="form-label">Action Name</label>
            <select name="name" id="actionName" class="form-control" required>
                @if(old('name'))
                    <option value="{{ old('name') }}" selected>{{ old('name') }}</option>
                @else
                    <option value=""></option>
                @endif
            </select>
        </div>

        {{-- Department --}}
        <div class="mb-3">
            <label for="department_id" class="form-label">Department</label>
            <select name="department_id" class="form-control" required>
                <option value="">-- Select Department --</option>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}">{{ $dept->department_name }}</option>
                @endforeach
            </select>
        </div>

          {{-- Bills To Cleints --}}
        <div class="mb-3">
            <label for="department_id" class="form-label">Bills To Cleints</label>
            <select name="Bills" class="form-control" required>
                <option value="">-- Select  --</option>
                
                    <option value="0">No</option>
                    <option value="1">Yes</option>
               
            </select>
        </div>

        {{-- Add Role to Step --}}
        <div class="mb-3">
            <label>Workflow steps: add one or more roles per step (e.g. Step 1: Role X or Role Y, Step 2: Role Z)</label>
            <div class="d-flex flex-wrap gap-2 align-items-end">
                <div>
                    <label class="small">Step</label>
                    <select id="stepSelect" class="form-control" style="width: auto;">
                        @for($s = 1; $s <= 15; $s++)
                            <option value="{{ $s }}">{{ $s }}</option>
                        @endfor
                    </select>
                </div>
                <div style="min-width: 280px; flex: 1;">
                    <label class="small">Role</label>
                    <select id="availableRoles" class="form-control select2" style="width: 100%">
                        <option value="">-- Select Role --</option>
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" data-name="{{ $role->name }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" id="addRoleBtn" class="btn btn-secondary">Add Role to Step</button>
            </div>
        </div>

        {{-- Role Ranking (grouped by step) --}}
        <div class="mb-3">
            <label>Selected roles by step</label>
            <ul id="roleList" class="list-group"></ul>
        </div>

        <div id="hiddenInputs"></div>
        <div class="mb-3">
            <label for="name" class="form-label">Draft</label>
                <textarea class="form-control" id="content" name="draft" rows="5" placeholder="Write your draft here..."></textarea>

        </div>
        <button type="submit" class="btn btn-success">Save</button>
    </form>
</div>

{{-- SortableJS --}}
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/summernote/0.8.20/summernote-lite.min.js"></script>

<script>
    const addRoleBtn = document.getElementById('addRoleBtn');
    const roleList = document.getElementById('roleList');
    const hiddenInputs = document.getElementById('hiddenInputs');
    const select = document.getElementById('availableRoles');

    const stepSelect = document.getElementById('stepSelect');

    addRoleBtn.addEventListener('click', () => {
        const roleId = select.value;
        const selectedOption = select.options[select.selectedIndex];
        const roleName = selectedOption?.dataset.name || selectedOption?.text || '';
        const step = parseInt(stepSelect.value, 10) || 1;

        if (!roleId) return;

        // Prevent duplicate role (same role can appear in different steps)
        const existing = document.querySelector(`#roleList li[data-role-id="${roleId}"][data-rank="${step}"]`);
        if (existing) {
            alert("This role is already in Step " + step + ".");
            return;
        }

        const li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between align-items-center';
        li.dataset.roleId = roleId;
        li.dataset.rank = step;
        li.innerHTML = `
            <span><strong>Step ${step}:</strong> ${roleName}</span>
            <button type="button" class="btn btn-danger btn-sm remove-role">Remove</button>
        `;
        roleList.appendChild(li);
        updateHiddenInputs();
    });

    roleList.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-role')) {
            e.target.closest('li').remove();
            updateHiddenInputs();
        }
    });

    const updateHiddenInputs = () => {
        hiddenInputs.innerHTML = '';
        document.querySelectorAll('#roleList li').forEach((el, i) => {
            const roleId = el.dataset.roleId;
            const rank = parseInt(el.dataset.rank, 10) || 1;
            if (!roleId) return;

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = `role_ranks_data[${i}][role_id]`;
            idInput.value = roleId;
            hiddenInputs.appendChild(idInput);

            const rankInput = document.createElement('input');
            rankInput.type = 'hidden';
            rankInput.name = `role_ranks_data[${i}][rank]`;
            rankInput.value = String(rank);
            hiddenInputs.appendChild(rankInput);
        });
    };

    const form = roleList.closest('form');
    if (form) {
        form.addEventListener('submit', updateHiddenInputs);
    }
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
    $('#actionName').select2({
      theme: 'bootstrap4',
      width: '100%',
      tags: true,
      placeholder: 'Action Name'
    });
  });
</script>
</body>
</html>
