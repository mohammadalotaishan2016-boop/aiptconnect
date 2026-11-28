{{--
  Secretary data preparation — 3 forms: Clients / Agents / General (team-dependent).
  Optional $ticket: on edit, serial defaults to ticket number; department mirrors main form dropdown.
  Saved JSON: secretary_data_preparation (team, serial, department_name, c, a, g).
--}}
@php
    $isEdit = isset($ticket) && $ticket;
    $prepInitial = old('secretary_data_preparation', $isEdit && $ticket->secretary_data_preparation ? $ticket->secretary_data_preparation : null);
@endphp

@push('styles')
<style>
    .secretary-prep-wrap .secretary-prep-table { font-size: 0.9rem; border-collapse: collapse; }
    .secretary-prep-wrap .secretary-prep-table td { vertical-align: middle !important; border: 1px solid #333 !important; padding: 0.35rem 0.5rem !important; }
    .secretary-prep-wrap .prep-h-serial { background: #6f42c1; color: #fff; font-weight: 700; text-align: center; }
    .secretary-prep-wrap .prep-h-team-clients { background: #28a745; color: #fff; font-weight: 700; }
    .secretary-prep-wrap .prep-h-team-agents { background: #dc3545; color: #fff; font-weight: 700; }
    .secretary-prep-wrap .prep-h-team-general { background: #000000; color: #fff; font-weight: 700; }
    .secretary-prep-wrap .prep-h-dept { background: #ffc107; color: #212529; font-weight: 700; text-align: center; }
    .secretary-prep-wrap .prep-bg-reply { background: #f8e5d6; }
    .secretary-prep-wrap .prep-bg-status { background: #a2b9e1; }
    .secretary-prep-wrap .prep-bg-problem { background: #f8e5d6; }
    .secretary-prep-wrap .prep-bg-blue { background: #a2b9e1; }
    .secretary-prep-wrap .prep-bg-mix { background: #a2b9e1; }
    .secretary-prep-wrap .prep-label-main { font-weight: 600; color: #6f42c1; text-align: center; }
    .secretary-prep-wrap .prep-label-sub { color: #6f42c1; font-size: 0.85rem; }
    .secretary-prep-wrap .prep-client-head { background: #a2b9e1; font-weight: 700; color: #6f42c1; }
    .secretary-prep-wrap .prep-team-form.d-none { display: none !important; }
</style>
@endpush

<div class="secretary-prep-wrap mb-3" id="secretary-data-prep-card">
    {{-- Serialized on form submit; server merges into secretary_data_preparation JSON + secretary_prep_team column --}}
    <input type="hidden" name="secretary_data_preparation_payload" id="secretary_data_preparation_payload" value="">
    <div class="d-flex justify-content-between align-items-center mb-2 flex-wrap">
        <h5 class="mb-0">
            <span class="badge badge-primary mr-2">2</span>
            {{ __('Secretary data preparation') }}
        </h5>
        <small class="text-muted">{{ __('Choose Clients Team, Agents Team, or General — the form below updates. Department comes from the field above.') }}</small>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered secretary-prep-table mb-0 w-100">
            <tbody>
                <tr class="prep-h-serial">
                    <td colspan="3">{{ __('Serial Number') }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="p-1">
                        <input type="text" class="form-control form-control-sm border-0 rounded-0" id="prep_serial" autocomplete="off"
                               value="{{ $isEdit ? old('prep_serial', $ticket->ticket_number) : old('prep_serial') }}"
                               {{ $isEdit ? 'readonly' : '' }}
                               placeholder="{{ __('Internal reference / serial') }}">
                    </td>
                </tr>
                <tr id="prep_team_header_row" class="prep-h-team-general">
                    <td colspan="2">{{ __('Agents Team') }} / {{ __('Clients Team') }} / {{ __('General') }}</td>
                    <td class="bg-white">
                        <select class="form-control form-control-sm border-0 rounded-0" id="prep_team">
                            <option value="">{{ __('— Select team —') }}</option>
                            <option value="clients">{{ __('Clients Team') }}</option>
                            <option value="agents">{{ __('Agents Team') }}</option>
                            <option value="general">{{ __('General') }}</option>
                        </select>
                    </td>
                </tr>
                <tr class="prep-h-dept">
                    <td colspan="3">{{ __('Department') }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="prep-bg-mix text-center py-2">
                        <span id="prep_department_display" class="font-weight-bold">{{ __('—') }}</span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- 1) Clients Team form --}}
    <div id="prep-form-clients" class="prep-team-form d-none table-responsive mt-2">
        <table class="table table-bordered secretary-prep-table mb-0 w-100">
            <tbody>
                @include('secretary::tickets.partials.secretary-prep-rows-core', ['prefix' => 'c', 'partyLabel' => __("Client's"), 'partyKind' => 'clients'])
            </tbody>
        </table>
    </div>

    {{-- 2) Agents Team form --}}
    <div id="prep-form-agents" class="prep-team-form d-none table-responsive mt-2">
        <table class="table table-bordered secretary-prep-table mb-0 w-100">
            <tbody>
                @include('secretary::tickets.partials.secretary-prep-rows-core', ['prefix' => 'a', 'partyLabel' => __("Agent's"), 'partyKind' => 'agents'])
            </tbody>
        </table>
    </div>

    {{-- 3) General form --}}
    <div id="prep-form-general" class="prep-team-form d-none table-responsive mt-2">
        <table class="table table-bordered secretary-prep-table mb-0 w-100">
            <tbody>
                @include('secretary::tickets.partials.secretary-prep-rows-core', ['prefix' => 'g', 'partyLabel' => __('General'), 'partyKind' => 'general'])
            </tbody>
        </table>
    </div>

    <p id="prep-team-placeholder" class="text-muted small mb-0 mt-2">{{ __('Select a team to show the matching preparation form.') }}</p>

    <div class="d-flex flex-wrap align-items-center mt-2">
        <button type="button" class="btn btn-sm btn-primary mr-2 mb-2" id="btn-apply-prep-to-description">
            <i class="fas fa-file-import mr-1"></i>{{ __('Apply preparation to Description') }}
        </button>
        <button type="button" class="btn btn-sm btn-outline-secondary mr-2 mb-2" id="btn-apply-prep-append">
            <i class="fas fa-plus mr-1"></i>{{ __('Append to Description') }}
        </button>
        <small class="text-muted mb-2">{{ __('Replaces or appends the Description field only — Atty\'s instructions stay separate.') }}</small>
    </div>
</div>

<script>
    window.SECRETARY_PREP_INITIAL = @json($prepInitial);
</script>

@once
@push('scripts')
<script>
(function () {
    window.secretaryPrepNotify = function (type, message) {
        if (typeof Swal !== 'undefined') {
            Swal.fire({ icon: type === 'error' ? 'error' : (type === 'warning' ? 'warning' : 'info'), title: message });
        } else {
            alert(message);
        }
    };

    function secretaryGetTextareaOrSummernoteValue(el) {
        if (!el) return '';
        var $el = $(el);
        if (typeof $el.summernote === 'function' && $el.data('summernote')) {
            // Convert HTML to plain text for saving (server also sanitizes).
            var html = String($el.summernote('code') || '');
            var text = $('<div>').html(html).text();
            return (text && String(text).trim()) ? String(text).trim() : '';
        }
        var v = el.value;
        return (v && String(v).trim()) ? String(v).trim() : '';
    }

    function secretarySetTextareaOrSummernote($el, value) { 
        if (!$el || !$el.length) return;
        if (typeof $el.summernote === 'function' && $el.data('summernote')) {
            // Convert plain text with newlines to HTML for the editor.
            var escaped = String(value || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');
            var html = escaped.replace(/\n/g, '<br>');
            $el.summernote('code', html);
            return;
        }
        $el.val(value).trigger('input');
    }

    function secretaryPrepVal(id) {
        var el = document.getElementById(id);
        if (!el) return '';
        return secretaryGetTextareaOrSummernoteValue(el);
    }

    function pv(prefix, suffix) {
        return secretaryPrepVal('prep_' + prefix + '_' + suffix);
    }

    function secretaryFormatPrepDate(ymd) {
        if (!ymd) return '';
        var p = ymd.split('-');
        if (p.length !== 3) return ymd;
        var d = new Date(parseInt(p[0], 10), parseInt(p[1], 10) - 1, parseInt(p[2], 10));
        return isNaN(d.getTime()) ? ymd : d.toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    }

    function secretaryStatusLabel(val) {
        var map = { 'not_solved': 'Not solved', 'solved': 'Solved', 'pending': 'Pending' };
        return map[val] || val;
    }

    function secretaryContractLabel(val) {
        var map = { 'signed': 'Signed', 'not_signed': 'Not Signed', 'no_contract': 'No Contract', 'block_list': 'Block List' };
        return map[val] || val;
    }

    function secretaryDepartmentLine() {
        var sel = document.getElementById('department_id');
        if (!sel || !sel.options || sel.selectedIndex < 0) return '';
        var t = sel.options[sel.selectedIndex].text;
        return (t && t.trim()) ? t.trim() : '';
    }

    function syncPrepDepartmentDisplay() {
        var disp = document.getElementById('prep_department_display');
        if (!disp) return;
        var line = secretaryDepartmentLine();
        disp.textContent = line || '—';
    }

    function addLine(lines, label, val) {
        if (val !== undefined && val !== null && String(val).trim() !== '') {
            lines.push(label + ': ' + String(val).trim());
        }
    }

    function appendMultiline(lines, label, text) {
        if (!text || !String(text).trim()) return;
        lines.push('');
        lines.push(label + ':');
        lines.push(String(text).trim());
    }

    function buildCoreSection(prefix) {
        var lines = [];
        appendMultiline(lines, 'Reply / notes', pv(prefix, 'reply_ar'));
        var st = pv(prefix, 'status');
        if (st) addLine(lines, 'Problem status', secretaryStatusLabel(st));
        addLine(lines, 'Problem — delay since', secretaryFormatPrepDate(pv(prefix, 'problem_delay')));
        var rem = pv(prefix, 'reminders');
        if (rem !== '') addLine(lines, 'Reminders count', rem);
        lines.push('');
        addLine(lines, 'Reference', pv(prefix, 'reference'));
        addLine(lines, 'Receiving date', secretaryFormatPrepDate(pv(prefix, 'receiving_date')));
        addLine(lines, 'Procedure type', pv(prefix, 'procedure_type'));
        addLine(lines, 'Procedure country', pv(prefix, 'procedure_country'));
        addLine(lines, 'Transaction deadline', secretaryFormatPrepDate(pv(prefix, 'transaction_deadline')));
        addLine(lines, 'AIP&T office / company', pv(prefix, 'office_company'));
        addLine(lines, 'Sub-office', pv(prefix, 'sub_office'));
        addLine(lines, 'Associate', pv(prefix, 'associate'));
        var subjEn = pv(prefix, 'subject_en');
        if (subjEn) {
            lines.push('');
            lines.push('Subject (EN):');
            lines.push(subjEn);
        }
        var subjAr = pv(prefix, 'subject_ar');
        if (subjAr) {
            lines.push('');
            lines.push('Subject (AR):');
            lines.push(subjAr);
        }
        return lines;
    }

    function buildPrepClientsBlock() {
        var lines = [];
        lines.push('=== Secretary data preparation (Clients Team) ===');
        lines.push('');
        addLine(lines, 'Serial / #', secretaryPrepVal('prep_serial'));
        addLine(lines, 'Team', 'Clients Team');
        addLine(lines, 'Department', secretaryDepartmentLine());
        lines.push.apply(lines, buildCoreSection('c'));
        lines.push('');
        lines.push('— Client —');
        addLine(lines, 'Name', pv('c', 'client_name'));
        addLine(lines, 'Country', pv('c', 'client_country'));
        addLine(lines, 'Payment level', pv('c', 'payment_level'));
        addLine(lines, 'Transactions', pv('c', 'transactions_count'));
        var debit = pv('c', 'debit');
        if (debit) addLine(lines, 'Debit (USD)', debit);
        addLine(lines, 'Starting date', secretaryFormatPrepDate(pv('c', 'starting_date')));
        var cs = pv('c', 'contract_status');
        if (cs) addLine(lines, 'Contract status', secretaryContractLabel(cs));
        return lines.join('\n').replace(/\n{3,}/g, '\n\n').trim();
    }

    function buildPrepAgentsBlock() {
        var lines = [];
        lines.push('=== Secretary data preparation (Agents Team) ===');
        lines.push('');
        addLine(lines, 'Serial / #', secretaryPrepVal('prep_serial'));
        addLine(lines, 'Team', 'Agents Team');
        addLine(lines, 'Department', secretaryDepartmentLine());
        lines.push.apply(lines, buildCoreSection('a'));
        lines.push('');
        lines.push('— Agent —');
        addLine(lines, 'Name', pv('a', 'agent_name'));
        addLine(lines, 'Country', pv('a', 'agent_country'));
        addLine(lines, 'Attorney fees', pv('a', 'attorney_fees'));
        addLine(lines, 'Evaluation', pv('a', 'evaluation'));
        var acs = pv('a', 'agent_contract_status');
        if (acs) addLine(lines, 'Contract status', secretaryContractLabel(acs));
        return lines.join('\n').replace(/\n{3,}/g, '\n\n').trim();
    }

    function buildPrepGeneralBlock() {
        var lines = [];
        lines.push('=== Secretary data preparation (General) ===');
        lines.push('');
        addLine(lines, 'Serial / #', secretaryPrepVal('prep_serial'));
        addLine(lines, 'Team', 'General');
        addLine(lines, 'Department', secretaryDepartmentLine());
        lines.push.apply(lines, buildCoreSection('g'));
        var gn = pv('g', 'general_notes');
        if (gn) {
            lines.push('');
            lines.push('General notes:');
            lines.push(gn);
        }
        return lines.join('\n').replace(/\n{3,}/g, '\n\n').trim();
    }

    window.buildSecretaryPrepBlock = function () {
        var mode = secretaryPrepVal('prep_team');
        if (mode === 'clients') return buildPrepClientsBlock();
        if (mode === 'agents') return buildPrepAgentsBlock();
        if (mode === 'general') return buildPrepGeneralBlock();
        return '';
    };

    function togglePrepTeamForms() {
        var mode = secretaryPrepVal('prep_team');
        var $row = $('#prep_team_header_row');
        $row.removeClass('prep-h-team-clients prep-h-team-agents prep-h-team-general');
        if (mode === 'clients') {
            $row.addClass('prep-h-team-clients');
        } else if (mode === 'agents') {
            $row.addClass('prep-h-team-agents');
        } else {
            $row.addClass('prep-h-team-general');
        }
        $('#prep-form-clients').toggleClass('d-none', mode !== 'clients');
        $('#prep-form-agents').toggleClass('d-none', mode !== 'agents');
        $('#prep-form-general').toggleClass('d-none', mode !== 'general');
        $('#prep-team-placeholder').toggleClass('d-none', !!mode);
    }

    var PREP_CORE_KEYS = ['reply_ar', 'status', 'problem_delay', 'reminders', 'reference', 'receiving_date', 'procedure_type', 'procedure_country', 'transaction_deadline', 'office_company', 'sub_office', 'associate', 'subject_en', 'subject_ar'];

    function readPrefixedBlock(prefix) {
        var o = {};
        PREP_CORE_KEYS.forEach(function (k) {
            var el = document.getElementById('prep_' + prefix + '_' + k);
            if (el) {
                o[k] = secretaryGetTextareaOrSummernoteValue(el) || '';
            }
        });
        if (prefix === 'c') {
            ['client_name', 'client_country', 'payment_level', 'transactions_count', 'debit', 'starting_date', 'contract_status'].forEach(function (k) {
                var el = document.getElementById('prep_c_' + k);
                if (el) {
                    o[k] = secretaryGetTextareaOrSummernoteValue(el) || '';
                }
            });
        } else if (prefix === 'a') {
            ['agent_name', 'agent_country', 'attorney_fees', 'evaluation', 'agent_contract_status'].forEach(function (k) {
                var el = document.getElementById('prep_a_' + k);
                if (el) {
                    o[k] = secretaryGetTextareaOrSummernoteValue(el) || '';
                }
            });
        } else if (prefix === 'g') {
            var gn = document.getElementById('prep_g_general_notes');
            if (gn) {
                o.general_notes = secretaryGetTextareaOrSummernoteValue(gn) || '';
            }
        }
        return o;
    }

    window.serializeSecretaryPrepForSave = function () {
        return {
            team: secretaryPrepVal('prep_team') || '',
            serial: secretaryPrepVal('prep_serial') || '',
            department_name: secretaryDepartmentLine() || '',
            c: readPrefixedBlock('c'),
            a: readPrefixedBlock('a'),
            g: readPrefixedBlock('g')
        };
    };

    function applySecretaryPrepInitial(data) {
        if (!data || typeof data !== 'object') {
            return;
        }
        if (data.serial) {
            var ser = document.getElementById('prep_serial');
            if (ser) {
                ser.value = data.serial;
            }
        }
        if (data.team) {
            $('#prep_team').val(data.team).trigger('change');
        }
        ['c', 'a', 'g'].forEach(function (prefix) {
            var block = data[prefix];
            if (!block || typeof block !== 'object') {
                return;
            }
            Object.keys(block).forEach(function (k) {
                var el = document.getElementById('prep_' + prefix + '_' + k);
                if (el) {
                    var $el = $(el);
                    if (el.tagName && String(el.tagName).toUpperCase() === 'SELECT') {
                        $el.val(block[k]).trigger('change');
                    } else {
                        secretarySetTextareaOrSummernote($el, block[k]);
                    }
                }
            });
            var st = block.status;
            if (st) {
                $('input[name="prep_' + prefix + '_status_radio"][value="' + st + '"]').prop('checked', true);
                $('#prep_' + prefix + '_status').val(st);
            }
        });
        syncPrepDepartmentDisplay();
    }

    window.initSecretaryPrepForm = function () {
        var $dep = $('#department_id');
        if ($dep.length) {
            $dep.on('change', syncPrepDepartmentDisplay);
            syncPrepDepartmentDisplay();
        }

        // Auto-fill client details when client is selected
        $(document).on('change', '#prep_c_client_name', function () {
            var $selected = $(this).find('option:selected');
            var $countrySelect = $('#prep_c_client_country');
            var $transactionsInput = $('#prep_c_transactions_count');

            var country = $selected.data('country');
            var invoices = $selected.data('invoices');

            if (!$(this).val()) {
                $countrySelect.val('').trigger('change');
                $transactionsInput.val('');
                return;
            }

            if (country) {
                country = String(country).trim();
                
                // Try to find the option by value or text (case-insensitive and trimmed)
                var $option = $countrySelect.find('option').filter(function() {
                    var val = $(this).val() ? String($(this).val()).trim() : '';
                    var txt = $(this).text() ? String($(this).text()).trim() : '';
                    return val.toLowerCase() === country.toLowerCase() || txt.toLowerCase() === country.toLowerCase();
                });

                if ($option.length) {
                    $countrySelect.val($option.first().val()).trigger('change');
                } else {
                    // If not found, add it temporarily (useful if tags:true is enabled)
                    var newOption = new Option(country, country, true, true);
                    $countrySelect.append(newOption).trigger('change');
                }
            } else {
                $countrySelect.val('').trigger('change');
            }
            
            if (invoices !== undefined) {
                $transactionsInput.val(invoices);
            }
        });
        [['c', 'prep_c_status'], ['a', 'prep_a_status'], ['g', 'prep_g_status']].forEach(function (pair) {
            $('input[name="prep_' + pair[0] + '_status_radio"]').on('change', function () {
                $('#' + pair[1]).val($(this).val());
            });
        });

        $('#prep_team').on('change', togglePrepTeamForms);
        togglePrepTeamForms();

        if (window.SECRETARY_PREP_INITIAL && typeof window.SECRETARY_PREP_INITIAL === 'object') {
            applySecretaryPrepInitial(window.SECRETARY_PREP_INITIAL);
        }

        (function bindPrepPayload() {
            var $form = $('#secretary-data-prep-card').closest('form');
            function fillPayload() {
                try {
                    $('#secretary_data_preparation_payload').val(JSON.stringify(window.serializeSecretaryPrepForSave()));
                } catch (e) {
                    console.error(e);
                }
            }
            $form.on('submit', fillPayload);
            // Capture phase so payload is set before other handlers (multipart / validation).
            $form.each(function () {
                this.addEventListener('submit', fillPayload, true);
            });
        })();

        // Countries as Select2 dropdowns (client/agent/procedure country).
        (function initPrepCountriesSelect2() {
            if (typeof $.fn.select2 !== 'function') return;
            $('.prep-country-select').each(function () {
                var $s = $(this);
                if ($s.data('select2')) return;
                $s.select2({
                    width: '100%',
                    placeholder: '—',
                    allowClear: true,
                    tags: true
                });
            });
            
            // Also init client name select if it has select2 class
            $('#prep_c_client_name.select2').each(function() {
                var $s = $(this);
                if ($s.data('select2')) return;
                $s.select2({
                    width: '100%',
                    placeholder: '— Select Client —',
                    allowClear: true
                });
            });
        })();

        $('#btn-apply-prep-to-description').on('click', function () {
            var mode = secretaryPrepVal('prep_team');
            if (!mode) {
                window.secretaryPrepNotify('warning', 'Select Clients Team, Agents Team, or General first.');
                return;
            }
            var block = window.buildSecretaryPrepBlock();
            var stripped = block.replace(/^=== Secretary data preparation \([^)]+\) ===\s*\n*/m, '').trim();
            if (!stripped) {
                window.secretaryPrepNotify('warning', 'Fill at least one field (or department) before applying.');
                return;
            }
            var maxLength = 5000;
            if (block.length > maxLength) {
                window.secretaryPrepNotify('error', 'The preparation text exceeds 5000 characters.');
                return;
            }
            secretarySetTextareaOrSummernote($('#description'), block);
        });

        $('#btn-apply-prep-append').on('click', function () {
            var mode = secretaryPrepVal('prep_team');
            if (!mode) {
                window.secretaryPrepNotify('warning', 'Select Clients Team, Agents Team, or General first.');
                return;
            }
            var block = window.buildSecretaryPrepBlock();
            var stripped = block.replace(/^=== Secretary data preparation \([^)]+\) ===\s*\n*/m, '').trim();
            if (!stripped) {
                window.secretaryPrepNotify('warning', 'Fill at least one field before appending.');
                return;
            }
            var maxLength = 5000;
            var ta = $('#description');
            var cur = (typeof ta.summernote === 'function' && ta.data('summernote'))
                ? $('<div>').html(ta.summernote('code') || '').text()
                : (ta.val() || '');
            var sep = cur.trim() ? '\n\n---\n\n' : '';
            var next = cur + sep + block;
            if (next.length > maxLength) {
                window.secretaryPrepNotify('error', 'Appending would exceed 5000 characters.');
                return;
            }
            secretarySetTextareaOrSummernote(ta, next);
        });
    };

    $(document).ready(function () {
        if ($('#secretary-data-prep-card').length) {
            window.initSecretaryPrepForm();
        }
    });
})();
</script>
@endpush
@endonce
