<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $systemUpdate->title }}</title>
    @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    @include('layouts.navbar')
    @include('layouts.main-sidebar')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <a href="{{ route('system-updates.index') }}" class="btn btn-sm btn-secondary mb-2">
                    <i class="fas fa-arrow-left"></i> What's New
                </a>
                <h1 class="m-0">{{ $systemUpdate->title }}</h1>
            </div>
        </section>
        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    </div>
                @endif

                <div class="card">
                    <div class="card-body">
                        @foreach($systemUpdate->moduleLabels() as $label)
                            <span class="badge badge-info">{{ $label }}</span>
                        @endforeach
                        <div class="text-muted small my-2">
                            Published {{ optional($systemUpdate->published_at)->format('d M Y H:i') }}
                        </div>
                        <div class="alert alert-light border">
                            <strong>Summary</strong>
                            <div>{{ $systemUpdate->summary }}</div>
                        </div>
                        <div style="white-space: pre-wrap; line-height: 1.5;">{{ $systemUpdate->body }}</div>

                        @if($systemUpdate->requires_acknowledgement)
                            <hr>
                            @if($acknowledged)
                                <div class="alert alert-success mb-0">
                                    <i class="fas fa-check-circle"></i> You confirmed that you understand this update.
                                </div>
                            @else
                                <form method="POST" action="{{ route('system-updates.acknowledge', $systemUpdate) }}">
                                    @csrf
                                    <div class="custom-control custom-checkbox mb-3">
                                        <input type="checkbox" class="custom-control-input" id="understood" name="understood" value="1" required>
                                        <label class="custom-control-label" for="understood">
                                            I have read this update and I understand it.
                                        </label>
                                    </div>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fas fa-check"></i> Confirm
                                    </button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </section>
    </div>
    @include('layouts.footer')
</div>
@include('layouts.footerscript')
</body>
</html>
