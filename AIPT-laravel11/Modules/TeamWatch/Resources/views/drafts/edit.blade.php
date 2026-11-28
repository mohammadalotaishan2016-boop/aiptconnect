<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edit Draft - TeamWatch</title>

  @include('teamwatch::layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

  <!-- Preloader -->
  <div class="preloader flex-column justify-content-center align-items-center">
    <img class="animation__shake" src="{{ URL::asset('dist/img/AdminLTELogo.png') }}" alt="AdminLTELogo" height="60" width="60">
  </div>

  <!-- Navbar -->
  @include('teamwatch::layouts.navbar')
  <!-- /.navbar -->

  <!-- Main Sidebar Container -->
  @include('teamwatch::layouts.sidebar')

  <!-- Content Wrapper. Contains page content -->
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
      <div class="container-fluid">
        <div class="row mb-2">
          <div class="col-sm-6">
            <h1 class="m-0">Edit Draft #{{ $draft[0]->id ?? 'N/A' }}</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('tmw.index') }}">TeamWatch</a></li>
              <li class="breadcrumb-item"><a href="{{ route('tmw.drafts.index') }}">Drafts</a></li>
              <li class="breadcrumb-item active">Edit</li>
            </ol>
          </div>
        </div>
      </div>
    </div>

    <!-- Main content -->
    <section class="content">
      <div class="container-fluid">

        @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <h5><i class="fas fa-exclamation-triangle mr-2"></i>Please correct the following errors:</h5>
          <ul class="mb-0">
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        @if(session()->has('message'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
          <i class="fas fa-exclamation-circle mr-2"></i>
          {{ session()->get('message') }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        @if ($message = Session::get('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
          <i class="fas fa-check-circle mr-2"></i>
          {{ $message }}
          <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
        </div>
        @endif

        <form action="{{ route('tmw.drafts.update', $draft[0]->id) }}" method="POST" enctype="multipart/form-data" id="draftForm">
          @csrf
          @method('PUT')
          
          <!-- Status and Assignment Section -->
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-cog mr-1"></i>
                Status & Assignment
              </h3>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="assigned_to">Assigned To:</label>
                    @php $user = DB::table('users')->where('users.id','=',$draft[0]->assigned_to)->select('name')->first(); @endphp
                    <input type="text" 
                           class="form-control" 
                           value="{{ $user ? $user->name : 'N/A' }}" 
                           readonly>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="Status">Status:</label>
                    <select name="Status" class="form-control select2">
                      <option value="">Choose Status</option>
                      <option value="created" {{ $draft[0]->status == "created" ? 'selected' : '' }}>Created</option>
                      <option value="assigned" {{ $draft[0]->status == "assigned" ? 'selected' : '' }}>Assigned</option>
                      @if(auth()->user()->role_id == 13)
                        <option value="rejected" {{ $draft[0]->status == "rejected" ? 'selected' : '' }}>Rejected</option>
                        <option value="sent to client" {{ $draft[0]->status == "sent to client" ? 'selected' : '' }}>Sent to Client</option>
                        <option value="client responded" {{ $draft[0]->status == "client responded" ? 'selected' : '' }}>Client Responded</option>
                        <option value="sent to ligitation" {{ $draft[0]->status == "sent to ligitation" ? 'selected' : '' }}>Sent to Litigation</option>
                      @endif
                    </select>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Client Information Section -->
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-user mr-1"></i>
                Client Information
              </h3>
            </div>
            <div class="card-body">
              <input type="hidden" name="ID_draft" value="{{ $draft[0]->related_TKT }}">
              
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="client_class">Class:</label>
                    <input type="text" 
                           name="class" 
                           class="form-control" 
                           value="{{ $draft[0]->class }}" 
                           readonly>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="client_country">Country:</label>
                    @php $country = DB::table('countries')->where('countries.id','=',$draft[0]->country_id)->select('country_name','code')->first(); @endphp
                    <input type="text" 
                           name="country" 
                           class="form-control" 
                           value="{{ $country ? $country->country_name . ' (' . $country->code . ')' : 'N/A' }}" 
                           readonly>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="client_reg_no">Registration Number:</label>
                    <input type="text" 
                           name="regno" 
                           class="form-control" 
                           value="{{ $draft[0]->register_no }}" 
                           readonly>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="client_name">Client Name:</label>
                    @php $client = DB::table('clients')->where('clients.id','=',$draft[0]->client_id)->select('client_name')->first(); @endphp
                    <input type="text" 
                           name="client" 
                           class="form-control" 
                           value="{{ $client ? $client->client_name : 'N/A' }}" 
                           readonly>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Client Logo:</label>
                    <div class="text-center">
                      <img src="/public/TradeMarksLogo/{{ $draft[0]->img_paths }}" 
                           class="img-thumbnail" 
                           style="max-width: 200px; max-height: 200px;"
                           alt="Client Logo">
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="client_applicant">Applicant:</label>
                    @php $applicant = DB::table('applicants')->where('applicants.id','=',$draft[0]->applicant_id)->select('name')->first(); @endphp
                    <input type="text" 
                           name="Applicant" 
                           class="form-control" 
                           value="{{ $applicant ? $applicant->name : 'N/A' }}" 
                           readonly>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Similar Trademark Information Section -->
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-copy mr-1"></i>
                Similar Trademark Information
              </h3>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_country">Country:</label>
                    <select name="similar_country" class="form-control select2">
                      <option value="">Choose a country</option>
                      @foreach ($countries as $country)
                        <option value="{{ $country->id }}" {{ $country->id == $draft[0]->country_id_similar ? 'selected' : '' }}>
                          {{ $country->country_name }}
                        </option>
                      @endforeach
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_applicant">Applicant:</label>
                    <input type="text" 
                           name="similar_Applicant" 
                           class="form-control" 
                           value="{{ $draft[0]->Applicant }}" 
                           placeholder="Enter applicant name">
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_class">Class(es):</label>
                    <input type="text" 
                           name="similar_class" 
                           class="form-control" 
                           value="{{ $draft[0]->similar_class }}" 
                           placeholder="Enter class numbers">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_filing_no">Filing Number:</label>
                    <input type="text" 
                           name="similar_filing_no" 
                           class="form-control" 
                           value="{{ $draft[0]->similar_filing_no }}" 
                           placeholder="Enter filing number">
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_filing_date">Filing Date:</label>
                    <input type="date" 
                           name="similar_filing_date" 
                           class="form-control" 
                           value="{{ $draft[0]->similar_filing_date }}">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_publication_date">Publication Date:</label>
                    <input type="date" 
                           name="similar_Publication_date" 
                           class="form-control" 
                           value="{{ $draft[0]->similar_publication_date }}">
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_opposition_date">Opposition Date:</label>
                    <input type="date" 
                           name="similar_opposition_date" 
                           class="form-control" 
                           value="{{ $draft[0]->similar_opposition_date }}">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_opposition_deadline">Opposition Deadline (days):</label>
                    <input type="number" 
                           name="similar_opposition_deadline" 
                           class="form-control" 
                           value="{{ $draft[0]->similar_opposition_deadline }}" 
                           placeholder="Enter number of days" 
                           min="0">
                  </div>
                </div>
              </div>

              <div class="form-group">
                <label for="similar_attach">Similar Trademark Logo:</label>
                <div class="row">
                  <div class="col-md-6">
                    @if($draft[0]->similar_img_paths)
                      <div class="text-center mb-3">
                        <img src="/TMW/{{ $draft[0]->similar_img_paths }}" 
                             class="img-thumbnail" 
                             style="max-width: 200px; max-height: 200px;"
                             alt="Current Logo">
                        <p class="text-muted mt-2">Current Logo</p>
                      </div>
                    @endif
                  </div>
                  <div class="col-md-6">
                    <div class="custom-file">
                      <input type="file" 
                             name="similar_attach" 
                             class="custom-file-input" 
                             id="similar_attach" 
                             accept="image/*">
                      <label class="custom-file-label" for="similar_attach">Choose new file...</label>
                    </div>
                    <small class="form-text text-muted">Upload a new image file to replace the current one</small>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Comments and Attachments Section -->
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-comments mr-1"></i>
                Comments & Attachments
              </h3>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="comment">Comment:</label>
                    <textarea name="comment" 
                              class="form-control" 
                              rows="3" 
                              placeholder="Add a comment (max 500 characters)"
                              maxlength="500"></textarea>
                    <small class="form-text text-muted">Optional: Add a comment about this update</small>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="attach">Attachment:</label>
                    <div class="custom-file">
                      <input type="file" 
                             name="attach" 
                             class="custom-file-input" 
                             id="attach" 
                             accept=".pdf,.xlsx,.csv,.docx,.doc,.oft">
                      <label class="custom-file-label" for="attach">Choose file...</label>
                    </div>
                    <small class="form-text text-muted">Supported formats: PDF, Excel, CSV, Word, OFT</small>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Draft History Section -->
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-history mr-1"></i>
                Draft History
              </h3>
            </div>
            <div class="card-body">
              <div class="table-responsive">
                <table class="table table-striped table-hover">
                  <thead class="thead-dark">
                    <tr>
                      <th>Type</th>
                      <th>Comment</th>
                      <th>Attachment</th>
                      <th>Added By</th>
                      <th>Date</th>
                    </tr>
                  </thead>
                  <tbody>
                    @forelse ($trademark_ticket_histories as $comment)
                      <tr>
                        <td>
                          <span class="badge badge-{{ $comment->type == 'status update' ? 'primary' : ($comment->type == 'attachment Upload' ? 'success' : 'info') }}">
                            {{ ucfirst(str_replace('_', ' ', $comment->type)) }}
                          </span>
                        </td>
                        <td>{{ $comment->comment }}</td>
                        <td>
                          @if($comment->file_path)
                            <div class="btn-group" role="group">
                              <a href="{{ asset('public/TMW_Draft_files/') . '/' . $comment->file_path }}" 
                                 target="_blank" 
                                 class="btn btn-sm btn-info">
                                <i class="fas fa-eye"></i> View
                              </a>
                              <a href="{{ asset('/files/TMW_Draft_files/') . '/' . $comment->file_path }}" 
                                 download 
                                 class="btn btn-sm btn-success">
                                <i class="fas fa-download"></i> Download
                              </a>
                            </div>
                          @else
                            <span class="text-muted">No attachment</span>
                          @endif
                        </td>
                        <td>{{ $comment->username }}</td>
                        <td>{{ \Carbon\Carbon::parse($comment->created_at)->format('M d, Y H:i') }}</td>
                      </tr>
                    @empty
                      <tr>
                        <td colspan="5" class="text-center text-muted">
                          <i class="fas fa-inbox fa-2x mb-2"></i>
                          <p>No history available</p>
                        </td>
                      </tr>
                    @endforelse
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="card">
            <div class="card-body">
              <div class="row">
                <div class="col-md-12">
                  <div class="btn-group" role="group">
                    @if($draft[0]->status != 'sent to ligitation')
                      <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-save mr-2"></i>Update Draft
                      </button>
                    @endif
                    <a href="{{ route('tmw.drafts.index') }}" class="btn btn-secondary btn-lg">
                      <i class="fas fa-arrow-left mr-2"></i>Back to List
                    </a>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </form>

      </div>
    </section>
  </div>

  @include('teamwatch::layouts.footer')
</div>

@include('teamwatch::layouts.footerscript')

<script>
$(document).ready(function() {
    // Initialize Select2
    $('.select2').select2({
        theme: 'bootstrap4',
        placeholder: 'Select an option'
    });

    // File input label update
    $('.custom-file-input').on('change', function() {
        let fileName = $(this).val().split('\\').pop();
        $(this).next('.custom-file-label').addClass("selected").html(fileName);
    });

    // Form validation
    $('#draftForm').on('submit', function(e) {
        let isValid = true;
        
        // Check required fields
        $('input[required], select[required]').each(function() {
            if (!$(this).val()) {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });

        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields.');
        }
    });

    // Remove validation classes on input
    $('input, select, textarea').on('input change', function() {
        $(this).removeClass('is-invalid');
    });
});
</script>

</body>
</html>