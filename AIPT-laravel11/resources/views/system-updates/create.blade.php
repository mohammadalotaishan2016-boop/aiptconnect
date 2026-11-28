<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create System Update</title>
    @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    @include('layouts.navbar')
    @include('layouts.main-sidebar')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <h1>New System Update</h1>
            </div>
        </section>
        <section class="content">
            <div class="container-fluid">
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif
                <div class="card">
                    <form method="POST" action="{{ route('system-updates.store') }}">
                        @csrf
                        <div class="card-body">
                            @include('system-updates._form')
                        </div>
                        <div class="card-footer">
                            <a href="{{ route('system-updates.manage') }}" class="btn btn-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save</button>
                        </div>
                    </form>
                </div>
            </div>
        </section>
    </div>
    @include('layouts.footer')
</div>
@include('layouts.footerscript')
</body>
</html>
