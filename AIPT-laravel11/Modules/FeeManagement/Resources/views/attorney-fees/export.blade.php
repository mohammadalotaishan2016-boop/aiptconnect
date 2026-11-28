<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Attorney Fee #{{ $attorneyFee->id }} — AIP&amp;T</title>
    <style>
        @page {
            margin: 28px 32px 48px 32px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, Arial, Helvetica, sans-serif;
            color: #1a2332;
            font-size: 11px;
            line-height: 1.45;
            margin: 0;
            padding: 0;
            background: #fff;
        }

        .sheet {
            width: 100%;
            border: 2px solid #1e3c72;
            position: relative;
        }

        .top-band {
            background: #1e3c72;
            color: #ffffff;
            padding: 18px 22px 14px;
        }

        .brand {
            font-size: 22px;
            font-weight: bold;
            letter-spacing: 1px;
            margin: 0 0 2px 0;
        }

        .brand-sub {
            font-size: 10px;
            opacity: 0.9;
            margin: 0;
        }

        .doc-title-row {
            background: #2a5298;
            color: #ffffff;
            padding: 10px 22px;
        }

        .doc-title {
            font-size: 14px;
            font-weight: bold;
            margin: 0;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }

        .doc-meta {
            font-size: 9px;
            opacity: 0.95;
            margin: 3px 0 0 0;
        }

        .accent-line {
            height: 5px;
            background: #c9a227;
        }

        .content {
            padding: 18px 22px 12px;
        }

        .hero {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
            background: #f4f7fb;
            border: 1px solid #d5deeb;
        }

        .hero td {
            padding: 12px 14px;
            vertical-align: top;
        }

        .hero-label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #5a6a7a;
            margin: 0 0 3px 0;
        }

        .hero-value {
            font-size: 13px;
            font-weight: bold;
            color: #1e3c72;
            margin: 0;
        }

        .hero-amount {
            font-size: 18px;
            font-weight: bold;
            color: #1e3c72;
            margin: 0;
        }

        .status-pill {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: #e8f5e9;
            color: #1b5e20;
            border: 1px solid #a5d6a7;
        }

        .status-draft {
            background: #fff8e1;
            color: #e65100;
            border-color: #ffcc80;
        }

        .status-archived {
            background: #eceff1;
            color: #455a64;
            border-color: #b0bec5;
        }

        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #1e3c72;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            margin: 14px 0 8px 0;
            padding-bottom: 4px;
            border-bottom: 2px solid #c9a227;
        }

        .grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        .grid td {
            width: 50%;
            padding: 6px 8px 6px 0;
            vertical-align: top;
        }

        .field-label {
            font-size: 8px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #6b7c8d;
            margin: 0 0 2px 0;
        }

        .field-value {
            font-size: 11px;
            font-weight: bold;
            color: #1a2332;
            margin: 0;
        }

        .muted {
            font-weight: normal;
            color: #5a6a7a;
        }

        .notes-box {
            background: #fafbfc;
            border: 1px solid #e0e6ef;
            border-left: 4px solid #2a5298;
            padding: 10px 12px;
            margin-top: 4px;
            font-size: 10px;
            color: #334;
            white-space: pre-wrap;
        }

        .footer {
            margin-top: 18px;
            border-top: 2px solid #1e3c72;
            padding: 10px 22px 12px;
            text-align: center;
            background: #f7f9fc;
        }

        .footer-brand {
            font-size: 11px;
            font-weight: bold;
            color: #1e3c72;
            margin: 0 0 2px 0;
        }

        .footer-copy {
            font-size: 9px;
            color: #5a6a7a;
            margin: 0;
        }

        .footer-date {
            font-size: 8px;
            color: #8a96a3;
            margin: 4px 0 0 0;
        }
    </style>
</head>
<body>
@php
    $statusClass = match ($attorneyFee->status ?? '') {
        'active' => '',
        'draft' => 'status-draft',
        default => 'status-archived',
    };
