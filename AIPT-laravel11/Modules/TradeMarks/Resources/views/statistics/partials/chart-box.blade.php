<div class="tm-panel h-100">
    <div class="tm-panel-head">
        <div>
            <div class="tm-panel-title"><i class="fas {{ $icon ?? 'fa-chart-bar' }} mr-2"></i>{{ $title }}</div>
            @if (!empty($subtitle))
                <div class="tm-panel-sub">{{ $subtitle }}</div>
            @endif
        </div>
        <button type="button" class="btn btn-sm btn-light tm-chart-download" data-chart="{{ $id }}" data-title="{{ $title }}" title="Download as PNG">
            <i class="fas fa-download"></i>
        </button>
    </div>
    <div class="tm-panel-body" style="height: {{ $height }}px;">
        <canvas id="{{ $id }}"></canvas>
    </div>
</div>
