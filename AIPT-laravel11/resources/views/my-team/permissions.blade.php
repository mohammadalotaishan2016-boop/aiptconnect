<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Permissions for {{ $user->name }} - AIPT</title>
  @include('layouts.headerscript')
  <style>
    .permission-group { margin-bottom: 25px; border: 1px solid #e3e6f0; border-radius: 10px; padding: 15px; background: #f8f9fc; }
    .permission-group-header { font-size: 1.1rem; font-weight: 600; color: #5a5c69; margin-bottom: 15px; padding-bottom: 10px; border-bottom: 2px solid #4e73df; display: flex; justify-content: space-between; align-items: center; }
    .permission-item { padding: 8px 12px; margin: 5px 0; background: white; border-radius: 5px; border: 1px solid #e3e6f0; }
    .permission-item label { margin-bottom: 0; cursor: pointer; display: flex; align-items: center; width: 100%; }
    .permission-item input[type="checkbox"] { width: 20px; height: 20px; margin-right: 10px; cursor: pointer; }
    .permission-page { margin-top: 8px; padding-left: 30px; }
    .permission-page a { display: inline-block; word-break: break-all; }
    .permission-page-shot { display: block; width: 100%; max-width: 420px; height: auto; margin-top: 6px; border: 1px solid #d1d3e2; border-radius: 6px; background: #fff; }
    .group-toggle-btn { font-size: 0.85rem; padding: 4px 12px; border-radius: 15px; }
    .search-box { border-radius: 25px; border: 2px solid #e3e6f0; padding: 10px 20px; }
    .permission-badge { display: inline-block; padding: 3px 8px; border-radius: 12px; font-size: 0.75rem; margin-left: 8px; }
    .module-icon { font-size: 1.2rem; margin-right: 8px; }
  </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
  @include('layouts.navbar')
  @include('layouts.sidebar')

  <div class="content-wrapper">
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">{{ $user->name }} <small class="text-muted">{{ $user->username }}</small></h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
              <li class="breadcrumb-item"><a href="{{ route('my-team.index') }}">My team</a></li>
              <li class="breadcrumb-item active">{{ $user->username }}</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <section class="content">
      <div class="container-fluid">
        @if (session('success'))
          <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if ($errors->any())
          <div class="alert alert-danger">
            <strong>Whoops!</strong> There were some problems with your input.
            <ul class="mb-0 mt-2">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        <div class="card">
          <div class="card-header bg-primary text-white">
            <h3 class="card-title mb-0">Permissions for {{ $user->name }} ({{ $user->username }})</h3>
          </div>
          <form action="{{ route('my-team.permissions.update', $user->id) }}" method="POST">
            @csrf
            @method('PUT')
            <div class="card-body">
              <div class="d-flex align-items-center mb-3" dir="rtl">
                <img src="{{ asset('images/my-team-permissions-hint.jpg') }}" alt="" width="72" height="72" class="rounded ml-3" style="object-fit: cover;">
                <p class="mb-0 text-muted">تظهر صلاحياتك، وتختار ما تضعه على دور هذا الشخص ثم تحفظ. إدارة المستخدمين وإدارة الأدوار لا تظهر إلا إذا كانت على دورك. المربع المحدد يعني أنها على دوره الآن.</p>
              </div>
              <p class="text-muted">You see your permissions and choose which of them to put on this person's role. User Management and Role Management appear only when they are on your role. A checked box is already on his role.</p>
              <p class="text-muted">Each permission shows the screen it opens, with the page link and a screenshot. Several permissions can share one screen, such as list, edit, and delete on the same list.</p>
              <p><span class="badge badge-primary" id="permission-badge">{{ count($selectedPermissionIds) }} selected</span></p>

              <div class="form-group">
                <input type="text" id="permission-search" class="form-control search-box" placeholder="Search permissions...">
              </div>

              <div id="permissions-container">
                @if ($permissions->isEmpty())
                  <div class="alert alert-info mb-0">لا تملك صلاحيات لمنحها. You have no permissions to assign.</div>
                @else
                  @include('roles.partials.permission-groups', [
                      'permissions' => $permissions,
                      'selectedPermissionIds' => $selectedPermissionIds,
                  ])
                @endif
              </div>
              <div id="no-results" class="alert alert-info" style="display: none;">No permissions found matching your search.</div>
            </div>
            <div class="card-footer text-right">
              <a href="{{ route('my-team.index') }}" class="btn btn-secondary">Back</a>
              <button type="submit" class="btn btn-primary">Save permissions</button>
            </div>
          </form>
        </div>
      </div>
    </section>
  </div>

  @include('layouts.footer')
</div>
@include('layouts.footerscript')
<script>
  $(function () {
    function updateCounts() {
      $('#permission-badge').text($('.permission-checkbox:checked').length + ' selected');
    }
    $('.select-group').on('click', function () {
      $('.permission-group[data-module="' + $(this).data('module') + '"] .permission-checkbox').prop('checked', true);
      updateCounts();
    });
    $('.deselect-group').on('click', function () {
      $('.permission-group[data-module="' + $(this).data('module') + '"] .permission-checkbox').prop('checked', false);
      updateCounts();
    });
    $('.permission-checkbox').on('change', updateCounts);
    $('#permission-search').on('keyup', function () {
      const term = $(this).val().toLowerCase();
      let hasResults = false;
      if (term === '') {
        $('.permission-group, .permission-item').show();
        $('#no-results').hide();
        return;
      }
      $('.permission-group').each(function () {
        let groupHas = false;
        $(this).find('.permission-item').each(function () {
          const name = (String($(this).data('permission') || '') + ' ' + String($(this).data('page') || '')).toLowerCase();
          const match = name.includes(term);
          $(this).toggle(match);
          if (match) { groupHas = true; hasResults = true; }
        });
        $(this).toggle(groupHas);
      });
      $('#no-results').toggle(!hasResults);
    });
    updateCounts();
  });
</script>
</body>
</html>
