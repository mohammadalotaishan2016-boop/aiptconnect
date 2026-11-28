<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create Draft - TeamWatch</title>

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
            <h1 class="m-0">Create New Draft</h1>
          </div>
          <div class="col-sm-6">
            <ol class="breadcrumb float-sm-right">
              <li class="breadcrumb-item"><a href="{{ route('tmw.index') }}">TeamWatch</a></li>
              <li class="breadcrumb-item"><a href="{{ route('tmw.drafts.index') }}">Drafts</a></li>
              <li class="breadcrumb-item active">Create</li>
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

        <form action="{{ route('tmw.drafts.store') }}" method="POST" enctype="multipart/form-data" id="draftForm">
          @csrf
          
          <!-- Auto-fill Section -->
          <div class="card">
            <div class="card-header">
              <h3 class="card-title">
                <i class="fas fa-magic mr-1"></i>
                Auto-fill from Trademark ID
              </h3>
            </div>
            <div class="card-body">
              <div class="row">
                <div class="col-md-8">
                  <div class="form-group">
                    <label for="trademark_id">Trademark ID:</label>
                    <div class="input-group">
                      <input type="text" 
                             id="trademark_id" 
                             name="trademark_id" 
                             class="form-control" 
                             placeholder="Enter trademark ID to auto-fill data..."
                             value="{{ request('id') }}">
                      <div class="input-group-append">
                        <button type="button" 
                                class="btn btn-primary" 
                                onclick="autoFillData()">
                          <i class="fas fa-search mr-1"></i>Auto-fill
                        </button>
                      </div>
                    </div>
                    <small class="form-text text-muted">Enter a trademark ID to automatically populate client information.</small>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label>&nbsp;</label>
                    <div>
                      <a href="{{ route('tmw.tm.index') }}" 
                         class="btn btn-info btn-block" 
                         target="_blank">
                        <i class="fas fa-search mr-1"></i>Search Trademarks
                      </a>
                    </div>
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
              @if(isset($tkt) && $tkt->count() > 0)
                <input type="hidden" name="ID" value="{{ $tkt[0]->id }}">
                
                <div class="row">
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="client_class">Class:</label>
                      <input type="text" 
                             name="class" 
                             class="form-control" 
                             value="{{ $tkt[0]->class }}" 
                             readonly>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="client_country">Country:</label>
                      @php $country = DB::table('countries')->where('countries.id','=',$tkt[0]->country_id)->select('country_name','code')->first(); @endphp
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
                             value="{{ $tkt[0]->register_no }}" 
                             readonly>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="client_name">Client Name:</label>
                      @php $client = DB::table('clients')->where('clients.id','=',$tkt[0]->client_id)->select('client_name')->first(); @endphp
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
                        <img src="/public/TradeMarksLogo/{{ $tkt[0]->img_paths }}" 
                             class="img-thumbnail" 
                             style="max-width: 200px; max-height: 200px;"
                             alt="Client Logo">
                      </div>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="form-group">
                      <label for="client_applicant">Applicant:</label>
                      @php $applicant = DB::table('applicants')->where('applicants.id','=',$tkt[0]->applicant_id)->select('name')->first(); @endphp
                      <input type="text" 
                             name="Applicant" 
                             class="form-control" 
                             value="{{ $applicant ? $applicant->name : 'N/A' }}" 
                             readonly>
                    </div>
                  </div>
                </div>
              @else
                <div class="alert alert-info">
                  <i class="fas fa-info-circle mr-2"></i>
                  Please enter a trademark ID above to auto-fill client information, or manually enter the data below.
                </div>
              @endif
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
                    <label for="similar_country">Country <span class="text-danger">*</span>:</label>
                    <select name="similar_country" 
                            class="form-control select2" 
                            required>
                      <option value="">Choose a country</option>
                      @foreach ($countries as $country)
                        <option value="{{ $country->id }}">{{ $country->country_name }}</option>
                      @endforeach
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_applicant">Applicant <span class="text-danger">*</span>:</label>
                    <input type="text" 
                           name="similar_Applicant" 
                           class="form-control" 
                           placeholder="Enter applicant name" 
                           required>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_class">Class(es) <span class="text-danger">*</span>:</label>
                    <input type="text" 
                           name="similar_class" 
                           class="form-control" 
                           placeholder="Enter class numbers" 
                           required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_filing_no">Filing Number <span class="text-danger">*</span>:</label>
                    <input type="text" 
                           name="similar_filing_no" 
                           class="form-control" 
                           placeholder="Enter filing number" 
                           required>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_filing_date">Filing Date <span class="text-danger">*</span>:</label>
                    <input type="date" 
                           name="similar_filing_date" 
                           class="form-control" 
                           required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_publication_date">Publication Date <span class="text-danger">*</span>:</label>
                    <input type="date" 
                           name="similar_Publication_date" 
                           class="form-control" 
                           required>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_opposition_date">Opposition Date:</label>
                    <input type="date" 
                           name="similar_opposition_date" 
                           class="form-control">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="similar_opposition_deadline">Opposition Deadline (days):</label>
                    <input type="number" 
                           name="similar_opposition_deadline" 
                           class="form-control" 
                           placeholder="Enter number of days" 
                           min="0">
                  </div>
                </div>
              </div>

              <div class="form-group">
                <label for="similar_attach">Similar Trademark Logo <span class="text-danger">*</span>:</label>
                <div class="custom-file">
                  <input type="file" 
                         name="similar_attach" 
                         class="custom-file-input" 
                         id="similar_attach" 
                         accept="image/*" 
                         required>
                  <label class="custom-file-label" for="similar_attach">Choose file...</label>
                </div>
                <small class="form-text text-muted">Upload an image file (JPG, PNG, GIF)</small>
              </div>
            </div>
          </div>

          <!-- Action Buttons -->
          <div class="card">
            <div class="card-body">
              <div class="row">
                <div class="col-md-12">
                  <div class="btn-group" role="group">
                    <button type="submit" class="btn btn-success btn-lg">
                      <i class="fas fa-save mr-2"></i>Create Draft
                    </button>
                    <a href="{{ route('tmw.drafts.index') }}" class="btn btn-secondary btn-lg">
                      <i class="fas fa-times mr-2"></i>Cancel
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
    $('input, select').on('input change', function() {
        $(this).removeClass('is-invalid');
    });
});

function autoFillData() {
    const trademarkId = $('#trademark_id').val();
    if (trademarkId) {
        window.location.href = "{{ route('tmw.drafts.autofiled') }}?id=" + trademarkId;
    } else {
        alert('Please enter a trademark ID first.');
    }
}
</script>

</body>
</html>