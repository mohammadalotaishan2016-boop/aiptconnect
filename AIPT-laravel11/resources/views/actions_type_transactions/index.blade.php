 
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
    <h2>Actions Type Transactions</h2>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    @can('action-type-edit')
    <div class="card mb-4">
        <div class="card-header">
            <strong>Assign transaction types to a user</strong>
        </div>
        <div class="card-body">
            <p class="text-muted mb-3">
                Select a user, then a department. Transaction types will load for that department only,
                so Trademark and Litigation types cannot be mixed. Saving updates only the selected department.
                If a user has no types assigned at all, they can still create every type.
            </p>
            <form id="user-type-assign-form" method="POST">
                @csrf
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">User</label>
                        <select id="assign-user" class="form-control select2" required>
                            <option value="">-- Select user --</option>
                            @foreach($users ?? [] as $user)
                                <option value="{{ $user->id }}" data-department-id="{{ $user->department_id }}">
                                    {{ $user->name }}{{ $user->username ? ' ('.$user->username.')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Department</label>
                        <select id="assign-department" class="form-control select2" required>
                            <option value="">-- Select department --</option>
                            @foreach($departments ?? [] as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->department_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 mb-3">
                        <label class="form-label">Transaction types</label>
                        <select id="assign-types" name="type_ids[]" class="form-control select2" multiple="multiple" style="width: 100%" disabled>
                        </select>
                    </div>
                    <div class="col-md-2 mb-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-block" id="assign-save-btn" disabled>Save</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    @endcan

    @can('action-type-edit')
    <div class="card mb-4">
        <div class="card-header">
            <strong>Add a role to transaction types</strong>
        </div>
        <div class="card-body">
            <p class="text-muted mb-3">
                Choose a department, then the types. Add a role at a step.
                This updates <strong>Roles with Ranks</strong> on those types (the approval workflow).
                It does not change who can create the type. Existing steps stay; the role is added.
            </p>
            <form id="workflow-role-form" method="POST">
                @csrf
                <div class="row">
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Department</label>
                        <select id="workflow-department" class="form-control select2" required>
                            <option value="">-- Select department --</option>
                            @foreach($departments ?? [] as $dept)
                                <option value="{{ $dept->id }}">{{ $dept->department_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Transaction types</label>
                        <select id="workflow-types" class="form-control select2" multiple="multiple" style="width: 100%" disabled>
                        </select>
                    </div>
                    <div class="col-md-1 mb-3">
                        <label class="form-label">Step</label>
                        <select id="workflow-step" class="form-control">
                            @for($s = 1; $s <= 15; $s++)
                                <option value="{{ $s }}">{{ $s }}</option>
                            @endfor
                        </select>
                    </div>
                    <div class="col-md-3 mb-3">
                        <label class="form-label">Role</label>
                        <select id="workflow-role" class="form-control select2" style="width: 100%" required>
                            <option value="">-- Select role --</option>
                            @foreach($roles ?? [] as $role)
                                <option value="{{ $role->id }}">{{ $role->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 mb-3 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary btn-block" id="workflow-add-btn" disabled>Add role</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    @endcan

    <div class="d-flex justify-content-between align-items-end mb-3">
        <form method="GET" action="{{ route('actions-type-transactions.index') }}" class="row g-2">
            <div class="col-md-6">
                <label class="form-label">Department</label>
                <select name="department_id" class="form-control select2" style="width: 100%">
                    <option value="">All Departments</option>
                    @foreach($departments ?? [] as $dept)
                        <option value="{{ $dept->id }}" {{ (isset($departmentId) && (int)$departmentId === $dept->id) ? 'selected' : '' }}>
                            {{ $dept->department_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6 d-flex align-items-end">
                <button type="submit" class="btn btn-primary me-2">Filter</button>
                <a href="{{ route('actions-type-transactions.index') }}" class="btn btn-secondary">Reset</a>
            </div>
        </form>

        <a href="{{ route('actions-type-transactions.create') }}" class="btn btn-success">Add New</a>
    </div>

   <table class="table table-bordered table-striped">
    <thead>
        <tr>
            <th>Name</th>
            <th>Department</th>
            <th>Roles with Ranks</th>
            <th>Bills to Clients</th>
            <th>Assigned users</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse($items as $action)
            <tr data-type-id="{{ $action->id }}">
                <td>{{ $action->name }}</td>
                <td>{{ $action->department->department_name ?? '-' }}</td>
                <td class="role-ranks-cell">
                    <ul class="mb-0">
                        @foreach($action->role_ranks_formatted as $roleText)
                            <li>{{ $roleText }}</li>
                        @endforeach
                    </ul>
                </td>
                <td>{{ $action->has_bills ? 'Yes' : 'No' }}</td>
                <td>{{ $action->users_count ?? 0 }}</td>
                 <td>
                    <a href="{{ route('actions-type-transactions.edit', $action) }}" class="btn btn-warning btn-sm">Edit</a>
                    <form method="POST" action="{{ route('actions-type-transactions.destroy', $action) }}" style="display:inline-block">
                        @csrf @method('DELETE')
                        <button class="btn btn-danger btn-sm" onclick="return confirm('Sure?')">Delete</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6" class="text-center text-muted">No items found.</td>
            </tr>
        @endforelse
    </tbody>
</table>

@if(method_exists($items, 'links'))
    <div class="d-flex justify-content-center mt-3">
        {{ $items->links() }}
    </div>
@endif
</div>



   

            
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
    var assignmentsUrl = @json(url('/actions-type-transactions/user-assignments'));
    var typesByDepartment = @json($typesByDepartment ?? new \stdClass());
    var $user = $('#assign-user');
    var $dept = $('#assign-department');
    var $types = $('#assign-types');
    var $form = $('#user-type-assign-form');
    var $save = $('#assign-save-btn');

    function updateSaveState() {
      $save.prop('disabled', !$user.val() || !$dept.val());
    }

    function fillTypeOptions(departmentId, selectedIds) {
      selectedIds = (selectedIds || []).map(String);
      $types.empty();
      var list = (departmentId && typesByDepartment[departmentId]) ? typesByDepartment[departmentId] : [];
      list.forEach(function (type) {
        var selected = selectedIds.indexOf(String(type.id)) !== -1;
        $types.append(new Option(type.name, type.id, selected, selected));
      });
      $types.prop('disabled', !departmentId);
      $types.trigger('change');
    }

    function loadAssignedTypes() {
      var userId = $user.val();
      var departmentId = $dept.val();
      updateSaveState();
      if (!departmentId) {
        fillTypeOptions(null, []);
        return;
      }
      if (!userId) {
        fillTypeOptions(departmentId, []);
        return;
      }
      $.get(assignmentsUrl + '/' + userId, { department_id: departmentId })
        .done(function (res) {
          fillTypeOptions(departmentId, res.ids || []);
        })
        .fail(function () {
          fillTypeOptions(departmentId, []);
          alert('Could not load this user\'s assigned types.');
        });
    }

    $user.on('change', function () {
      var userDeptId = $(this).find('option:selected').data('department-id');
      if (userDeptId && String($dept.val()) !== String(userDeptId)) {
        $dept.val(String(userDeptId)).trigger('change');
        return;
      }
      loadAssignedTypes();
    });

    $dept.on('change', function () {
      loadAssignedTypes();
    });

    $form.on('submit', function (e) {
      e.preventDefault();
      var userId = $user.val();
      var departmentId = $dept.val();
      if (!userId || !departmentId) return;
      $save.prop('disabled', true);
      $.ajax({
        url: assignmentsUrl + '/' + userId,
        method: 'POST',
        data: {
          _token: $form.find('input[name="_token"]').val(),
          department_id: departmentId,
          type_ids: $types.val() || []
        },
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
      }).done(function (res) {
        alert(res.message || 'Saved.');
        updateSaveState();
      }).fail(function (xhr) {
        var msg = (xhr.responseJSON && (xhr.responseJSON.message || Object.values(xhr.responseJSON.errors || {})[0])) || 'Save failed.';
        alert(Array.isArray(msg) ? msg[0] : msg);
        updateSaveState();
      });
    });

    var workflowUrl = @json(route('actions-type-transactions.add-workflow-role'));
    var $wfDept = $('#workflow-department');
    var $wfTypes = $('#workflow-types');
    var $wfRole = $('#workflow-role');
    var $wfStep = $('#workflow-step');
    var $wfForm = $('#workflow-role-form');
    var $wfSave = $('#workflow-add-btn');

    function fillWorkflowTypes(departmentId) {
      $wfTypes.empty();
      var list = (departmentId && typesByDepartment[departmentId]) ? typesByDepartment[departmentId] : [];
      list.forEach(function (type) {
        $wfTypes.append(new Option(type.name, type.id, false, false));
      });
      $wfTypes.prop('disabled', !departmentId);
      $wfTypes.trigger('change');
      updateWorkflowSaveState();
    }

    function updateWorkflowSaveState() {
      var types = $wfTypes.val() || [];
      $wfSave.prop('disabled', !$wfDept.val() || !types.length || !$wfRole.val());
    }

    function renderRoleRanks(lines) {
      var $ul = $('<ul class="mb-0"></ul>');
      (lines || []).forEach(function (text) {
        $ul.append($('<li></li>').text(text));
      });
      return $ul;
    }

    $wfDept.on('change', function () {
      fillWorkflowTypes($(this).val());
    });
    $wfTypes.on('change', updateWorkflowSaveState);
    $wfRole.on('change', updateWorkflowSaveState);

    $wfForm.on('submit', function (e) {
      e.preventDefault();
      var departmentId = $wfDept.val();
      var typeIds = $wfTypes.val() || [];
      var roleId = $wfRole.val();
      if (!departmentId || !typeIds.length || !roleId) return;
      $wfSave.prop('disabled', true);
      $.ajax({
        url: workflowUrl,
        method: 'POST',
        data: {
          _token: $wfForm.find('input[name="_token"]').val(),
          department_id: departmentId,
          type_ids: typeIds,
          role_id: roleId,
          rank: $wfStep.val() || 1
        },
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
      }).done(function (res) {
        (res.updated || []).forEach(function (row) {
          var $cell = $('tr[data-type-id="' + row.id + '"] td.role-ranks-cell');
          if ($cell.length) {
            $cell.empty().append(renderRoleRanks(row.role_ranks_formatted));
          }
        });
        alert(res.message || 'Saved.');
        updateWorkflowSaveState();
      }).fail(function (xhr) {
        var msg = (xhr.responseJSON && (xhr.responseJSON.message || Object.values(xhr.responseJSON.errors || {})[0])) || 'Save failed.';
        alert(Array.isArray(msg) ? msg[0] : msg);
        updateWorkflowSaveState();
      });
    });
  });
</script>
</body>
</html>
