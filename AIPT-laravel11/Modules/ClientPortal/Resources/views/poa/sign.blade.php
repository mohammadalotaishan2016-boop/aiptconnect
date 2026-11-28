@extends('clientportal::layouts.master')

@section('title', __('clientportal::portal.sign_poa'))

@section('content')
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card-custom">
                <div class="card-body p-4">
                    <h2 class="fw-bold mb-1">{{ __('clientportal::portal.sign_poa') }}</h2>
                    <p class="text-muted mb-4">{{ $document->reference }}</p>

                    <form id="signForm">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="signerName">{{ __('clientportal::portal.signer_name') }}</label>
                            <input type="text" name="signer_name" id="signerName" class="form-control" required
                                   value="{{ old('signer_name', $client->representative_name ?: $client->contact_person) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="signerEmail">{{ __('clientportal::portal.email') }}</label>
                            <input type="email" name="signer_email" id="signerEmail" class="form-control"
                                   value="{{ old('signer_email', $client->email) }}">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">{{ __('clientportal::portal.signature') }}</label>
                            <canvas id="signaturePad" width="600" height="200" style="border:2px dashed #26A9C5;border-radius:12px;width:100%;cursor:crosshair;touch-action:none;background:#fff"></canvas>
                            <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="clearSig">{{ __('clientportal::portal.clear') }}</button>
                        </div>
                        <input type="hidden" name="signature_data" id="signatureData">
                        <div id="signError" class="alert alert-danger d-none"></div>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-check me-2"></i>{{ __('clientportal::portal.sign_and_save') }}
                        </button>
                        <a href="{{ route('client.poa.created', $document->reference) }}" class="btn btn-outline-secondary ms-2">{{ __('clientportal::portal.back') }}</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function () {
    const canvas = document.getElementById('signaturePad');
    const ctx = canvas.getContext('2d');
    let drawing = false;
    let drew = false;

    function prepare() {
        ctx.strokeStyle = '#1d4f73';
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
    }
    prepare();

    function pos(e) {
        const r = canvas.getBoundingClientRect();
        const src = e.touches ? e.touches[0] : e;
        return {
            x: (src.clientX - r.left) * (canvas.width / r.width),
            y: (src.clientY - r.top) * (canvas.height / r.height)
        };
    }

    canvas.addEventListener('mousedown', function (e) {
        drawing = true;
        const p = pos(e);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
    });
    canvas.addEventListener('mousemove', function (e) {
        if (!drawing) return;
        drew = true;
        const p = pos(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
    });
    canvas.addEventListener('mouseup', function () { drawing = false; });
    canvas.addEventListener('mouseleave', function () { drawing = false; });
    canvas.addEventListener('touchstart', function (e) {
        e.preventDefault();
        drawing = true;
        const p = pos(e);
        ctx.beginPath();
        ctx.moveTo(p.x, p.y);
    }, { passive: false });
    canvas.addEventListener('touchmove', function (e) {
        e.preventDefault();
        if (!drawing) return;
        drew = true;
        const p = pos(e);
        ctx.lineTo(p.x, p.y);
        ctx.stroke();
    }, { passive: false });
    canvas.addEventListener('touchend', function () { drawing = false; });

    document.getElementById('clearSig').addEventListener('click', function () {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        drew = false;
        prepare();
    });

    document.getElementById('signForm').addEventListener('submit', function (e) {
        e.preventDefault();
        const error = document.getElementById('signError');
        error.classList.add('d-none');
        if (!drew) {
            error.textContent = @json(__('clientportal::portal.draw_signature'));
            error.classList.remove('d-none');
            return;
        }
        document.getElementById('signatureData').value = canvas.toDataURL('image/png');
        $.post(@json(route('client.poa.sign.store', $document->reference)), $(this).serialize())
            .done(function (res) {
                window.location = res.redirect;
            })
            .fail(function (xhr) {
                const message = (xhr.responseJSON && (xhr.responseJSON.message
                    || (xhr.responseJSON.errors && Object.values(xhr.responseJSON.errors)[0][0])))
                    || 'Signing failed.';
                error.textContent = message;
                error.classList.remove('d-none');
            });
    });
})();
</script>
@endsection
