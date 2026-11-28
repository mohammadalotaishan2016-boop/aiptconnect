<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>What's New</title>
    @include('layouts.headerscript')
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    @include('layouts.navbar')
    @include('layouts.main-sidebar')
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <div class="d-flex justify-content-between align-items-center">
                    <h1 class="m-0"><i class="fas fa-bullhorn mr-2"></i>What's New</h1>
                    @can('system-updates.manage')
                        <a href="{{ route('system-updates.manage') }}" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-cog"></i> Manage Updates
                        </a>
                    @endcan
                </div>
            </div>
        </section>
        <section class="content">
            <div class="container-fluid">
                @if(session('success'))
                    <div class="alert alert-success">{{ session('success') }}</div>
                @endif
                @forelse($updates as $update)
                    @php $acked = $update->acknowledgements->isNotEmpty(); @endphp
                    <div class="card mb-3">
                        <div class="card-body">
                            <div class="d-flex justify-content-between flex-wrap">
                                <div>
                                    @foreach($update->moduleLabels() as $label)
                                        <span class="badge badge-info">{{ $label }}</span>
                                    @endforeach
                                    @if($update->requires_acknowledgement)
                                        @if($acked)
                                            <span class="badge badge-success">Confirmed</span>
                                        @else
                                            <span class="badge badge-warning">Action required</span>
                                        @endif
                                    @endif
                                    <h4 class="mt-2 mb-1">
                                        <a href="{{ route('system-updates.show', $update) }}">{{ $update->title }}</a>
                                    </h4>
                                    <div class="text-muted small mb-2">
                                        {{ optional($update->published_at)->format('d M Y H:i') }}
                                    </div>
                                    <p class="mb-0">{{ $update->summary }}</p>
                                </div>
                                <div class="mt-2">
                                    <a href="{{ route('system-updates.show', $update) }}" class="btn btn-sm btn-primary">View</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="alert alert-light border">No system updates published yet.</div>
                @endforelse
                {{ $updates->links() }}
            </div>
        </section>
    </div>
    @include('layouts.footer')
</div>
@include('layouts.footerscript')
</body>
</html>
