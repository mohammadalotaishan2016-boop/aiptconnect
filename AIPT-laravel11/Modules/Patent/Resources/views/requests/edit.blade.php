@extends('patent::layouts.master')

@section('title', __('Edit Request'))

@section('content')
<div class="container mt-4">
    <div class="card shadow rounded-3">
        <div class="card-header bg-warning text-dark">
            <h5 class="mb-0">Edit Request #{{ $requestItem->id }}</h5>
        </div>

        <form action="{{ route('patent.requests.update', $requestItem->id) }}" method="POST">
            @csrf
            @method('PUT')


            <div class="card-body row g-3">
<div class="form-group mb-3">
    <label>{{ __('AIPT Ref (Application)') }}</label>

    <input type="text" class="form-control" value="{{ $requestItem->aipt_ref ?? 'N/A' }}" disabled>
    <input type="hidden" name="id_type" value="{{ $requestItem->table_id }}">
</div>
       <div class="col-md-6">
                    <label>{{ __('Name') }}</label>
                    <input type="text" name="name" value="{{ old('name', $requestItem->name) }}" class="form-control" required>
                </div>

                <div class="col-md-6">
                    <label>{{ __('Email') }}</label>
                    <input type="email" name="email" value="{{ old('email', $requestItem->email) }}" class="form-control">
                </div>

                <div class="col-md-6">
                    <label>{{ __('Phone') }}</label>
                    <input type="text" name="phone" value="{{ old('phone', $requestItem->phone) }}" class="form-control">
                </div>

                <div class="col-md-6">
                    <label>{{ __('Subject') }}</label>
                    <input type="text" name="subject" value="{{ old('subject', $requestItem->subject) }}" class="form-control">
                </div>

                <div class="col-md-12">
                    <label>{{ __('Message') }}</label>
                    <textarea name="message" rows="4" class="form-control">{{ old('message', $requestItem->message) }}</textarea>
                </div>

<div class="mb-3">
    <label>{{ __('Answered?') }}</label>
    <select name="answred" class="form-control ">
        <option value="0" {{ old('answred', $requestItem->answred ?? 0) == 0 ? 'selected' : '' }}>{{ __('No') }}</option>
        <option value="1" {{ old('answred', $requestItem->answred ?? 0) == 1 ? 'selected' : '' }}>{{ __('Yes') }}</option>
    </select>
</div>


              <div class="mb-3">
    <label for="response" class="form-label">{{ __('Response') }}</label>
    <textarea name="response" class="form-control">{{ old('response', $requestItem->response ?? '') }}</textarea>
</div>


            <div class="card-footer text-end">
                <button type="submit" class="btn btn-primary">
                    <i class="fa fa-save"></i> {{ __('Update') }}
                </button>
                <a href="{{ route('patent.requests.index') }}" class="btn btn-secondary">{{ __('Cancel') }}</a>
            </div>
        </form>
    </div>
</div>
@endsection
@push('scripts')
<script>
    $(function () {
        $('.select2').select2();
    });
</script>
@endpush