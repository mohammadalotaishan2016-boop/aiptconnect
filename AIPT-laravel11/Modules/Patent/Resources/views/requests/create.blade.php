@extends('patent::layouts.master')

@section('title', __('Create Requests'))

@section('content')
<div class="container">
    <h3 class="mb-4">{{ __('Create New Request') }}</h3>

    <form action="{{ route('patent.requests.store') }}" method="POST">
        @csrf
       <div class="form-group mb-3">
    <label for="id_type">{{ __('AIPT Ref (Application)') }}</label>
    <select name="id_type" class="form-control select2" required>
        <option value="">-- Select Application --</option>
        @foreach($applications as $app)
            <option value="{{ $app->id }}">{{ $app->aipt_ref }}</option>
        @endforeach
    </select>
</div>


        <div class="mb-3">
            <label>{{ __('Answered?') }}</label>
            <select name="answred" class="form-control">
                <option value="0">{{ __('No') }}</option>
                <option value="1">{{ __('Yes') }}</option>
            </select>
        </div>


<div class="mb-3">
            <label>{{ __('Type') }}</label>
            <input type="text" name="type" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>{{ __('Full Name') }}</label>
            <input type="text" name="name" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>{{ __('Email Address') }}</label>
            <input type="email" name="email" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>{{ __('Phone Number') }}</label>
            <input type="text" name="phone" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>{{ __('Subject') }}</label>
            <input type="text" name="subject" class="form-control" required>
        </div>

        <div class="mb-3">
            <label>{{ __('Message') }}</label>
            <textarea name="message" class="form-control" rows="4" required></textarea>
        </div>

        {{-- <div class="mb-3">
            <label>Linked Table (optional)</label>
            <input type="text" name="table_type" class="form-control" placeholder="{{ __('e.g., pt_clients') }}">
        </div>

        <div class="mb-3">
            <label>Linked Record ID (optional)</label>
            <input type="number" name="id_type" class="form-control">
        </div> --}}

        <button class="btn btn-success">{{ __('Save Request') }}</button>
        <a href="{{ route('patent.requests.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
    </form>
</div>
<!-- Select2 CSS -->

@endsection
 @push('script')
     <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<!-- Select2 JS -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
    $(document).ready(function() {
        $('.select2').select2({
            width: '100%'
        });
    });
</script>
 @endpush