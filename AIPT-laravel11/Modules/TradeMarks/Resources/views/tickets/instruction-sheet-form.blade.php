<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instruction Sheet — {{ $ticket->trademark_name ?? 'Trademark' }}</title>
    @include('layouts.headerscript')
    <style>
        .page-header {
            background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%);
            color: #fff;
            padding: 1.5rem 1.75rem;
            margin-bottom: 1.5rem;
            border-radius: 12px;
        }
        .page-header h1 { font-size: 1.5rem; font-weight: 700; margin: 0 0 .35rem; }
        .page-header .meta { opacity: .9; font-size: .95rem; }
        .sheet-card {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 8px 24px rgba(0,0,0,.08);
            padding: 1.5rem;
            margin-bottom: 1.25rem;
        }
        .sheet-card h5 {
            font-weight: 700;
            color: #2d3748;
            border-bottom: 2px solid #edf2f7;
            padding-bottom: .6rem;
            margin-bottom: 1rem;
        }
        .readonly-box {
            background: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: .65rem .85rem;
            min-height: 42px;
        }
        .logo-preview {
            max-width: 120px;
            max-height: 120px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 4px;
            background: #fff;
        }
        .goods-block {
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1rem;
            background: #fafbfc;
        }
        .goods-block h6 { font-weight: 700; margin-bottom: .75rem; color: #1a365d; }
        .hint { color: #718096; font-size: .85rem; }
        .type-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .75rem; }
        @media (min-width: 992px) { .type-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .type-card {
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            padding: .85rem .9rem;
            cursor: pointer;
            background: #fff;
            min-height: 78px;
        }
        .type-card.active { border-color: #2d3748; background: #edf2f7; }
        .type-card input { margin-right: .4rem; }
        .type-card small { display: block; color: #718096; margin-top: .25rem; }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
@php
    $sheetTypes = $sheetTypes ?? [];
    $selectedType = old('sheet_type', 'filing');
@endphp
<div class="wrapper">
    @include('layouts.navbar')
    @include('trademarks::layouts.sidebar')

    <div class="content-wrapper">
        <section class="content pt-3">
            <div class="container-fluid">
                <div class="page-header">
                    <div class="d-flex justify-content-between align-items-start flex-wrap">
                        <div>
                            <h1><i class="fas fa-file-alt mr-2"></i>Instruction Sheet</h1>
                            <div class="meta">
                                Choose the sheet type for ticket #{{ $ticket->id }}, complete the fields, then download PDF
                            </div>
                        </div>
                        <a href="{{ route('trademarkstkts.show', $ticket->id) }}" class="btn btn-light btn-sm mt-1">
                            <i class="fas fa-arrow-left"></i> Back to Trademark
                        </a>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <strong>Please fix the following:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('trademarkstkts.instruction-sheet.pdf', $ticket->id) }}" id="instructionSheetForm">
                    @csrf

                    <div class="sheet-card">
                        <h5>Sheet type</h5>
                        <p class="hint mb-3">One PDF layout per type. Notes is available on all types.</p>
                        <div class="type-grid">
                            @foreach($sheetTypes as $key => $type)
                                <label class="type-card {{ $selectedType === $key ? 'active' : '' }}" data-type="{{ $key }}">
                                    <input type="radio" name="sheet_type" value="{{ $key }}"
                                           data-default-notes="{{ e($type['default_notes'] ?? '') }}"
                                           {{ $selectedType === $key ? 'checked' : '' }} required>
                                    <strong>{{ $type['label'] }}</strong>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div class="sheet-card">
                        <h5>Header (from ticket)</h5>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="font-weight-bold">Application Country</label>
                                <div class="readonly-box">{{ $ticket->country_name ?? '—' }}</div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="font-weight-bold">Date</label>
                                <div class="readonly-box">{{ $sheetDate->format('d F Y') }} <span class="hint">(today)</span></div>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="font-weight-bold">Operation Year</label>
                                <div class="readonly-box">{{ $sheetDate->format('Y') }}</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">AIPT Ref.</label>
                                <div class="readonly-box">{{ $ticket->aiptref ?? '—' }}</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="font-weight-bold">TM Name</label>
                                <div class="readonly-box">{{ $ticket->trademark_name ?? '—' }}</div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="font-weight-bold">TM Logo</label>
                                <div>
                                    @if($logoUrl)
                                        <img src="{{ $logoUrl }}" alt="Logo" class="logo-preview">
                                    @else
                                        <div class="readonly-box text-muted">No logo on file</div>
                                    @endif
                                </div>
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="font-weight-bold">Class</label>
                                <div class="readonly-box">{{ !empty($classes) ? implode(', ', $classes) : '—' }}</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="register_no" class="font-weight-bold">Trademark / Registration No.</label>
                                <input type="text" name="register_no" id="register_no" class="form-control"
                                       value="{{ old('register_no', $ticket->register_no ?? '') }}"
                                       placeholder="Registration / trademark number">
                            </div>
                        </div>
                    </div>

                    {{-- FILING --}}
                    <div class="js-type-section" data-types="filing">
                        <div class="sheet-card">
                            <h5>1) Trademark Details — Filing</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="tm_description" class="font-weight-bold">TM Description</label>
                                    <input type="text" name="tm_description" id="tm_description" class="form-control"
                                           value="{{ old('tm_description', data_get($ticket, 'trademark_brief') ?: '(word mark)') }}"
                                           placeholder="(word mark)">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <div class="custom-control custom-checkbox mt-4">
                                        <input type="hidden" name="is_multiclass" value="0">
                                        <input type="checkbox" class="custom-control-input" id="is_multiclass"
                                               name="is_multiclass" value="1"
                                               {{ old('is_multiclass', $isMulticlass) ? 'checked' : '' }}>
                                        <label class="custom-control-label" for="is_multiclass">MultiClass Application</label>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Priority Claim</label>
                                    <div class="d-flex" style="gap: 1.5rem;">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="priority_no" name="priority_claim" value="NO"
                                                   class="custom-control-input"
                                                   {{ old('priority_claim', 'NO') === 'NO' ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="priority_no">NO</label>
                                        </div>
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="priority_yes" name="priority_claim" value="YES"
                                                   class="custom-control-input"
                                                   {{ old('priority_claim') === 'YES' ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="priority_yes">YES</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Color Claim</label>
                                    <div class="d-flex" style="gap: 1.5rem;">
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="color_no" name="color_claim" value="NO"
                                                   class="custom-control-input"
                                                   {{ old('color_claim', 'NO') === 'NO' ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="color_no">NO</label>
                                        </div>
                                        <div class="custom-control custom-radio">
                                            <input type="radio" id="color_yes" name="color_claim" value="YES"
                                                   class="custom-control-input"
                                                   {{ old('color_claim') === 'YES' ? 'checked' : '' }}>
                                            <label class="custom-control-label" for="color_yes">YES</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Applicant (filing, documents, renewal) --}}
                    <div class="js-type-section" data-types="filing,documents_for_use,renewal">
                        <div class="sheet-card">
                            <h5>Applicant Details</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="font-weight-bold">Name (EN)</label>
                                    <div class="readonly-box">{{ $ticket->applicant_name ?? '—' }}</div>
                                </div>
                                <div class="col-md-6 mb-3 js-type-section" data-types="filing">
                                    <label for="applicant_name_ar" class="font-weight-bold">Name (AR)</label>
                                    <input type="text" name="applicant_name_ar" id="applicant_name_ar"
                                           class="form-control" dir="rtl"
                                           value="{{ old('applicant_name_ar') }}"
                                           placeholder="اسم مقدم الطلب">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="applicant_nationality" class="font-weight-bold">Nationality</label>
                                    <input type="text" name="applicant_nationality" id="applicant_nationality"
                                           class="form-control"
                                           value="{{ old('applicant_nationality', $ticket->applicant_nationality ?? '') }}">
                                </div>
                                <div class="col-md-6 mb-3 js-type-section" data-types="filing">
                                    <label for="applicant_type" class="font-weight-bold">Applicant Type</label>
                                    <input type="text" name="applicant_type" id="applicant_type" class="form-control"
                                           value="{{ old('applicant_type') }}"
                                           placeholder="e.g. Limited Company">
                                </div>
                                <div class="col-12 mb-3">
                                    <label for="applicant_address" class="font-weight-bold">Address (EN)</label>
                                    <textarea name="applicant_address" id="applicant_address" rows="3"
                                              class="form-control"
                                              placeholder="Full applicant address">{{ old('applicant_address') }}</textarea>
                                </div>
                                <div class="col-12 mb-3 js-type-section" data-types="filing">
                                    <label for="applicant_address_ar" class="font-weight-bold">Address (AR)</label>
                                    <textarea name="applicant_address_ar" id="applicant_address_ar" rows="3"
                                              class="form-control" dir="rtl"
                                              placeholder="العنوان بالعربية">{{ old('applicant_address_ar') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- FILING goods --}}
                    <div class="js-type-section" data-types="filing">
                        <div class="sheet-card">
                            <h5>3) Goods / Services</h5>
                            <p class="hint mb-3">
                                Search and select Nice Classification goods/services for each class.
                            </p>
                            @forelse($classes as $class)
                                @php
                                    $classKey = (string) $class;
                                    $classNum = (int) $class;
                                    $preselected = $selectedGoods[$classKey] ?? collect();
                                @endphp
                                <div class="goods-block">
                                    <h6>Class {{ $class }}</h6>
                                    <div class="form-group mb-3">
                                        <label class="font-weight-bold">Search &amp; select goods/services</label>
                                        <select name="goods[{{ $classKey }}][product_ids][]"
                                                class="form-control js-nice-goods-select"
                                                multiple
                                                data-no-select2
                                                data-class="{{ $classNum }}"
                                                data-ajax-url="{{ $goodsSearchUrl }}"
                                                data-placeholder="Type to search Nice goods for class {{ $class }}…">
                                            @foreach($preselected as $product)
                                                <option value="{{ $product->id }}" selected
                                                        data-en="{{ $product->en_name }}"
                                                        data-ar="{{ $product->ar_name }}">
                                                    {{ $product->en_name }}@if(!empty($product->ar_name)) — {{ $product->ar_name }}@endif
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6 mb-2">
                                            <label class="font-weight-bold">Specification (English)</label>
                                            <textarea name="goods[{{ $classKey }}][english]" rows="5"
                                                      class="form-control js-goods-english">{{ old('goods.'.$classKey.'.english') }}</textarea>
                                        </div>
                                        <div class="col-md-6 mb-2">
                                            <label class="font-weight-bold">Specification (Arabic)</label>
                                            <textarea name="goods[{{ $classKey }}][arabic]" rows="5"
                                                      class="form-control js-goods-arabic"
                                                      dir="rtl">{{ old('goods.'.$classKey.'.arabic') }}</textarea>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <div class="alert alert-warning mb-0">This trademark has no class set.</div>
                            @endforelse
                        </div>
                    </div>

                    {{-- RENEWAL extra --}}
                    <div class="js-type-section" data-types="renewal">
                        <div class="sheet-card">
                            <h5>Renewal details</h5>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="renewal_deadline" class="font-weight-bold">Renewal Deadline AD</label>
                                    <input type="date" name="renewal_deadline" id="renewal_deadline" class="form-control"
                                           value="{{ old('renewal_deadline', !empty($ticket->renewal_date) ? \Carbon\Carbon::parse($ticket->renewal_date)->format('Y-m-d') : '') }}">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="prepared_by" class="font-weight-bold">Colleague Who Prepared</label>
                                    <input type="text" name="prepared_by" id="prepared_by" class="form-control"
                                           value="{{ old('prepared_by', auth()->user()->name ?? '') }}">
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- CHANGE OF ADDRESS --}}
                    <div class="js-type-section" data-types="change_of_address">
                        <div class="sheet-card">
                            <h5>Change of Address</h5>
                            <div class="row">
                                <div class="col-12 mb-3">
                                    <label class="font-weight-bold">Applicant Name</label>
                                    <div class="readonly-box">{{ $ticket->applicant_name ?? '—' }}</div>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="old_address" class="font-weight-bold">From (old address)</label>
                                    <textarea name="old_address" id="old_address" rows="4" class="form-control"
                                              placeholder="Current / old address">{{ old('old_address') }}</textarea>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label for="new_address" class="font-weight-bold">To (new address)</label>
                                    <textarea name="new_address" id="new_address" rows="4" class="form-control"
                                              placeholder="New address">{{ old('new_address') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="sheet-card">
                        <h5>Notes</h5>
                        <p class="hint mb-2">Shown on every instruction sheet type. Default text is filled from the selected type; you can edit it.</p>
                        <textarea name="notes" id="notes" rows="5" class="form-control"
                                  placeholder="Notes / remarks">{{ old('notes', $sheetTypes[$selectedType]['default_notes'] ?? '') }}</textarea>
                    </div>

                    <div class="d-flex justify-content-end mb-4" style="gap: .75rem;">
                        <a href="{{ route('trademarkstkts.show', $ticket->id) }}" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-file-pdf mr-1"></i> Download Instruction Sheet PDF
                        </button>
                    </div>
                </form>
            </div>
        </section>
    </div>

    @include('layouts.footer')
</div>
@include('layouts.footerscript')
<script>
(function ($) {
    'use strict';
    if (!$) return;

    function syncGoodsTextareas($select) {
        var $block = $select.closest('.goods-block');
        var enLines = [];
        var arLines = [];
        ($select.select2('data') || []).forEach(function (item) {
            var en = (item.en_name || (item.element && $(item.element).data('en')) || item.text || '').toString();
            if (!item.en_name && en.indexOf(' — ') !== -1) {
                en = en.split(' — ')[0];
            }
            var ar = (item.ar_name || (item.element && $(item.element).data('ar')) || '').toString();
            en = $.trim(en);
            ar = $.trim(ar);
            if (en) enLines.push(en);
            if (ar) arLines.push(ar);
        });
        $block.find('.js-goods-english').val(enLines.join('\n'));
        $block.find('.js-goods-arabic').val(arLines.join('\n'));
    }

    function applySheetType(type, fillNotes) {
        $('.type-card').removeClass('active');
        $('.type-card[data-type="' + type + '"]').addClass('active');

        $('.js-type-section').each(function () {
            var types = ($(this).data('types') || '').toString().split(',');
            var show = types.indexOf(type) !== -1;
            $(this).toggle(show);
            $(this).find('input, textarea, select').prop('disabled', !show);
        });

        if (fillNotes) {
            var $radio = $('input[name="sheet_type"][value="' + type + '"]');
            var def = $radio.data('default-notes') || '';
            $('#notes').val(def);
        }
    }

    $(function () {
        var current = $('input[name="sheet_type"]:checked').val() || 'filing';
        applySheetType(current, !$('#notes').val());

        $('input[name="sheet_type"]').on('change', function () {
            applySheetType($(this).val(), true);
        });

        $('.js-nice-goods-select').each(function () {
            var $el = $(this);
            $el.select2({
                theme: 'bootstrap4',
                width: '100%',
                placeholder: $el.data('placeholder') || 'Search goods…',
                allowClear: true,
                closeOnSelect: false,
                minimumInputLength: 0,
                ajax: {
                    url: $el.data('ajax-url'),
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term || '',
                            page: params.page || 1,
                            class: $el.data('class')
                        };
                    },
                    processResults: function (data, params) {
                        params.page = params.page || 1;
                        return {
                            results: (data.results || []).map(function (row) {
                                return {
                                    id: row.id,
                                    text: row.text,
                                    en_name: row.en_name,
                                    ar_name: row.ar_name,
                                    source: row.source
                                };
                            }),
                            pagination: { more: !!(data.pagination && data.pagination.more) }
                        };
                    },
                    cache: true
                }
            });
            $el.on('change', function () { syncGoodsTextareas($el); });
            if ($el.val() && $el.val().length) {
                syncGoodsTextareas($el);
            }
        });
    });
})(window.jQuery);
</script>
</body>
</html>
