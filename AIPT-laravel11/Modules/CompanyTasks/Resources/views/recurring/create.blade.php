@extends('layouts.master')

@section('content')
    <div class="container-fluid">
        @include('companytasks::partials.nav')

        <div class="card shadow-sm">
            <div class="card-header"><strong>New recurring rule</strong></div>
            <div class="card-body">
                <form method="post" action="{{ route('companytasks.recurring.store') }}">
                    @csrf
                    <div class="form-group">
                        <label>Title</label>
                        <input class="form-control" name="title" required value="{{ old('title') }}">
                    </div>
                    <div class="form-group">
                        <label>Description</label>
                        <textarea class="form-control" name="description" rows="3">{{ old('description') }}</textarea>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Schedule type</label>
                            <select class="form-control" name="schedule_type" required>
                                @foreach(['daily','weekly','monthly'] as $s)
                                    <option value="{{ $s }}" @selected(old('schedule_type','daily')===$s)>{{ $s }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group col-md-4">
                            <label>Timezone</label>
                            <input class="form-control" name="timezone" value="{{ old('timezone','UTC') }}">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Default assignee (user id)</label>
                            <input class="form-control" type="number" name="default_assignee_id" value="{{ old('default_assignee_id') }}">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-4">
                            <label>Every N days (daily)</label>
                            <input class="form-control" type="number" name="every_n_days" value="{{ old('every_n_days',1) }}" min="1" max="365">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Days of week (weekly, 0=Sun..6=Sat)</label>
                            <input class="form-control" name="days_of_week[]" placeholder="e.g. 1" type="number" min="0" max="6">
                        </div>
                        <div class="form-group col-md-4">
                            <label>Day of month (monthly)</label>
                            <input class="form-control" type="number" name="day_of_month" value="{{ old('day_of_month') }}" min="1" max="31">
                        </div>
                    </div>
                    <button class="btn btn-primary">Create</button>
                </form>
            </div>
        </div>
    </div>
@endsection

