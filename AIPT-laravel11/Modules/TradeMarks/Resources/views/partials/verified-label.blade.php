@once
    <style>
        .tm-verify-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.2rem 0.65rem;
            border-radius: 999px;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.01em;
            line-height: 1.4;
            vertical-align: middle;
        }

        .tm-verify-chip--block {
            display: flex;
            width: max-content;
            max-width: 100%;
            margin-top: 0.4rem;
        }

        .tm-verify-chip--on-dark {
            background: rgba(16, 185, 129, 0.16);
            color: #d1fae5;
            border-color: rgba(167, 243, 208, 0.45);
        }

        .tm-verify-chip i {
            font-size: 0.7rem;
        }

        .tm-verify {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin: 0 0 1rem;
            padding: 1rem 1.15rem;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
        }

        .tm-verify.is-verified {
            background: linear-gradient(135deg, #ecfdf5 0%, #f0fdfa 100%);
            border-color: #a7f3d0;
        }

        .tm-verify__seal {
            flex: 0 0 auto;
            width: 46px;
            height: 46px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e2e8f0;
            color: #64748b;
            font-size: 1.15rem;
        }

        .tm-verify.is-verified .tm-verify__seal {
            background: #059669;
            color: #fff;
            box-shadow: 0 8px 18px rgba(5, 150, 105, 0.28);
        }

        .tm-verify__body {
            flex: 1 1 auto;
            min-width: 0;
        }

        .tm-verify__title {
            font-size: 1rem;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.2;
        }

        .tm-verify.is-verified .tm-verify__title {
            color: #065f46;
        }

        .tm-verify__meta {
            margin-top: 0.2rem;
            color: #64748b;
            font-size: 0.85rem;
        }

        .tm-verify__meta strong {
            color: #334155;
            font-weight: 600;
        }

        .tm-verify__action {
            flex: 0 0 auto;
            margin: 0;
        }

        .tm-verify__btn {
            border: 0;
            border-radius: 999px;
            padding: 0.55rem 1rem;
            font-weight: 700;
            font-size: 0.85rem;
            cursor: pointer;
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .tm-verify__btn:hover {
            transform: translateY(-1px);
        }

        .tm-verify__btn--set {
            background: #059669;
            color: #fff;
            box-shadow: 0 6px 14px rgba(5, 150, 105, 0.25);
        }

        .tm-verify__btn--clear {
            background: #fff;
            color: #64748b;
            border: 1px solid #cbd5e1;
        }

        @media (max-width: 640px) {
            .tm-verify {
                flex-wrap: wrap;
            }

            .tm-verify__action {
                width: 100%;
            }

            .tm-verify__btn {
                width: 100%;
            }
        }
    </style>
@endonce

@php
    $isVerified = !empty($verifiedAt);
    $variant = $variant ?? 'chip';
    $verifiedOn = $isVerified ? \Carbon\Carbon::parse($verifiedAt)->format('M d, Y H:i') : null;
    $who = $verifiedByName ?: 'Unknown';
@endphp

@if ($variant === 'panel')
    <div class="tm-verify {{ $isVerified ? 'is-verified' : '' }}">
        <div class="tm-verify__seal" aria-hidden="true">
            <i class="fas {{ $isVerified ? 'fa-check' : 'fa-certificate' }}"></i>
        </div>
        <div class="tm-verify__body">
            @if ($isVerified)
                <div class="tm-verify__title">Verified</div>
                <div class="tm-verify__meta">
                    Stamped by <strong>{{ $who }}</strong> on {{ $verifiedOn }}.
                    Details stay locked. Status, its deadline, and Procedure can still be changed.
                </div>
            @else
                <div class="tm-verify__title">Not verified</div>
                <div class="tm-verify__meta">A person with verification access can stamp this trademark.</div>
            @endif
        </div>
        @can('trademark-verify')
            @if ($isVerified)
                <form class="tm-verify__action" action="{{ route('trademarkstkts.unverify', $ticketId) }}" method="POST">
                    @csrf
                    <button type="submit" class="tm-verify__btn tm-verify__btn--clear"
                            onclick="return confirm('Remove the verified label from this trademark?');">
                        Remove
                    </button>
                </form>
            @else
                <form class="tm-verify__action" action="{{ route('trademarkstkts.verify', $ticketId) }}" method="POST">
                    @csrf
                    <button type="submit" class="tm-verify__btn tm-verify__btn--set"
                            onclick="return confirm('Mark this trademark as verified? Your name will be stored on the label.');">
                        <i class="fas fa-check mr-1"></i> Verify this trademark
                    </button>
                </form>
            @endif
        @endcan
    </div>
@elseif ($isVerified)
    <span class="tm-verify-chip {{ !empty($inline) ? '' : 'tm-verify-chip--block' }} {{ !empty($onDark) ? 'tm-verify-chip--on-dark' : '' }}"
          title="Verified by {{ $who }} on {{ $verifiedOn }}">
        <i class="fas fa-check"></i>
        Verified
        @if (!empty($inline))
            <span style="font-weight: 500; opacity: 0.9;">· {{ $who }}</span>
        @endif
    </span>
@endif
