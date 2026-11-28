<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ticket Conversation</title>

  @include('litigation::layouts.headerscript')

  <style>
    .request-hero {
      background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
      border-radius: 18px;
      color: #ffffff;
      padding: 28px;
      margin-bottom: 24px;
      position: relative;
      overflow: hidden;
    }

    .request-hero::after {
      content: "";
      position: absolute;
      top: -60px;
      right: -60px;
      width: 200px;
      height: 200px;
      background: rgba(255,255,255,0.12);
      border-radius: 50%;
    }

    .request-hero h2 {
      font-size: 26px;
      font-weight: 600;
    }

    .request-hero p {
      margin-bottom: 0;
      opacity: 0.9;
    }

    .hero-actions .btn {
      border-radius: 25px;
      padding: 10px 20px;
      font-weight: 500;
      box-shadow: 0 12px 22px rgba(0,0,0,0.15);
    }

    .chat-thread {
      max-height: 520px;
      overflow-y: auto;
      padding-right: 10px;
    }

    .chat-message {
      margin-bottom: 18px;
      max-width: 80%;
    }

    .chat-message .chat-meta {
      font-size: 12px;
      color: #6c757d;
      margin-bottom: 4px;
    }

    .chat-message .chat-bubble {
      display: inline-block;
      padding: 12px 16px;
      border-radius: 18px;
      box-shadow: 0 6px 18px rgba(0,0,0,0.08);
      line-height: 1.5;
    }

    .chat-client {
      text-align: left;
    }

    .chat-client .chat-bubble {
      background: #f1f3f5;
      color: #212529;
      border-radius: 18px 18px 18px 6px;
    }

    .chat-staff {
      text-align: right;
      margin-left: auto;
    }

    .chat-staff .chat-bubble {
      background: #007bff;
      color: #ffffff;
      border-radius: 18px 18px 6px 18px;
    }

    .stat-card {
      border-radius: 16px;
      box-shadow: 0 10px 25px rgba(0,0,0,0.08);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .stat-card:hover {
      transform: translateY(-3px);
      box-shadow: 0 18px 30px rgba(0,0,0,0.12);
    }

    .stat-card .value {
      font-size: 28px;
      font-weight: 600;
    }

    .form-control[readonly] {
      background-color: #f8f9fa;
    }
  </style>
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
            <h1 class="m-0">Ticket Conversation</h1>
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
      <div class="container-fluid">

        <div class="request-hero d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center">
          <div class="mb-3 mb-md-0">
            <h2>Ticket #{{ $ticket->id }} – {{ ucfirst($ticket->type) }}</h2>
            <p>Conversation with {{ $ticket->name }} • Created {{ \Carbon\Carbon::parse($ticket->created_at)->format('M d, Y g:i A') }}</p>
          </div>
          <div class="hero-actions">
            <a href="{{ route('litigation.requests.index') }}" class="btn btn-light text-primary mr-2">
              <i class="fas fa-arrow-left mr-1"></i>Back to Requests
            </a>
            <a href="{{ route('litigation.requests.nonRespondIndex') }}" class="btn btn-outline-light">
              <i class="fas fa-inbox mr-1"></i>Unanswered
            </a>
          </div>
        </div>

        @if ($errors->any())
          <div class="alert alert-danger">
            <strong>There were some problems with your input.</strong>
            <ul class="mb-0">
              @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
              @endforeach
            </ul>
          </div>
        @endif

        @if(session('success'))
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle mr-2"></i>{{ session('success') }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
          </div>
        @endif

        <div class="row">
          <div class="col-lg-4 mb-4">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-header bg-white">
                <h3 class="card-title mb-0">Ticket Details</h3>
              </div>
              <div class="card-body">
                <form method="POST" action="{{ route('litigation.requests.update', $ticket->id) }}">
                  @csrf
                  @method('PUT')

                  <div class="form-group">
                    <label for="type">Type</label>
                    <select class="form-control" id="type" name="type">
                      <option value="complain" @selected($ticket->type == 'complain')>Complain</option>
                      <option value="inquiry" @selected($ticket->type == 'inquiry')>Inquiry</option>
                    </select>
                  </div>

                  <div class="form-group">
                    <label for="Assign">Assigned To</label>
                    <select class="form-control select2" id="Assign" name="Assign">
                      <option value="">Choose an employee</option>
                      @foreach ($users as $user)
                        <option value="{{ $user->id }}" @selected($user->id == $ticket->handeled_by)>{{ $user->name }}</option>
                      @endforeach
                    </select>
                  </div>

                  <div class="form-group">
                    <label for="name">Requester Name</label>
                    <input type="text" id="name" name="name" class="form-control" value="{{ $ticket->name }}">
                  </div>

                  <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ $ticket->email }}">
                  </div>

                  <div class="form-group">
                    <label for="phone">Phone</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="{{ $ticket->phone }}">
                  </div>

                  <div class="form-group">
                    <label for="subject">Subject</label>
                    <input type="text" id="subject" name="subject" class="form-control" value="{{ $ticket->subject }}">
                  </div>

                  <div class="form-group">
                    <label for="related">Related Case</label>
                    <select class="form-control select2" id="related" name="related">
                      <option value="">No linked case</option>
                      @foreach ($tkts as $case)
                        <option value="{{ $case->id }}" @selected($case->id == $ticket->related_TKT)>{{ $case->aiptref }}</option>
                      @endforeach
                    </select>
                  </div>

                  <div class="form-group">
                    <label>Original Message</label>
                    <textarea class="form-control" rows="4" readonly>{{ $ticket->message }}</textarea>
                  </div>

                  <button class="btn btn-primary btn-block" type="submit">
                    <i class="fas fa-save mr-1"></i>Save Details
                  </button>
                </form>

                <hr class="my-4">

                <h5 class="mb-3"><i class="fas fa-link mr-2"></i>Linked Tickets</h5>
                @php
                  $linkedTickets = DB::table('li_request_links as rl')
                      ->join('li_requests as r', 'r.id', '=', 'rl.linked_request_id')
                      ->where('rl.request_id', $ticket->id)
                      ->select('r.id', 'r.subject', 'r.type', 'r.created_at')
                      ->get();
                @endphp

                @if($linkedTickets->count() > 0)
                  <ul class="list-group mb-3">
                    @foreach($linkedTickets as $linked)
                      <li class="list-group-item d-flex justify-content-between align-items-center">
                        <div>
                          <span class="badge badge-{{ $linked->type === 'complain' ? 'warning' : 'info' }} mr-2">{{ ucfirst($linked->type) }}</span>
                          {{ $linked->subject }}
                          <small class="text-muted d-block">{{ \Carbon\Carbon::parse($linked->created_at)->format('M d, Y') }}</small>
                        </div>
                        <a href="{{ route('litigation.requests.show', $linked->id) }}" class="btn btn-sm btn-outline-primary">
                          <i class="fas fa-external-link-alt"></i>
                        </a>
                      </li>
                    @endforeach
                  </ul>
                @else
                  <p class="text-muted small">No linked tickets yet.</p>
                @endif

                <button type="button" class="btn btn-outline-secondary btn-block" data-toggle="modal" data-target="#linkTicketModal">
                  <i class="fas fa-link mr-1"></i>Link Another Ticket
                </button>
              </div>
            </div>
          </div>

          <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
              <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h3 class="card-title mb-0"><i class="fas fa-comments mr-1"></i>Conversation</h3>
                <span class="badge badge-primary badge-lg">{{ $conversation->count() }} messages</span>
              </div>
              <div class="card-body chat-thread">
                @forelse ($conversation as $entry)
                  <div class="chat-message {{ $entry['sender_type'] === 'staff' ? 'chat-staff' : 'chat-client' }}">
                    <div class="chat-meta">
                      <strong>{{ $entry['sender_name'] }}</strong>
                      <span class="ml-2">{{ $entry['timestamp']->format('M d, Y g:i A') }}</span>
                    </div>
                    <div class="chat-bubble">{!! nl2br(e($entry['message'])) !!}</div>
                  </div>
                @empty
                  <p class="text-muted">No conversation history yet. Start the discussion below.</p>
                @endforelse
              </div>
              <div class="card-footer bg-light">
                <form method="POST" action="{{ route('litigation.requests.messages.store', $ticket->id) }}">
                  @csrf
                  <div class="form-group mb-2">
                    <label for="newMessage" class="sr-only">Message</label>
                    <textarea class="form-control" id="newMessage" name="message" rows="3" placeholder="Type your reply and press send026" required></textarea>
                  </div>
                  <div class="d-flex justify-content-between align-items-center">
                    <small class="text-muted" id="messageCounter">0 characters</small>
                    <button class="btn btn-primary" type="submit">
                      <i class="fas fa-paper-plane mr-1"></i>Send Message
                    </button>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>

      </div>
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
    $('.select2').select2({
      placeholder: 'Select an option',
      allowClear: true
    });

    const messageField = document.getElementById('newMessage');
    const messageCounter = document.getElementById('messageCounter');
    if (messageField && messageCounter) {
      const updateCount = () => {
        messageCounter.textContent = messageField.value.length + ' characters';
      };
      messageField.addEventListener('input', updateCount);
      updateCount();
    }
  });

