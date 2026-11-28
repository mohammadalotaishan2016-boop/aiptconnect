@extends('poa::layouts.master')

@section('title', 'POA Dashboard')

@section('content')
<div class="poa-hero animate__animated animate__fadeInDown">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h2 class="mb-1"><i class="bi bi-file-earmark-text"></i> Power of Attorney</h2>
            <p class="mb-0 opacity-75">Create, manage, and sign POA documents across all modules</p>
        </div>
        @can('poa-document-create')
        <a href="{{ route('poa.wizard.create') }}" class="btn btn-light btn-lg rounded-pill px-4">
            <i class="bi bi-plus-circle"></i> New POA
        </a>
        @endcan
    </div>
</div>

<div class="row g-4 mb-4">
    @foreach([
        ['label' => 'Total Documents', 'value' => $stats['documents'], 'icon' => 'folder', 'color' => '#667eea'],
        ['label' => 'Signed', 'value' => $stats['signed'], 'icon' => 'pen', 'color' => '#43e97b'],
        ['label' => 'Active Agents', 'value' => $stats['agents'], 'icon' => 'people', 'color' => '#f093fb'],
        ['label' => 'Templates', 'value' => $stats['templates'], 'icon' => 'file-code', 'color' => '#4facfe'],
    ] as $stat)
    <div class="col-md-3">
        <div class="poa-card p-4 h-100" style="border-left: 4px solid {{ $stat['color'] }}">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width:48px;height:48px;background:{{ $stat['color'] }}22;color:{{ $stat['color'] }}">
                    <i class="bi bi-{{ $stat['icon'] }} fs-4"></i>
                </div>
                <div>
                    <div class="text-muted small">{{ $stat['label'] }}</div>
                    <div class="fs-3 fw-bold">{{ $stat['value'] }}</div>
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <div class="poa-card p-4">
            <h5 class="mb-3">POA Types</h5>
            <div class="row g-3">
                @foreach($types as $type)
                <div class="col-md-4">
                    @can('poa-document-create')
                    <a href="{{ route('poa.wizard.create', ['type_id' => $type->id]) }}" class="text-decoration-none">
                        <div class="border rounded-3 p-3 h-100 hover-lift" style="transition:all .3s">
                            <h6 class="text-dark mb-1">{{ $type->name_en }}</h6>
                            <small class="text-muted">{{ $type->name_ar }}</small>
                        </div>
                    </a>
                    @else
                    <div class="border rounded-3 p-3 h-100">
                        <h6 class="text-dark mb-1">{{ $type->name_en }}</h6>
                        <small class="text-muted">{{ $type->name_ar }}</small>
                    </div>
                    @endcan
                </div>
                @endforeach
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="poa-card p-4">
            <h5 class="mb-3">Quick Actions</h5>
            <div class="d-grid gap-2">
                @can('poa-document-create')
                <a href="{{ route('poa.wizard.create') }}" class="btn btn-poa"><i class="bi bi-magic"></i> Create POA</a>
                @endcan
                @canany(\Modules\POA\Policies\POADocumentPolicy::ENTRY_PERMISSIONS)
                <a href="{{ route('poa.documents.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="bi bi-folder2-open"></i> View Documents</a>
                @endcanany
                @canany(['poa-report-view', 'poa-document-list', 'poa-document-list-all'])
                <a href="{{ route('poa.reports.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="bi bi-bar-chart-line"></i> Intelligence Report</a>
                @endcanany
                @can('poa-document-create')
                <a href="{{ route('poa.batches.create') }}" class="btn btn-outline-secondary rounded-pill"><i class="bi bi-globe2"></i> POA by country</a>
                @endcan
                @canany(['poa-template-list', 'poa-template-view', 'poa-admin-manage'])
                <a href="{{ route('poa.admin.drafts.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="bi bi-file-earmark-richtext"></i> Draft POA</a>
                <a href="{{ route('poa.admin.templates.index') }}" class="btn btn-outline-secondary rounded-pill"><i class="bi bi-gear"></i> Manage Templates</a>
                @endcanany
            </div>
        </div>
    </div>
</div>
@endsection

@section('styles')
<style>.hover-lift:hover { transform: translateY(-4px); box-shadow: 0 8px 20px rgba(0,0,0,.1); }</style>
@endsection
