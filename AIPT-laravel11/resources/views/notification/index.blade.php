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

    <div class="container mt-2">

<div class="row">
        <div class="col-lg-12 margin-tb">
            <div class="pull-left">
                <h2>Notifications for you</h2>
            </div>
          
        </div>
    </div>
   
    @if ($message = Session::get('success'))
        <div class="alert alert-success">
            <p>{{ $message }}</p>
        </div>
    @endif
   
    <table class="table table-bordered table-sm">
       <thead>
        <tr>
            <th>#Message</th>
            <th>Mark as Read</th>
           
          
        </tr>
       </thead>
    
        <tbody id="bodyData">
          @foreach(Auth::User()->unreadNotifications as $unreadNotification)
          @php
            $data = $unreadNotification->data ?? [];
          @endphp
          @if(in_array(($data['type'] ?? ''), ['secretary_ticket_resolved', 'secretary_ticket_marked_resolved', 'secretary_ticket_resolved_self', 'secretary_ticket_comment', 'secretary_ticket_comment_self'], true))
          <tr>
            <td>
              {{ $data['Title'] ?? __('Secretary ticket') }}:
              <strong>{{ $data['ticket_number'] ?? '' }}</strong>
              — {{ $data['discription'] ?? '' }}
              @if(!empty($data['ticket_id']) && Route::has('secretary.tickets.show'))
              <a href="{{ route('secretary.tickets.show', $data['ticket_id']) }}">{{ __('Open ticket') }}</a>
              @endif
            </td>
            <td><a href="{{ route('notifications.mark_read', $unreadNotification->id) }}" class="btn btn-info" role="button">Mark As Read</a></td>
          </tr>
          @elseif(($data['module'] ?? '') === 'taskops' && !empty($data['work_item_id']))
          <tr>
            <td>
              <span class="badge badge-warning">TaskOps</span>
              <strong>{{ $data['reference'] ?? '' }}</strong>
              — {{ $data['message'] ?? '' }}
              @php
                $taskOpsUrl = $data['task_url'] ?? (\Illuminate\Support\Facades\Route::has('taskops.work-items.show') ? route('taskops.work-items.show', $data['work_item_id']) : null);
              @endphp
              @if($taskOpsUrl)
              <a href="{{ $taskOpsUrl }}" class="btn btn-sm btn-success ml-1">{{ __('Open task') }}</a>
              @endif
            </td>
            <td><a href="{{ route('notifications.mark_read', $unreadNotification->id) }}" class="btn btn-info" role="button">Mark As Read</a></td>
          </tr>
          @elseif(Auth::User()->department_id == 8 && isset($data['userId']))
          <tr>
            <td>kindly verify this user <a href="/users/edit/{{ $data['userId'] }}">click here</a></td>
            <td><a href="{{ route('notifications.mark_read', $unreadNotification->id) }}" class="btn btn-info" role="button">Mark As Read</a></td>
          </tr>
          @elseif(Auth::User()->department_id == 2 && isset($data['trademarks']))
          <tr>
          <?php
          $check_trademark = DB::table('trade_mark_tickets')
          ->where('trade_mark_tickets.id', $data['trademarks'])
          ->leftJoin('countries', 'countries.id', '=', 'trade_mark_tickets.country_id')
          ->get();
          ?>
          @if(count($check_trademark) > 0)
          <td>
            kindly check this trademark  [{{ $check_trademark->first()->trademark_name }} in ({{ $check_trademark->first()->country_name }})]  <a href="/trademarkstkts/show/{{ $data['trademarks'] }}">click here</a>
            because it has a todayremindin day about {{ $data['discription'] ?? '' }}
          </td>
          @else
          <td>no notification</td>
          @endif
          <td><a href="{{ route('notifications.mark_read', $unreadNotification->id) }}" class="btn btn-info" role="button">Mark As Read</a></td>
          </tr>
          @else
          <tr>
            <td>
              <strong>{{ $data['Title'] ?? $data['title'] ?? __('Notification') }}</strong>
              @if(!empty($data['discription'] ?? $data['description'] ?? null))
                — {{ $data['discription'] ?? $data['description'] }}
              @endif
              @if(!empty($data['ticket_id']) && Route::has('secretary.tickets.show'))
                <a href="{{ route('secretary.tickets.show', $data['ticket_id']) }}">{{ __('Open ticket') }}</a>
              @endif
            </td>
            <td><a href="{{ route('notifications.mark_read', $unreadNotification->id) }}" class="btn btn-info" role="button">Mark As Read</a></td>
          </tr>
          @endif
          @endforeach
        </tbody> 
     
        
    </table>

   
</div>

          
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