</script>


<!-- Link Ticket Modal -->
<div class="modal fade" id="linkTicketModal" tabindex="-1" role="dialog" aria-labelledby="linkTicketModalLabel" aria-hidden="true">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="linkTicketModalLabel"><i class="fas fa-link mr-2"></i>Link Another Ticket</h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <form method="POST" action="{{ route('litigation.requests.link.store', $ticket->id) }}">
        @csrf
        <div class="modal-body">
          <div class="form-group">
            <label for="linkedTicket">Select Ticket to Link</label>
            <select class="form-control select2" id="linkedTicket" name="linked_ticket_id" required>
              <option value="">Choose a ticket...</option>
              @php
                $allRequests = DB::table('li_requests')
                    ->where('id', '!=', $ticket->id)
                    ->orderBy('created_at', 'desc')
                    ->get(['id', 'subject', 'type', 'name', 'created_at']);
              @endphp
              @foreach($allRequests as $req)
                <option value="{{ $req->id }}">
                  [{{ ucfirst($req->type) }}] {{ $req->subject }} - {{ $req->name }} ({{ \Carbon\Carbon::parse($req->created_at)->format('M d, Y') }})
                </option>
              @endforeach
            </select>
          </div>
          <div class="form-group">
            <label for="linkNotes">Link Notes (Optional)</label>
            <textarea class="form-control" id="linkNotes" name="notes" rows="2" placeholder="Why are these tickets related?"></textarea>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">
            <i class="fas fa-link mr-1"></i>Link Ticket
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Tutorial Overlay -->
@include('litigation::tutorial.overlay')

<script>
// Page-specific tutorial steps
function startPageTutorial() {
    const steps = [
        {
            selector: '.chat-thread',
            title: 'Conversation',
            description: 'Scroll to review the entire exchange between the requester and staff.'
        },
        {
            selector: 'form[action$="messages"]',
            title: 'Reply Box',
            description: 'Type a response and click Send Message to add to the conversation.'
        },
        {
            selector: 'form[action$="update"]',
            title: 'Ticket Details',
            description: 'Update assignment, contact info, and linked case from this panel.'
        }
    ];
    
    startTutorial(steps);
}
</script>
</body>
</html>
