@if(!empty($pendingClientUpdate ?? null))
<div class="modal fade" id="clientUpdateAckModal" tabindex="-1" aria-labelledby="clientUpdateAckTitle" aria-modal="true"
     data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header text-white" style="background: #26A9C5;">
                <h5 class="modal-title" id="clientUpdateAckTitle">
                    <i class="fas fa-bullhorn me-2" aria-hidden="true"></i>{{ __('clientportal::portal.update_confirm_title') }}
                </h5>
            </div>
            <form method="POST" action="{{ route('client.updates.acknowledge', $pendingClientUpdate) }}">
                @csrf
                <div class="modal-body">
                    <h4 class="mb-2">{{ $pendingClientUpdate->title }}</h4>
                    <p class="text-muted mb-3">
                        {{ __('clientportal::portal.update_published', ['date' => optional($pendingClientUpdate->published_at)->format('d M Y')]) }}
                    </p>
                    <div class="border rounded p-3 mb-3 bg-light">
                        <strong>{{ __('clientportal::portal.update_summary') }}</strong>
                        <div class="mt-1">{{ $pendingClientUpdate->summary }}</div>
                    </div>
                    <div class="border rounded p-3 mb-3" style="max-height: 280px; overflow-y: auto; white-space: pre-wrap;">{{ $pendingClientUpdate->body }}</div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="understood" value="1" id="clientUpdateUnderstood" required>
                        <label class="form-check-label" for="clientUpdateUnderstood">{{ __('clientportal::portal.update_understand') }}</label>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <a href="{{ route('client.updates.show', $pendingClientUpdate) }}" class="btn btn-link">{{ __('clientportal::portal.update_open') }}</a>
                    <button type="submit" class="btn btn-primary" id="clientUpdateAckBtn" disabled>{{ __('clientportal::portal.update_confirm') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('clientUpdateAckModal');
    if (!el || !window.bootstrap) return;
    bootstrap.Modal.getOrCreateInstance(el, { backdrop: 'static', keyboard: false }).show();
    var box = document.getElementById('clientUpdateUnderstood');
    var btn = document.getElementById('clientUpdateAckBtn');
    if (box && btn) {
        box.addEventListener('change', function () {
            btn.disabled = !box.checked;
        });
    }
});
</script>
@endif