@endphp
<div class="sheet">
    <div class="top-band">
        <p class="brand">AIP&amp;T</p>
        <p class="brand-sub">Intellectual Property &amp; Technology — Fee Management</p>
    </div>

    <div class="doc-title-row">
        <p class="doc-title">Attorney Fee Statement</p>
        <p class="doc-meta">
            Document #AF-{{ str_pad((string) $attorneyFee->id, 5, '0', STR_PAD_LEFT) }}
            &nbsp;|&nbsp; Generated {{ now()->format('d M Y, H:i') }}
        </p>
    </div>

    <div class="accent-line"></div>

    <div class="content">
        <table class="hero">
            <tr>
                <td style="width: 55%;">
                    <p class="hero-label">Procedure</p>
                    <p class="hero-value">{{ $attorneyFee->feeType->name ?? 'N/A' }}</p>
                    <p class="hero-label" style="margin-top: 8px;">Category</p>
                    <p class="hero-value" style="font-size: 12px;">{{ $attorneyFee->feeType->category->name ?? 'N/A' }}</p>
                </td>
                <td style="width: 45%; text-align: right;">
                    <p class="hero-label">Base Amount</p>
                    <p class="hero-amount">
                        {{ number_format((float) $attorneyFee->base_amount, 2) }}
                        {{ $attorneyFee->currency }}
                    </p>
                    <p class="hero-label" style="margin-top: 8px;">Status</p>
                    <span class="status-pill {{ $statusClass }}">{{ ucfirst($attorneyFee->status) }}</span>
                </td>
            </tr>
        </table>

        <p class="section-title">Service Details</p>
        <table class="grid">
            <tr>
                <td>
                    <p class="field-label">Country</p>
                    <p class="field-value">{{ $attorneyFee->country->name ?? 'Global' }}</p>
                </td>
                <td>
                    <p class="field-label">Service Tier</p>
                    <p class="field-value">{{ $attorneyFee->service_tier ?: '—' }}</p>
                </td>
            </tr>
            <tr>
                <td>
                    <p class="field-label">Pricing Model</p>
                    <p class="field-value">{{ ucfirst($attorneyFee->pricing_model) }}</p>
                </td>
                <td>
                    <p class="field-label">Negotiable</p>
                    <p class="field-value">{{ $attorneyFee->is_negotiable ? 'Yes' : 'No' }}</p>
                </td>
            </tr>
            <tr>
                <td>
                    <p class="field-label">Client Approval Required</p>
                    <p class="field-value">{{ $attorneyFee->requires_client_approval ? 'Yes' : 'No' }}</p>
                </td>
                <td>
                    <p class="field-label">Fee ID</p>
                    <p class="field-value">#{{ $attorneyFee->id }}</p>
                </td>
            </tr>
        </table>

        <p class="section-title">Pricing</p>
        <table class="grid">
            <tr>
                <td>
                    <p class="field-label">Base Amount</p>
                    <p class="field-value">{{ number_format((float) $attorneyFee->base_amount, 2) }} {{ $attorneyFee->currency }}</p>
                </td>
                <td>
                    <p class="field-label">Exchange Rate</p>
                    <p class="field-value">{{ number_format((float) $attorneyFee->exchange_rate, 8) }}</p>
                </td>
            </tr>
            <tr>
                <td>
                    <p class="field-label">Amount in SAR</p>
                    <p class="field-value">{{ number_format((float) $attorneyFee->amount_in_sar, 2) }} SAR</p>
                </td>
                <td>
                    <p class="field-label">Amount in USD (approx.)</p>
                    <p class="field-value">{{ number_format((float) ($attorneyFee->amount_of_usd ?? 0), 2) }} USD</p>
                </td>
            </tr>
            @if($attorneyFee->pricing_model === 'hourly')
            <tr>
                <td>
                    <p class="field-label">Hourly Rate</p>
                    <p class="field-value">{{ number_format((float) $attorneyFee->hourly_rate, 2) }} {{ $attorneyFee->currency }}</p>
                </td>
                <td>
                    <p class="field-label">Estimated Hours</p>
                    <p class="field-value">{{ $attorneyFee->estimated_hours ?: '—' }}</p>
                </td>
            </tr>
            @endif
            @if($attorneyFee->pricing_model === 'percentage')
            <tr>
                <td>
                    <p class="field-label">Percentage Rate</p>
                    <p class="field-value">{{ number_format((float) $attorneyFee->percentage_rate, 2) }}%</p>
                </td>
                <td></td>
            </tr>
            @endif
            @if($attorneyFee->minimum_amount || $attorneyFee->maximum_amount)
            <tr>
                <td>
                    <p class="field-label">Minimum Amount</p>
                    <p class="field-value">
                        @if($attorneyFee->minimum_amount)
                            {{ number_format((float) $attorneyFee->minimum_amount, 2) }} {{ $attorneyFee->currency }}
                        @else
                            —
                        @endif
                    </p>
                </td>
                <td>
                    <p class="field-label">Maximum Amount</p>
                    <p class="field-value">
                        @if($attorneyFee->maximum_amount)
                            {{ number_format((float) $attorneyFee->maximum_amount, 2) }} {{ $attorneyFee->currency }}
                        @else
                            —
                        @endif
                    </p>
                </td>
            </tr>
            @endif
        </table>

        <p class="section-title">Validity</p>
        <table class="grid">
            <tr>
                <td>
                    <p class="field-label">Effective From</p>
                    <p class="field-value">{{ optional($attorneyFee->effective_from)->format('d M Y') ?: '—' }}</p>
                </td>
                <td>
                    <p class="field-label">Effective To</p>
                    <p class="field-value">{{ optional($attorneyFee->effective_to)->format('d M Y') ?: 'No end date' }}</p>
                </td>
            </tr>
        </table>

        @if($attorneyFee->description)
            <p class="section-title">Description</p>
            <div class="notes-box">{{ $attorneyFee->description }}</div>
        @endif

        @if($attorneyFee->terms_and_conditions)
            <p class="section-title">Terms &amp; Conditions</p>
            <div class="notes-box">{{ $attorneyFee->terms_and_conditions }}</div>
        @endif

        <p class="section-title">Approval &amp; Audit</p>
        <table class="grid">
            <tr>
                <td>
                    <p class="field-label">Approved By</p>
                    <p class="field-value">
                        @if($attorneyFee->approved_at)
                            {{ $attorneyFee->approver->name ?? 'System' }}
                        @else
                            <span class="muted">Not approved</span>
                        @endif
                    </p>
                </td>
                <td>
                    <p class="field-label">Approved At</p>
                    <p class="field-value">
                        {{ optional($attorneyFee->approved_at)->format('d M Y H:i') ?: '—' }}
                    </p>
                </td>
            </tr>
            <tr>
                <td>
                    <p class="field-label">Created By</p>
                    <p class="field-value">{{ $attorneyFee->creator->name ?? 'System' }}</p>
                </td>
                <td>
                    <p class="field-label">Created At</p>
                    <p class="field-value">{{ optional($attorneyFee->created_at)->format('d M Y H:i') ?: '—' }}</p>
                </td>
            </tr>
        </table>
    </div>

    <div class="footer">
        <p class="footer-brand">AIP&amp;T</p>
        <p class="footer-copy">All rights reserved to AIP&amp;T</p>
        <p class="footer-date">Confidential — For internal use only</p>
    </div>
</div>
</body>
</html>
