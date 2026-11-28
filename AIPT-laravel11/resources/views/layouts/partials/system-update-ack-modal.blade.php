{{-- Blocking modal for unpublished acknowledgements --}}
@if(!empty($pendingSystemUpdate))
<div class="modal fade" id="systemUpdateAckModal" tabindex="-1" role="dialog"
     aria-labelledby="systemUpdateAckTitle" aria-modal="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable" role="document">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="systemUpdateAckTitle">
                    <i class="fas fa-bullhorn mr-2"></i>System Update — Please Confirm
                </h5>
            </div>
            <form method="POST" action="{{ route('system-updates.acknowledge', $pendingSystemUpdate) }}" id="systemUpdateAckForm">
                @csrf
                <div class="modal-body">
                    @foreach($pendingSystemUpdate->moduleLabels() as $label)
                        <span class="badge badge-info mb-2">{{ $label }}</span>
                    @endforeach
                    <h4 class="mb-2">{{ $pendingSystemUpdate->title }}</h4>
                    <p class="text-muted mb-3">
                        Published {{ optional($pendingSystemUpdate->published_at)->format('d M Y') }}
                    </p>
                    <div class="alert alert-light border">
                        <strong>Summary</strong>
                        <div class="mt-1">{{ $pendingSystemUpdate->summary }}</div>
                    </div>
                    <div class="border rounded p-3 mb-3" style="max-height: 280px; overflow-y: auto; background: #fafafa; white-space: pre-wrap;">{{ $pendingSystemUpdate->body }}</div>
                    <div class="custom-control custom-checkbox">
                        <input type="checkbox" class="custom-control-input" id="systemUpdateUnderstood" name="understood" value="1" required>
                        <label class="custom-control-label" for="systemUpdateUnderstood">
                            I have read this update and I understand it.
                        </label>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <a href="{{ route('system-updates.show', $pendingSystemUpdate) }}" class="btn btn-link">
                        Open full page
                    </a>
                    <button type="submit" class="btn btn-primary" id="systemUpdateAckBtn" disabled>
                        <i class="fas fa-check mr-1"></i> Confirm
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
(function () {
    function boot() {
        var $modal = $('#systemUpdateAckModal');
        if (!$modal.length) return;
        $modal.modal({ backdrop: 'static', keyboard: false });
        $modal.modal('show');

        $('#systemUpdateUnderstood').on('change', function () {
            $('#systemUpdateAckBtn').prop('disabled', !this.checked);
        });
    }
    if (window.jQuery) {
        $(boot);
    } else {
        document.addEventListener('DOMContentLoaded', function () {
            // jQuery may load after this partial in some layouts; retry briefly
            var tries = 0;
            var t = setInterval(function () {
                tries++;
                if (window.jQuery) {
                    clearInterval(t);
                    $(boot);
                } else if (tries > 40) {
                    clearInterval(t);
                }
            }, 100);
        });
    }
})();
</script>
@endif
