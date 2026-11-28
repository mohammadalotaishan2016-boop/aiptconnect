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
    <h2>Edit Action Type Transaction</h2>

    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form method="POST" action="{{ route('actions-type-transactions.update', $actionsTypeTransaction->id) }}">
        @csrf
        @method('PUT')

        {{-- Action Name --}}
        <div class="mb-3">
            <label for="actionName" class="form-label">Action Name</label>
            <select name="name" id="actionName" class="form-control" required>
                @php $currentName = old('name', $actionsTypeTransaction->name); @endphp
                <option value="{{ $currentName }}" selected>{{ $currentName }}</option>
            </select>
        </div>

        {{-- Department --}}
        <div class="mb-3">
            <label for="department_id" class="form-label">Department</label>
            <select name="department_id" class="form-control" required>
                @foreach($departments as $dept)
                    <option value="{{ $dept->id }}" {{ $actionsTypeTransaction->department_id == $dept->id ? 'selected' : '' }}>
                        {{ $dept->department_name }}
                    </option>
                @endforeach
            </select>
        </div>

          {{-- Bills To Cleints --}}
        <div class="mb-3">
            <label for="department_id" class="form-label">Bills To Cleints</label>
            <select name="Bills" class="form-control" required>
                    <option value="0"{{ $actionsTypeTransaction->has_bills == 0 ? 'selected' : '' }}>No</option>
                    <option value="1"{{ $actionsTypeTransaction->has_bills == 1 ? 'selected' : '' }}>Yes</option>
               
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

        {{-- Roles by step --}}
        <div class="mb-3">
            <label>Selected roles by step</label>
            <ul id="roleList" class="list-group">
                @foreach($actionsTypeTransaction->role_ranks as $item)
                    @php
                        $role = \App\Models\Role::find($item['role_id'] ?? null);
                        $rank = (int) ($item['rank'] ?? $loop->iteration);
                    @endphp
                    @if($role)
                        <li class="list-group-item d-flex justify-content-between align-items-center" data-role-id="{{ $role->id }}" data-rank="{{ $rank }}">
                            <span><strong>Step {{ $rank }}:</strong> {{ $role->name }}</span>
                            <button type="button" class="btn btn-danger btn-sm remove-role">Remove</button>
                        </li>
                    @endif
                @endforeach
            </ul>
        </div>
        <div id="hiddenInputs"></div>
<div class="mb-3">
    <label for="draft" class="form-label">Draft</label>
    <textarea class="form-control" id="draft" name="draft" rows="5" required>{{ old('draft', $actionsTypeTransaction->draft) }}</textarea>
</div>
        <button type="submit" class="btn btn-success">Update</button>
    </form>
</div>

{{-- JS for Role Adding --}}
<script>
    const addRoleBtn = document.getElementById('addRoleBtn');
    const roleList = document.getElementById('roleList');
    const hiddenInputs = document.getElementById('hiddenInputs');
    const select = document.getElementById('availableRoles');
    const stepSelect = document.getElementById('stepSelect');
    const form = roleList.closest('form');

    const syncRoleRankInputs = () => {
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

    addRoleBtn.addEventListener('click', () => {
        const roleId = select.value;
        const selectedOption = select.options[select.selectedIndex];
        const roleName = selectedOption?.dataset.name || selectedOption?.text || '';
        const step = parseInt(stepSelect.value, 10) || 1;

        if (!roleId) return;

        const existing = document.querySelector(`#roleList li[data-role-id="${roleId}"][data-rank="${step}"]`);
        if (existing) {
            alert("This role is already in Step " + step + ".");
            return;
        }

        const li = document.createElement('li');
        li.className = 'list-group-item d-flex justify-content-between align-items-center';
        li.dataset.roleId = roleId;
        li.dataset.rank = String(step);

        const label = document.createElement('span');
        label.innerHTML = `<strong>Step ${step}:</strong> `;
        label.appendChild(document.createTextNode(roleName || ''));

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'btn btn-danger btn-sm remove-role';
        removeBtn.textContent = 'Remove';

        li.appendChild(label);
        li.appendChild(removeBtn);
        roleList.appendChild(li);
        syncRoleRankInputs();
    });

    roleList.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-role')) {
            e.target.closest('li').remove();
            syncRoleRankInputs();
        }
    });

    if (form) {
        form.addEventListener('submit', syncRoleRankInputs);
    }

    syncRoleRankInputs();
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
