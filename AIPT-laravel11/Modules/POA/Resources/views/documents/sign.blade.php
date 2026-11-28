@extends('poa::layouts.master')

@section('title', 'Sign POA')

@section('content')
<div class="poa-hero"><h2 class="mb-0"><i class="bi bi-pen"></i> Sign POA — {{ $document->reference }}</h2></div>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="poa-card p-4">
            <form id="signForm">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Signer Name</label>
                    <input type="text" name="signer_name" class="form-control" required value="{{ auth()->user()->name ?? '' }}">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Email (optional)</label>
                    <input type="email" name="signer_email" class="form-control" value="{{ auth()->user()->email ?? '' }}">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Signature</label>
                    <canvas id="signaturePad" width="600" height="200" style="border:2px dashed #667eea;border-radius:12px;width:100%;cursor:crosshair;touch-action:none"></canvas>
                    <button type="button" class="btn btn-sm btn-outline-secondary mt-2" id="clearSig">Clear</button>
                </div>
                <input type="hidden" name="signature_data" id="signatureData">
                <button type="submit" class="btn btn-poa-accent w-100 rounded-pill py-2"><i class="bi bi-check-circle"></i> Sign & Save Document</button>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
(function() {
    const canvas = document.getElementById('signaturePad');
    const ctx = canvas.getContext('2d');
    let drawing = false;

    function resize() {
        const rect = canvas.getBoundingClientRect();
        canvas.width = rect.width;
        canvas.height = 200;
        ctx.strokeStyle = '#1e3c72';
        ctx.lineWidth = 2;
        ctx.lineCap = 'round';
    }
    resize();
    window.addEventListener('resize', resize);

    function pos(e) {
        const r = canvas.getBoundingClientRect();
        const x = (e.touches ? e.touches[0].clientX : e.clientX) - r.left;
        const y = (e.touches ? e.touches[0].clientY : e.clientY) - r.top;
        return { x: x * (canvas.width / r.width), y: y * (canvas.height / r.height) };
    }

    canvas.addEventListener('mousedown', e => { drawing = true; const p = pos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); });
    canvas.addEventListener('mousemove', e => { if (!drawing) return; const p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); });
    canvas.addEventListener('mouseup', () => drawing = false);
    canvas.addEventListener('touchstart', e => { e.preventDefault(); drawing = true; const p = pos(e); ctx.beginPath(); ctx.moveTo(p.x, p.y); });
    canvas.addEventListener('touchmove', e => { e.preventDefault(); if (!drawing) return; const p = pos(e); ctx.lineTo(p.x, p.y); ctx.stroke(); });
    canvas.addEventListener('touchend', () => drawing = false);

    $('#clearSig').on('click', () => ctx.clearRect(0, 0, canvas.width, canvas.height));

    $('#signForm').on('submit', function(e) {
        e.preventDefault();
        $('#signatureData').val(canvas.toDataURL('image/png'));
        $.post('{{ route('poa.sign.store', $document->reference) }}', $(this).serialize())
            .done(res => {
                Swal.fire({
                    icon: 'success',
                    title: 'Document signed',
                    text: 'Verification code: ' + res.verification_code,
                    confirmButtonColor: '#667eea'
                }).then(function () {
                    window.location = res.redirect;
                });
            })
            .fail(xhr => Swal.fire({
                icon: 'error',
                title: 'Signing failed',
                text: xhr.responseJSON?.message || 'Signing failed.',
                confirmButtonColor: '#d33'
            }));
    });
})();
</script>
@endsection
