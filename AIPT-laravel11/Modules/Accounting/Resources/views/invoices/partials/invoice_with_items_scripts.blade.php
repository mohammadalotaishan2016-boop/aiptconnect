<style>
.create-with-items-page .card-body { overflow-x: auto; max-width: 100%; }
.create-with-items-page .form-select,
.create-with-items-page .form-control { max-width: 100%; box-sizing: border-box; }
.create-with-items-page .item-row .row { flex-wrap: wrap; }
.create-with-items-page .select2-container { max-width: 100% !important; }
</style>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var invoiceItemsEl = document.getElementById('invoice-items');
    if (!invoiceItemsEl) return;

    var fetchCurrenciesUrl = @json(route('accounting.fetch_currencies'));
    var form = document.getElementById('invoiceForm');
    var applicableFeeUrl = form ? form.getAttribute('data-applicable-fee-url') : null;

    var invoiceAddersEl = document.getElementById('invoice-adders');
    var itemIndex = invoiceItemsEl.querySelectorAll('.item-row').length;
    var adderIndex = invoiceAddersEl ? invoiceAddersEl.querySelectorAll('.adder-row').length : 0;
    var rates = {};

    fetchCurrencies();

    function syncClientReferenceFromSelectedClient() {
        var clientSelect = document.getElementById('client_id');
        var clientRefInput = document.getElementById('client_ref');
        if (!clientSelect || !clientRefInput) return;
        var opt = clientSelect.selectedOptions && clientSelect.selectedOptions[0];
        var ref = opt ? (opt.getAttribute('data-client-reference') || '') : '';
        if (ref) clientRefInput.value = ref;
    }

    if (typeof $ !== 'undefined') {
        $(document).on('change select2:select', '#client_id', syncClientReferenceFromSelectedClient);
    } else {
        document.addEventListener('change', function(e) {
            if (e.target && e.target.id === 'client_id') syncClientReferenceFromSelectedClient();
        }, true);
    }
    syncClientReferenceFromSelectedClient();

    function populateCurrencySelect(currencySelect) {
        if (!currencySelect || !rates || Object.keys(rates).length === 0) return;
        var preferredCurrency = currencySelect.dataset.prefillCurrency || currencySelect.value;
        currencySelect.innerHTML = '<option value="">Select currency</option>';
        Object.keys(rates).forEach(function(code) {
            var rate = rates[code];
            var option = document.createElement('option');
            option.value = code;
            option.setAttribute('data-rate', rate);
            option.textContent = code + ' - Rate: ' + Number(rate).toFixed(4);
            currencySelect.appendChild(option);
        });
        var toSelect = null;
        if (preferredCurrency && rates[preferredCurrency]) {
            toSelect = preferredCurrency;
        } else if (rates.USD) {
            toSelect = 'USD';
        }
        if (toSelect) {
            currencySelect.value = toSelect;
            updateExchangeRate(currencySelect);
        }
    }

    function populateAllCurrencySelects() {
        document.querySelectorAll('.currency').forEach(populateCurrencySelect);
    }

    async function fetchCurrencies() {
        try {
            var res = await fetch(fetchCurrenciesUrl, {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            var contentType = res.headers.get('content-type') || '';
            if (!res.ok || !contentType.includes('application/json')) {
                throw new Error('Invalid currency response');
            }
            var data = await res.json();
            rates = data.rates || {};
            populateAllCurrencySelects();
        } catch (error) {
            console.error('Currency fetch error:', error);
            rates = {
                USD: 1, SAR: 3.75, EUR: 0.92, GBP: 0.79, EGP: 31,
                AED: 3.6725, KWD: 0.308, QAR: 3.64, BHD: 0.377, OMR: 0.3845
            };
            populateAllCurrencySelects();
        }
    }

    function updateExchangeRate(currencySelect) {
        var row = currencySelect.closest('.item-row');
        if (!row) return;
        var selected = currencySelect.selectedOptions[0];
        if (!selected) return;
        var rate = parseFloat(selected.getAttribute('data-rate')) || 1;
        var exchangeRateInput = row.querySelector('.exchange-rate');
        if (exchangeRateInput) exchangeRateInput.value = rate.toFixed(8);
        convertToUSD(row);
    }

    function convertToUSD(row) {
        var quantity = parseFloat(row.querySelector('.quantity').value) || 0;
        var fees = parseFloat(row.querySelector('.fees').value) || 0;
        var attorneyFees = parseFloat(row.querySelector('.attorney-fees').value) || 0;
        var rate = parseFloat(row.querySelector('.exchange-rate').value) || 1;
        var totalOriginal = quantity * (fees + attorneyFees);
        var totalUSD = totalOriginal / rate;
        var valueUsdInput = row.querySelector('.value-usd');
        if (valueUsdInput) valueUsdInput.value = totalUSD.toFixed(8);
        var totalUsdInput = row.querySelector('.total-usd');
        if (totalUsdInput) totalUsdInput.value = totalUSD.toFixed(8);
        calculateLineTotals(row);
    }

    function calculateLineTotals(row) {
        var quantity = parseFloat(row.querySelector('.quantity').value) || 0;
        var fees = parseFloat(row.querySelector('.fees').value) || 0;
        var attorneyFees = parseFloat(row.querySelector('.attorney-fees').value) || 0;
        var taxPercentage = parseFloat(row.querySelector('.tax-percentage').value) || 0;
        var rate = parseFloat(row.querySelector('.exchange-rate').value) || 1;
        var lineNet = quantity * (fees + attorneyFees);
        row.querySelector('.line-net').value = lineNet.toFixed(2);
        var taxBase = quantity * attorneyFees;
        var taxAmount = taxBase * (taxPercentage / 100);
        row.querySelector('.tax-amount').value = taxAmount.toFixed(2);
        var totalPerItem = lineNet + taxAmount;
        row.querySelector('.total-per-item').value = totalPerItem.toFixed(2);
        row.querySelector('.total-usd').value = (totalPerItem / rate).toFixed(8);
    }

    function calculateAdderUSD(row) {
        var amount = parseFloat(row.querySelector('.adder-amount').value) || 0;
        var currencySelect = row.querySelector('select[name*="[currency]"]');
        var currency = currencySelect ? currencySelect.value : 'USD';
        var isPercentageEl = row.querySelector('.is-percentage');
        var isPercentage = isPercentageEl && isPercentageEl.checked;
        var usdValue = amount;
        if (isPercentage) {
            var subtotalUSD = 0;
            document.querySelectorAll('.total-usd').forEach(function(el) {
                subtotalUSD += parseFloat(el.value) || 0;
            });
            usdValue = subtotalUSD * (amount / 100);
        } else if (currency !== 'USD' && rates[currency]) {
            usdValue = usdValue / rates[currency];
        }
        var usdInput = row.querySelector('.adder-usd');
        if (usdInput) usdInput.value = usdValue.toFixed(8);
    }

    function calculateTotals() {
        var itemCurrencies = new Set();
        document.querySelectorAll('select[name^="items["][name$="[currency]"]').forEach(function(sel) {
            var c = (sel.value || sel.dataset.prefillCurrency || '').toString().trim();
            if (c) itemCurrencies.add(c);
        });
        var displayCurrency = 'USD';
        if (itemCurrencies.size === 1) {
            var only = itemCurrencies.values().next().value;
            if (only) displayCurrency = only;
        }
        var subtotalUSD = 0;
        document.querySelectorAll('.total-usd').forEach(function(el) {
            subtotalUSD += parseFloat(el.value) || 0;
        });
        var totalAddersUSD = 0;
        document.querySelectorAll('.adder-row').forEach(function(row) {
            var usdValue = parseFloat(row.querySelector('.adder-usd').value) || 0;
            var typeSelect = row.querySelector('select[name*="[type]"]');
            var type = typeSelect ? typeSelect.value : 'charge';
            totalAddersUSD += (type === 'charge') ? usdValue : -usdValue;
        });
        if (displayCurrency === 'USD') {
            var grossAmountUSD = subtotalUSD + totalAddersUSD;
            document.getElementById('subtotal').textContent = subtotalUSD.toFixed(2) + ' USD';
            document.getElementById('total-adders').textContent = totalAddersUSD.toFixed(2) + ' USD';
            document.getElementById('gross-amount').textContent = grossAmountUSD.toFixed(2) + ' USD';
            return;
        }
        var subtotalDisplay = 0;
        document.querySelectorAll('.total-per-item').forEach(function(el) {
            subtotalDisplay += parseFloat(el.value) || 0;
        });
        var totalAddersDisplay = 0;
        document.querySelectorAll('.adder-row').forEach(function(row) {
            var amount = parseFloat(row.querySelector('.adder-amount').value) || 0;
            var isPercentage = row.querySelector('.is-percentage') && row.querySelector('.is-percentage').checked;
            var typeSelect = row.querySelector('select[name*="[type]"]');
            var type = typeSelect ? typeSelect.value : 'charge';
            var currencySelect = row.querySelector('select[name*="[currency]"]');
            var adderCurrency = currencySelect ? (currencySelect.value || 'USD') : 'USD';
            var value = 0;
            if (isPercentage) {
                value = subtotalDisplay * (amount / 100);
            } else if (adderCurrency === displayCurrency) {
                value = amount;
            } else if (rates[adderCurrency] && rates[displayCurrency]) {
                value = (amount / rates[adderCurrency]) * rates[displayCurrency];
            } else {
                value = amount;
            }
            totalAddersDisplay += (type === 'charge') ? value : -value;
        });
        var grossAmountDisplay = subtotalDisplay + totalAddersDisplay;
        document.getElementById('subtotal').textContent = subtotalDisplay.toFixed(2) + ' ' + displayCurrency;
        document.getElementById('total-adders').textContent = totalAddersDisplay.toFixed(2) + ' ' + displayCurrency;
        document.getElementById('gross-amount').textContent = grossAmountDisplay.toFixed(2) + ' ' + displayCurrency;
    }

    function buildOptionsFromSelect(sourceSelect, placeholder) {
        var html = '<option value="">' + placeholder + '</option>';
        if (!sourceSelect) return html;
        sourceSelect.querySelectorAll('option').forEach(function(option) {
            if (option.value) {
                html += '<option value="' + option.value + '">' + option.textContent + '</option>';
            }
        });
        return html;
    }

    var addItemBtn = document.getElementById('add-item');
    if (addItemBtn) {
        addItemBtn.addEventListener('click', function() {
            var firstItemRow = document.querySelector('.item-row');
            var sectionsSelect = firstItemRow ? firstItemRow.querySelector('select[name*="[acc_sections_id]"]') : null;
            var servicesSelect = firstItemRow ? firstItemRow.querySelector('select[name*="[acc_services_id]"]') : null;
            var sectionsOptions = buildOptionsFromSelect(sectionsSelect, 'Select Section');
            var servicesOptions = buildOptionsFromSelect(servicesSelect, 'Select Service');
            var idx = itemIndex;

            var newRow =
                '<motionless class="item-row card mb-3">' +
                '<motionless class="card-body">' +
                '<motionless class="row">' +
                '<motionless class="col-md-3"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Description <span class="text-danger">*</span></label>' +
                '<input type="text" class="form-control" name="items[' + idx + '][description]" placeholder="Enter item description" required>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Qty <span class="text-danger">*</span></label>' +
                '<input type="number" class="form-control quantity" name="items[' + idx + '][quantity]" value="1" min="1" step="1" required>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Official fees <span class="text-danger">*</span></label>' +
                '<input type="number" class="form-control fees" name="items[' + idx + '][fees]" step="0.01" min="0" placeholder="0.00" value="0" required>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Attorney fees <span class="text-danger">*</span></label>' +
                '<input type="number" class="form-control attorney-fees" name="items[' + idx + '][attorney_fees]" step="0.01" min="0" placeholder="0.00" required>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Currency <span class="text-danger">*</span></label>' +
                '<select class="form-select select2 currency" name="items[' + idx + '][currency]" style="width:100%" required>' +
                '<option value="">Select Currency</option></select>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-1"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Tax % <span class="text-danger">*</span></label>' +
                '<input type="number" class="form-control tax-percentage" name="items[' + idx + '][tax_percentage]" value="0" step="0.01" min="0" max="100" required>' +
                '</motionless></motionless>' +
                '</motionless>' +
                '<motionless class="row mt-3">' +
                '<motionless class="col-md-3"><motionless class="form-group">' +
                '<label class="form-label">Section</label>' +
                '<select class="form-select select2" name="items[' + idx + '][acc_sections_id]" style="width:100%">' + sectionsOptions + '</select>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-3"><motionless class="form-group">' +
                '<label class="form-label">Service</label>' +
                '<select class="form-select select2" name="items[' + idx + '][acc_services_id]" style="width:100%">' + servicesOptions + '</select>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-6"><motionless class="form-group">' +
                '<label class="form-label">Remark</label>' +
                '<textarea class="form-control" name="items[' + idx + '][note]" rows="2" placeholder="Enter item remark..."></textarea>' +
                '</motionless></motionless>' +
                '</motionless>' +
                '<motionless class="row mt-3">' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Exchange Rate</label>' +
                '<input type="number" class="form-control exchange-rate" name="items[' + idx + '][exchange_rate]" step="0.00000001" value="1.00000000" readonly>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Value (USD)</label>' +
                '<input type="number" class="form-control value-usd" name="items[' + idx + '][value_usd]" step="0.00000001" readonly>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Line Net <span class="text-danger">*</span></label>' +
                '<input type="number" class="form-control line-net" name="items[' + idx + '][line_net]" step="0.01" min="0" placeholder="0.00" required readonly>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Tax Amount <span class="text-danger">*</span></label>' +
                '<input type="number" class="form-control tax-amount" name="items[' + idx + '][tax_amount]" step="0.01" min="0" placeholder="0.00" required readonly>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Total Per Item <span class="text-danger">*</span></label>' +
                '<input type="number" class="form-control total-per-item" name="items[' + idx + '][total_per_item]" readonly placeholder="0.00">' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Total (USD)</label>' +
                '<input type="number" class="form-control total-usd" name="items[' + idx + '][total_usd]" step="0.00000001" readonly>' +
                '</motionless></motionless>' +
                '</motionless>' +
                '<motionless class="row mt-3"><motionless class="col-12 text-end">' +
                '<button type="button" class="btn btn-danger btn-sm remove-item"><i class="fas fa-trash me-1"></i> Remove Item</button>' +
                '</motionless></motionless>' +
                '</motionless></motionless>';
            newRow = newRow.replace(/<motionless/g, '<div').replace(/<\/motionless>/g, '</div>');

            invoiceItemsEl.insertAdjacentHTML('beforeend', newRow);
            if (typeof $ !== 'undefined' && $.fn.select2) {
                $('#invoice-items .item-row:last-child select.select2').select2({ width: '100%' });
            }
            populateCurrencySelect(document.querySelector('select[name="items[' + idx + '][currency]"]'));
            itemIndex++;
            calculateTotals();
        });
    }

    var addAdderBtn = document.getElementById('add-adder');
    if (addAdderBtn && invoiceAddersEl) {
        addAdderBtn.addEventListener('click', function() {
            var currencyOptions = '<option value="">Select Currency</option>';
            Object.keys(rates).forEach(function(code) {
                currencyOptions += '<option value="' + code + '" data-rate="' + rates[code] + '">' +
                    code + ' - Rate: ' + Number(rates[code]).toFixed(4) + '</option>';
            });
            var idx = adderIndex;
            var newAdder =
                '<motionless class="adder-row card mb-3"><motionless class="card-body"><motionless class="row">' +
                '<motionless class="col-md-3"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Name <span class="text-danger">*</span></label>' +
                '<input type="text" class="form-control" name="adders[' + idx + '][name]" placeholder="Enter adder name" required>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Type <span class="text-danger">*</span></label>' +
                '<select class="form-select select2" name="adders[' + idx + '][type]" style="width:100%" required>' +
                '<option value="charge">Charge</option><option value="discount">Discount</option></select>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Amount <span class="text-danger">*</span></label>' +
                '<input type="number" class="form-control adder-amount" name="adders[' + idx + '][amount]" step="0.01" min="0" placeholder="0.00" required>' +
                '</motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Currency <span class="text-danger">*</span></label>' +
                '<select class="form-select select2 currency" name="adders[' + idx + '][currency]" style="width:100%" required>' +
                currencyOptions + '</select></motionless></motionless>' +
                '<motionless class="col-md-2"><motionless class="form-group">' +
                '<label class="form-label fw-bold">Percentage</label>' +
                '<div class="form-check"><input type="checkbox" class="form-check-input is-percentage" name="adders[' + idx + '][is_percentage]" value="1">' +
                '<label class="form-check-label">Is Percentage</label></motionless></motionless>' +
                '<motionless class="col-md-1"><motionless class="form-group">' +
                '<label class="form-label fw-bold">USD Value</label>' +
                '<input type="number" class="form-control adder-usd" name="adders[' + idx + '][usd_value]" step="0.00000001" readonly>' +
                '</motionless></motionless></motionless>' +
                '<motionless class="row mt-3"><motionless class="col-12 text-end">' +
                '<button type="button" class="btn btn-danger btn-sm remove-adder"><i class="fas fa-trash me-1"></i> Remove Adder</button>' +
                '</motionless></motionless></motionless></motionless>';
            newAdder = newAdder.replace(/<motionless/g, '<div').replace(/<\/motionless>/g, '</div>');

            invoiceAddersEl.insertAdjacentHTML('beforeend', newAdder);
            if (typeof $ !== 'undefined' && $.fn.select2) {
                $('#invoice-adders .adder-row:last-child select.select2').select2({ width: '100%' });
            }
            var newAdderCurrencySelect = document.querySelector('select[name="adders[' + idx + '][currency]"]');
            if (newAdderCurrencySelect && rates.USD) newAdderCurrencySelect.value = 'USD';
            adderIndex++;
        });
    }

    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-item')) {
            e.target.closest('.item-row').remove();
            calculateTotals();
        }
        if (e.target.closest('.remove-adder')) {
            e.target.closest('.adder-row').remove();
            calculateTotals();
        }
    });

    document.addEventListener('input', function(e) {
        if (e.target.matches('.quantity, .fees, .attorney-fees, .tax-percentage')) {
            var row = e.target.closest('.item-row');
            if (row) {
                calculateLineTotals(row);
                calculateTotals();
            }
        }
        if (e.target.matches('.adder-amount, .is-percentage')) {
            var adderRow = e.target.closest('.adder-row');
            if (adderRow) {
                calculateAdderUSD(adderRow);
                calculateTotals();
            }
        }
    });

    document.addEventListener('change', function(e) {
        if (e.target.matches('.currency')) {
            updateExchangeRate(e.target);
            calculateTotals();
        }
        if (e.target.closest && e.target.closest('.adder-row')) {
            if (e.target.matches('select[name*="[currency]"], select[name*="[type]"]')) {
                calculateAdderUSD(e.target.closest('.adder-row'));
                calculateTotals();
            }
        }
    });

    if (typeof $ !== 'undefined') {
        $(document).on('change select2:select', '.currency', function() {
            updateExchangeRate(this);
            calculateTotals();
        });
    }

    document.querySelectorAll('.item-row').forEach(function(row) {
        calculateLineTotals(row);
    });
    document.querySelectorAll('.adder-row').forEach(calculateAdderUSD);
    calculateTotals();

    if (applicableFeeUrl) {
        function fillRowFromFee(row, data) {
            var feesInput = row.querySelector('.fees');
            var attorneyInput = row.querySelector('.attorney-fees');
            var currencySelect = row.querySelector('.currency');
            if (feesInput) feesInput.value = data.official_fee || 0;
            if (attorneyInput) attorneyInput.value = data.attorney_fee || 0;
            if (currencySelect && data.currency) {
                currencySelect.dataset.prefillCurrency = data.currency;
                if (currencySelect.querySelector('option[value="' + data.currency + '"]')) {
                    currencySelect.value = data.currency;
                }
                currencySelect.dispatchEvent(new Event('change', { bubbles: true }));
            }
            var ev = new Event('input', { bubbles: true });
            if (feesInput) feesInput.dispatchEvent(ev);
            if (attorneyInput) attorneyInput.dispatchEvent(ev);
        }

        function fetchApplicableFee(clientId, serviceId, row) {
            if (!clientId || !serviceId) return;
            fetch(applicableFeeUrl + '?client_id=' + encodeURIComponent(clientId) + '&service_id=' + encodeURIComponent(serviceId), {
                method: 'GET',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function(r) {
                var ct = (r.headers.get('content-type') || '').toLowerCase();
                return r.text().then(function(text) {
                    if (!r.ok || !ct.includes('application/json')) return null;
                    try { return JSON.parse(text); } catch (e) { return null; }
                });
            }).then(function(data) {
                if (data) fillRowFromFee(row, data);
            }).catch(function(err) {
                console.error('Applicable fee fetch error:', err);
            });
        }

        function fillAllRowsForClient() {
            var clientSel = document.getElementById('client_id');
            var cid = clientSel ? clientSel.value : '';
            if (!cid) return;
            document.querySelectorAll('.item-row').forEach(function(row) {
                var svc = row.querySelector('select[name*="[acc_services_id]"]');
                if (svc && svc.value) fetchApplicableFee(cid, svc.value, row);
            });
        }

        function fillRowForServiceSelect(serviceSelectEl) {
            if (!serviceSelectEl) return;
            var row = serviceSelectEl.closest('.item-row');
            var clientSel = document.getElementById('client_id');
            if (!row || !clientSel || !clientSel.value || !serviceSelectEl.value) return;
            fetchApplicableFee(clientSel.value, serviceSelectEl.value, row);
        }

        if (typeof $ !== 'undefined') {
            $(document).on('change select2:select', '#client_id', fillAllRowsForClient);
            $(document).on('change select2:select', 'select[name*="[acc_services_id]"]', function() {
                fillRowForServiceSelect(this);
            });
        } else {
            document.addEventListener('change', function(e) {
                var t = e.target;
                if (!t) return;
                if (t.id === 'client_id') return fillAllRowsForClient();
                if (t.matches && t.matches('select[name*="[acc_services_id]"]')) return fillRowForServiceSelect(t);
            }, true);
        }
    }
});
</script>
